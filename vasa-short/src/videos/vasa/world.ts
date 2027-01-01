// Stockholm harbour, 1628, as one three.js scene: sky, water, quay and town, the ship (ship.ts) posed from story.ts,
// three interiors / sets (court room, museum hall, salvage pontoons) and the cast. update(id, f, camera) is a pure
// function of shot + frame.
import * as THREE from "three";
import { Batch, boxGeo, V, lam, buildTown, Kit, Ray, quad } from "./build";
import { beam, bed, ctex, planksHD, stoneHD, cobbleHD, grassHD, waterNear, waterFar, cloudHD } from "./paint";
import { LIGHTS, LOOK, LightPreset } from "./lights";
import { TONE, CHAR, LFB, untone } from "./shade";
import { NOINK } from "./ink";
import { Pool, Actor, Fx, stage } from "./cast";
import { Ship, halfAt } from "./ship";
import { FPS, D0, FAR, SHOTS, PARK, COURT, HALL, camAt, shipPose, ShotDef } from "./story";

export const loadKit = async (): Promise<Kit> => ({}); // all props are built in code, nothing to load

/** sun disc (solid, soft rim) and the flat golden halo (lighting.md 6 / depth.md 6.4: r50 13-26 % of the frame width) */
const discTex = () => ctex("sunDisc", 128, 128, (g) => {
  const gr = g.createRadialGradient(64, 64, 58, 64, 64, 64); gr.addColorStop(0, "rgba(255,255,255,1)"); gr.addColorStop(1, "rgba(255,255,255,0)");
  g.fillStyle = gr; g.fillRect(0, 0, 128, 128);
});
const haloTex = () => ctex("sunHalo", 256, 256, (g) => {
  const im = g.createImageData(256, 256);
  for (let y = 0; y < 256; y++) for (let x = 0; x < 256; x++) {
    const u = Math.hypot(x - 127.5, y - 127.5) / 128;
    const a = (0.55 * Math.exp(-((u / 0.25) ** 2)) + 0.35 * Math.exp(-((u / 0.6) ** 2))) * (1 - Math.min(1, Math.max(0, (u - 0.8) / 0.2)));
    const i = (y * 256 + x) * 4; im.data[i] = im.data[i + 1] = im.data[i + 2] = 255; im.data[i + 3] = Math.round(255 * Math.min(1, a));
  }
  g.putImageData(im, 0, 0);
});
/** world-space sun: over the open water for the ship, over the town for scenes on the quay */
const SUN_ABS = (id: number, f: number): [number, number, number] | null => {
  if (id === 3 || id === 10 || (id === 9 && f >= 695 && f < 744)) return [-0.55, 0.8, -0.75];
  if (id === 5) return [-0.5, 0.7, 0.75];
  if (id === 14) return [-0.6, 0.75, 0.7];
  if (id === 19) return [0.5, 0.95, 0.8];
  if ([1, 2, 4, 6, 7, 8, 9, 12, 13, 18].includes(id)) return [0.6, 0.8, 0.75];
  return null;
};
const SUN_SHOT: Record<number, { az?: number; el?: number }> = { 3: { az: 130, el: 40 }, 5: { az: 120, el: 40 }, 9: { az: 120, el: 42 }, 10: { az: 130, el: 40 }, 11: { az: -125, el: 27 },
  12: { az: 110, el: 42 }, 15: { az: -125, el: 30 }, 16: { az: -125, el: 30 }, 17: { az: 140, el: 50 }, 19: { az: 120, el: 55 } };

/** every lens position of the film looking at its subject: centre, sides and top of frame (houses there are left out) */
const sightLines = (): Ray[] => {
  const out: Ray[] = [];
  for (const s of SHOTS) for (let f = s.a - 8; f < s.b + 8; f += 2) {
    const c = camAt(s.id, Math.max(0, f)), o = V(...c.pos), look = V(...c.look);
    const fw = look.clone().sub(o), len = fw.length();
    fw.normalize();
    const rt = fw.clone().cross(V(0, 1, 0)).normalize(), up = rt.clone().cross(fw);
    const ty = Math.tan((c.fov * Math.PI) / 360), tx = ty * (9 / 16);
    for (const [sx, sy] of [[0, 0], [-0.6, 0], [0.6, 0], [0, 0.6], [0, -0.4]])
      out.push({ o, d: fw.clone().addScaledVector(rt, sx * tx).addScaledVector(up, sy * ty), len, core: sx === 0 && sy === 0 });
  }
  return out;
};

type Mats = Record<string, THREE.Material>;

