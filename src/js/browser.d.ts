// What browsers have and TypeScript does not know of yet, or what WordPress and WooCommerce put on the page.
interface Navigator { readonly connection?: { readonly saveData?: boolean; readonly effectiveType?: string } }
interface Window {
  /** The script runs: what waits to be revealed will be (inc/assets.php takes the waiting back if it is never set). */
  KEKA_ON?: boolean;
  wp?: { data?: { select(store: string): { getCartData?(): { itemsCount: number }; hasFinishedResolution(what: string): boolean } | undefined; subscribe(f: () => void): void } };
}
