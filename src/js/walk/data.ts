// What the block writes into the page (template-parts/blocks/walk.php).

/** A file, its width and height. */
export type Cut = [src: string, width: number, height: number];
export interface Size { id: number; attr: string; value: string; label: string; stock: boolean }
export interface Piece { id: number; name: string; url: string; price: string; img: Cut | null; quick?: boolean; simple?: boolean; sizes?: Size[] }
export interface Look { name: string; cut: Cut; link: string; collection: string; season: string; pieces: Piece[] }
export interface Films { desktop?: string; mobile?: string }
export interface Show { looks?: Look[]; film?: Films; shop?: boolean; finale?: boolean; title?: string; link?: { url: string; text: string } }

/** Width to height. */
export const wide = (l: Look): number => l.cut[1] / l.cut[2];
