/* Mini cart: the cart link opens the drawer (a native dialog: Escape and focus return are the browser's); a click on the backdrop or the close button closes it. After WooCommerce's added_to_cart / removed_from_cart or the blocks' wc-blocks_store_sync_required the cart list is read from a fresh copy of this page; wc-cart-fragments is never used. */
(() => {
const roots = () => document.querySelectorAll('.uniblocks-mini-cart');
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
		const fresh = new DOMParser().parseFromString(html, 'text/html').querySelectorAll('.uniblocks-mini-cart');
		roots().forEach((root, i) => {
			const next = fresh[i]?.querySelector('.widget_shopping_cart_content');
			if (next) root.querySelector('.widget_shopping_cart_content').innerHTML = next.innerHTML;
		});
	})
	.catch(() => {});
const queue = () => (clearTimeout(timer), timer = setTimeout(refresh, 100));
document.addEventListener('click', (event) => {
	const root = event.target.closest('.uniblocks-mini-cart');
	const dialog = root?.querySelector('dialog');
	if (!dialog) return;
	if (event.target.closest('.uniblocks-cart-link__link')) (event.preventDefault(), dialog.showModal());
	else if (event.target === dialog || event.target.closest('.uniblocks-mini-cart__close')) dialog.close();
});
document.addEventListener('DOMContentLoaded', () => roots().length && (window.addEventListener('wc-blocks_store_sync_required', queue), window.jQuery?.(document.body).on('added_to_cart removed_from_cart', queue)));
})();