export class World {
  root = new THREE.Group();
  private pool = new Pool();
  private actors: Actor[] = [];
  private fxs: Fx[] = [];
  private hemi: THREE.HemisphereLight; private sun: THREE.DirectionalLight; private fill: THREE.DirectionalLight;
  private sky: THREE.Mesh; private skyMat: THREE.ShaderMaterial;
  private fog = new THREE.Fog("#bccbec", 25, 420);
  private WU: Record<string, THREE.IUniform>;
  private sunDisc: THREE.Sprite; private sunHalo: THREE.Sprite;
  private sunCache = new Map<number, THREE.Vector3>();
  private cloudMaps: Record<"day" | "golden", THREE.Texture[]>;
  private clouds: THREE.Mesh[] = [];
  private ships: Partial<Record<"new" | "old" | "raised", Ship>> = {};
  private court = new THREE.Group(); private hall = new THREE.Group(); private easel = new THREE.Group(); private salvage = new THREE.Group();
  private frustum = new THREE.Frustum();
  private m4 = new THREE.Matrix4(); private v = new THREE.Vector3(); private sph = new THREE.Sphere();

  constructor(kit: Kit) {
    const R = this.root, M: Mats = {};
    // ---- sky + light ----
    // sky: 5 colour stops by elevation (textures.md 5.2 #5 + depth.md 2/6.5), written as tone-map-inverted linear values
    this.skyMat = new THREE.ShaderMaterial({
      uniforms: { c0: { value: new THREE.Color() }, c1: { value: new THREE.Color() }, c2: { value: new THREE.Color() },
        c3: { value: new THREE.Color() }, c4: { value: new THREE.Color() }, e: { value: new THREE.Vector4() } },
      vertexShader: "varying vec3 vP; void main(){ vP = normalize(position); gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }",
      fragmentShader: `uniform vec3 c0, c1, c2, c3, c4; uniform vec4 e; varying vec3 vP;
        void main(){ float el = asin(clamp(normalize(vP).y, -1.0, 1.0));
          vec3 c = mix(c0, c1, smoothstep(0.0, e.x, el));
          c = mix(c, c2, smoothstep(e.x, e.y, el));
          c = mix(c, c3, smoothstep(e.y, e.z, el));
          c = mix(c, c4, smoothstep(e.z, e.w, el));
          gl_FragColor = vec4(c, 1.0); }`,
      side: THREE.BackSide, depthWrite: false, fog: false,
    });
    this.sky = new THREE.Mesh(new THREE.SphereGeometry(1100, 48, 24), this.skyMat);
    this.sky.renderOrder = -1; this.sky.frustumCulled = false; this.sky.layers.set(NOINK);
    R.add(this.sky);
    this.sunDisc = new THREE.Sprite(new THREE.SpriteMaterial({ map: discTex(), color: new THREE.Color(6.0, 4.4, 2.4), fog: false, depthWrite: false }));
    this.sunHalo = new THREE.Sprite(new THREE.SpriteMaterial({ map: haloTex(), color: new THREE.Color(1, 1, 1), fog: false, depthWrite: false, depthTest: true,
      transparent: true, blending: THREE.AdditiveBlending }));
    this.sunDisc.renderOrder = -0.5; this.sunHalo.renderOrder = 5;
    for (const m of [this.sunDisc, this.sunHalo]) { m.frustumCulled = false; m.layers.set(NOINK); R.add(m); }
    this.hemi = new THREE.HemisphereLight("#cfe6ff", "#6c5c8c", 1.1);
    this.sun = new THREE.DirectionalLight("#fff0d6", 2.6);
    this.sun.castShadow = true;
    this.sun.shadow.mapSize.set(4096, 4096);
    this.fill = new THREE.DirectionalLight("#9fb8ff", 0.35);
    R.add(this.hemi, this.sun, this.sun.target, this.fill, this.fill.target);
    this.cloudMaps = { day: [0, 1, 2, 3].map((k) => cloudHD(k, LOOK.day.cloud)), golden: [0, 1, 2, 3].map((k) => cloudHD(k, LOOK.golden.cloud)) };
    for (let i = 0; i < 9; i++) {
      const a = (i / 9) * Math.PI * 2 + 0.3, d = 620 + (i % 3) * 60;
      const m = new THREE.Mesh(new THREE.PlaneGeometry(1, 1), new THREE.MeshBasicMaterial({ map: this.cloudMaps.day[i % 4], color: new THREE.Color(1.1, 1.1, 1.1), transparent: true, depthWrite: false, fog: false }));
      const w = 130 + (i % 4) * 30;
      m.position.set(Math.cos(a) * d, 120 + (i % 4) * 38, Math.sin(a) * d); m.scale.set(w, w / 2, 1);
      m.layers.set(NOINK);
      this.clouds.push(m); R.add(m);
    }

    // ---- ground, harbour, quay (static batch) ----
    const b = new Batch();
    M.grass = lam("grassHD", () => ({ map: grassHD() }));
    M.cobble = lam("cobbleHD", () => ({ map: cobbleHD() }));
    M.wall = lam("wallHD", () => ({ map: stoneHD("wallHD", ["#c9bcaa", "#bfb19f", "#d1c5b4", "#b8aa97"], "#958776") }));
    M.cope = lam("copeHD", () => ({ map: stoneHD("copeHD", ["#e6dccd", "#ddd3c3", "#ece4d6", "#d6cbba"], "#aea293") }));
    M.wood = lam("wood", () => ({ map: beam() }));
    M.bed = lam("bed", () => ({ map: bed() }));
    b.add(quadUp(-900, 900, -900, -30, 450, 217.5), M.grass); b.add(quadUp(-900, 900, FAR, 900, 450, 187.5), M.grass);
    b.add(quadUp(-160, 160, -39, -30, 80, 2.25, 0.012), M.cobble); b.add(quadUp(-6, 6, -170, -39, 3, 32.75, 0.012), M.cobble);
    b.add(wallQuad(-900, 900, -30, 1), M.wall); b.add(wallQuad(900, -900, FAR, -1), M.wall);
    b.add(boxGeo(V(-600, D0 - 0.05, -30.9), V(600, D0 + 0.14, -29.8), 2), M.cope);
    b.add(quadUp(-900, 900, -30, FAR, 225, 22, -6 - D0), M.bed);
    b.build(R);
    buildTown(R, kit, sightLines());

    // water: its own mesh so the ripples can drift
    // river: depression-angle gradient + sparse marks (textures.md 5.2 #4), sun visibility captured for the bridge shadow
    const wNear = waterNear(), wFar = waterFar();
    for (const t of [wNear, wFar]) { t.colorSpace = THREE.NoColorSpace; t.anisotropy = 16; t.needsUpdate = true; }
    this.WU = {
      wNearC: { value: new THREE.Color() }, wMidC: { value: new THREE.Color() }, wFarC: { value: new THREE.Color() },
      wCrest: { value: new THREE.Color() }, wTrough: { value: new THREE.Color() }, wGlint: { value: new THREE.Color() },
      wShade: { value: new THREE.Vector3(0.5, 0.56, 0.72) }, wNearTex: { value: wNear }, wFarTex: { value: wFar }, wTime: { value: 0 },
    };
    const waterM = new THREE.MeshLambertMaterial({ color: 0xffffff });
    waterM.onBeforeCompile = (sh) => {
      Object.assign(sh.uniforms, this.WU);
      sh.vertexShader = sh.vertexShader
        .replace("#include <common>", "#include <common>\nvarying vec3 vWP;")
        .replace("#include <project_vertex>", "#include <project_vertex>\nvWP = (modelMatrix * vec4(transformed, 1.0)).xyz;");
      sh.fragmentShader = sh.fragmentShader
        .replace("#include <common>", WATER_DECL)
        .replace("#include <map_fragment>", WATER_COL)
        .replace("#include <lights_fragment_begin>", "float sunVis = 1.0;\n" + LFB)
        .replace("#include <lights_fragment_end>", "#include <lights_fragment_end>\n  reflectedLight.directDiffuse = diffuseColor.rgb * mix(wShade, vec3(1.0), sunVis);\n  reflectedLight.indirectDiffuse = vec3(0.0);");
    };
    waterM.customProgramCacheKey = () => "river1";
    const wm = new THREE.Mesh(quadUp(-900, 900, -30, FAR, 1, 1, -D0), waterM);
    wm.receiveShadow = true;
    R.add(wm);

    for (const k of ["new", "old", "raised"] as const) { const s = new Ship(k); this.ships[k] = s; R.add(s.root, s.foam); }

    // ---- court room: panelled walls, tall windows, a long table under the king's portrait ----
    const planks = lam("planksIn", () => ({ map: planksHD(), color: "#c99a72" })), panel = lam("panelIn", () => ({ map: planksHD(), color: "#a8765a", side: THREE.DoubleSide }));
    const plaster = lam("plasterIn", () => ({ color: "#d9bf94", side: THREE.DoubleSide })), dk = lam("darkIn", () => ({ color: "#5a3a2a" })), cloth = lam("clothIn", () => ({ color: "#3f7a5a" }));
    const gold = lam("bannerGold", () => ({ color: "#c9a24e" })), glass = new THREE.MeshBasicMaterial({ color: "#bfe0f6" });
    { const c = new Batch(), W = 6.2, H = 7.4, Z0 = -4, Z1 = 12;
      c.add(quad(V(-W, 0, Z1), V(W, 0, Z1), V(W, 0, Z0), V(-W, 0, Z0), 6, 8), planks);
      c.add(quad(V(-W, 0, Z0), V(W, 0, Z0), V(W, 2.4, Z0), V(-W, 2.4, Z0), 6, 1.2), panel); c.add(quad(V(-W, 2.4, Z0), V(W, 2.4, Z0), V(W, H, Z0), V(-W, H, Z0)), plaster);
      for (const s of [-1, 1]) { c.add(s < 0 ? quad(V(-W, 0, Z1), V(-W, 0, Z0), V(-W, 2.4, Z0), V(-W, 2.4, Z1), 8, 1.2) : quad(V(W, 0, Z0), V(W, 0, Z1), V(W, 2.4, Z1), V(W, 2.4, Z0), 8, 1.2), panel);
        c.add(s < 0 ? quad(V(-W, 2.4, Z1), V(-W, 2.4, Z0), V(-W, H, Z0), V(-W, H, Z1)) : quad(V(W, 2.4, Z0), V(W, 2.4, Z1), V(W, H, Z1), V(W, H, Z0)), plaster); }
      c.add(quad(V(-W, H, Z0), V(W, H, Z0), V(W, H, Z1), V(-W, H, Z1)), panel);
      for (let z = -3; z < 12; z += 2.5) c.add(boxGeo(V(-W, H - 0.45, z), V(W, H, z + 0.4), 0, true), dk);
      c.add(boxGeo(V(-W, 2.34, Z0), V(W, 2.54, Z0 + 0.14)), dk); c.add(boxGeo(V(-W, 0, Z0), V(W, 0.3, Z0 + 0.1)), dk);
      for (const x of [-3.9, 3.9]) { c.add(boxGeo(V(x - 0.95, 2.9, Z0), V(x + 0.95, 6.3, Z0 + 0.12)), dk); c.add(boxGeo(V(x - 0.78, 3.07, Z0), V(x + 0.78, 6.13, Z0 + 0.15)), glass);
        c.add(boxGeo(V(x - 0.05, 3, Z0), V(x + 0.05, 6.2, Z0 + 0.2)), dk); for (const y of [3.9, 4.7, 5.5]) c.add(boxGeo(V(x - 0.8, y, Z0), V(x + 0.8, y + 0.08, Z0 + 0.2)), dk); }
      c.add(boxGeo(V(-2.7, 0, -1.1), V(2.7, 1.0, -0.1)), cloth); c.add(boxGeo(V(-2.85, 1.0, -1.2), V(2.85, 1.1, 0)), dk); c.add(boxGeo(V(-2.72, 0.06, -0.12), V(2.72, 0.16, -0.06)), gold);
      for (const x of [-2.2, 2.2]) { c.add(new THREE.CylinderGeometry(0.05, 0.14, 0.34, 10), gold, new THREE.Matrix4().makeTranslation(x, 1.27, -0.5)); c.add(new THREE.CylinderGeometry(0.045, 0.045, 0.3, 8), lam("wax", () => ({ color: "#f6eeda" })), new THREE.Matrix4().makeTranslation(x, 1.58, -0.5)); }
      c.add(new THREE.CylinderGeometry(0.09, 0.09, 0.3, 10).rotateZ(1.57), dk, new THREE.Matrix4().makeTranslation(0.55, 1.25, -0.35)); c.add(new THREE.CylinderGeometry(0.03, 0.03, 0.5, 8).rotateX(1.57), dk, new THREE.Matrix4().makeTranslation(0.55, 1.22, -0.1));
      c.build(this.court, false); this.court.position.set(...COURT); this.court.updateMatrixWorld(true); }
    // ---- museum hall: dark concrete box, timber cradle, rails, galleries, lamps ----
    { const c = new Batch(), W = 47, D = 38, H = 33, conc = lam("conc", () => ({ map: stoneHD("conc", ["#8f8b94", "#8a8690", "#94909a", "#8c8892"], "#76727c"), side: THREE.DoubleSide })), ceil = lam("ceilH", () => ({ color: "#5d5866", side: THREE.DoubleSide }));
      const beamM = lam("beamH", () => ({ color: "#c08a5c" })), rail = lam("railH", () => ({ color: "#3a3d47" })), floor = lam("floorH", () => ({ map: planksHD(), color: "#a08470" })), lamp = new THREE.MeshBasicMaterial({ color: new THREE.Color(1.9, 1.6, 1.1) });
      c.add(quad(V(-W, 0, D), V(W, 0, D), V(W, 0, -D), V(-W, 0, -D), 30, 24), floor); c.add(quad(V(-W, H, -D), V(W, H, -D), V(W, H, D), V(-W, H, D)), ceil);
      c.add(quad(V(-W, 0, -D), V(W, 0, -D), V(W, H, -D), V(-W, H, -D), 12, 4), conc); c.add(quad(V(W, 0, D), V(-W, 0, D), V(-W, H, D), V(W, H, D), 12, 4), conc);
      c.add(quad(V(-W, 0, D), V(-W, 0, -D), V(-W, H, -D), V(-W, H, D), 10, 4), conc); c.add(quad(V(W, 0, -D), V(W, 0, D), V(W, H, D), V(W, H, -D), 10, 4), conc);
      for (let x = -42; x <= 42; x += 7) c.add(boxGeo(V(x - 0.4, H - 1.8, -D), V(x + 0.4, H, D), 0, true), beamM);
      for (const y of [7.5, 14.5]) { c.add(boxGeo(V(-W, y, -D), V(W, y + 0.5, -D + 5), 0, true), beamM); c.add(boxGeo(V(-W, y, -D), V(-W + 5, y + 0.5, D), 0, true), beamM);
        for (const h of [0.6, 1.1]) { c.add(boxGeo(V(-W + 5, y + 0.5 + h, -D + 4.9), V(W, y + 0.58 + h, -D + 5)), rail); c.add(boxGeo(V(-W + 4.9, y + 0.5 + h, -D + 5), V(-W + 5, y + 0.58 + h, D)), rail); }
        for (let x = -42; x < W; x += 2.5) c.add(boxGeo(V(x, y + 0.5, -D + 4.9), V(x + 0.08, y + 1.6, -D + 5)), rail); for (let z = -33; z < D; z += 2.5) c.add(boxGeo(V(-W + 4.9, y + 0.5, z), V(-W + 5, y + 1.6, z + 0.08)), rail); }
      for (let x = -16; x <= 16; x += 4) for (const s of [-1, 1]) { const hw = halfAt(x, -2.2); c.add(boxGeo(V(x - 0.25, 0, s * hw + (s > 0 ? 0 : -0.5)), V(x + 0.25, 2.6, s * hw + (s > 0 ? 0.5 : 0))), rail); c.add(boxGeo(V(x - 0.25, 0, -hw - 1.2), V(x + 0.25, 0.35, hw + 1.2)), rail); }
      for (let x = -24; x <= 28; x += 2.6) c.add(boxGeo(V(x, 0, 7.4), V(x + 0.09, 1.1, 7.49)), rail); for (const y of [0.62, 1.05]) c.add(boxGeo(V(-24, y, 7.4), V(28.2, y + 0.08, 7.49)), rail);
      for (let x = -35; x <= 35; x += 14) for (const z of [-16, 2, 20]) { c.add(new THREE.ConeGeometry(0.9, 0.9, 16, 1, true), rail, new THREE.Matrix4().makeTranslation(x, H - 3.4, z)); c.add(new THREE.SphereGeometry(0.5, 12, 8), lamp, new THREE.Matrix4().makeTranslation(x, H - 3.8, z)); c.add(boxGeo(V(x - 0.04, H - 3, z - 0.04), V(x + 0.04, H - 1, z + 0.04)), rail); }
      c.build(this.hall, false); this.hall.position.set(...HALL); this.hall.updateMatrixWorld(true); }
    // ---- easel in the park ----
    { const c = new Batch(); for (const x of [-0.75, 0.75]) c.add(new THREE.BoxGeometry(0.1, 3.7, 0.1).rotateZ(x * 0.06).translate(x, 1.8, 0.12), M.wood); c.add(new THREE.BoxGeometry(0.1, 3.5, 0.1).rotateX(-0.3).translate(0, 1.7, 0.75), M.wood);
      c.add(boxGeo(V(-0.96, 0.67, -0.045), V(0.96, 3.3, 0.04)), lam("boardE", () => ({ color: "#8a5a3c" }))); c.add(boxGeo(V(-1.1, 0.56, -0.12), V(1.1, 0.68, 0.2)), M.wood); c.build(this.easel); this.easel.position.set(PARK[0] + 0.5, D0, PARK[2]); this.easel.updateMatrixWorld(true); }
    // ---- 1961: two orange pontoons and the lifting cables ----
    { const c = new Batch(), or = lam("pontoon", () => ({ color: "#d9662f" })), wh = lam("pontoonW", () => ({ color: "#efe6d4" })), ir = lam("cable", () => ({ color: "#3a3d47" }));
      for (const s of [-1, 1]) { const z = 8 + s * 8.8; c.add(boxGeo(V(-19, -1, z - 1.7), V(19, 1.5, z + 1.7)), or); c.add(boxGeo(V(-19.05, 0.75, z - 1.75), V(19.05, 1.0, z + 1.75)), wh);
        for (let x = -16; x <= 16; x += 4) { c.add(new THREE.CylinderGeometry(0.28, 0.28, 0.7, 10), ir, new THREE.Matrix4().makeTranslation(x, 1.8, z - s * 1.2));
          const a = V(x, 2.0, z - s * 1.2), e = V(x, -5, 8 + s * 3.5), g = new THREE.CylinderGeometry(0.07, 0.07, a.distanceTo(e), 6); c.add(g, ir, new THREE.Matrix4().compose(a.clone().add(e).multiplyScalar(0.5), new THREE.Quaternion().setFromUnitVectors(V(0, 1, 0), a.clone().sub(e).normalize()), V(1, 1, 1))); }
        c.add(boxGeo(V(-9, 1.5, z - 1), V(-5.5, 3.9, z + 1)), wh); c.add(boxGeo(V(-9.2, 3.9, z - 1.2), V(-5.3, 4.1, z + 1.2)), or); c.add(boxGeo(V(-8.5, 2.5, z - 1.05), V(-6, 3.3, z + 1.05)), ir); }
      c.build(this.salvage); }
    R.add(this.court, this.hall, this.easel, this.salvage);
  }

