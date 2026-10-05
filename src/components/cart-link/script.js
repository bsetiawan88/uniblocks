/* Cart link: after WooCommerce's classic added_to_cart / removed_from_cart (jQuery) or the blocks' wc-blocks_store_sync_required (window, fired by the mini-cart and cart blocks on every Store API change) the count and subtotal are read from a fresh copy of this page; wc-cart-fragments is never used. */
(() => {
const links = () => document.querySelectorAll('.uniblocks-cart-link');
let timer;
// The page's URL without WooCommerce's action parameters, or the fetch would run them again (?add-to-cart adds the product once more).
const url = () => {
	const next = new URL(location.href);
	['add-to-cart', 'quantity', 'remove_item', 'undo_item', 'removed_item', '_wpnonce'].forEach((key) => next.searchParams.delete(key));
	return next;
};
const refresh = () => fetch(url(), { credentials: 'same-origin' })
	.then((response) => response.text())
	.then((html) => {
		const fresh = new DOMParser().parseFromString(html, 'text/html').querySelectorAll('.uniblocks-cart-link');
		links().forEach((link, i) => link.querySelectorAll('[data-uniblocks-cart]').forEach((part) => {
			const next = fresh[i]?.querySelector(`[data-uniblocks-cart="${part.dataset.uniblocksBlockCart}"]`);
			if (next) part.innerHTML = next.innerHTML;
		}));
	})
	.catch(() => {});
// One change can fire several of these events (the jQuery bridge, then the data store sync), so they share one fetch.
const queue = () => (clearTimeout(timer), timer = setTimeout(refresh, 100));
document.addEventListener('DOMContentLoaded', () => links().length && (window.addEventListener('wc-blocks_store_sync_required', queue), window.jQuery?.(document.body).on('added_to_cart removed_from_cart', queue)));
})();
