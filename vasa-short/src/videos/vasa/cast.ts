// The 1628 cast as lit flat sprites in the 3D world. Each frame every character asks for a drawing (a key + a draw call);
// the pool keeps one canvas per distinct drawing, so soldiers marching in step share canvases (7 head shapes x 4
// outfits). Characters are yaw-only billboards shaded by cardShade() (scene tint, bright floor, side gradient toward
// the sun, painted crescent in the drawing); standing ones get a soft multiply contact blob. Effects are unlit cards.
// Cards, effects and blobs live on the NOINK layer so the world ink pass never outlines their quads.
import * as THREE from "three";
import {
  Pen, bodyFront, bodySide, sailor, townsfolk, visitor, CAPTAIN, ADMIRAL, KING, JUDGE, BUILDER, DIVER, KID, PARENT, INK, mul,
  fxBurst, fxSplash, fxStars, fxRing, fxPuff, fxShadow, fxContact, Outfit, Expr, FrontOpts, SideOpts, Prop,
} from "./toon";
import { FPS, D0, DECK, PARK, CAMP, COURT, HALL, SHOTS, V3, EV, smooth, clamp01, keys, runAt, shipPose, onShip, Pose } from "./story";
import { halfAt } from "./ship";
import { LIGHTS } from "./lights";
import { NOINK } from "./ink";
import { cardShade, blobMaterial, CARD_K } from "./cardshade";

// ---------------- canvas pool ----------------
type Entry = { cv: HTMLCanvasElement; tex: THREE.CanvasTexture; w: number; h: number };
export type Req = { key: string; w: number; h: number; k: number; draw: (p: Pen) => void; tex?: THREE.CanvasTexture };
const makeEntry = (w: number, h: number): Entry => {
  const cv = document.createElement("canvas");
  cv.width = w; cv.height = h;
  const tex = new THREE.CanvasTexture(cv);
  tex.colorSpace = THREE.SRGBColorSpace; tex.anisotropy = 8;
  return { cv, tex, w, h };
};
export class Pool {
  private live = new Map<string, Entry>();
  private free: Entry[] = [];
  private reqs: Req[] = [];
  req(key: string, w: number, h: number, k: number, draw: (p: Pen) => void) {
    const r: Req = { key: `${w}x${h}|${key}`, w, h, k, draw };
    this.reqs.push(r);
    return r;
  }
  flush() {
    const want = new Map<string, Req[]>();
    for (const r of this.reqs) { const l = want.get(r.key); if (l) l.push(r); else want.set(r.key, [r]); }
    for (const [key, e] of this.live) if (!want.has(key)) { this.live.delete(key); this.free.push(e); }
    for (const [key, rs] of want) {
      let e = this.live.get(key);
      if (!e) {
        const r = rs[0], i = this.free.findIndex((x) => x.w === r.w && x.h === r.h);
        e = i >= 0 ? this.free.splice(i, 1)[0] : makeEntry(r.w, r.h);
        const g = e.cv.getContext("2d")!;
        g.setTransform(1, 0, 0, 1, 0, 0); g.clearRect(0, 0, e.w, e.h); g.setTransform(r.k, 0, 0, r.k, 0, 0);
        r.draw(new Pen(g));
        e.tex.needsUpdate = true;
        this.live.set(key, e);
      }
      for (const r of rs) r.tex = e.tex;
    }
    this.reqs = [];
  }
}

// ---------------- sprite meshes ----------------
const blank = (() => { const c = document.createElement("canvas"); c.width = c.height = 2; return new THREE.CanvasTexture(c); })();
export const SU = 0.00216; // metres per design unit: 1000 units = 2.16 m
export const SU_SWING = 2.3 / 1830; // swing canvas: rope of 1830 units = 2.3 m
const BODY = (() => { const g = new THREE.PlaneGeometry(600 * SU, 1000 * SU); g.translate(0, (975 - 500) * SU, 0); return g; })();
const CARD = new THREE.PlaneGeometry(1, 1);
/** world roots that hold actors (to find the scene's sun when world.ts does not pass it) */
const ROOTS = new Set<THREE.Object3D>();

/** lit flat character: cardShade() material, receives shadows (dims to the bright floor only), casts its silhouette
 *  when world.ts says so (golden). Drawn after the contact blobs (renderOrder 1). */