  /** camera-relative sun, frozen per shot: the shot's mean view direction turned by az toward screen right, lifted by el */
  private shotSun(id: number, s: ShotDef, L: LightPreset, f: number) {
    const abs = SUN_ABS(id, f);
    if (abs) return V(...abs).normalize();
    let v = this.sunCache.get(id);
    if (v) return v;
    let fx = 0, fz = 0;
    for (let g = s.a; g < s.b; g += 3) {
      const c = camAt(id, g), x = c.look[0] - c.pos[0], z = c.look[2] - c.pos[2], n = Math.hypot(x, z) || 1;
      fx += x / n; fz += z / n;
    }
    const n = Math.hypot(fx, fz) || 1; fx /= n; fz /= n;
    const ss = s as ShotDef & { sunAz?: number; sunEl?: number };
    const az = THREE.MathUtils.degToRad(ss.sunAz ?? SUN_SHOT[id]?.az ?? L.az), el = THREE.MathUtils.degToRad(ss.sunEl ?? SUN_SHOT[id]?.el ?? L.el);
    const hx = fx * Math.cos(az) - fz * Math.sin(az), hz = fz * Math.cos(az) + fx * Math.sin(az); // screen right = (-fz, fx)
    v = new THREE.Vector3(hx * Math.cos(el), Math.sin(el), hz * Math.cos(el)).normalize();
    this.sunCache.set(id, v);
    return v;
  }

