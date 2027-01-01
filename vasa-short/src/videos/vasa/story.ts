// Timeline of "The Ship That Failed Its Own Test" (Vasa, Stockholm 1628). Shots are timed to voice/words.json; the ship's
// pose (position, heel, sink) and the sailors' sprints are pure functions of time, shared by world.ts and cast.ts.
export const FPS = 30;
export const TOTAL = 2061;
export const D0 = 3.0; // quay height over the water (m)
export type V3 = [number, number, number];
export const PARK: V3 = [70, D0, -75];
export const CAMP: V3 = [240, D0, -130];
export const COURT: V3 = [300, 300, 0]; // interior sets float high above the town, closed by their own walls
export const HALL: V3 = [0, 300, 0];
export const FAR = 150; // far shore
export const DECK = 5.5; // main deck over the ship's own waterline

export const clamp01 = (x: number) => Math.max(0, Math.min(1, x));
export const smooth = (x: number) => { const u = clamp01(x); return u * u * (3 - 2 * u); };
/** keyframes [t, value] with smooth ease between */
export const keys = (pts: [number, number][], x: number) => {
  if (x <= pts[0][0]) return pts[0][1];
  for (let i = 1; i < pts.length; i++) if (x <= pts[i][0]) {
    const [x0, y0] = pts[i - 1], [x1, y1] = pts[i];
    return y0 + (y1 - y0) * smooth((x - x0) / (x1 - x0));
  }
  return pts[pts.length - 1][1];
};

// ---------------- shots ----------------
export type Light = "day" | "golden";
export type ShotDef = { id: number; a: number; b: number; light: Light };
export const SHOTS: ShotDef[] = [
  { id: 1, a: 0, b: 103, light: "day" },        // hook: thirty men jogging, the ship leaning
  { id: 2, a: 103, b: 161, light: "day" },      // Stockholm, 1628
  { id: 3, a: 161, b: 244, light: "day" },      // the king wants the scariest ship
  { id: 4, a: 244, b: 330, light: "day" },      // sixty-four guns on two decks
  { id: 5, a: 330, b: 381, light: "day" },      // carvings
  { id: 6, a: 381, b: 455, light: "day" },      // magnificent / wobbles
  { id: 7, a: 455, b: 576, light: "day" },      // the test, first sprint
  { id: 8, a: 576, b: 663, light: "day" },      // leans, sprint back, leans more
  { id: 9, a: 663, b: 799, light: "day" },      // third sprint, the admiral shouts stop
  { id: 10, a: 799, b: 858, light: "day" },     // luckily they knew
  { id: 11, a: 858, b: 929, light: "golden" },  // the king abroad
  { id: 12, a: 929, b: 1046, light: "day" },    // she sailed
  { id: 13, a: 1046, b: 1232, light: "day" },   // two breezes
  { id: 14, a: 1232, b: 1300, light: "day" },   // thirteen hundred metres
  { id: 15, a: 1300, b: 1532, light: "golden" }, // kid on the shoulders
  { id: 16, a: 1532, b: 1638, light: "golden" }, // too much up top, too little below
  { id: 17, a: 1638, b: 1845, light: "day" },   // the inquiry
  { id: 18, a: 1845, b: 1935, light: "day" },   // raised
  { id: 19, a: 1935, b: TOTAL, light: "day" },  // the museum
];
export const XFADE: Record<number, number> = { 11: 8, 12: 8, 14: 8, 15: 8, 16: 8, 17: 8, 18: 10, 19: 10 };
export const FLASH_AT = 103;
export const shotAt = (f: number) => SHOTS.find((s) => f >= s.a && f < s.b) ?? SHOTS[SHOTS.length - 1];
export const layersAt = (f: number): { id: number; alpha: number }[] => {
  for (const s of SHOTS) {
    const x = XFADE[s.id];
    if (x && f >= s.a - x / 2 && f < s.a + x / 2) return [{ id: s.id - 1, alpha: 1 }, { id: s.id, alpha: (f - (s.a - x / 2) + 1) / (x + 1) }];
  }
  return [{ id: shotAt(f).id, alpha: 1 }];
};

