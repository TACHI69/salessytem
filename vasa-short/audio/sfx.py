# Every sound effect + ambience bed of the Vasa short as a cue list timed to the picture (timeline.py), rendered
# into one stereo SFX stem. Levels follow the user's standard mix: each EVENT has a "naive" level (LU relative to the
# voice stem, measured as the event's max momentary loudness) and is placed SFX_DB = -6 dB under it; ambience BEDS
# (integrated loudness) are not reduced. Distance to the camera adds gain, a low-pass and more valley reverb.
import math
import numpy as np
from dsp import (SR, ns, tt, rng, dbg, lp, hp, bp, peq, shelf, pan, st, place, fades, widen, make_ir, convolve_st,
                 momentary_max, integrated, colored, smooth_noise, modal)
import sfx_gen as G
import timeline as T

N = ns(T.DUR)
SFX_DB = -6.0


class Cue:
    def __init__(self, t, name, desc, gen, naive, kind="event", p=0.0, extra=0.0, lpf=None, send=0.12, group=None, cut=None):
        self.t, self.name, self.desc, self.gen, self.naive = t, name, desc, gen, naive
        self.kind, self.p, self.extra, self.lpf, self.send, self.cut = kind, p, extra, lpf, send, cut
        self.group = group or name
        self.applied = naive + (SFX_DB if kind == "event" else 0.0) + extra
        self.measured = None