  private actor(i: number) { while (this.actors.length <= i) this.actors.push(new Actor(this.root)); return this.actors[i]; }
  private fx(i: number) { while (this.fxs.length <= i) this.fxs.push(new Fx(this.root)); return this.fxs[i]; }

  update(id: number, f: number, cam: THREE.PerspectiveCamera, scene: THREE.Scene) {
    const t = f / FPS, s = SHOTS[id - 1], L = LIGHTS[s.light], pose = shipPose(id, t);
    // ---- camera ----
    const c = camAt(id, f);
    cam.position.set(...c.pos); cam.up.set(0, 1, 0); cam.lookAt(...c.look); cam.rotateZ(c.roll);
    cam.fov = c.fov; cam.near = 0.2; cam.far = 1500; cam.updateProjectionMatrix(); cam.updateMatrixWorld();
    const focus = V(...c.look), dist = cam.position.distanceTo(focus);
    cam.layers.enable(NOINK); // sky, clouds, smoke and sun sprites live on the no-ink layer but are still rendered
    // ---- light rig (lighting.md 9.4): camera-relative sun frozen per shot, two-tone uniforms, shadow fit ----
    const K = LOOK[s.light], sunDir = this.shotSun(id, s, L, f);
    this.hemi.color.set(L.sky); this.hemi.groundColor.set(L.ground); this.hemi.intensity = L.hemiI;
    this.sun.color.set(L.sunCol); this.sun.intensity = L.sunI;
    let Rr = THREE.MathUtils.clamp(dist * 1.15 + 7, 12, 95);
    if (s.light === "golden") Rr = Math.max(Rr, 30); // el 7: 2 m cards throw ~16 m shadows, houses much longer
    this.sun.position.copy(focus).addScaledVector(sunDir, 220); this.sun.target.position.copy(focus);
    const sc = this.sun.shadow.camera;
    sc.left = -Rr; sc.right = Rr; sc.top = Rr; sc.bottom = -Rr; sc.near = 20; sc.far = 480; sc.updateProjectionMatrix();
    this.sun.shadow.bias = L.bias; this.sun.shadow.normalBias = L.normalBias * (Rr / 12);
    this.fill.intensity = 0; // not used by the two-tone shading
    TONE.uLitCol.value.set(...L.lit); TONE.uShadeCol.value.set(...L.shade); TONE.uShadeLift.value.set(...L.lift);
    TONE.uLambert.value = L.lambert; TONE.uSideK.value = L.sideK; TONE.uTerm.value = L.term; TONE.uBounce.value.set(...LOOK[s.light].bounce); TONE.uSat.value = LOOK[s.light].sat;
    CHAR.uCharTint.value.set(...L.charTint); CHAR.uCharShade.value = L.charShade; CHAR.uGrad.value = L.charGrad;
    CHAR.uBodyGrad.value = L.bodyGrad; CHAR.uSideTint.value.set(...L.sideTint);
    // ---- sky, fog (colour = horizon colour, linear fogNear -> fogFar), sun disc + halo, clouds ----
    const su = this.skyMat.uniforms;
    K.sky.c.forEach((h, i) => untone(h, su["c" + i].value));
    const e = K.sky.e.map((deg) => THREE.MathUtils.degToRad(deg));
    su.e.value.set(e[1], e[2], e[3], e[4]);
    this.sky.position.copy(cam.position);
    untone(L.fog, this.fog.color); this.fog.near = L.fogNear; this.fog.far = L.fogFar;
    scene.fog = this.fog; scene.background = null;
    const showSun = s.light === "golden";
    this.sunDisc.visible = this.sunHalo.visible = showSun;
    if (showSun) {
      this.sunDisc.position.copy(cam.position).addScaledVector(sunDir, 900);
      this.sunDisc.scale.setScalar(2 * 900 * Math.tan(THREE.MathUtils.degToRad(1.7)));
      this.sunHalo.position.copy(this.sunDisc.position); this.sunHalo.scale.setScalar(2 * 900 * Math.tan(THREE.MathUtils.degToRad(24)));
      (this.sunHalo.material as THREE.SpriteMaterial).color.set(L.sunDisc).multiplyScalar(1.3);
    }
    for (let i = 0; i < this.clouds.length; i++) {
      const m = this.clouds[i], mat = m.material as THREE.MeshBasicMaterial;
      m.lookAt(cam.position.x, m.position.y, cam.position.z);
      mat.map = this.cloudMaps[s.light][i % 4];
    }
    // ---- river colours (on-screen targets, tone-map-inverted) ----
    const W = this.WU, wc = K.water;
    untone(wc.near, W.wNearC.value); untone(wc.mid, W.wMidC.value); untone(wc.far, W.wFarC.value);
    untone(wc.crest, W.wCrest.value); untone(wc.trough, W.wTrough.value); untone(wc.glint, W.wGlint.value);
    W.wShade.value.set(...wc.shade); W.wTime.value = t;
    // ---- rooms: no sky haze, lamp light ----
    const room = id === 17 || id === 19;
    if (room) { this.fog.near = 400; this.fog.far = 900; const k = id === 19 ? [0.86, 0.78, 0.66] : [0.94, 0.88, 0.78]; TONE.uLitCol.value.multiply(V(k[0], k[1], k[2])); TONE.uShadeCol.value.set(0.5, 0.45, 0.47); }
    for (const m of [this.sky, ...this.clouds]) m.visible = !room;
    this.court.visible = id === 17; this.hall.visible = id === 19; this.easel.visible = id === 16; this.salvage.visible = id === 18;
    // ---- the ship ----
    const show = ![11, 15, 16, 17].includes(id);
    for (const k of ["new", "old", "raised"] as const) {
      const sh = this.ships[k]!, on = show && pose.model === k; sh.root.visible = on; sh.foam.visible = on && id !== 19 && id !== 14 && Math.abs(pose.heel) < 0.42 && pose.y > -1.2;
      if (!on) continue;
      sh.root.position.set(pose.x, pose.y, pose.z); sh.root.rotation.set(pose.heel, pose.yaw, 0, "YXZ");
      sh.foam.position.set(pose.x, 0.04, pose.z + pose.heel * 0.9); sh.foam.scale.set(1, 1, 1 + 0.05 * Math.sin(t * 2.1) + Math.abs(pose.heel) * 0.25);
      sh.pose(t, pose.sails, pose.ports, id === 4 ? 8.55 : undefined);
    }
    // ---- cast + effects ----
    const right = V(0, 0, 0).setFromMatrixColumn(cam.matrixWorld, 0);
    const st = stage(id, t, { pos: cam.position, right });
    this.frustum.setFromProjectionMatrix(this.m4.multiplyMatrices(cam.projectionMatrix, cam.matrixWorldInverse));
    const tint = s.light === "golden" ? "#ffcf9e" : "#ffffff";
    let ai = 0;
    const used: Actor[] = [];
    for (const p of st.places) {
      const sc2 = p.scale ?? 1;
      if (!this.frustum.intersectsSphere(this.sph.set(this.v.set(p.x, p.y + 1.1 * sc2, p.z), 3.5))) continue;
      const a = this.actor(ai++);
      const [w, h, k] = p.size ?? [300, 500, 0.5];
      a.r = this.pool.req(p.key, w, h, k, p.draw);
      a.mesh.visible = true;
      a.mesh.position.set(p.x, p.y, p.z);
      a.mesh.rotation.set(0, p.yaw ?? Math.atan2(cam.position.x - p.x, cam.position.z - p.z), p.roll ?? 0);
      a.mesh.scale.set(p.mirror ? -sc2 : sc2, sc2, sc2);
      if (a.mat.emissiveMap) a.mat.emissive.set(tint); // legacy emissive card until the CHAR agent's cardShade lands
      a.mesh.castShadow = L.actorShadow; // day: soft contact blobs instead (CHAR agent)
      used.push(a);
    }
    for (let i = ai; i < this.actors.length; i++) this.actors[i].mesh.visible = false;
    let fi = 0;
    const fused: Fx[] = [];
    for (const p of st.fx) {
      if (!this.frustum.intersectsSphere(this.sph.set(this.v.set(p.x, p.y, p.z), Math.max(p.w, p.h)))) continue;
      const e = this.fx(fi++);
      e.r = this.pool.req(p.key, p.cw, p.ch, 1, p.draw);
      e.use(!!p.soft);
      e.mesh.visible = true;
      e.mesh.position.set(p.x, p.y, p.z);
      if (p.flat) e.mesh.rotation.set(-Math.PI / 2, 0, p.rot ?? 0);
      else if (p.yaw !== undefined) e.mesh.rotation.set(0, p.yaw, p.rot ?? 0);
      else { e.mesh.quaternion.copy(cam.quaternion); e.mesh.rotateZ(p.rot ?? 0); }
      e.mesh.scale.set(p.w, p.h, 1);
      fused.push(e);
    }
    for (let i = fi; i < this.fxs.length; i++) this.fxs[i].mesh.visible = false;
    this.pool.flush();
    for (const a of used) a.bind();
    for (const e of fused) e.bind();
    return focus;
  }

}

