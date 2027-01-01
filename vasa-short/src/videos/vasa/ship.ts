// The Vasa as a toon model: lofted oak hull with two rows of gun ports, painted and gilded upper works, stern castle
// with carvings, lion figurehead, three masts, yards, sails, shrouds and Swedish flags. Ship space: +x = bow, y = 0 at
// the waterline, z across. "old" = black oak without colours (raised wreck / museum).
import * as THREE from "three";
import { Batch, V, quad, boxGeo, lam } from "./build";
import { ctex, planksHD } from "./paint";
import { Pen, INK } from "./toon";
import { DECK, clamp01 } from "./story";
import { NOINK } from "./ink";

const L = 22, B = 5;
/** half-breadth along the hull, 0..1 */
const plan = (x: number) => {
  const u = (x + L) / (2 * L);
  if (u < 0.35) return 0.72 + 0.28 * Math.sin((Math.PI / 2) * (u / 0.35));
  if (u > 0.58) return Math.max(0.02, 1 - ((u - 0.58) / 0.42) ** 2.5);
  return 1;
};
const SEC: [number, number][] = [[-4.5, 0.12], [-3.2, 0.62], [-1.6, 0.87], [0, 0.97], [1.6, 1], [3.6, 0.95], [5.6, 0.86], [8.4, 0.78], [12.4, 0.7]];
const sec = (y: number) => {
  for (let i = 1; i < SEC.length; i++) if (y <= SEC[i][0]) { const [a, p] = SEC[i - 1], [b, q] = SEC[i]; return p + ((q - p) * (y - a)) / (b - a); }
  return 0.7;
};
/** half-width of the hull at (x, y) in metres */
export const halfAt = (x: number, y: number) => B * plan(x) * (x > 8 && y < 0 ? sec(y) * (1 - 0.35 * ((x - 8) / 14) * Math.min(1, -y / 2)) : sec(y));
/** raked stem: the bow leans forward with height, the stern leans aft */
const rake = (x: number, y: number) => (x > 12 ? ((x - 12) / 10) ** 2 * 0.34 * Math.max(-3, y) : x < -18 ? -((-18 - x) / 4) * 0.13 * Math.max(0, y) : 0);
const P = (x: number, y: number, s: number, out = 0) => V(x + rake(x, y), y, s * (halfAt(x, y) + out));
const railAt = (x: number) => (x >= 15 ? 8.4 : x >= -8 ? 6.7 : x >= -15 ? 9.5 : 12.4);