def cues():
    C = []
    R = rng(1628)
    rr = lambda: rng(int(R.integers(1 << 30)))
    add = C.append

    def amb(dur, water=0.5, flags=0.2, seed=1, lap=True):
        def g():
            r = rng(seed)
            n = ns(dur)
            x = G.breeze(dur, r, 1.0, 0.15, 850)
            x += st(bp(colored(n, r, 0.8), 180, 1800, 1) * water * (0.75 + 0.25 * smooth_noise(n, r, 0.3)))
            x += pan(G.bird_chirps(dur, r, 0.25, "sparrow") * 0.05, -0.6)
            for k in range(int(dur / 2.2)):
                place(x, pan(_gull(r) * r.uniform(0.03, 0.08), r.uniform(-0.8, 0.8)), r.uniform(0, max(0.1, dur - 1)))
            x += pan(G.flag_flutter(dur, r) * flags, 0.3)
            return fades(x, 0.3, 0.4), 0.0
        return g
    bed = lambda t, d, name, desc, gen, lv, send=0.0: add(Cue(t, name, desc, gen, lv, "bed", send=send))
    ev = lambda t, name, desc, gen, lv, **k: add(Cue(t, name, desc, gen, lv, **k))
    K = T.CUT
    bed(0.0, 28.7, "amb_harbour", "harbour air: breeze, water, gulls, flags (shots 1-10)", amb(28.7, 0.6), -30)
    bed(28.6, 2.5, "amb_camp", "evening in the king's camp", _env(lambda: (_golden(2.5, rng(43)), 0.0), 2.5, 0.3, 0.3), -29)
    bed(30.9, 8.5, "amb_sail", "open water: breeze, sea, sails and flags", amb(8.5, 1.2, 0.5, 44), -27)
    bed(39.2, 4.3, "amb_sea", "sea after the sinking: lapping, bubbles", _env(lambda: (G.water_bed(4.3, rng(41), 0.9, 0.7), 0.0), 4.3, 0.15, 0.5), -23)
    bed(43.3, 11.5, "amb_park", "park at golden hour", _env(lambda: (_golden(11.5, rng(46)), 0.0), 11.5, 0.5, 0.4), -29)
    bed(54.4, 7.2, "amb_room", "court room tone", _env(lambda: (st(lp(colored(ns(7.2), rng(47), 1.0), 400, 1)), 0.0), 7.2, 0.3, 0.3), -36)
    bed(61.4, 3.3, "amb_1961", "harbour, 1961: water pouring off the hull", _env(lambda: (G.water_bed(3.3, rng(48), 1.0, 1.0), 0.0), 3.3, 0.3, 0.3), -22)

    # ---- camera / transitions
    for f, d in [(76, "down to the deck"), (205, "tilt up the hull"), (284, "along the guns"), (358, "to the lion"), (421, "to the wobble"), (722, "push to the admiral"),
                 (893, "to the king"), (1004, "to the crowd"), (1556, "up the drawing"), (1590, "down the drawing"), (1675, "to the builders"), (1763, "to the portrait"), (2014, "reveal: indoors")]:
        ev(T.fr(f), "whoosh_cam", f"camera {d}", (lambda r=rr(): (G.whoosh(0.6, r, 0.09, 330, 2000, 0.8, 0.18, 0.15), 0.09)), -12, send=0.12)
    for f in T.XF:
        ev(T.fr(f), "whoosh_xfade", "crossfade", (lambda r=rr(): (G.whoosh(0.8, r, 0.32, 300, 1600, 0.9, 0.22, 0.1), 0.32)), -13, send=0.15)
    ev(T.FLASH, "flash_whoosh", "swell into the white flash", lambda: _flash(rng(130)), -6, send=0.2)

    # ---- thirty men running
    for (t, d, a0, a1, lv, de) in [(0.0, 3.4, 0.0, 0.0, -9, "hook: thirty sailors sprinting across the deck"), (16.9, 2.25, -0.5, 0.5, -8, "sprint 1"),
                                   (20.16, 1.5, 0.5, -0.5, -7, "sprint 2"), (22.12, 1.5, -0.5, 0.5, -6, "sprint 3")]:
        ev(t, "running", f"60 boots on the planks: {de}", (lambda r=rr(), d=d, a0=a0, a1=a1: (_stampede(r, d, a0, a1), 0.0)), lv, send=0.12)
    for t, a, lv in [(0.9, .6, -13), (2.4, .7, -12), (14.2, .6, -10), (19.2, .8, -7), (21.3, .9, -6), (22.9, 1.0, -6), (24.75, 1.1, -4), (35.0, .8, -8), (37.9, 1.1, -5)]:
        ev(t, "hull_creak", "the whole hull creaks as it heels", (lambda r=rr(), a=a: (G.creak(0.8 + 0.5 * a, r, 46, 46 + 50 * a, G.TIMBER, [(0, 0), (0.35, 1), (0.8, 0.6), (1, 0)], 0.2, 0.05), 0.05)), lv, lpf=8000, send=0.25)
    for t in (19.5, 21.6, 25.0):
        ev(t, "slosh", "harbour water slaps the hull", (lambda r=rr(): (lp(G.splash_big(r), 2600, 1)[..., : ns(1.3)], 0.0)), -16, lpf=3000, send=0.2)
    ev(18.95, "whoas", "a few sailors: 'whoa!'", lambda: (_whoas(rng(190)), 0.0), -13, lpf=5000, send=0.2)
    ev(23.05, "whoas", "more sailors: 'whoa!'", lambda: (_whoas(rng(230)), 0.0), -11, lpf=5000, send=0.2)
    ev(16.42, "bosun_whistle", "the captain's whistle", lambda: (_bosun(rng(164)), 0.0), -12, send=0.25)
    ev(T.SHOUT, "shout_burst", "the admiral's shout: air burst", lambda: (G.whoosh(0.5, rng(242), 0.05, 300, 2600, 1.0, 0.12, 0.3), 0.04), -5, send=0.3)

    # ---- guns run out, carvings, magnificent
    for k in range(13):
        t = 8.6 + k * 0.15
        ev(t, "port_lid", "gun-port lid swings up", (lambda r=rr(): (_lid(r), 0.0)), -12, p=-0.5 + k * 0.08, send=0.15)
        if k % 2 == 0:
            ev(t + 0.17, "gun_rumble", "gun rolls out", (lambda r=rr(): (_rumble(r), 0.0)), -12, p=-0.5 + k * 0.08, send=0.1)
    for t, m in [(T.fr(330) + .05, 2600), (T.fr(358) + .05, 3100)]:
        ev(t, "gleam", "gold gleam", (lambda r=rr(), m=m: (sum(np.pad(G.clink(r, m * q, 0.5), (ns(0.06 * i), ns(0.3 - 0.06 * i))) for i, q in enumerate((1, 1.26, 1.5))), 0.0)), -17, send=0.4)
    ev(5.0, "hull_hammer", "shipyard hammering", lambda: (_hammers(rng(50)), 0.0), -16, lpf=4500, send=0.35)

    # ---- king, crowd, breezes
    for k, t in enumerate((29.85, 30.1, 30.35)):
        ev(t, "stamp", "the king stamps his foot", (lambda r=rr(): (G.boot(r, 1.2), 0.0)), -9 + k, send=0.15)
    ev(31.9, "crowd_cheer", "Stockholm cheers the ship out", lambda: (_cheer(3.0, rng(22)), 0.0), -9, lpf=5000, send=0.35)
    ev(32.1, "flag_snap", "flag snapping", lambda: (G.flag_flutter(0.7, rng(33)), 0.0), -11, p=0.2, send=0.1)
    ev(35.3, "breeze_1", "a breeze", lambda: (_gust(rng(351), 1.5, 0.7), 0.35), -7, send=0.15)
    ev(38.2, "breeze_2", "a second breeze", lambda: (_gust(rng(371), 1.9, 1.0), 0.6), -5, send=0.15)
    ev(T.DUNK, "sea_in", "the sea comes in at the gun ports", lambda: (_splashes(rng(393)), 0.0), -3, send=0.2)
    ev(39.9, "sea_in", "more water", lambda: (lp(_splashes(rng(394)), 5000, 1), 0.0), -9, send=0.2)
    ev(41.0, "bubbles", "bubbles round the mastheads", lambda: (G.bubbles(2.2, rng(410), 30, 200, 1100, (0.015, 0.05), np.interp(tt(2.2), [0, .2, 2.2], [0, 1, 0])), 0.0), -15, send=0.2)

    # ---- park
    for t, lv in [(47.1, -18), (48.4, -16), (49.4, -14)]:
        ev(t, "wobble_step", "the parent's feet shuffle", (lambda r=rr(): (G.stroll_step(r, 0.9), 0.0)), lv, send=0.1)
    ev(49.75, "park_whoa", "'whoa!'", lambda: (G.whoa(rng(498), 150, 0.55), 0.0), -10, send=0.15)
    ev(50.74, "thump", "both land on the grass", lambda: (_thump(rng(507)), 0.0), -4, send=0.12)
    ev(50.8, "oof", "'oof'", lambda: (G.oof(rng(508), "oof", 130), 0.0), -10, send=0.15)
    for t, m in [(51.95, 180), (52.2, 165), (53.95, 420), (54.1, 460)]:
        ev(t, "drawing", "weights on the drawing: two heavy, two tiny", (lambda r=rr(), m=m: (modal(0.3, [(m, 1.0, 0.05), (m * 2.4, 0.5, 0.02), (m * 5, 0.25, 0.01)], r), 0.0)), -11 if m < 300 else -17, send=0.12)

    # ---- inquiry, 1961, museum
    for k, t in enumerate((54.7, 54.92)):
        ev(t, "gavel", "gavel on the bench", (lambda r=rr(): (modal(0.35, [(310, 1.0, 0.04), (760, 0.7, 0.025), (1900, 0.35, 0.01)], r), 0.0)), -8, send=0.5)
    ev(57.95, "gasp", "the room murmurs", lambda: (_murmur(1.3, rng(579), 7), 0.0), -15, lpf=2800, send=0.5)
    ev(61.7, "cable_groan", "lifting cables groan", lambda: (G.chain_groan(2.6, rng(617), 0.4, 1.0, 20, 40), 0.0), -11, p=-0.3, send=0.2)
    ev(62.6, "hull_up", "hull breaks the surface, water pours off", lambda: (lp(_splashes(rng(626)), 6000, 1), 0.0), -9, send=0.2)
    ev(63.4, "crew_cheer", "the salvage crew cheers", lambda: (_cheer(1.5, rng(634)) * 1.0, 0.0), -12, lpf=4500, send=0.3)
    ev(64.5, "museum_murmur", "visitors in a big hall", lambda: (_murmur(4.1, rng(645), 16), 0.0), -13, lpf=2600, send=0.8)
    for t, p in [(65.3, -0.4), (66.3, 0.5), (67.0, 0.1), (67.75, -0.2)]:
        ev(t, "camera", "camera shutter", (lambda r=rr(): (np.concatenate([_tick(r), np.zeros(ns(0.05)), _tick(r)]), 0.0)), -17, p=p, send=0.4)
    return C


