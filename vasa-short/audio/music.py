# Original score for the Vasa short, composed and synthesized here: a bouncy harbour hornpipe in F (theme V) that gets
# pompous for the king, turns into a chase for the sprint test, stops dead on "stop", sails out broad and proud, falls
# silent for the sinking, then a music-box waltz (kid on the shoulders), sly pizzicato (the inquiry) and a warm ending.
import numpy as np
from dsp import SR, ns, rng, pan, place, fades, dbg, make_ir, convolve_st, integrated, lp, hp
import instruments as I
import timeline as T

N = ns(T.DUR)
F = I.m2f
C = T.CUT

# theme V, 4 bars of 4/4: (beat, length in beats, midi)
V1 = [(0, .5, 77), (.5, .5, 81), (1, .5, 84), (1.5, .5, 81), (2, .75, 82), (2.75, .25, 84), (3, .5, 86), (3.5, .5, 82),
      (4, .5, 84), (4.5, .5, 81), (5, .5, 77), (5.5, .5, 81), (6, 1, 79), (7, .5, 72), (7.5, .5, 76),
      (8, .5, 77), (8.5, .5, 81), (9, .5, 84), (9.5, .5, 89), (10, .75, 88), (10.75, .25, 86), (11, .5, 84), (11.5, .5, 82),
      (12, .5, 81), (12.5, .5, 84), (13, .5, 79), (13.5, .5, 76), (14, 1.5, 77)]
CH = {"F": (41, 36, [53, 57, 60]), "Bb": (46, 41, [53, 58, 62]), "C7": (36, 43, [52, 58, 60]), "Dm": (38, 45, [53, 57, 62]),
      "Gm": (43, 38, [55, 58, 62]), "A7": (45, 40, [55, 57, 61]), "Bbm": (46, 41, [53, 58, 61]), "Eb7": (39, 46, [55, 58, 61])}
V1CH = ["F", "F", "Bb", "Bb", "F", "F", "C7", "C7", "F", "F", "Bb", "Bb", "C7", "C7", "F", "F"]

# where each section of the music sits (cue sheet + level automation); None target = silent on purpose
SECTIONS = [("hook", 0.0, T.FLASH), ("town", T.FLASH, 8.13), ("guns", 8.13, 14.1), ("captain", 14.1, 16.85), ("chase", 16.85, T.SHOUT),
            ("leaning", T.SHOUT, 26.6), ("relief", 26.6, 28.6), ("king", 28.6, 30.9), ("sailing", 30.9, 34.9), ("breeze", 34.9, T.DUNK),
            ("quiet", T.DUNK, 43.2), ("park", 43.2, 51.0), ("plan", 51.0, 54.5), ("court", 54.5, 61.4), ("raise", 61.4, 64.4), ("museum", 64.4, T.DUR)]


class Band:
    def __init__(self):
        self.tr = {}
        self.send = {}
        self.cues = []

    def track(self, name, send):
        if name not in self.tr:
            self.tr[name] = np.zeros((2, N))
            self.send[name] = send
        return self.tr[name]

    def add(self, name, x, t, p=0.0, g=1.0, send=0.15):
        buf = self.track(name, send)
        place(buf, pan(x, p) if np.ndim(x) == 1 else x, t, g)


R = rng(1628)


def _r():
    return rng(int(R.integers(1 << 30)))


def roll(b, t0, t1, v0, v1, accent=None, at=None):
    for t, v in I.snare_roll(t0, t1, v0, v1, _r()):
        b.add("snare", I.snare(v, _r(), dur=0.14, buzz=True), t, 0.05)
    if accent:
        at = t1 if at is None else at
        b.add("snare", I.snare(accent * 0.4, _r()), at - 0.026, 0.05)
        b.add("snare", I.snare(accent, _r()), at, 0.05)


def melody(b, name, notes, vel, transpose=0, fn="glock", p=0.0, gate=0.9):
    for (t, d, m) in notes:
        m = m + transpose
        if fn == "glock":
            x = I.glock(F(m), vel * R.uniform(0.92, 1.05), _r())
        elif fn == "fife":
            x = I.fife(F(m), d * gate, vel * R.uniform(0.94, 1.04), _r())
        elif fn == "vibes":
            x = I.vibes(F(m), vel * R.uniform(0.92, 1.05), _r(), dur=max(1.2, d + 0.8), damp=d + 0.35)
        elif fn == "musicbox":
            x = I.musicbox(F(m), vel * R.uniform(0.92, 1.05), _r())
        b.add(name, x, t, p)