export class Actor {
  mesh: THREE.Mesh; mat: THREE.MeshLambertMaterial; dmat: THREE.MeshDepthMaterial; r: Req | null = null;
  constructor(parent: THREE.Object3D, geo: THREE.BufferGeometry = BODY) {
    this.mat = cardShade(new THREE.MeshLambertMaterial({ map: blank, alphaTest: 0.5, side: THREE.DoubleSide }));
    this.mat.alphaToCoverage = false; // A2C + MSAA left 1 px sky-depth seams on blurred far cards (POST)
    this.dmat = new THREE.MeshDepthMaterial({ depthPacking: THREE.RGBADepthPacking, map: blank, alphaTest: 0.5, side: THREE.DoubleSide });
    this.mesh = new THREE.Mesh(geo, this.mat);
    this.mesh.customDepthMaterial = this.dmat;
    // rim width is in output pixels: tell the card shader the render height (1920 = 1080 x 1920 frame)
    this.mesh.onBeforeRender = (r) => { const rt = r.getRenderTarget(); CARD_K.uPx.value = (rt ? rt.height : r.domElement.height) / 1920; };
    this.mesh.castShadow = false; this.mesh.receiveShadow = true; this.mesh.visible = false;
    this.mesh.rotation.order = "YXZ"; this.mesh.renderOrder = 1; this.mesh.layers.set(NOINK);
    parent.add(this.mesh);
    ROOTS.add(parent);
  }
  bind() { const t = this.r?.tex; if (t) { this.mat.map = t; this.dmat.map = t; } }
}
/** unlit effect card: hard cut-out (ink drawings), soft see-through (dust, mist) or a multiply ground blob */
export class Fx {
  mesh: THREE.Mesh; mat: THREE.MeshBasicMaterial; soft: THREE.MeshBasicMaterial; blob: THREE.MeshBasicMaterial; r: Req | null = null;
  constructor(parent: THREE.Object3D) {
    this.mat = new THREE.MeshBasicMaterial({ map: blank, alphaTest: 0.5, side: THREE.DoubleSide });
    this.mat.alphaToCoverage = false; // A2C + MSAA left 1 px sky-depth seams on blurred far cards (POST)
    this.soft = new THREE.MeshBasicMaterial({ map: blank, transparent: true, depthWrite: false, side: THREE.DoubleSide });
    this.blob = blobMaterial(blank);
    this.mesh = new THREE.Mesh(CARD, this.mat);
    this.mesh.visible = false; this.mesh.layers.set(NOINK);
    parent.add(this.mesh);
  }
  use(soft: boolean) { this.mesh.material = soft ? this.soft : this.mat; }
  bind() {
    const t = this.r?.tex;
    if (!t) return;
    if (this.r!.key.includes("|blob|")) {
      // no mipmaps: at grazing views the mip chain averages the blob with its white surround and it fades out
      if (t.generateMipmaps) { t.generateMipmaps = false; t.minFilter = THREE.LinearFilter; t.needsUpdate = true; }
      this.blob.map = t; this.mesh.material = this.blob; this.mesh.renderOrder = 0.5;
    }
    else { this.mat.map = t; this.soft.map = t; this.mesh.renderOrder = 0; }
  }
}

// ---------------- placements ----------------
export type Place = {
  key: string; draw: (p: Pen) => void; x: number; y: number; z: number;
  scale?: number; mirror?: boolean; yaw?: number; roll?: number; size?: [number, number, number];
};
export type FxPlace = { key: string; cw: number; ch: number; draw: (p: Pen) => void; x: number; y: number; z: number; w: number; h: number; flat?: boolean; rot?: number; soft?: boolean; yaw?: number };
/** sun = world direction TOWARD the sun (optional: when absent the scene's shadow-casting light is used) */
export type CamInfo = { pos: THREE.Vector3; right: THREE.Vector3; sun?: THREE.Vector3 };

const hh = (i: number, s = 0) => { const v = Math.sin(i * 127.1 + s * 311.7) * 43758.5453; return v - Math.floor(v); };
const q = (v: number, n = 120) => Math.round(v * n) / n;
const CREW = Array.from({ length: 30 }, (_, v) => sailor(v));
const FOLK = Array.from({ length: 12 }, (_, v) => townsfolk(v));
const VISIT = Array.from({ length: 15 }, (_, v) => visitor(v));
/** head-shape seed: 7 shapes, so marching soldiers in step still share canvases */
const seedOf = (i: number) => ((i * 5 + 3) % 7) + 1;
/** drawing resolution by distance: [canvas w, h, scale from the 600 x 1000 design]; sized for the 1440 x 2560 final */
const tier = (d: number): [number, number, number] =>
  d < 3.2 ? [1800, 3000, 3.0] : d < 6.5 ? [1080, 1800, 1.8] : d < 16 ? [480, 800, 0.8] : [240, 400, 0.4];