# ================================================================ helpers for composite cues
def _cut(gen, dur, fin, fout):
    def g():
        x, a = gen()
        return fades(x, fin, fout), a
    return g


def _env(gen, dur, fin, fout):
    return _cut(gen, dur, fin, fout)


def _golden(dur, r):
    n = ns(dur)
    x = G.breeze(dur, r, 0.7, 0.1, 650)
    x += st(lp(bp(colored(n, r, 0.8), 150, 1400, 1), 1200) * 0.35)
    x += pan(G.bird_chirps(dur, r, 0.35, "blackbird") * 0.06, -0.5)
    x += pan(G.bird_chirps(dur, r, 0.25, "blackbird") * 0.04, 0.6)
    x += widen(G.crickets(dur, r, 3) * 0.008, r, 9, 1.0)
    return x


def _flash(r):
    dur = 0.75
    y = G.whoosh(dur, r, 0.33, 500, 4200, 0.9, 0.09, 0.4)
    t = tt(dur)
    boom = np.where(t > 0.33, np.exp(-(t - 0.33) / 0.12) * np.sin(2 * np.pi * 62 * (t - 0.33)), 0) * 0.8
    return widen(y + boom, r, 12, 0.9), 0.33


def _murmur(dur, r, voices, early=False):
    n = ns(dur)
    out = np.zeros((2, n))
    for v in range(voices):
        kind = r.uniform()
        base, scale = ((r.uniform(95, 140), r.uniform(0.95, 1.05)) if kind < 0.45 else
                       (r.uniform(175, 235), r.uniform(1.12, 1.2)) if kind < 0.85 else (r.uniform(260, 330), r.uniform(1.25, 1.35)))
        y = G.babble(dur, r, base, scale, r.uniform(3.6, 4.8), r.uniform(0.55, 0.8), fmax=3400)
        y = lp(y, r.uniform(2200, 3600), 1) * r.uniform(0.3, 1.0)
        out += pan(y, r.uniform(-0.85, 0.85))
    if early:
        for k in range(4):
            h = G.hurrah(r, r.uniform(110, 230), r.uniform(1.0, 1.18))
            place(out, pan(lp(h, 3000, 1) * 0.5, r.uniform(-0.8, 0.8)), r.uniform(0.2, 1.6))
    return fades(out, 0.25, 0.8)


