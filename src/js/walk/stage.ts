// The hall: where the door, the floor and the front of the runway are, and where everyone stands in the finale.
import { clamp } from '../core';
import { wide, type Look } from './data';

/** Height of the header over the stage. */
const HEAD = 60;
export interface Spot { x: number; y: number; s: number; z: number }
export interface Hall {
  W: number; H: number; phone: boolean;
  /** How fast a model shrinks with distance. */
  depth: number;
  /** Where the front model stands, how tall it is; the vanishing point; the line of the floor. */
  frontX: number; frontH: number; floorY: number; vpX: number; horizonY: number;
  film: { x: number; y: number; w: number; h: number };
  /** The mark on the back wall: the width, and its top left corner. */
  mark: { w: number; x: number; y: number };
  spots: Spot[];
}

/** tall: the height the panel under the models takes on a phone. ar: the proportions of the film. */
export function hall(W: number, H: number, phone: boolean, tall: number, ar: number): Hall {
  const floor = H - tall - 10, vpX = W * .86;
  const at = phone
    ? { depth: 1.12, frontX: W * .36, floorY: floor, horizonY: HEAD + (floor - HEAD) * .36, frontH: (floor - HEAD - 8) * .95 }
    : { depth: .62, frontX: W * .47, floorY: H * .905, horizonY: H * .5, frontH: H * .765 };
  const w = phone ? W * .17 : clamp(W * .15, 150, 250), h = w / ar, m = Math.min(h * (phone ? .95 : 1.4), (at.horizonY - HEAD) * .8);
  return { W, H, phone, vpX, ...at, film: { x: vpX - w / 2, y: at.horizonY - h, w, h }, mark: { w: m, x: vpX - m / 2, y: at.horizonY - m * 1.02 - h * .12 }, spots: [] };
}

/** Where everyone stands in the finale: side by side, whole, the look that closed the show in the middle. */
export function family(G: Hall, looks: Look[], panelRight: number): Spot[] {
  const { W, H, phone } = G, N = looks.length, rows = Math.ceil(N / (phone ? 4 : 9)), tight = phone ? .94 : .86;
  const x0 = phone ? 6 : panelRight + 36, x1 = W - (phone ? 6 : 34), y0 = HEAD + (phone ? 10 : 44), y1 = phone ? G.floorY : H * .84;
  const order = looks.map((look, i) => ({ look, i })), front = Math.floor(N / rows);
  order.splice(N - front + Math.floor(front / 2), 0, ...order.splice(N - 1, 1));
  const spots: Spot[] = [];
  for (let r = 0, at = 0; r < rows; r++) {
    const row = order.slice(at, at += Math.ceil((N - at) / (rows - r))), sum = row.reduce((t, o) => t + wide(o.look), 0);
    const h = Math.min((x1 - x0) / (sum * tight), (y1 - y0) / rows * (rows > 1 ? .97 : .74));
    let x = (x0 + x1) / 2 - sum * h * tight / 2;
    row.forEach((o, k) => {
      const c = wide(o.look) * h * tight, deep = rows === 1 && k % 2 ? .93 : 1;
      spots[o.i] = { x: x + c / 2, y: y0 + (r + 1) * (y1 - y0) / rows - (1 - deep) * h * .6, s: h / G.frontH * deep, z: r * 20 + (deep === 1 ? 10 : 0) };
      x += c;
    });
  }
  return spots;
}