def tune(t0, q, beats=(0, 16), tr=0, src=V1):
    return [(t0 + (b - beats[0]) * q, d * q, m + tr) for (b, d, m) in src if beats[0] <= b < beats[1]]


def oom(b, t0, q, chords, vel=0.6, pv=0.4, tr=0, pah=True):
    """tuba on every beat, horns on every after-beat"""
    for k, c in enumerate(chords):
        lo, fi, tri = CH[c]
        t = t0 + k * q
        b.add("tuba", I.brass(F((lo if k % 2 == 0 else fi) + tr), min(0.3, q * .6), vel * (1 if k % 2 == 0 else .88), _r(), "tuba"), t, -0.1)
        if pah:
            for j, m in enumerate(tri):
                b.add("pah", I.brass(F(m + tr), min(.15, q * .35), pv, _r(), "horn", scoop=-12), t + q / 2 + .004 * j, .32 - .12 * j)


def sn(b, t0, q, beats, vel, pat=(1, 0, .45, .45)):
    for k in range(beats):
        for j, v in enumerate(pat):
            if v:
                b.add("snare", I.snare(vel * v * (1 if k % 2 == 0 else 1.15) * R.uniform(.93, 1.05), _r()), t0 + (k + j / 4) * q + R.normal(0, .002), .05)


def stab(b, t, notes, v=.7, d=.2, tim=None):
    for m in notes:
        b.add("stab", I.brass(F(m), d, v, _r(), "stab", scoop=-14), t, (m - 56) / 22)
    if tim:
        b.add("timpani", I.timpani(F(tim), v, _r()), t, -.1)


def mute(b, t, fade=.015):
    """everything already written stops dead at t"""
    g = np.ones(N)
    a = ns(t)
    g[a - ns(fade):a] = np.linspace(1, 0, ns(fade))
    g[a:] = 0
    for k in b.tr:
        b.tr[k] *= g[None, :]


def pizz(b, t, m, v=.75, d=.7, p=-.05):
    b.add("pluck", I.pluck(F(m), v, _r(), dur=d), t, p)