def _cheer(dur, r):
    n = ns(dur)
    t = np.arange(n) / SR
    out = np.zeros((2, n))
    for v in range(26):
        kid = v % 6 == 5
        base = r.uniform(270, 340) if kid else (r.uniform(105, 160) if v % 2 else r.uniform(180, 250))
        scale = 1.3 if kid else (1.0 if v % 2 else 1.15)
        for rep in range(1 + int(r.uniform() < 0.4)):
            h = G.hurrah(r, base * r.uniform(0.97, 1.05), scale, kid)
            tm = r.uniform(0.25, 1.1) + rep * r.uniform(0.75, 1.0)
            place(out, pan(lp(h, 4000, 1) * r.uniform(0.35, 1.0), r.uniform(-0.9, 0.9)), tm)
    env = np.interp(t, [0, 0.4, 1.0, 1.9, 3.4], [0.0, 0.5, 1.0, 0.75, 0.0])
    out += G.applause(dur, r, 40, env) * 0.9
    return fades(out, 0.05, 0.5)


def _bounces(r):
    y = np.zeros(ns(0.6))
    for k, (tm, a) in enumerate([(0.0, 1.0), (0.11, 0.45), (0.19, 0.25), (0.24, 0.12)]):
        c = G.clink(r, r.uniform(2600, 3400), 0.12) * a
        y[ns(tm): ns(tm) + len(c)] += c[: len(y) - ns(tm)]
    return y