// ---------------- the sailors' sprints: -1 = quay side, +1 = water side ----------------
export const RUNS: [number, number][] = [[16.9, 1], [20.16, -1], [22.12, 1]];
const HOOK_T = 1.55;
export const runAt = (id: number, t: number): { z: number; dir: number; moving: boolean } => {
  if (id === 1) { // steady back and forth
    const u = ((t + 0.55) / HOOK_T) % 2, k = u < 1 ? u : 2 - u;
    return { z: -1 + 2 * k, dir: u < 1 ? 1 : -1, moving: true };
  }
  let z = -1, dir = 1, moving = false;
  for (const [t0, to] of RUNS) {
    const dur = t0 < 17 ? 1.9 : 1.15;
    if (t < t0) break;
    const u = clamp01((t - t0) / dur);
    z = -to + 2 * to * u; dir = to; moving = u < 1;
  }
  return { z, dir, moving };
};

// ---------------- ship pose ----------------
export type Pose = { x: number; y: number; z: number; heel: number; yaw: number; sails: boolean; ports: number; model: "new" | "old" | "raised" };
export const DOCK_Z = -23.6;
const deg = Math.PI / 180;
/** heel in degrees; + = mastheads toward +z (open water) */
export const heelDeg = (id: number, t: number) => {
  const idle = 0.7 * Math.sin(t * 1.5);
  if (id === 1) return 11 * Math.sin((Math.PI * (t + 0.55 - 0.9)) / HOOK_T);
  if (id === 6) { const k = clamp01((t - 14.15) / 0.25) * (1 - 0.35 * clamp01((t - 14.5) / 0.7)); return idle + 7.5 * k * Math.sin((t - 14.15) * 9.5); }
  if (id >= 7 && id <= 9) return keys([[16.9, 0.5], [18.9, 2], [19.75, 9], [20.5, 7.5], [21.35, -4], [21.95, -13], [22.5, -11], [23.3, 4], [24.7, 15], [25.5, 21], [26.4, 19.5]], t) + 0.25 * idle;
  if (id === 10) return keys([[26.6, 8], [28, 1]], t) + idle;
  if (id === 12) return 1.5 + idle;
  if (id === 13) return keys([[34.95, 1.5], [36.3, 19], [36.45, 19.3], [37.3, 2], [37.6, 1.5], [38.9, 25], [39.3, 28], [41.1, 38]], t) + 0.3 * idle;
  if (id === 14) return 14 + 0.5 * idle;
  if (id === 18) return 0.6 * Math.sin(t * 1.2);
  if (id === 19) return 0;
  return idle;
};
export const shipPose = (id: number, t: number): Pose => {
  const heel = heelDeg(id, t) * deg;
  const base: Pose = { x: 0, y: 0.06 * Math.sin(t * 1.1), z: DOCK_Z, heel, yaw: 0, sails: false, ports: 0, model: "new" };
  if (id === 1 || id === 2) return { ...base, ports: 1 };
  if (id >= 4 && id <= 10) return { ...base, ports: 1 };
  if (id === 12) return { ...base, x: -14 + 2.6 * (t - 31), z: 22, sails: true, ports: 1 };
  if (id === 13) return { ...base, x: 8 + 1.7 * (t - 34.9), y: -1.4 * smooth((t - 39.1) / 2.2), z: 34, sails: true, ports: 1 };
  if (id === 14) return { ...base, x: 6, y: -24.5 - 0.5 * (t - 41), z: 30, sails: true, ports: 1 };
  if (id === 18) return { ...base, x: 0, y: -9.5 + 9.2 * smooth((t - 61.5) / 3.1), z: 8, model: "raised" };
  if (id === 19) return { ...base, x: HALL[0], y: HALL[1] + 4.6, z: HALL[2], model: "old" };
  return base;
};
/** ship-local point -> world (heel about the long axis at the waterline) */
export const onShip = (p: Pose, [x, y, z]: V3): V3 => {
  const c = Math.cos(p.heel), s = Math.sin(p.heel);
  return [p.x + x, p.y + y * c - z * s, p.z + y * s + z * c];
};