const WATER_DECL = `#include <common>
varying vec3 vWP;
uniform vec3 wNearC, wMidC, wFarC, wCrest, wTrough, wGlint, wShade;
uniform sampler2D wNearTex, wFarTex;
uniform float wTime;`;
const WATER_COL = `
  vec3 wV = vWP - cameraPosition;
  float wd = length(wV);
  float wDep = asin(clamp(-wV.y / wd, 0.0, 1.0));       // depression angle of the view ray
  float wf = 1.0 - smoothstep(0.0, 0.42, wDep);         // 1 at the horizon .. 0 at 24 deg down
  vec3 wc = mix(mix(wNearC, wMidC, smoothstep(0.0, 0.55, wf)), wFarC, smoothstep(0.55, 1.0, wf));
  vec2 wp = vWP.xz + vec2(0.35 * wTime, 0.0);           // slow river along +x
  vec4 mk = mix(texture2D(wNearTex, wp / 8.0), texture2D(wFarTex, wp / 40.0 + 0.37), smoothstep(25.0, 90.0, wd));
  wc = mix(wc, wTrough, mk.g * 0.6);
  wc = mix(wc, wCrest, mk.r * 0.7);
  wc = mix(wc, wGlint, mk.b * (0.3 + 0.5 * wf));
  diffuseColor.rgb = wc;`;