// ---------------- light ----------------
const SUN = new THREE.Vector3(0.5, 0.75, -0.4).normalize();
const tmp = new THREE.Vector3();
let LNAME: "day" | "golden" = "day";
const sunOf = (root: THREE.Object3D) => {
  let s: THREE.DirectionalLight | null = null;
  root.traverse((o) => { if (!s && o instanceof THREE.DirectionalLight && o.castShadow) s = o; });
  return s as THREE.DirectionalLight | null;
};
/** the sun of the world that is calling: the attached root whose sun target sits on this camera's view axis */
const findSun = (cam: CamInfo, out: THREE.Vector3) => {
  if (cam.sun) return out.copy(cam.sun).normalize();
  let best: THREE.DirectionalLight | null = null, err = Infinity;
  for (const r of ROOTS) {
    if (!r.parent) continue;
    const s = sunOf(r);
    if (!s) continue;
    const d = tmp.copy(s.target.position).sub(cam.pos), e = Math.abs(d.dot(cam.right)) / (d.length() || 1);
    if (e < err) { err = e; best = s; }
  }
  return best ? out.copy(best.position).sub(best.target.position).normalize() : out;
};
/** canvas angle the sun comes FROM on an upright card facing the camera, in 45-degree steps (small texture cache) */
const light2D = (cam: CamInfo, mirror: boolean) => {
  const sx = SUN.dot(cam.right) * (mirror ? -1 : 1), sy = -SUN.y;
  return Math.round(Math.atan2(sy, sx) / (Math.PI / 4)) * (Math.PI / 4);
};

/** front / side view and mirroring for someone at (x, z) walking along (dx, dz); fs = foreshortening of the walk */
const viewOf = (cam: CamInfo, x: number, z: number, dx: number, dz: number) => {
  const tx = cam.pos.x - x, tz = cam.pos.z - z, tl = Math.hypot(tx, tz) || 1;
  const c = (tx * dx + tz * dz) / tl;
  return { side: c < 0.57, mirror: dx * cam.right.x + dz * cam.right.z < 0, fs: Math.round(Math.sqrt(Math.max(0, 1 - c * c)) * 20) / 20 };
};

// ---------------- life: blinks and reaction timing ----------------
/** reference expression and action changes land 0-3 f before the word onset */
const LEAD = 2 / FPS;
/** eyelid 0 open .. 1 shut. Reference: gaps 0.5-2.3 s, 4-frame blink half / shut / shut / half, plus a blink across
 *  every expression swap (the shut frames hide the swap) */
const LID = [0.5, 1, 1, 0.5];
const lidAt = (t: number, i: number, swaps: number[] = []) => {
  const f = Math.round(t * FPS);
  for (const ts of swaps) { const k = f - Math.round((ts - LEAD) * FPS) + 1; if (k >= 0 && k < 4) return LID[k]; }
  let s = Math.round(-60 * hh(i, 9));
  for (let n = 0; s <= f && n < 400; n++) {
    const k = f - s;
    if (k >= 0 && k < 4) return LID[k];
    s += Math.round(15 + 54 * hh(i * 31 + n, 13)); // next blink 0.5-2.3 s later
  }
  return 0;
};
const fkey = (o: object) => JSON.stringify(o, (_k, v) => (typeof v === "number" ? q(v) : v));

type Who = { i: number; o: Outfit; okey: string };
/** one character drawing in the 600 x 1000 design space, sized by distance, lit from the scene's sun */
const person = (cam: CamInfo, who: Who, x: number, y: number, z: number, view: { side: boolean; mirror: boolean }, fo: FrontOpts, so: SideOpts, scale = 1, flip = false): Place & { tierKey: string } => {
  const d = cam.pos.distanceTo(tmp.set(x, y + 1.2, z)) / scale;
  const [w, h, k] = tier(d);
  const mirror = view.side ? view.mirror : flip, light = light2D(cam, mirror), seed = seedOf(who.i);
  const f2: FrontOpts = { ...fo, light, seed }, s2: SideOpts = { ...so, light, seed };
  const key = view.side ? `S|${who.okey}|${fkey(s2)}` : `F|${who.okey}|${fkey(f2)}`;
  return {
    key, x, y, z, scale, mirror, tierKey: `${w}`,
    draw: (p) => (view.side ? bodySide(p, who.o, s2) : bodyFront(p, who.o, f2)),
    size: [w, h, k],
  };
};

/** ground shadow under a standing / sitting card (review rounds 2-4), multiply, blue-violet: a TIGHT contact pool right under
 *  the feet (~.5 on screen at the core) so nobody floats, plus by day (cards cast no real shadow) a lighter soft tail
 *  stretched AWAY from the sun, length ~1.6 m / tan(sun elevation), capped. Golden: world.ts casts real card shadows. */