def build():
    b = Band()
    for name, send in [("whistle", 0.05), ("fife", 0.16), ("glock", 0.22), ("tuba", 0.10), ("pah", 0.18), ("snare", 0.13), ("cymbal", 0.16), ("stab", 0.16),
                       ("timpani", 0.18), ("pad", 0.25), ("vibes", 0.26), ("musicbox", 0.26), ("pluck", 0.18), ("brush", 0.12), ("triangle", 0.25)]:
        b.track(name, send)
    cue = lambda t, d: b.cues.append((t, d))

    # ==== hook: theme at a gallop, cut by the white flash, button on it
    q = T.FLASH / 8
    h = tune(0.0, q, (0, 8))
    melody(b, "fife", h, .6, 0, "fife", .25); melody(b, "glock", h, .45, 12, "glock", -.35)
    oom(b, 0, q, V1CH[:8], .68, .42); sn(b, 0, q, 8, .55)
    b.add("cymbal", I.cymbal(.4, _r()), 0.0)
    mute(b, T.FLASH)
    stab(b, T.FLASH, [41, 53, 57, 60, 65], .75, .2, 41); b.add("glock", I.glock(F(89), .6, _r()), T.FLASH, -.35)
    cue(0.0, "theme V at a gallop under the sprinting sailors; button on the white flash")

    # ==== town + king: stately, light; then the full pompous band for the guns and carvings
    q = 0.5
    t0 = 4.13
    m = tune(t0, q, (0, 8))
    melody(b, "glock", m, .34, 12, "glock", -.35); melody(b, "fife", m, .4, 0, "fife", .25)
    oom(b, t0, q, V1CH[:8], .46, .3); sn(b, t0, q, 8, .28, (1, 0, 0, .5))
    cue(t0, "theme, light: fife + glockenspiel over tuba / horns")
    t0 = 8.13
    roll(b, 7.7, 8.1, .15, .5, .55, 8.13)
    m = tune(t0, q, (8, 16)) + tune(t0 + 4, q, (0, 2), 3)
    melody(b, "glock", m, .5, 12, "glock", -.35); melody(b, "fife", m, .58, 0, "fife", .25)
    oom(b, t0, q, V1CH[8:16], .66, .46); sn(b, t0, q, 8, .52)
    for k, (c, tt_) in enumerate([("Bb", 12.13), ("C7", 12.63)]):
        stab(b, tt_, [CH[c][0], *CH[c][2], CH[c][2][0] + 12], .6 + .08 * k, .32, CH[c][0])
    roll(b, 12.63, 13.1, .3, .8)
    stab(b, 13.13, [41, 53, 57, 60, 65, 69], .8, .75, 41); b.add("cymbal", I.cymbal(.5, _r()), 13.13)
    cue(t0, "full band as the king orders more guns; big F chord + cymbal on 'magnificent'")
    mute(b, 14.3, .25)
    # the wobble: a tuba that loses its balance
    for k, (m_, t) in enumerate([(41, 14.45), (40, 14.72), (39, 14.98)]):
        b.add("tuba", I.brass(F(m_), .24, .7, _r(), "tuba", scoop=-90, fall=120.0), t, -.1)
    cue(14.45, "tuba slips down by half steps on 'wobbles'")

    # ==== captain: tiptoe
    for k, m_ in enumerate([53, 57, 55, 58, 57, 52]):
        pizz(b, 15.3 + k * .25, m_, .7, .5)
    for k in range(3):
        b.add("triangle", I.triangle(.25, _r(), dur=.5), 15.55 + k * .5, .35)
    cue(15.3, "tiptoe pizzicato while the captain explains the test")

    # ==== chase: three sprints, each a step higher; held breath between them; DEAD STOP on the shout
    q = .2283
    legs = [(16.9, 10, 0), (19.18, 4, 0), (20.16, 7, 2), (21.76, 2, 2), (22.12, 9, 4)]
    for n_, (t0, beats, tr) in enumerate(legs):
        if n_ in (1, 3):   # the ship answers: low trill
            for k in range(beats):
                b.add("tuba", I.brass(F(41 + tr - k % 2), .15, .6 + .05 * k, _r(), "tuba"), t0 + k * q, -.1)
            continue
        m = tune(t0, q, (0, beats), tr)
        melody(b, "fife", m, .55 + .06 * tr, 0, "fife", .25); melody(b, "glock", m, .42, 12, "glock", -.35)
        oom(b, t0, q, V1CH[:beats], .6 + .04 * tr, .4, tr); sn(b, t0, q, beats, .45 + .06 * tr, (1, 0, .6, 0))
        cue(t0, f"chase, sprint {n_ // 2 + 1}: theme at 263 bpm, up {tr} semitones")
    roll(b, 23.45, T.SHOUT, .3, .95)
    mute(b, T.SHOUT - .01)
    stab(b, T.SHOUT, [37, 49, 55, 58, 64], .85, .28, 37)
    cue(T.SHOUT, "snare roll into one diminished stab on 'stop', then nothing")
    for k in range(5):
        b.add("timpani", I.timpani(F(41), .18 + .05 * k, _r(), dur=.7), 24.75 + k * .2, -.1)

    # ==== luckily / unluckily
    b.add("pad", I.pad([F(x) for x in (53, 57, 60, 65)], 1.3, .5, _r(), att=.15, rel=.4), 26.62)
    for k, m_ in enumerate([77, 81, 84, 89]):
        b.add("vibes", I.vibes(F(m_), .45, _r(), dur=1.2, damp=.8), 26.68 + .09 * k, -.25)
    for k, m_ in enumerate([56, 53, 50]):
        b.add("tuba", I.brass(F(m_ - 12), .2, .6, _r(), "tuba", scoop=-40), 28.11 + .16 * k, -.1)
    cue(26.62, "warm F chord on 'Luckily'"); cue(28.11, "three sinking tuba notes on 'Unluckily'")
    # ==== the king stamps
    for k, (c, t) in enumerate([("Dm", 28.85), ("Dm", 29.35), ("A7", 29.85), ("A7", 30.1), ("Dm", 30.35)]):
        stab(b, t, [CH[c][0], *CH[c][2]], .42 + .07 * k, .16, CH[c][0] if k > 1 else None)
    roll(b, 30.5, 30.98, .15, .6, .6, 31.0)
    cue(28.85, "stern D minor brass for the king's letters")

    # ==== sailing out: broad and proud
    q = .5
    m = tune(31.0, q, (0, 8))
    melody(b, "fife", m, .6, 0, "fife", .25); melody(b, "glock", m, .5, 12, "glock", -.35)
    for (t, d, m_) in m:
        if d > .2:
            b.add("stab", I.brass(F(m_ - 12), d * .9, .45, _r(), "horn", scoop=-10), t, -.3)
    oom(b, 31.0, q, V1CH[:8], .66, .42); sn(b, 31.0, q, 8, .48); b.add("cymbal", I.cymbal(.45, _r()), 31.0)
    cue(31.0, "theme with horns: flags, guns, a cheering crowd")
    mute(b, 35.0, .1)
    # ==== two breezes: pad that tilts
    for t, d, ch, v in [(34.95, 1.6, (46, 53, 58, 61), .45), (36.45, 1.1, (41, 53, 57, 60), .4), (37.55, 1.75, (37, 52, 58, 61), .6)]:
        b.add("pad", I.pad([F(x) for x in ch], d, v, _r(), att=.3, rel=.3), t)
    roll(b, 38.2, 39.28, .05, .5)
    mute(b, T.DUNK - .01, .03)
    cue(34.95, "the band is gone; a pad darkens with each breeze")
    # ==== quiet: no melody, no jokes
    b.add("pad", I.pad([F(x) for x in (38, 53, 57, 62)], 3.0, .4, _r(), att=.9, rel=.9), 40.3)
    for t, m_ in [(41.15, 69), (42.5, 65)]:
        b.add("vibes", I.vibes(F(m_), .3, _r(), dur=1.8), t, -.2)
    cue(40.3, "one soft D minor chord, two vibraphone notes - respectful")

    # ==== park: music-box waltz; it loses its footing with the parent
    q = .31
    wal = [(65, [77, 81, 84]), (65, [86, 84, 81]), (58, [82, 86, 89]), (60, [88, 84, 79])] * 2
    for k, (bs, up) in enumerate(wal):
        t = 43.4 + k * 3 * q
        if t > 50.2:
            break
        wob = 0 if t < 46.7 else 1
        pizz(b, t, bs - 12, .75, .9)
        for j in (1, 2):
            pizz(b, t + j * q, bs, .35, .4, .25)
        for j, m_ in enumerate(up):
            b.add("musicbox", I.musicbox(F(m_ - (1 if wob and j == 2 else 0)), .6, _r()), t + j * q + (.05 * (j == 1) * wob), .2)
    b.add("pad", I.pad([F(x) for x in (53, 57, 60)], 3.2, .28, _r(), att=.4, rel=.4), 43.3)
    mute(b, 49.95, .05)
    for k in range(7):   # slide whistle down with the fall
        b.add("glock", I.glock(F(96 - 2 * k), .35, _r(), dur=.4), 50.1 + .085 * k, .2)
    b.add("timpani", I.timpani(F(36), .7, _r()), 50.74, -.1)
    cue(43.4, "music-box waltz; from 'Now lean' the last note of every bar goes sour; glock run down into the thump")

    # ==== the drawing: walking pizzicato, climbs on 'up top', sinks on 'down below'
    for k, m_ in enumerate([53, 57, 60, 65, 69, 72, 77, 72, 65, 57, 48, 41]):
        pizz(b, 51.15 + k * .27, m_ - (12 if k > 8 else 0) * 0, .7, .6)
    cue(51.15, "pizzicato climbs for the heavy top, tumbles down to the few stones")

    # ==== the inquiry: sly
    sly = [(0, 50), (.5, 53), (1, 52), (1.5, 49), (2, 50), (3, 45), (4, 50), (4.5, 53), (5, 55), (5.5, 52), (6, 53), (7, 57)]
    for bt, m_ in sly:
        pizz(b, 54.75 + bt * .36, m_, .7, .5)
        b.add("brush", I.brush(.35, _r(), dur=.2), 54.75 + bt * .36 + .18, .2)
    roll(b, 57.75, 58.95, .06, .5)
    stab(b, 59.06, [41, 53, 57, 60, 65, 69], .62, .4, 41); b.add("triangle", I.triangle(.5, _r()), 59.06, .3)
    for k, (m_, d) in enumerate([(52, .22), (51, .22), (50, .22), (49, .6)]):
        b.add("tuba", I.brass(F(m_ - 7), d, .55, _r(), "tuba", scoop=-45, fall=60.0 if k == 3 else 0.0), 60.15 + k * .28, -.1)
    cue(54.75, "sly D minor pizzicato + brushes"); cue(59.06, "tiny royal fanfare chord on 'The king'"); cue(60.15, "four-note shrug (tuba)")

    # ==== the raising: slow swell, then the theme comes home
    for t, d, ch in [(61.5, 1.1, (41, 53, 57, 60)), (62.45, 1.1, (46, 53, 58, 62)), (63.35, 1.2, (48, 55, 60, 64))]:
        b.add("pad", I.pad([F(x) for x in ch], d, .55, _r(), att=.35, rel=.4), t)
        for m_ in ch:
            b.add("stab", I.brass(F(m_ + 12), d * .9, .32, _r(), "horn", scoop=-8), t + .05, (m_ - 52) / 20)
    roll(b, 63.5, 64.5, .08, .6, .5, 64.53); b.add("cymbal", I.cymbal(.4, _r()), 64.53)
    cue(61.5, "horns swell F - Bb - C as the hull rises")
    q = .43
    m = tune(64.53, q, (8, 14))
    melody(b, "glock", m, .42, 12, "glock", -.35); melody(b, "vibes", m, .5, 0, "vibes", .2)
    oom(b, 64.53, q, V1CH[8:14], .5, .32)
    mute(b, 67.2, .12)
    for k, m_ in enumerate([72, 76]):
        pizz(b, 67.35 + .22 * k, m_, .6, .4)
    stab(b, 67.95, [41, 53, 57, 60, 65], .62, .25, 41); b.add("glock", I.glock(F(89), .5, _r()), 67.95, -.35)
    cue(64.53, "theme comes home, warm"); cue(67.95, "button after 'It's indoors.'")
    end = np.ones(N)
    a = ns(68.35)
    end[a:] = np.linspace(1, 0, N - a) ** 1.5
    for k in b.tr:
        b.tr[k] *= end[None, :]
    return b