/** horizontal quad facing up at height D0 + dy covering x0..x1, z0..z1 (z0 < z1) */
function quadUp(x0: number, x1: number, z0: number, z1: number, u: number, v: number, dy = 0) {
  const y = D0 + dy, g = new THREE.BufferGeometry();
  g.setAttribute("position", new THREE.Float32BufferAttribute([x0, y, z1, x1, y, z1, x1, y, z0, x0, y, z1, x1, y, z0, x0, y, z0], 3));
  g.setAttribute("normal", new THREE.Float32BufferAttribute([0, 1, 0, 0, 1, 0, 0, 1, 0, 0, 1, 0, 0, 1, 0, 0, 1, 0], 3));
  g.setAttribute("uv", new THREE.Float32BufferAttribute([0, 0, u, 0, u, v, 0, 0, u, v, 0, v], 2));
  return g;
}
/** embankment wall from the river bed to the bank top at z, facing +z (dir 1) or -z (dir -1) */
function wallQuad(x0: number, x1: number, z: number, dir: number) {
  const g = new THREE.BufferGeometry(), y0 = -6, y1 = D0;
  g.setAttribute("position", new THREE.Float32BufferAttribute([x0, y0, z, x1, y0, z, x1, y1, z, x0, y0, z, x1, y1, z, x0, y1, z], 3));
  g.setAttribute("normal", new THREE.Float32BufferAttribute(Array(6).fill([0, 0, dir]).flat(), 3));
  const u = Math.abs(x1 - x0) / 4, v = (y1 - y0) / 4;
  g.setAttribute("uv", new THREE.Float32BufferAttribute([0, 0, u, 0, u, v, 0, 0, u, v, 0, v], 2));
  return g;
}