// ---------------- camera ----------------
export type Cam = { pos: V3; look: V3; fov: number; roll: number };
type Shot = Partial<Cam> & { pos: V3; look: V3 };
type Key = { f: number; dur?: number; cut?: boolean; s: (f: number) => Shot };
export const glide = (u: number) => { const x = clamp01(u); return x * x * x * (x * (6 * x - 15) + 10); };
const mix = (a: Cam, b: Cam, k: number): Cam => ({
  pos: a.pos.map((v, i) => v + (b.pos[i] - v) * k) as V3, look: a.look.map((v, i) => v + (b.look[i] - v) * k) as V3,
  fov: a.fov + (b.fov - a.fov) * k, roll: a.roll + (b.roll - a.roll) * k,
});
const full = (c: Shot): Cam => ({ fov: 40, roll: 0, ...c });
const run = (ks: Key[], f: number) => {
  let cur = full(ks[0].s(f));
  for (let i = 1; i < ks.length; i++) {
    const k = ks[i];
    if (f < k.f) break;
    cur = k.cut ? full(k.s(f)) : mix(cur, full(k.s(f)), glide((f - k.f) / (k.dur ?? 24)));
  }
  return cur;
};
/** creeping push-in: the subject grows by `rate` per frame since f0 */
const push = (f0: number, rate: number, pos: V3, look: V3, fov = 40, roll = 0) => (f: number): Shot => {
  const k = Math.exp(-rate * Math.max(0, f - f0));
  return { pos: [0, 1, 2].map((i) => look[i] + (pos[i] - look[i]) * k) as V3, look, fov, roll };
};
/** same, riding along with the ship's position (not its heel) */
const ride = (id: number, f0: number, rate: number, pos: V3, look: V3, fov = 40, roll = 0) => (f: number): Shot => {
  const p = shipPose(id, f / FPS), s = push(f0, rate, pos, look, fov, roll)(f);
  return { ...s, pos: [s.pos[0] + p.x, s.pos[1], s.pos[2] + p.z], look: [s.look[0] + p.x, s.look[1], s.look[2] + p.z] };
};
const at = (o: V3, p: V3): V3 => [o[0] + p[0], o[1] + p[1], o[2] + p[2]];

const Z = DOCK_Z;
// looking aft along the deck from the foot of the forecastle; the heel shows as a tilt of the whole deck
const deckCam = (f0: number, x = 13.6, y = 2.6, fov = 58, roll = 0) => push(f0, 0.0018, [x, DECK + y, Z + 0.3], [0, DECK + 1.5, Z], fov, roll);
// bow-on from the water: the heel reads at once, town on the right
const bowCam = (f0: number, d = 46, fov = 42) => push(f0, 0.0025, [22 + d, 6, Z + 9], [0, 14, Z + 1.5], fov);

