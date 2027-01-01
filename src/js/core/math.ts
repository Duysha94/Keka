export const clamp = (v: number, a: number, b: number): number => Math.max(a, Math.min(b, v));
export const pad = (n: number): string => String(n).padStart(2, '0');
/** Slow, fast, slow. */
export const ease = (t: number): number => (t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
/** How far something has come towards its aim in dt milliseconds, the same at any frame rate. */
export const near = (dt: number, speed: number): number => 1 - Math.exp(-dt * speed);