def _scuffle(r):
    y = np.zeros((2, ns(0.6)))
    for k in range(18):
        s = G.stroll_step(r, r.uniform(0.6, 1.2)) * r.uniform(0.3, 1.0)
        place(y, pan(s, r.uniform(-0.6, 0.6)), r.uniform(0, 0.3))
    return y


def _whoas(r):
    out = np.zeros((2, ns(0.75)))
    for v in range(9):
        w = G.whoa(r, dur=r.uniform(0.35, 0.5))
        place(out, pan(w * r.uniform(0.4, 1.0), r.uniform(-0.8, 0.8)), r.uniform(0.0, 0.18))
    return out


def _splashes(r):
    out = np.zeros((2, ns(2.8)))
    for k, (p, g, dt) in enumerate([(0.0, 1.0, 0.0), (-0.55, 0.75, 0.025), (0.5, 0.7, 0.04), (-0.3, 0.55, 0.06), (0.35, 0.5, 0.075), (0.75, 0.35, 0.09)]):
        s = G.splash_big(r)
        if k:
            s = lp(s, 9000, 1)
        place(out, pan(s * g, p), dt)
    return out


def _oofs(r):
    out = np.zeros((2, ns(0.9)))
    kinds = ["oof", "oof", "ugh", "oh", "oof", "ow", "ugh", "oof", "oh", "oof", "ugh", "ow"]
    for v, k in enumerate(kinds):
        o = G.oof(r, k)
        tm = abs(r.normal(0.06, 0.08)) + (0.0 if v < 5 else 0.1)
        place(out, pan(o * r.uniform(0.45, 1.0), r.uniform(-0.85, 0.85)), min(tm, 0.45))
    return out


def _groans(r, parts):
    out = np.zeros((2, ns(0.9)))
    for tm, kd, g in parts:
        o = G.oof(r, kd, base=r.uniform(90, 125), scale=r.uniform(0.95, 1.05))
        place(out, pan(o * g, r.uniform(-0.6, 0.6)), tm)
    return out


def _debris(r):
    out = np.zeros((2, ns(1.2)))
    for k in range(7):
        knock = modal(0.3, [(r.uniform(180, 320), 1.0, 0.04), (r.uniform(450, 900), 0.6, 0.02), (r.uniform(1200, 2400), 0.3, 0.01)], r)
        sp = G.bubbles(0.3, r, 120, 400, 2200, (0.005, 0.02), np.exp(-tt(0.3) / 0.08)) * 0.5
        place(out, pan((knock + sp) * r.uniform(0.3, 1.0), r.uniform(-0.8, 0.8)), r.uniform(0, 0.8))
    return out


def _gull(r):
    d = r.uniform(0.25, 0.4)
    t = tt(d)
    f = r.uniform(900, 1150) * (1 + 0.35 * np.sin(np.pi * np.clip(t / d, 0, 1)) - 0.25 * t / d)
    ph = 2 * np.pi * np.cumsum(f) / SR
    return (np.sin(ph) + 0.6 * np.sin(2 * ph) + 0.3 * np.sin(3 * ph)) * np.sin(np.pi * t / d) ** 0.7


def _stampede(r, d, p0, p1, men=30):
    out = np.zeros((2, ns(d + 0.3)))
    for m in range(men):
        gap, t, off = 0.172 * r.uniform(0.95, 1.05), r.uniform(0, 0.25), r.uniform(-0.35, 0.35)
        g = r.uniform(0.3, 1.0)
        while t < d - r.uniform(0, 0.25):
            place(out, pan(G.boot(r, r.uniform(0.5, 1.0)) * g * r.uniform(0.7, 1.0), float(np.clip(p0 + (p1 - p0) * t / d + off, -0.9, 0.9))), t)
            t += gap * r.uniform(0.96, 1.04)
    return out