const CAMS: Record<number, Key[]> = {
  1: [
    { f: 0, s: deckCam(0, 13.4, 1.9, 54) },
    { f: 47, cut: true, s: bowCam(47, 42, 44) },       // "sink"
    { f: 76, cut: true, s: push(76, 0.004, [12.9, DECK + 1.5, Z + 0.3], [6, DECK + 1.3, Z], 44, 0.04) }, // "by jogging"
  ],
  2: [{ f: 103, s: push(103, 0.003, [62, 24, 46], [6, 10, -34], 42) }],
  3: [
    { f: 161, s: push(161, 0.0025, [-12.6, D0 + 1.7, -37.6], [-10.9, D0 + 1.75, -31], 42) },
    { f: 205, dur: 30, s: push(205, 0.002, [-12.6, D0 + 1.1, -39.0], [-9.6, D0 + 6.6, -24], 58, 0.05) }, // tilt up the hull on "scariest ship"
  ],
  4: [
    { f: 244, s: push(244, 0.002, [18, 4.2, Z + 17], [3, 3.3, Z + 4], 42, -0.03) },
    { f: 284, dur: 46, s: push(284, 0.002, [-7, 3.6, Z + 13.5], [-15, 3.6, Z + 3], 44, 0.03) }, // glide along both rows
  ],
  5: [
    { f: 330, s: push(330, 0.004, [-36, 10.5, Z + 9], [-22, 9, Z + 0.3], 40) },
    { f: 358, cut: true, s: push(358, 0.004, [33, 6.6, Z + 8.5], [26.2, 6.8, Z], 36, -0.04) },
  ],
  6: [{ f: 381, s: push(381, 0.0016, [50, 5.5, Z + 36], [1, 14.5, Z], 46) }, { f: 421, dur: 20, s: push(421, 0.0025, [45, 5, Z + 30], [1, 13.5, Z], 44, 0.05) }],
  7: [
    { f: 455, s: push(455, 0.0025, [9.4, DECK + 1.9, Z + 1.0], [5, DECK + 1.72, Z - 0.3], 42) },
    { f: 503, cut: true, s: deckCam(503) },
  ],
  8: [
    { f: 576, s: bowCam(576) },
    { f: 604, cut: true, s: deckCam(604, 12.6, 1.7, 56) },
    { f: 639, cut: true, s: bowCam(639, 46, 46) },
  ],
  9: [
    { f: 663, s: deckCam(663, 13.6, 3.2, 58) },
    { f: 695, cut: true, s: push(695, 0.0025, [2.4, D0 + 1.75, -37.4], [1.1, D0 + 1.75, -32], 42) },
    { f: 722, dur: 10, s: push(722, 0.003, [1.9, D0 + 1.7, -35.4], [1.1, D0 + 1.7, -32], 40, -0.06) }, // "stop"
    { f: 744, cut: true, s: bowCam(744, 46, 46) },
  ],
  10: [
    { f: 799, s: push(799, 0.0025, [1.0, D0 + 1.75, -38.0], [0.3, D0 + 1.65, -32], 42) },
    { f: 838, dur: 18, s: push(838, 0.003, [0.6, D0 + 1.7, -37.0], [0.3, D0 + 1.65, -32], 41, 0.05) },
  ],
  11: [
    { f: 854, s: push(854, 0.0025, at(CAMP, [1.0, 1.9, 7.2]), at(CAMP, [0, 1.95, 0]), 42) },
    { f: 893, dur: 18, s: push(893, 0.003, at(CAMP, [0.3, 1.75, 4.6]), at(CAMP, [0.15, 1.65, 0]), 38, 0.05) },
  ],
  12: [
    { f: 925, s: ride(12, 925, 0.0025, [46, 5, 48], [3, 15.5, 0], 50) },
    { f: 963, cut: true, s: ride(12, 963, 0.003, [13, 28, 16], [0.5, 33, 0], 46, -0.04) },     // flags
    { f: 981, cut: true, s: ride(12, 981, 0.003, [16, 3.4, 15], [3, 3.2, 4], 42, 0.03) },       // gun ports
    { f: 1004, cut: true, s: push(1004, 0.0025, [0.6, D0 + 3.2, -20.5], [0, D0 + 2.7, -33], 46) }, // the crowd on the quay
  ],
  13: [
    { f: 1046, s: ride(13, 1046, 0.0016, [74, 5.5, 15], [0, 14.5, 2], 44) },
    { f: 1170, cut: true, s: ride(13, 1170, 0.004, [15, 3.6, 18.5], [3, 1.2, 6], 44, -0.05) },   // the sea comes in
    { f: 1204, cut: true, s: ride(13, 1204, 0.002, [48, 9, 40], [0, 9, 2], 46) },
  ],
  14: [{ f: 1228, s: push(1228, 0.002, [16, 8.5, 76], [9, 8, 20], 44) }],
  15: [
    { f: 1296, s: push(1296, 0.0012, at(PARK, [0.4, 1.7, -7.0]), at(PARK, [0, 1.65, 0]), 42) },
    { f: 1398, dur: 24, s: push(1398, 0.0015, at(PARK, [0.6, 1.6, -6.2]), at(PARK, [0.3, 1.6, 0]), 42, 0.03) },
    { f: 1478, dur: 24, s: push(1478, 0.001, at(PARK, [-0.2, 1.6, -7.6]), at(PARK, [1.0, 1.35, 0]), 44, -0.03) },
  ],
  16: [
    { f: 1528, s: push(1528, 0.002, at(PARK, [0.3, 1.9, -7.6]), at(PARK, [0, 1.95, 0]), 42) },
    { f: 1556, dur: 22, s: push(1556, 0.003, at(PARK, [0.5, 2.5, -4.6]), at(PARK, [0.5, 2.55, 0]), 40, 0.03) },   // "up top"
    { f: 1590, dur: 24, s: push(1590, 0.003, at(PARK, [0.5, 1.4, -3.6]), at(PARK, [0.5, 1.28, 0]), 38, -0.03) },   // "down below"
  ],
  17: [
    { f: 1633, s: push(1633, 0.002, at(COURT, [0.5, 2.3, 10.2]), at(COURT, [0, 2.3, -1]), 46) },
    { f: 1675, dur: 22, s: push(1675, 0.002, at(COURT, [-1.0, 1.9, 6.4]), at(COURT, [-1.1, 1.7, 0]), 44, 0.03) },  // the builders
    { f: 1724, dur: 30, s: push(1724, 0.002, at(COURT, [0, 2.2, 5.4]), at(COURT, [0, 2.9, -3]), 44) },            // "who approved"
    { f: 1763, dur: 22, s: push(1763, 0.003, at(COURT, [0, 3.9, 1.6]), at(COURT, [0, 4.35, -3.9]), 38) },          // the portrait
    { f: 1800, cut: true, s: push(1800, 0.002, at(COURT, [0.5, 2.1, 9.8]), at(COURT, [0, 2.1, 0]), 46, -0.03) },
  ],
  18: [{ f: 1840, s: push(1840, 0.0022, [36, 7, 42], [3, 5.2, 8], 46) }],
  19: [
    { f: 1930, s: push(1930, 0.0025, at(HALL, [20, 2.6, 26]), at(HALL, [5, 7.0, 3]), 52) },
    { f: 2014, dur: 36, s: push(2014, 0.001, at(HALL, [37, 11.5, 31]), at(HALL, [-3, 12.5, 0]), 62) },             // "It's indoors."
  ],
};
const SHOUT = 24.2, DUNK = 39.3, TOPPLE = 50.35;
const KICKS: [number, number][] = [[SHOUT, 1.1], [DUNK, 1.0], [TOPPLE, 0.9]];
export const EV = { SHOUT, DUNK, TOPPLE };
export const kickAt = (t: number) => {
  let a = 0;
  for (const [t0, g] of KICKS) { const n = Math.floor((t - t0) * FPS + 1e-6); if (n >= 0 && n < 7) a += g * (n % 2 ? -1 : 1) * (1 - n / 7) ** 1.5; }
  return a;
};
export const camAt = (id: number, f: number): Cam => {
  const c = run(CAMS[id], f), a = kickAt(f / FPS);
  if (!a) return c;
  const d: V3 = [c.look[0] - c.pos[0], c.look[1] - c.pos[1], c.look[2] - c.pos[2]];
  const L = Math.hypot(...d), h = Math.hypot(d[0], d[2]) || 1, m = (3 / 640) * Math.tan((c.fov * Math.PI) / 360) * L * a;
  return { ...c, look: [c.look[0] - (d[2] / h) * m, c.look[1] + 0.6 * m, c.look[2] + (d[0] / h) * m], roll: c.roll + a * 0.004 };
};