const CONTACT: Record<"day" | "golden", [number, number, number]> = { day: [0.2, 0.21, 0.33], golden: [0.24, 0.2, 0.33] };
const TAIL: [number, number, number] = [0.42, 0.44, 0.62];
const toSrgb = (v: number) => { const c = clamp01(v); return c <= 0.0031308 ? 12.92 * c : 1.055 * c ** (1 / 2.4) - 0.055; };
const hexOf = (c: [number, number, number], k: number) => "#" + c.map((v) => Math.round(255 * toSrgb(1 - (1 - v) * k)).toString(16).padStart(2, "0")).join("");
const blob = (out: Stage, x: number, y: number, z: number, sc = 1, k = 1) => {
  const hl = Math.hypot(SUN.x, SUN.z) || 1, ox = -SUN.x / hl, oz = -SUN.z / hl, rot = Math.atan2(-ox, -oz);
  if (LNAME === "day") {
    const el = Math.asin(Math.min(0.99, Math.max(0.1, SUN.y)));
    const len = Math.min(2.4, Math.max(0.5, 1.6 / Math.tan(el))) * sc, h = len + 0.55 * sc, c = 0.3 * h; // feet at v = .2 of the card
    const tc = hexOf(TAIL, k);
    out.fx.push({ key: `blob|shadow|${tc}`, cw: 128, ch: 256, draw: (p) => fxShadow(p, tc), x: x + ox * c, y: y + 0.018, z: z + oz * c,
      w: 0.72 * sc, h, flat: true, rot });
  }
  const cc = hexOf(CONTACT[LNAME], k);
  out.fx.push({ key: `blob|contact|${cc}`, cw: 128, ch: 128, draw: (p) => fxContact(p, cc), x: x + ox * 0.03 * sc, y: y + 0.022, z: z + oz * 0.03 * sc,
    w: 0.52 * sc, h: 0.4 * sc, flat: true, rot });
};

// ---------------- who stands where ----------------
export type Stage = { places: Place[]; fx: FxPlace[] };
type Extra = { scale?: number; flip?: boolean; roll?: number; shadow?: boolean; swaps?: number[] };
const FRONT = { side: false, mirror: false };
/** one person facing the lens */
const stand = (out: Stage, cam: CamInfo, t: number, i: number, o: Outfit, okey: string, [x, y, z]: V3, expr: Expr, fo: FrontOpts = {}, e: Extra = {}) => {
  const blink = expr === "shout" || expr === "whistle" ? 0 : lidAt(t, i, e.swaps);
  const f: FrontOpts = { mode: "stand", expr, blink, ...fo };
  if (f.wave !== undefined) f.wave = q(f.wave, 30);
  out.places.push({ ...person(cam, { i, o, okey }, x, y, z, FRONT, f, {}, e.scale ?? 1, e.flip), roll: e.roll });
  if (e.shadow !== false) blob(out, x, y, z, e.scale ?? 1);
};
const card = (out: Stage, key: string, cw: number, ch: number, draw: (p: Pen) => void, x: number, y: number, z: number, w: number, h: number, more: Partial<FxPlace> = {}) =>
  out.fx.push({ key, cw, ch, draw, x, y, z, w, h, ...more });
/** roll of a card so it leans with the deck (heel about +x), seen from the lens */
const deckRoll = (cam: CamInfo, x: number, z: number, heel: number) => { const tx = cam.pos.x - x, tz = cam.pos.z - z; return (heel * tx) / (Math.hypot(tx, tz) || 1); };

/** the thirty sailors: five ranks of six, sprinting from rail to rail in a loose bunch */
const crew = (id: number, t: number, pose: Pose, cam: CamInfo, out: Stage) => {
  for (let i = 0; i < 30; i++) {
    const lane = i % 6, rank = (i / 6) | 0, lag = rank * 0.07 + 0.09 * hh(i, 4);
    const r = runAt(id, t - lag), x = 0.9 + lane * 1.35 + (hh(i, 2) - 0.5) * 0.5 + (rank % 2) * 0.5;
    const end = (s: number) => s * (3.55 - 0.72 * (s === r.dir ? rank : 4 - rank)), u = (r.z * r.dir + 1) / 2;
    const lz = end(-r.dir) + (end(r.dir) - end(-r.dir)) * u, [wx, wy, wz] = onShip(pose, [x, DECK, lz]);
    const hot = id === 9 || (id === 8 && t > 21), who: Who = { i, o: CREW[i], okey: `c${i}` };
    const roll = 0.75 * deckRoll(cam, wx, wz, pose.heel);
    if (r.moving) {
      const view = viewOf(cam, wx, wz, 0, r.dir), ph = q((t * 2.9 + hh(i, 5)) % 1, 60);
      const expr: Expr = hot ? (["nervous", "shock", "shout", "nervous"] as Expr[])[i % 4] : (["grin", "laugh", "smile", "grin"] as Expr[])[(i + lane) % 4];
      const so: SideOpts = { mode: "march", phase: ph, expr, stomp: 1.5, stride: 1.25 * Math.max(0.5, view.fs), run: true, blink: lidAt(t, i) };
      const fo: FrontOpts = { mode: "march", phase: ph, expr, lift: 95, blink: lidAt(t, i) };
      out.places.push({ ...person(cam, who, wx, wy, wz, view, fo, so), roll });
    } else {
      const expr: Expr = id === 7 && t < 17 ? (["smile", "neutral", "grin", "smile_closed"] as Expr[])[i % 4] : hot || Math.abs(pose.heel) > 0.1 ? (["nervous", "shock", "nervous", "pained"] as Expr[])[i % 4] : "relief_open";
      out.places.push({ ...person(cam, who, wx, wy, wz, FRONT, { mode: "stand", expr, blink: lidAt(t, i) }, {}), roll });
    }
    if (cam.pos.distanceTo(tmp.set(wx, wy, wz)) < 18) blob(out, wx, wy + 0.01, wz, 0.9, 0.8);
  }
};
/** hands along the water-side rail, heads over the bulwark */
const railHands = (t: number, pose: Pose, cam: CamInfo, out: Stage, expr: (i: number) => Expr, wave: boolean, n = 13) => {
  for (let i = 0; i < n; i++) {
    const x = -7 + i * (21 / n) + hh(i) * 0.6, [wx, wy, wz] = onShip(pose, [x, DECK, 3.35]);
    stand(out, cam, t, i, CREW[i], `c${i}`, [wx, wy, wz], expr(i), { wave: wave && i % 3 ? Math.sin(t * 9 + i * 1.3) : undefined }, { roll: deckRoll(cam, wx, wz, pose.heel), shadow: false });
  }
};
/** the town on the quay */
const crowd = (t: number, cam: CamInfo, out: Stage, n: number, x0: number, x1: number, rows: number, expr: (i: number) => Expr, wave: boolean) => {
  for (let i = 0; i < n; i++) {
    const row = i % rows, x = x0 + ((x1 - x0) * (i + 0.5 * (row % 2))) / n + (hh(i) - 0.5) * 0.5, z = -31.9 - row * 1.15 - hh(i, 2) * 0.35, kid = i % 7 === 3;
    const hop = kid && wave ? Math.max(0, Math.sin(t * 7 + i)) * 0.18 : 0;
    stand(out, cam, t, i + 200, kid ? { ...KID, hat: "knit", cap: "#e2453c" } : FOLK[i % 12], kid ? "kid" : `f${i % 12}`, [x, D0 + hop + (row ? 0 : 0), z], expr(i), { wave: wave && i % 3 ? Math.sin(t * 9 + i * 1.3) : undefined }, { scale: kid ? 0.74 : 1 });
  }
};