// ---------------- painted textures ----------------
const GOLD = "#e3b04a", GOLD_D = "#a8742a", RED = "#a8392f", BLUE = "#2f5a8c";
const lionHead = (p: Pen, cx: number, cy: number, r: number) => {
  for (let i = 0; i < 12; i++) { const a = (i / 12) * Math.PI * 2; p.ell(cx + Math.cos(a) * r * 0.78, cy + Math.sin(a) * r * 0.78, r * 0.3, r * 0.3, i % 2 ? GOLD : "#cf9638", r * 0.06); }
  p.ell(cx, cy, r * 0.72, r * 0.7, "#f0c766", r * 0.07);
  for (const s of [-1, 1]) { p.ell(cx + s * r * 0.27, cy - r * 0.15, r * 0.08, r * 0.1, INK, 0); p.stroke([[cx + s * r * 0.42, cy - r * 0.36], [cx + s * r * 0.15, cy - r * 0.28]], r * 0.08); }
  p.poly([[cx - r * 0.14, cy + r * 0.02], [cx + r * 0.14, cy + r * 0.02], [cx, cy + r * 0.18]], INK, 0);
  p.ell(cx, cy + r * 0.36, r * 0.26, r * 0.17, "#5a1e28", r * 0.05);
  for (const s of [-1, 1]) p.poly([[cx + s * r * 0.15 - r * 0.05, cy + r * 0.22], [cx + s * r * 0.15 + r * 0.05, cy + r * 0.22], [cx + s * r * 0.15, cy + r * 0.38]], "#fff", 0);
};
const scroll = (p: Pen, x: number, y: number, s: number, k: number) => {
  const pts: [number, number][] = [];
  for (let i = 0; i < 26; i++) { const a = i * 0.34, r = s * (1 - i / 30); pts.push([x + k * (r * Math.cos(a) * 0.9 - s * 0.2), y + r * Math.sin(a)]); }
  p.stroke(pts, s * 0.3, GOLD_D); p.stroke(pts, s * 0.16, GOLD);
};
/** small standing statue: crowned hero */
const statue = (p: Pen, cx: number, y1: number, h: number) => {
  const u = h / 10;
  p.poly([[cx - 1.5 * u, y1], [cx - 1.1 * u, y1 - 5.5 * u], [cx + 1.1 * u, y1 - 5.5 * u], [cx + 1.5 * u, y1]], GOLD, u * 0.35);
  p.ell(cx, y1 - 6.9 * u, 1.35 * u, 1.45 * u, "#f0c766", u * 0.35);
  p.poly([[cx - 1.1 * u, y1 - 8 * u], [cx - 1.2 * u, y1 - 9.6 * u], [cx - 0.4 * u, y1 - 8.9 * u], [cx, y1 - 9.9 * u], [cx + 0.4 * u, y1 - 8.9 * u], [cx + 1.2 * u, y1 - 9.6 * u], [cx + 1.1 * u, y1 - 8 * u]], GOLD, u * 0.3);
  p.stroke([[cx + 1.2 * u, y1 - 5 * u], [cx + 2.2 * u, y1 - 3 * u]], u * 0.6, GOLD_D); p.stroke([[cx + 2.3 * u, y1], [cx + 2.3 * u, y1 - 7 * u]], u * 0.3, GOLD_D);
  for (const s of [-1, 1]) p.ell(cx + s * 0.45 * u, y1 - 6.9 * u, 0.16 * u, 0.22 * u, INK, 0);
};
const friezeTex = () => ctex("frieze", 1024, 256, (g) => {
  const p = new Pen(g);
  g.fillStyle = RED; g.fillRect(0, 0, 1024, 256);
  g.fillStyle = GOLD; g.fillRect(0, 0, 1024, 26); g.fillRect(0, 230, 1024, 26);
  g.fillStyle = INK; for (const y of [26, 226]) g.fillRect(0, y, 1024, 5);
  for (let i = 0; i < 4; i++) { lionHead(p, 128 + i * 256, 128, 78); scroll(p, 256 * i + 228, 128, 34, 1); scroll(p, 256 * i + 28, 128, 34, -1); }
});
const panelTex = () => ctex("panel", 1024, 512, (g) => {
  const p = new Pen(g);
  g.fillStyle = BLUE; g.fillRect(0, 0, 1024, 512);
  g.fillStyle = GOLD; g.fillRect(0, 0, 1024, 18); g.fillRect(0, 494, 1024, 18);
  for (let i = 0; i < 4; i++) { const x = i * 256; p.poly([[x - 14, 0], [x + 14, 0], [x + 14, 512], [x - 14, 512]], GOLD, 6); statue(p, x + 128, 480, 420); }
});
const sternTex = () => ctex("stern", 1024, 2048, (g) => {
  const p = new Pen(g);
  g.fillStyle = RED; g.fillRect(0, 0, 1024, 2048);
  const band = (y: number, h: number, c = GOLD) => p.poly([[-10, y], [1034, y], [1034, y + h], [-10, y + h]], c, 9);
  // arms of the kingdom held by two lions, under a crown
  g.fillStyle = BLUE; g.fillRect(0, 40, 1024, 760);
  for (const s of [-1, 1]) {
    const x = 512 + s * 290;
    p.poly([[x - 90, 760], [x - 70, 420], [x + 70, 420], [x + 90, 760]], GOLD, 12);       // lion bodies, upright
    p.stroke([[x - s * 60, 520], [x - s * 170, 470]], 60, INK); p.stroke([[x - s * 60, 520], [x - s * 170, 470]], 42, GOLD);
    p.stroke([[x + s * 90, 720], [x + s * 160, 640], [x + s * 130, 540]], 34, INK); p.stroke([[x + s * 90, 720], [x + s * 160, 640], [x + s * 130, 540]], 18, GOLD);
    lionHead(p, x, 330, 128);
  }
  p.poly([[362, 330], [662, 330], [662, 600], [512, 740], [362, 600]], "#3f78b8", 16);
  for (const [x, y] of [[440, 420], [584, 420], [512, 560]]) p.poly([[x - 46, y + 34], [x - 52, y - 30], [x - 22, y], [x, y - 40], [x + 22, y], [x + 52, y - 30], [x + 46, y + 34]], GOLD, 8); // three crowns
  p.poly([[390, 300], [360, 150], [440, 220], [512, 110], [584, 220], [664, 150], [634, 300]], "#f0c766", 14);
  band(800, 60);
  // windows between statues
  for (const y0 of [890, 1290]) {
    for (let i = 0; i < 4; i++) {
      const x = 130 + i * 255;
      p.poly([[x - 72, y0], [x + 72, y0], [x + 72, y0 + 280], [x - 72, y0 + 280]], "#f3d27a", 12);
      p.poly([[x - 52, y0 + 20], [x + 52, y0 + 20], [x + 52, y0 + 260], [x - 52, y0 + 260]], "#3a5a8a", 7);
      p.stroke([[x, y0 + 20], [x, y0 + 260]], 9, GOLD); for (const k of [100, 180]) p.stroke([[x - 52, y0 + k], [x + 52, y0 + k]], 9, GOLD);
      if (i < 3) statue(p, x + 128, y0 + 290, 300);
    }
    band(y0 + 310, 54);
  }
  for (let i = 0; i < 5; i++) lionHead(p, 110 + i * 201, 1820, 88);
  band(1930, 50);
});
const sailTex = () => ctex("sail", 512, 512, (g, r) => {
  g.fillStyle = "#f4ead0"; g.fillRect(0, 0, 512, 512);
  for (let x = 0; x <= 512; x += 64) { g.fillStyle = "rgba(150,115,70,.5)"; g.fillRect(x - 1.5, 0, 3, 512); }
  for (let i = 0; i < 26; i++) { g.fillStyle = `rgba(160,130,90,${0.04 + 0.05 * r()})`; g.fillRect(64 * Math.floor(r() * 8), 512 * r(), 64, 40 + 90 * r()); }
});
const swedeTex = () => ctex("swede", 512, 320, (g) => {
  g.fillStyle = "#2c66a8"; g.fillRect(0, 0, 512, 320); g.fillStyle = "#f5c83a"; g.fillRect(0, 128, 512, 64); g.fillRect(150, 0, 64, 320);
});

