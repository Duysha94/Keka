// Where two parts of the page, each in a file of its own, have to agree.

/** The menu sheet of a phone; the header puts the real thing here. */
export const menu = { close(): void {} };

let tell = (): void => {};
/** The film runs, or there is none to wait for. */
export const film = { ready: new Promise<void>(r => { tell = r; }), now: (): void => tell() };