// ---------------- painted cards ----------------
const fxWind = (p: Pen, u: number) => {
  const g = p.g; g.globalAlpha = Math.sin(Math.PI * clamp01(u)) * 0.95;
  for (let k = 0; k < 5; k++) {
    const y = 90 + k * 95, x0 = 590 - 220 * u + 40 * Math.sin(k * 2.1), pts: [number, number][] = [];
    for (let i = 0; i <= 20; i++) { const a = i / 20; pts.push([x0 - 300 * a, y + 16 * Math.sin(a * 6 + k + u * 4)]); }
    if (k % 2 === 0) { const [cx, cy] = pts[20]; for (let i = 1; i < 12; i++) { const a = Math.PI / 2 + i * 0.42, r = 34 - 2 * i; pts.push([cx + r * Math.cos(a), cy - 34 + r * Math.sin(a)]); } }
    p.stroke(pts, 13, "#ffffff");
  }
  g.globalAlpha = 1;
};
/** the builder's drawing: the hull cut in two. Big guns and castles on top, a small heap of stones at the bottom */
const drawing = (p: Pen, roll: number, hot: number) => {
  const g = p.g;
  p.poly([[6, 6], [894, 6], [894, 1224], [6, 1224]], "#f3e6c6", 12);
  g.save(); g.beginPath(); g.rect(14, 14, 872, 1196); g.clip();
  g.fillStyle = "#9cc8dc"; g.fillRect(0, 800, 900, 420); p.stroke([[0, 800], [900, 800]], 9, "#3a7fa6");
  p.rot = [roll, 450, 830];
  const hull: [number, number][] = [[250, 300], [215, 640], [190, 800], [225, 980], [330, 1090], [450, 1130], [570, 1090], [675, 980], [710, 800], [685, 640], [650, 300]];
  p.stroke([[450, 300], [450, 60]], 30); p.stroke([[450, 300], [450, 60]], 16, "#c08a55");
  p.poly([[230, 92], [670, 92], [640, 240], [260, 240]], "#f4ead0", 8);
  p.poly(hull, "#d99a62", 20); p.poly(hull.map(([x, y]) => [450 + (x - 450) * 0.86, 720 + (y - 720) * 0.93] as [number, number]), "#f0cf9a", 8);
  for (const y of [420, 560, 705, 860]) { p.stroke([[262, y], [638, y]], 17); p.stroke([[262, y], [638, y]], 7, "#a8642f"); }
  for (const y of [560, 705]) for (const s of [-1, 1]) { // two heavy rows of guns
    const x = 450 + s * 150, k = 1 + 0.07 * hot;
    p.poly([[x - s * 60 * k, y - 74 * k], [x + s * 125 * k, y - 62 * k], [x + s * 125 * k, y - 28 * k], [x - s * 60 * k, y - 18 * k]], "#b98a3e", 9);
    p.ell(x - s * 62 * k, y - 46 * k, 15, 15, "#b98a3e", 8); p.ell(x - s * 24, y - 15, 17, 17, "#7a5136", 8); p.ell(x + s * 34, y - 15, 17, 17, "#7a5136", 8);
  }
  for (const s of [-1, 1]) { p.ell(450 + s * 90, 375, 40, 42, "#e3b04a", 8); p.ell(450 + s * 90, 375, 24, 24, "#f0c766", 5); }
  for (const [x, y, r] of [[405, 1068, 27], [450, 1078, 29], [496, 1066, 26], [428, 1032, 23], [474, 1034, 24]]) p.ell(x, y, r, r * 0.8, "#98a0a6", 8); // the ballast
  p.rot = null; g.restore();
  p.poly([[6, 6], [894, 6], [894, 1224], [6, 1224]], null, 14);
};
const portrait = (p: Pen, lid: number, expr: Expr) => {
  const g = p.g;
  p.poly([[0, 0], [880, 0], [880, 1120], [0, 1120]], "#c9922f", 16);
  p.poly([[60, 60], [820, 60], [820, 1060], [60, 1060]], "#6a3038", 14);
  for (const [x, y] of [[32, 32], [848, 32], [32, 1088], [848, 1088]]) p.ell(x, y, 30, 30, "#f0c766", 8);
  g.save(); g.beginPath(); g.rect(68, 68, 744, 984); g.clip();
  const gr = g.createRadialGradient(440, 480, 60, 440, 520, 620); gr.addColorStop(0, "#a85a50"); gr.addColorStop(1, "#4a2230"); g.fillStyle = gr; g.fillRect(60, 60, 760, 1000);
  g.translate(440 - 300 * 1.75, 250 - 175 * 1.75 - 20); g.scale(1.75, 1.75);
  bodyFront(new Pen(g), KING, { mode: "stand", expr, blink: lid, seed: 4, prop: "toyship" });
  g.restore();
};