const cyl = (a: THREE.Vector3, b: THREE.Vector3, r0: number, r1: number, seg = 10) => {
  const d = b.clone().sub(a), g = new THREE.CylinderGeometry(r1, r0, d.length(), seg);
  return g.applyMatrix4(new THREE.Matrix4().compose(a.clone().add(b).multiplyScalar(0.5), new THREE.Quaternion().setFromUnitVectors(V(0, 1, 0), d.normalize()), V(1, 1, 1)));
};
const bar = (a: THREE.Vector3, b: THREE.Vector3, w: number, h: number) => {
  const d = b.clone().sub(a), g = new THREE.BoxGeometry(d.length() + 0.02, h, w);
  const yaw = Math.atan2(-d.z, d.x), pitch = Math.atan2(d.y, Math.hypot(d.x, d.z));
  return g.applyMatrix4(new THREE.Matrix4().compose(a.clone().add(b).multiplyScalar(0.5), new THREE.Quaternion().setFromEuler(new THREE.Euler(0, yaw, pitch, "YZX")), V(1, 1, 1)));
};
export const PORT_X = Array.from({ length: 12 }, (_, i) => -17.2 + i * 2.75);
const ROWS = [1.75, 3.75];

type Flag = { m: THREE.Mesh; w: number; h: number; k: number };
/** lay a horizontal quad's texture out by position, so planks run dead straight however the hull tapers */
const planar = (g: THREE.BufferGeometry) => { const p = g.getAttribute("position"), uv = g.getAttribute("uv"); for (let i = 0; i < p.count; i++) uv.setXY(i, p.getX(i) / 2, p.getZ(i) / 2); return g; };