// ---------------- lens ----------------
export type Dof = { f: number; dur?: number; cInf: number };
/** blur radius (px at 1080 wide) at infinity; focus = the camera's look point */
export const DOF: Dof[] = [
  { f: 0, cInf: 7 }, { f: 47, cInf: 0 }, { f: 76, cInf: 9 }, { f: 103, cInf: 0 }, { f: 161, cInf: 12 }, { f: 205, dur: 30, cInf: 0 },
  { f: 330, cInf: 9 }, { f: 381, cInf: 0 }, { f: 455, cInf: 13 }, { f: 503, cInf: 6 }, { f: 576, cInf: 0 }, { f: 604, cInf: 7 }, { f: 639, cInf: 0 },
  { f: 663, cInf: 6 }, { f: 695, cInf: 12 }, { f: 744, cInf: 0 }, { f: 799, cInf: 13 }, { f: 858, cInf: 8 }, { f: 893, dur: 18, cInf: 13 },
  { f: 929, cInf: 0 }, { f: 963, cInf: 7 }, { f: 981, cInf: 0 }, { f: 1170, cInf: 7 }, { f: 1204, cInf: 0 }, { f: 1300, cInf: 8 },
  { f: 1638, cInf: 0 }, { f: 1675, dur: 22, cInf: 7 }, { f: 1800, cInf: 0 },
];
export const dofAt = (f: number) => {
  let i = 0; while (i + 1 < DOF.length && f >= DOF[i + 1].f) i++;
  const d = DOF[i], p = DOF[Math.max(0, i - 1)], k = d.dur ? Math.min(1, (f - d.f) / d.dur) : 1;
  return { cInf: p.cInf + (d.cInf - p.cInf) * k, focus: undefined as undefined | ((f: number) => V3) };
};