/** everything with a face (and every effect) in shot `id` at time t */
export const stage = (id: number, t: number, cam: CamInfo): Stage => {
  const out: Stage = { places: [], fx: [] }, s = SHOTS[id - 1], L = LEAD, pose = shipPose(id, t), f = t * FPS;
  LNAME = s.light; findSun(cam, SUN);
  const cap = (pos: V3, expr: Expr, fo: FrontOpts = {}, e: Extra = {}) => stand(out, cam, t, 41, CAPTAIN, "cap", pos, expr, fo, e);
  const adm = (pos: V3, expr: Expr, fo: FrontOpts = {}, e: Extra = {}) => stand(out, cam, t, 43, ADMIRAL, "adm", pos, expr, fo, e);
  const king = (pos: V3, expr: Expr, fo: FrontOpts = {}, e: Extra = {}) => stand(out, cam, t, 44, KING, "king", pos, expr, fo, e);
  if (id === 1 || (id >= 7 && id <= 9)) {
    crew(id, t, pose, cam, out);
    const [x, y, z] = onShip(pose, id === 7 && f < 503 ? [5, DECK, -0.3] : [-4.6, DECK, 1.5]);
    if (id === 7 && f < 503) cap([x, y, z], t < 15.86 - L ? "smile" : t < 16.5 ? "grin" : "whistle", { wave: t > 15.86 ? Math.sin(t * 8) : undefined }, { swaps: [15.86] });
    else cap([x, y, z], id === 1 || id === 7 ? "smile" : t < 21.4 ? "nervous" : "shock", {}, { roll: 0.75 * deckRoll(cam, x, z, pose.heel) });
  }
  if (id === 2) crowd(t, cam, out, 26, -40, 50, 2, (i) => (i % 2 ? "smile" : "grin"), false);
  if (id === 3) {
    king([-10.9, D0, -32], t < 6.21 - L ? "smile" : t < 7.07 ? "grin" : "laugh", { prop: t > 6.21 - L ? "point" : null }, { swaps: [6.21, 7.07], flip: true });
    stand(out, cam, t, 45, BUILDER, "bld", [-9.1, D0, -31.7], t < 6.61 ? "neutral" : "nervous", { prop: "plan" }, { swaps: [6.61] });
  }
  if (id === 4 || id === 5) railHands(t, pose, cam, out, (i) => (i % 3 ? "grin" : "smile"), false);
  if (id === 6) railHands(t, pose, cam, out, (i) => (t < 14.2 ? (i % 2 ? "grin" : "smile") : i % 2 ? "shock" : "nervous"), t < 13.9);
  if (id === 9 || id === 10) {
    const shout = t >= EV.SHOUT - L && t < 26.6, hk = id === 10;
    if (hk) {
      adm([1.0, D0, -32], t < 28.1 - L ? "relief" : "nervous", {}, { swaps: [28.1] });
      cap([-0.35, D0, -32.1], t < 28.1 - L ? "relief_open" : "sad", {}, { swaps: [28.1] });
    } else adm([1.1, D0, -32], shout ? "shout" : t < 23.4 ? "nervous" : "shock", { prop: shout ? "hold" : null }, { swaps: [23.4] });
    for (let k = 0; k < 4; k++) stand(out, cam, t, 210 + k, FOLK[k + 2], `f${k + 2}`, [[-2.7, D0, -31.1], [3.3, D0, -31.2], [5.2, D0, -31.6], [-4.4, D0, -31.5]][k] as V3, hk ? (t < 28.1 ? "smile" : "neutral") : "shock", {}, {});
    if (shout && !hk) { const u = (t - EV.SHOUT) / 0.3; if (u >= 0 && u < 1) card(out, `burst${q(u, 30)}`, 500, 500, (p) => fxBurst(p, q(u, 30)), 1.1, D0 + 1.5, -31.7, 3.4, 3.4); }
  }
  if (id === 11) {
    const mad = t >= 29.85 - L, stamp = mad ? 0.05 * Math.abs(Math.sin((t - 29.85) * 12)) : 0;
    king([CAMP[0], D0 + stamp, CAMP[2]], mad ? (t < 30.36 ? "cross" : "shout") : "smile_closed", { prop: "toyship" }, { swaps: [29.85] });
    for (const [k, dx, dz] of [[0, -2.7, -3.2], [1, 2.6, -3.6], [2, 4.2, -5], [3, -4.6, -4.4]] as const)
      stand(out, cam, t, 60 + k, { ...CAPTAIN, jacket: ["#c9a24e", "#5d7a3a", "#8c3b4a", "#3f6fb5"][k], hair: "#6b4226", sash: undefined }, `gd${k}`, [CAMP[0] + dx, D0, CAMP[2] + dz], mad ? "nervous" : "neutral");
  }
  if (id === 12) {
    if (f < 1004) railHands(t, pose, cam, out, (i) => (i % 2 ? "grin" : "laugh"), true);
    else crowd(t, cam, out, 42, -9.5, 9.5, 4, (i) => (["grin", "laugh", "smile", "relief_open"] as Expr[])[i % 4], true);
  }
  if (id === 13) {
    for (const [t0, dur] of [[34.95, 1.25], [37.6, 1.5]]) { const u = (t - t0) / dur; if (u > 0 && u < 1) for (const [dx, y, dz, sz] of [[30, 17, -3, 13], [26, 9, 8, 10], [22, 25, 6, 11]] as const) card(out, `wind${q(u, 30)}`, 640, 540, (p) => fxWind(p, q(u, 30)), pose.x + dx, y, pose.z + dz, sz, sz * 0.84, { soft: true }); }
    if (t > 39.2) for (let k = 0; k < 9; k++) { // the sea at the gun ports
      const u = ((t - 39.2 + hh(k, 3)) % 0.85) / 0.85, x = -15 + k * 3.4, e = 5.6 + 1.8 * hh(k, 4);
      if (t - 39.2 > hh(k, 6) * 0.7) card(out, `splash${q(u, 30)}`, 800, 800, (p) => fxSplash(p, q(u, 30)), pose.x + x, 0.36 * e - 0.35, pose.z + halfAt(x, 1.7) + 0.9 + hh(k, 5) * 0.8, e, e);
    }
  }
  if (id === 14) {
    crowd(t, cam, out, 40, -16, 24, 3, (i) => (i % 2 ? "shock" : "sad"), false);
    for (let k = 0; k < 4; k++) { const u = (t * 0.42 + k / 4) % 1; card(out, `ring${q(u, 30)}`, 600, 600, (p) => fxRing(p, q(u, 30)), pose.x + [16, -1, -12, 4][k], 0.05, pose.z + [6, 8, 5, 9][k], 11, 11, { flat: true }); }
  }
  if (id === 15) {
    const P = PARK, still = t < 46.9, down = t >= EV.TOPPLE + 0.42;
    const lean = (keys([[43.3, 0], [46.85, 0], [47.5, 13], [48.5, 17], [49.4, 25], [49.95, 19], [50.35, 27], [50.72, 84]], t) + (still ? 1.2 * Math.sin(t * 2.4) : 1.5 * Math.sin(t * 11))) * Math.PI / 180;
    const ex: Expr = still ? (t < 46.1 ? "smile" : "smile_closed") : t < 48.4 ? "nervous" : "shock", kx: Expr = still ? "grin" : t < 48.5 ? "laugh" : "shock";
    const papa: Outfit = PARENT, kid: Outfit = KID;
    if (!down) {
      stand(out, cam, t, 77, papa, "parent", P, ex, { prop: "hold" }, { roll: lean, swaps: [46.9, 48.4] });
      const h = 1.47; // above the shoulders, turned about the feet
      stand(out, cam, t, 78, kid, "kid2", [P[0] + Math.sin(lean) * h, P[1] + Math.cos(lean) * h, P[2] + 0.06], kx, { mode: "sit", wave: undefined }, { roll: lean * 1.1, scale: 0.86, shadow: false });
    } else {
      stand(out, cam, t, 77, papa, "parent", [P[0] + 0.9, P[1], P[2]], "dazed", { mode: "sit" });
      stand(out, cam, t, 78, kid, "kid2", [P[0] + 2.05, P[1], P[2] - 0.1], "laugh", { mode: "sit" }, { scale: 0.86 });
      const u = (t * 0.9) % 1; card(out, `stars${q(u, 30)}`, 420, 210, (p) => fxStars(p, q(u, 30)), P[0] + 0.9, P[1] + 1.35, P[2] - 0.05, 0.9, 0.45);
    }
    const u = (t - EV.TOPPLE - 0.36) / 0.55; if (u >= 0 && u < 1) for (const dx of [0.5, 1.4, 2.3]) card(out, `puff${q(u, 20)}`, 300, 300, (p) => fxPuff(p, q(u, 20)), P[0] + dx, P[1] + 0.12, P[2] + 0.2, 1.5, 1.2, { soft: true });
  }
  if (id === 16) {
    const P = PARK, r = q(0.1 * Math.sin((t - 51) * 2.5) * (t < 53.9 ? 1 : 0.7), 120), hot = q(keys([[51.6, 0], [51.9, 1], [52.9, 1], [53.3, 0]], t), 12);
    card(out, `drw${r}|${hot}`, 900, 1230, (p) => drawing(p, r, hot), P[0] + 0.5, P[1] + 1.98, P[2] - 0.06, 1.9, 2.6, { yaw: Math.PI });
    stand(out, cam, t, 45, BUILDER, "bld", [P[0] - 1.15, P[1], P[2] - 0.15], t < 52.9 ? "neutral" : "sad", { prop: "point" }, { flip: true, swaps: [52.9] });
  }
  if (id === 17) {
    const [X, Y, Z] = COURT, last = t >= 60, lookUp = t >= 57.7;
    for (let k = 0; k < 3; k++) stand(out, cam, t, 50 + k, { ...JUDGE, hair: ["#c9c4cc", "#8d8790", "#e6e0e6"][k], moustache: k === 1 ? undefined : JUDGE.moustache, beard: k === 1 ? "#8d8790" : undefined }, `jud${k}`, [X + (k - 1) * 1.45, Y + 0.25, Z - 1.5],
      last ? "nervous" : lookUp ? "shock" : "stern", { prop: last ? "shrug" : null, look: lookUp ? 0 : -1 }, { shadow: false, swaps: [57.7, 60] });
    stand(out, cam, t, 45, BUILDER, "bld", [X - 1.8, Y, Z + 0.7], last ? "relief_open" : t < 56.1 ? "nervous" : "smile", { prop: last ? null : "plan" }, { swaps: [56.1, 60] });
    stand(out, cam, t, 46, { ...BUILDER, jacket: "#5f7f8a", hat: "hair", hair: "#a8522e", skin: "#ffe2c2", moustache: undefined }, "bld2", [X - 0.72, Y, Z + 0.8], last ? "relief" : "nervous", {}, { swaps: [60] });
    cap([X + 1.55, Y, Z + 0.7], last ? "relief" : "neutral", {}, { swaps: [60] });
    const wk = t > 59.45 && t < 59.75 ? 1 : 0;
    card(out, `king${wk}${lookUp}`, 880, 1120, (p) => portrait(p, wk, lookUp ? "smile" : "neutral"), X, Y + 4.35, Z - 3.86, 2.2, 2.8, { yaw: 0 });
  }
  if (id === 18) {
    for (let k = 0; k < 6; k++) { const sz = k % 2 ? 1 : -1, x = [-15, -13, 0, 2, 13, 15][k]; stand(out, cam, t, 90 + k, { ...DIVER, cap: k % 3 ? "#f2c53a" : "#e8e4da" }, `div${k % 3 ? 0 : 1}`, [x, 1.5, 8 + sz * 8.6], k % 2 ? "laugh" : "grin", { wave: Math.sin(t * 9 + k) }); }
    for (let k = 0; k < 7; k++) { const u = (t * 0.7 + k / 7) % 1, x = -18 + k * 6; card(out, `ring${q(u, 30)}`, 600, 600, (p) => fxRing(p, q(u, 30)), x, 0.05, 8 + (k % 2 ? 5 : 6.5), 7, 7, { flat: true }); }
  }
  if (id === 19) {
    const [X, Y, Z] = HALL;
    for (let i = 0; i < 34; i++) {
      const x = X - 16 + i * 1.25 + hh(i) * 0.8, z = Z + 8.6 + hh(i, 2) * 6.5 + (i % 3), kid = i % 6 === 2, pr: Prop = i % 5 === 1 ? "camera" : i % 9 === 4 ? "icecream" : null;
      stand(out, cam, t, 300 + i, kid ? KID : VISIT[i % 15], kid ? "kid" : `v${i % 15}`, [x, Y, z], (["smile", "grin", "relief_open", "smile_closed"] as Expr[])[i % 4], { prop: pr, wave: !pr && i % 7 === 5 ? Math.sin(t * 8 + i) : undefined }, { scale: kid ? 0.74 : 1 });
    }
  }
  return out;
};