export class Ship {
  root = new THREE.Group();
  private sails = new THREE.Group(); private furled = new THREE.Group();
  private lids?: THREE.InstancedMesh; private guns?: THREE.InstancedMesh;
  private slots: { p: THREE.Vector3; yaw: number; i: number }[] = [];
  private flags: Flag[] = [];
  foam: THREE.Mesh;
  constructor(kind: "new" | "old" | "raised") {
    const old = kind !== "new", k = old ? "old" : "new", b = new Batch(), D = THREE.DoubleSide;
    const oak = lam("sh_oak" + k, () => ({ map: planksHD(), color: old ? "#8a6a58" : "#e0a878", side: D }));
    const tar = lam("sh_tar" + k, () => ({ color: old ? "#3f322c" : "#4a3a34", side: D }));
    const dark = lam("sh_dark" + k, () => ({ color: old ? "#33271f" : "#4b3026" }));
    const deckM = lam("sh_deck" + k, () => ({ map: planksHD(), color: old ? "#9a7c68" : "#ffffff", side: D }));
    const gold = lam("sh_gold" + k, () => ({ color: old ? "#5c4638" : GOLD }));
    const frieze = old ? oak : lam("sh_frieze", () => ({ map: friezeTex(), side: D }));
    const panel = old ? oak : lam("sh_panel", () => ({ map: panelTex(), side: D }));
    const inner = lam("sh_inner" + k, () => ({ map: planksHD(), color: old ? "#7a5c4a" : "#c98e62", side: D }));
    const spar = lam("sh_spar" + k, () => ({ color: old ? "#6b4c3a" : "#c08a55" }));
    const rope = lam("sh_rope", () => ({ color: "#3a2a22" }));
    const cloth = lam("sh_sail", () => ({ map: sailTex(), side: D }));
    // ---- hull sheets, one-metre stations ----
    const LEV: [number, number, THREE.Material, number][] = [
      [-4.5, -3.2, tar, 0], [-3.2, -1.6, tar, 0], [-1.6, 0, tar, 0], [0, 0.55, tar, 0], [0.55, 1.6, oak, 0], [1.6, 3.6, oak, 0], [3.6, 5.45, oak, 0],
      [5.45, 6.7, frieze, 4], [6.7, 8.4, panel, 5.4], [8.4, 9.5, frieze, 4], [9.5, 11.2, panel, 5.4], [11.2, 12.4, frieze, 4]];
    for (const s of [-1, 1]) for (let x = -L; x < L; x++) {
      const top = railAt(x + 0.5);
      for (const [y0, y1, m, uw] of LEV) {
        if (y0 >= top - 0.01) break;
        const a = P(x, y0, s), c = P(x + 1, y0, s), d = P(x + 1, y1, s), e = P(x, y1, s);
        const u0 = uw ? x / uw : x / 2, u1 = uw ? (x + 1) / uw : (x + 1) / 2, v0 = uw ? 0 : y0 / 2, v1 = uw ? 1 : y1 / 2;
        b.add(s > 0 ? quad(a, c, d, e, u1, v1, u0, v0) : quad(c, a, e, d, u0, v1, u1, v0), m);
      }
      // inner lining of the bulwark + cap rail
      const dy = x >= 15 ? 7.2 : x >= -8 ? DECK : x >= -15 ? 8.2 : 11.1;
      const a = P(x, dy, s, -0.14), c = P(x + 1, dy, s, -0.14), d = P(x + 1, top, s, -0.14), e = P(x, top, s, -0.14);
      b.add(s > 0 ? quad(c, a, e, d, x / 2, (top - dy) / 2, (x + 1) / 2, 0) : quad(a, c, d, e, (x + 1) / 2, (top - dy) / 2, x / 2, 0), inner);
      b.add(bar(P(x, top + 0.06, s, -0.04), P(x + 1, top + 0.06, s, -0.04), 0.34, 0.16), old ? dark : gold);
      for (const wy of [2.75, 5.3]) b.add(bar(P(x, wy, s, 0.04), P(x + 1, wy, s, 0.04), 0.26, 0.24), dark);
      // decks (both halves at once)
      if (s > 0) b.add(planar(quad(P(x, dy, 1, -0.1), P(x + 1, dy, 1, -0.1), P(x + 1, dy, -1, -0.1), P(x, dy, -1, -0.1))), deckM);
    }
    for (let y = -4.5; y < 8.4; y += 1.29) b.add(bar(V(L + rake(L, y) + 0.02, y, 0), V(L + rake(L, y + 1.29) + 0.02, y + 1.29, 0), 0.5, 0.6), dark); // stem post
    // ---- transom with its carvings ----
    const ST = [-3.2, -1.6, 0, 1.6, 3.6, 5.6, 8.4, 10.4, 12.4, 13.4, 14.2];
    const sm = old ? oak : lam("sh_stern", () => ({ map: sternTex(), side: D }));
    for (let i = 1; i < ST.length; i++) {
      const y0 = ST[i - 1], y1 = ST[i], w = (y: number) => (y > 12.4 ? halfAt(-L, 12.4) * Math.sqrt(Math.max(0.05, 1 - ((y - 12.4) / 2.1) ** 2)) : halfAt(-L, y));
      const xx = (y: number) => -L + rake(-L, y) - 0.02, vt = (y: number) => clamp01((y - 1.6) / 12.6);
      const g = new THREE.BufferGeometry(), q = [V(xx(y0), y0, -w(y0)), V(xx(y0), y0, w(y0)), V(xx(y1), y1, w(y1)), V(xx(y1), y1, -w(y1))];
      g.setAttribute("position", new THREE.Float32BufferAttribute([0, 1, 2, 0, 2, 3].flatMap((j) => q[j].toArray()), 3));
      const ux = (p: THREE.Vector3) => 0.5 + p.z / 7.6;
      g.setAttribute("uv", new THREE.Float32BufferAttribute([0, 1, 2, 0, 2, 3].flatMap((j) => [ux(q[j]), vt(q[j].y)]), 2));
      g.computeVertexNormals();
      b.add(g, y1 <= 1.7 ? tar : sm);
    }
    for (let i = 0; i < 9; i++) { // gilded crest
      const a = Math.PI * (i / 8); b.add(new THREE.SphereGeometry(0.24, 10, 8), gold, new THREE.Matrix4().makeTranslation(-L + rake(-L, 13) - 0.05, 12.5 + 1.75 * Math.sin(a), 2.45 * Math.cos(a)));
    }
    // quarter galleries with little domes
    for (const s of [-1, 1]) {
      const z = s * (halfAt(-19.5, 8) + 0.35);
      for (const [x, y0, y1, r] of [[-20.6, 6.2, 9.4, 1.0], [-18.3, 6.2, 9.0, 0.85]] as const) {
        b.add(new THREE.CylinderGeometry(r, r * 0.9, y1 - y0, 12), panel, new THREE.Matrix4().makeTranslation(x, (y0 + y1) / 2, z));
        b.add(new THREE.ConeGeometry(r * 0.9, 1.3, 12).rotateX(Math.PI), gold, new THREE.Matrix4().makeTranslation(x, y0 - 0.6, z));
        b.add(new THREE.SphereGeometry(r * 1.12, 14, 8, 0, 6.3, 0, Math.PI / 2), old ? dark : lam("sh_dome", () => ({ color: "#4f8a7a" })), new THREE.Matrix4().makeTranslation(x, y1, z));
        b.add(new THREE.ConeGeometry(0.16, 1.1, 8), gold, new THREE.Matrix4().makeTranslation(x, y1 + r * 1.1 + 0.4, z));
      }
    }
    // bulkheads at the steps of the decks, with doors and a balustrade on top
    for (const [x, y0, y1, face] of [[-8, DECK, 8.2, 1], [-15, 8.2, 11.1, 1], [15, DECK, 7.2, -1]] as const) {
      const w = halfAt(x, y1) - 0.12;
      b.add(face > 0 ? quad(V(x, y0, w), V(x, y0, -w), V(x, y1, -w), V(x, y1, w), w, (y1 - y0) / 2) : quad(V(x, y0, -w), V(x, y0, w), V(x, y1, w), V(x, y1, -w), w, (y1 - y0) / 2), inner);
      for (const z of w > 2.5 ? [-w * 0.55, w * 0.55] : []) {
        if (y1 - y0 > 2) { b.add(boxGeo(V(x - 0.06, y0, z - 0.55), V(x + 0.06 * face + 0.04, y0 + 1.95, z + 0.55)), dark); b.add(boxGeo(V(x - 0.02, y0 + 1.95, z - 0.7), V(x + 0.16, y0 + 2.15, z + 0.7)), gold); }
      }
      b.add(boxGeo(V(x - 0.12, y1 - 0.12, -w), V(x + 0.12, y1 + 0.06, w)), dark);
      b.add(boxGeo(V(x - 0.09, y1 + 0.95, -w), V(x + 0.09, y1 + 1.08, w)), old ? dark : gold);
      for (let z = -w + 0.2; z < w; z += 0.5) b.add(boxGeo(V(x - 0.06, y1, z - 0.06), V(x + 0.06, y1 + 0.95, z + 0.06)), old ? dark : lam("sh_red", () => ({ color: RED })));
    }
    // ---- beakhead and the golden lion ----
    const BH = (dx: number, y: number, z: number) => V(L + 1 + dx, y, z);
    for (const s of [-1, 1]) { b.add(bar(BH(-1.5, 5.0, s * 0.9), BH(4.4, 6.2, s * 0.14), 0.24, 0.3), old ? dark : gold); b.add(bar(BH(-1.6, 6.4, s * 1.2), BH(4.2, 7.1, s * 0.16), 0.2, 0.22), dark); }
    b.add(bar(BH(-2, 3.6, 0), BH(4.3, 6.0, 0), 0.5, 0.8), dark);
    const ball = (x: number, y: number, z: number, r: number, sx = 1, sy = 1, sz = 1, m = gold) => b.add(new THREE.SphereGeometry(r, 16, 12), m, new THREE.Matrix4().compose(V(L + 1 + x, y, z), new THREE.Quaternion(), V(sx, sy, sz)));
    ball(3.5, 6.9, 0, 0.55, 1.5, 0.9, 0.9); ball(4.6, 7.7, 0, 0.46);
    const mane = lam("sh_mane" + k, () => ({ color: old ? "#4d3a2e" : "#cf8f2e" }));
    for (let i = 0; i < 9; i++) { const a = (i / 9) * 6.283; ball(4.35, 7.75 + 0.48 * Math.sin(a), 0.48 * Math.cos(a), 0.27, 1, 1, 1, mane); }
    ball(5.03, 7.55, 0, 0.24, 1.1, 0.8, 1); ball(5.28, 7.62, 0, 0.09, 1, 1, 1, dark);
    for (const s of [-1, 1]) { ball(4.97, 7.85, s * 0.19, 0.07, 1, 1, 1, dark); ball(4.9, 6.75, s * 0.32, 0.2, 1.9, 0.8, 0.9); ball(4.45, 8.15, s * 0.3, 0.14); }
    // ---- masts, yards, shrouds ----
    const masts = kind === "raised" ? [] : ([[16.2, 7.2, 31, 0.42, 17], [-1.2, DECK, 36, 0.5, 19.5], [-12, 8.2, 27, 0.36, 18]] as const);
    masts.forEach(([x, y0, y1, r, top], mi) => {
      const h = old ? top + 1 : y1;
      b.add(cyl(V(x, y0 - 0.2, 0), V(x, h, 0), r, old ? r * 0.8 : r * 0.35, 12), spar);
      b.add(new THREE.CylinderGeometry(1.35, 0.95, 0.9, 14), dark, new THREE.Matrix4().makeTranslation(x, top, 0));
      b.add(new THREE.TorusGeometry(1.4, 0.09, 6, 18).rotateX(Math.PI / 2), old ? dark : gold, new THREE.Matrix4().makeTranslation(x, top + 0.45, 0));
      for (const yy of [y0 + 1.6, y0 + 4, y0 + 7]) b.add(new THREE.CylinderGeometry(r * 1.12, r * 1.12, 0.22, 12), rope, new THREE.Matrix4().makeTranslation(x, yy, 0));
      for (const s of [-1, 1]) {
        const foot = (i: number) => { const fx = x - 0.4 - i * 0.95; return P(fx, railAt(fx) + 0.1, s, 0.05); }, head = V(x, top - 0.4, s * 0.6);
        for (let i = 0; i < 4; i++) b.add(cyl(foot(i), head, 0.045, 0.045, 5), rope);
        for (let u = 0.1; u < 0.86; u += 0.095) b.add(cyl(foot(0).lerp(head, u), foot(3).lerp(head, u), 0.028, 0.028, 4), rope);
        if (!old) for (const dx of [-0.5, 0.5]) b.add(cyl(V(x + dx, top + 0.4, s * 1.25), V(x, top + (y1 - top) * 0.72, 0), 0.03, 0.03, 4), rope);
      }
      if (old) return;
      const yaw = 0.62, c = Math.cos(yaw), sn = Math.sin(yaw);
      const at = (lz: number, y: number, fwd = 0) => V(x + 0.55 + lz * sn + fwd * c, y, lz * c - fwd * sn);
      const yards = mi === 2 ? ([] as [number, number, number][]) : mi === 1 ? ([[17.6, 9.2, 9.4], [28, 6.2, 8]] as [number, number, number][]) : ([[15.6, 8.2, 7], [24.6, 5.4, 7]] as [number, number, number][]);
      const sheet = (wTop: number, wBot: number, yt: number, yb: number) => {
        const g = new THREE.PlaneGeometry(1, 1, 12, 10), pa = g.attributes.position as THREE.BufferAttribute;
        for (let i = 0; i < pa.count; i++) {
          const u = pa.getX(i) * 2, v = 0.5 - pa.getY(i), w = wTop + (wBot - wTop) * v, belly = 2.1 * Math.sin(Math.PI * (0.12 + 0.8 * v)) * (1 - 0.55 * u * u);
          const q = at(u * w, yt + (yb - yt) * v + 0.7 * v * u * u * -0.2, 0.25 + belly); pa.setXYZ(i, q.x, q.y, q.z);
        }
        g.computeVertexNormals(); return g;
      };
      yards.forEach(([y, hw, drop], yi) => {
        b.add(cyl(at(-hw, y), at(0, y), 0.1, 0.22, 8), spar); b.add(cyl(at(hw, y), at(0, y), 0.1, 0.22, 8), spar);
        for (const s of [-1, 1]) b.add(cyl(at(s * hw * 0.95, y), V(x, y + 4.5, 0), 0.028, 0.028, 4), rope);
        const m = new THREE.Mesh(sheet(hw * 0.92, (yi ? yards[0][1] * 0.86 : hw * 0.86), y - 0.25, y - drop), cloth);
        m.castShadow = m.receiveShadow = true; if (!(mi === 1 && yi === 0)) this.sails.add(m); // historically four sails were set
        else this.roll(at, y, hw, cloth, this.sails);
        this.roll(at, y, hw, cloth, this.furled);
      });
      if (mi === 2) { // lateen on the mizzen
        const a = V(x + 5, 12.5, 0.9), e = V(x - 7, 25, 0.9), t = V(x - 7.5, 13.8, 2.2);
        b.add(cyl(a, e, 0.16, 0.1, 8), spar);
        const g = new THREE.PlaneGeometry(1, 1, 8, 8), pa = g.attributes.position as THREE.BufferAttribute;
        for (let i = 0; i < pa.count; i++) { const u = pa.getX(i) + 0.5, v = pa.getY(i) + 0.5, q = a.clone().lerp(e.clone().lerp(t, v), u); q.z += 1.1 * Math.sin(Math.PI * u) * Math.sin(Math.PI * v); pa.setXYZ(i, q.x, q.y, q.z); }
        g.computeVertexNormals();
        const m = new THREE.Mesh(g, cloth); m.castShadow = m.receiveShadow = true; this.sails.add(m);
      }
      this.flag(x, y1 + 0.1, 0, mi === 1 ? 5.4 : 3.8, mi === 1 ? 2.3 : 1.7, mi);
    });
    if (kind !== "raised") b.add(cyl(V(18.5, 8.2, 0), V(33, 13.8, 0), 0.38, 0.18, 10), spar);
    if (!old) {
      b.add(cyl(V(16.2, 30.5, 0), V(33, 13.8, 0), 0.03, 0.03, 4), rope); b.add(cyl(V(-1.2, 35.5, 0), V(16.2, 18, 0), 0.03, 0.03, 4), rope); b.add(cyl(V(-12, 26.5, 0), V(-1.2, 20, 0), 0.03, 0.03, 4), rope);
      b.add(cyl(V(-23.4, 12.5, 0), V(-25, 20.5, 0), 0.12, 0.07, 8), spar); this.flag(-24.9, 20.3, 0, 5.2, 3.1, 7);
    }
    b.build(this.root);
    // ---- gun ports ----
    const blackG: THREE.BufferGeometry = new THREE.BoxGeometry(0.98, 0.98, 0.12), frameG = new THREE.BoxGeometry(1.2, 1.2, 0.06);
    const pb = new Batch(), black = lam("sh_black", () => ({ color: "#17100f" }));
    for (const s of [-1, 1]) ROWS.forEach((y, ri) => PORT_X.forEach((x0, i) => {
      const x = x0 + ri * 1.35; if (x > 15.5) return;
      const e = 0.3, dz = halfAt(x + e, y) - halfAt(x - e, y), yaw = s > 0 ? Math.atan2(dz, 2 * e) * -1 : Math.PI + Math.atan2(dz, 2 * e);
      const nrm = V(Math.sin(yaw), 0, Math.cos(yaw)), q = P(x, y, s), m = new THREE.Matrix4().makeRotationY(yaw);
      pb.add(frameG, dark, m.clone().setPosition(q.clone().addScaledVector(nrm, 0.04))); pb.add(blackG, black, m.clone().setPosition(q.clone().addScaledVector(nrm, 0.05)));
      this.slots.push({ p: q.addScaledVector(nrm, 0.12), yaw, i: i + ri * 4 });
    }));
    pb.build(this.root);
    const n = this.slots.length;
    const lidG = new THREE.BoxGeometry(1.04, 1.04, 0.1).translate(0, -0.52, 0.05);
    this.lids = new THREE.InstancedMesh(lidG, lam("sh_lid" + k, () => ({ color: old ? "#5a4134" : "#c4473a" })), n);
    const pts = [[0, 0], [0.3, 0], [0.27, 0.5], [0.24, 0.55], [0.2, 1.55], [0.27, 1.62], [0.27, 1.8], [0.14, 1.84], [0.13, 1.5]].map(([r, h]) => new THREE.Vector2(r, h));
    const gunG = new THREE.LatheGeometry(pts, 14).rotateX(Math.PI / 2).translate(0, -0.05, -0.5);
    this.guns = new THREE.InstancedMesh(gunG, lam("sh_bronze", () => ({ color: "#b98a3e", side: D })), n);
    for (const im of [this.lids, this.guns]) { im.castShadow = im.receiveShadow = true; im.frustumCulled = false; this.root.add(im); }
    this.guns.visible = !old;
    this.root.add(this.sails, this.furled);
    // foam skirt where the hull meets the water
    const sh: number[] = [], N = 44;
    const ring = (o: number) => Array.from({ length: 2 * N + 2 }, (_, i) => { const s = i <= N ? 1 : -1, j = i <= N ? i : 2 * N + 1 - i, x = -L + j; return [x + (j === N ? o : j === 0 ? -o : 0), s * (halfAt(Math.min(x, 21.5), 0) + o * (0.8 + 0.4 * Math.sin(j * 2.3 + s)))]; });
    const A = ring(-0.25), C = ring(0.34);
    for (let i = 0; i < A.length; i++) { const j = (i + 1) % A.length; for (const [x, z] of [A[i], C[i], C[j], A[i], C[j], A[j]]) sh.push(x, 0, z); }
    const fg = new THREE.BufferGeometry(); fg.setAttribute("position", new THREE.Float32BufferAttribute(sh, 3));
    this.foam = new THREE.Mesh(fg, new THREE.MeshBasicMaterial({ color: "#e6f6fb", side: D, transparent: true, opacity: 0.85 })); this.foam.layers.set(NOINK); this.foam.frustumCulled = false;
  }
  private roll(at: (lz: number, y: number, fwd?: number) => THREE.Vector3, y: number, hw: number, cloth: THREE.Material, into: THREE.Group) {
    for (let i = 0; i < 7; i++) {
      const u = (i - 3) / 3.5, p = at(u * hw * 0.9, y - 0.4, 0.2), g = new THREE.SphereGeometry(0.42, 10, 8), m = new THREE.Mesh(g, cloth);
      const q = at(hw, y).sub(at(-hw, y)); m.rotation.y = Math.atan2(-q.z, q.x); m.scale.set((hw * 0.9) / 2.4, 0.9 + 0.12 * (i % 2), 1); m.position.copy(p); m.castShadow = m.receiveShadow = true; into.add(m);
    }
  }
  private flag(x: number, y: number, z: number, w: number, h: number, k: number) {
    const m = new THREE.Mesh(new THREE.PlaneGeometry(w, h, 14, 2), lam("sh_flag", () => ({ map: swedeTex(), side: THREE.DoubleSide })));
    m.position.set(x, y - h / 2, z); m.castShadow = true; m.frustumCulled = false; this.flags.push({ m, w, h, k }); this.root.add(m);
  }
  /** ports 0 shut .. 1 open; wave (s) = when the ports open one after another (shot 4) */
  pose(t: number, sails: boolean, ports: number, openFrom?: number) {
    this.sails.visible = sails; this.furled.visible = !sails;
    const e = new THREE.Euler(0, 0, 0, "YXZ"), q = new THREE.Quaternion(), m = new THREE.Matrix4(), one = V(1, 1, 1);
    this.slots.forEach((s, i) => {
      const k = openFrom === undefined ? ports : clamp01((t - openFrom - (16 - s.i) * 0.06) / 0.2), o = k * (1.9 + 0.12 * Math.sin(Math.min(1, k) * 3.14));
      q.setFromEuler(e.set(-o, s.yaw, 0));
      this.lids!.setMatrixAt(i, m.compose(s.p.clone().add(V(0, 0.52, 0)), q, one));
      q.setFromEuler(e.set(0, s.yaw, 0));
      const out = -1.3 + 1.25 * clamp01(k * 1.4 - 0.4);
      this.guns!.setMatrixAt(i, m.compose(s.p.clone().add(V(Math.sin(s.yaw) * out, 0, Math.cos(s.yaw) * out)), q, one));
    });
    this.lids!.instanceMatrix.needsUpdate = this.guns!.instanceMatrix.needsUpdate = true;
    for (const f of this.flags) {
      const p = f.m.geometry.attributes.position as THREE.BufferAttribute;
      for (let i = 0; i < p.count; i++) {
        const u = (i % 15) / 14, r = Math.floor(i / 15);
        p.setXYZ(i, f.w * u * 0.92, f.h * (0.5 - r / 2) - 0.12 * f.w * u * u + 0.05 * f.w * u * Math.sin(t * 5 - u * 5 + f.k), 0.13 * f.w * u * Math.sin(t * 6 - u * 6 + f.k));
      }
      p.needsUpdate = true; f.m.geometry.computeVertexNormals();
    }
  }
}