TARGET = {  # relative balance inside the band (LU, measured on each track's own active span)
    "whistle": -2.0, "fife": -2.0, "glock": -6.0, "tuba": -2.5, "pah": -7.5, "snare": -6.5, "cymbal": -11.0,
    "stab": -3.0, "timpani": -6.0, "pad": -4.0, "vibes": -3.0, "musicbox": -1.5, "pluck": -2.5, "brush": -13.0, "triangle": -15.0,
}


def render(b, ref=-20.0):
    hall = make_ir(1.5, 7, pre=0.018, hf=1.4)
    yard = make_ir(0.9, 8, pre=0.008, hf=1.8, early=[(0.11, 0.5, -0.4), (0.19, 0.35, 0.5)])
    dry = np.zeros((2, N))
    wet_hall = np.zeros((2, N))
    wet_yard = np.zeros((2, N))
    levels = {}
    for k, x in b.tr.items():
        if not np.any(x):
            continue
        L = integrated(x)
        g = dbg(ref + TARGET.get(k, -6) - L)
        levels[k] = (round(L, 1), round(ref + TARGET.get(k, -6), 1))
        x = x * g
        b.tr[k] = x
        dry += x
        if k == "whistle":
            wet_yard += 0.16 * x
        else:
            wet_hall += b.send[k] * x
    out = dry + 0.7 * convolve_st(wet_hall.mean(0), hall) + 0.8 * convolve_st(wet_yard.mean(0), yard)
    out = hp(out, 30, 2)
    return out, levels