def _bosun(r):
    d = 0.5
    t = tt(d)
    f = np.interp(t, [0, 0.12, 0.2, 0.42, 0.5], [2100, 2150, 2900, 2920, 2500]) * (1 + 0.012 * np.sign(np.sin(2 * np.pi * 26 * t)))
    return fades(np.sin(2 * np.pi * np.cumsum(f) / SR) + 0.06 * lp(r.standard_normal(len(t)), 5000, 1), 0.02, 0.05)


def _lid(r):
    x = np.zeros(ns(0.35))
    c = G.creak(0.14, r, 300, 480, G.WOOD if hasattr(G, "WOOD") else G.TIMBER) * 0.3
    x[: len(c)] += c[: len(x)]
    k = modal(0.2, [(r.uniform(260, 340), 1.0, 0.03), (r.uniform(700, 900), 0.6, 0.015), (r.uniform(1800, 2300), 0.3, 0.008)], r)
    x[ns(0.13): ns(0.13) + len(k)] += k[: len(x) - ns(0.13)]
    return x


def _rumble(r):
    d = 0.35
    t = tt(d)
    return lp(r.standard_normal(len(t)), 260, 2) * np.sin(np.pi * t / d) * (1 + 0.6 * np.sin(2 * np.pi * 24 * t))


def _hammers(r):
    out = np.zeros((2, ns(3.0)))
    for k in range(9):
        place(out, pan(G.hammer_hit(r, 0.7) * r.uniform(0.3, 1.0), r.uniform(-0.8, 0.8)), 0.1 + k * 0.28 + r.uniform(0, 0.08))
    return out


def _gust(r, d, a):
    n = ns(d)
    t = tt(d)[:n]
    x = bp(colored(n, r, 0.7), 250, 1500, 1)
    w = bp(r.standard_normal(n), 620 + 200 * a, 820 + 260 * a, 2) * 0.35
    return widen((x + w) * np.sin(np.pi * np.clip(t / d, 0, 1)) ** 1.4, r, 14, 0.9)


def _thump(r):
    t = tt(0.6)
    return np.sin(2 * np.pi * (70 * t - 30 * t ** 2)) * np.exp(-t / 0.09) + 0.5 * lp(r.standard_normal(len(t)), 900, 2) * np.exp(-t / 0.05)


def _tick(r):
    t = tt(0.03)
    return hp(r.standard_normal(len(t)), 2500, 2) * np.exp(-t / 0.005)


# ================================================================ render
def render(v_ref, on_event=None):
    """v_ref = integrated loudness of the voice stem (stereo). Returns (stereo stem, cue list with measured levels).
    on_event(cue, x, t0) is called with every placed (dry) event, for analysis."""
    C = cues()
    out = np.zeros((2, N))
    send = np.zeros(N)
    for c in C:
        x, anchor = c.gen()
        x = np.asarray(x, float)
        x = pan(x, c.p) if x.ndim == 1 else x
        if c.cut is not None:
            k = ns(c.cut - (c.t - anchor))
            if 0 < k < x.shape[1]:
                x = fades(x[:, :k], 0.0, 0.02)
        tgt = v_ref + c.applied
        cur = momentary_max(x) if c.kind == "event" else integrated(x)
        if np.isfinite(cur):
            x = x * dbg(tgt - cur)
        if c.lpf:
            x = lp(x, c.lpf, 1)
        c.measured = momentary_max(x) - v_ref if c.kind == "event" else integrated(x) - v_ref
        t0 = c.t - anchor
        place(out, x, t0)
        if on_event:
            on_event(c, x, t0)
        if c.send > 0:
            G._place_mono(send, c.send * x.mean(0), t0)
    valley = make_ir(1.1, 77, pre=0.01, hf=1.6, early=[(0.09, 0.45, -0.5), (0.14, 0.3, 0.6), (0.23, 0.2, -0.2)])
    out += 0.55 * convolve_st(send, valley)
    out = hp(out, 25, 2)
    end = ns(T.DUR - 0.12)
    out[:, end:] *= np.linspace(1, 0, N - end)[None, :] ** 2
    return out, C
