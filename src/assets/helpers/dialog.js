/**
 * Dialog helper (`"helpers": ["dialog"]`).
 *
 * Markup: a native `<dialog class="uniblocks-dialog" id="<id>">` that stays in the page (never cloned, so ids and the scripts of its content keep working).
 * Openers: `[data-uniblocks-dialog-open="<id>"]` and any `a[href="#<id>"]` of the page; closers: `[data-uniblocks-dialog-close]` inside the dialog,
 * and any in-page link (`a[href^="#"]`) inside it, which still navigates (a menu link to a section of the page).
 * Optional auto open, on the dialog: `data-uniblocks-dialog-delay="<s>"`, `data-uniblocks-dialog-scroll="<percent>"`, `data-uniblocks-dialog-exit`
 * (the pointer leaves the top of the window, fine pointers only) and `data-uniblocks-dialog-repeat="always|session|days:<n>"` (default `always`), remembered
 * in the visitor's browser only (`sessionStorage` / `localStorage` key `uniblocks-popup-<id>`, or `uniblocks-popup-<path>#<id>`
 * when the dialog also has `data-uniblocks-dialog-page`, for a generated id that repeats on other pages). Templates omit these attributes in a builder preview.
 * `showModal()` keeps the page inert; Escape, a click on the backdrop and a closer shut it, and the focus returns to the opener without scrolling
 * (the `close` event comes after an in-page link has moved the page).
 * A closer without text gets the label of `window.uniblocksBlockDialog` ({ close }).
 */
(() => {
	const labels = { close: 'Close', ...window.uniblocksBlockDialog };
	const openers = new WeakMap();
	const open = (dialog, opener = document.activeElement) => dialog.open || (openers.set(dialog, opener), dialog.showModal(), dialog.querySelectorAll('[data-uniblocks-dialog-close]:empty:not([aria-label])').forEach((button) => button.setAttribute('aria-label', labels.close)));
	document.addEventListener('click', (event) => {
		const opener = event.target.closest('[data-uniblocks-dialog-open], a[href^="#"]');
		const dialog = opener && document.getElementById(opener.dataset.uniblocksBlockDialogOpen ?? opener.getAttribute('href').slice(1));
		if (dialog?.matches('dialog.uniblocks-dialog') && !event.defaultPrevented) return event.preventDefault(), open(dialog, opener);
		const shown = event.target.closest('dialog.uniblocks-dialog');
		const box = shown?.getBoundingClientRect();
		if (shown && (event.target.closest('[data-uniblocks-dialog-close], a[href^="#"]') || (event.target === shown && (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom)))) shown.close();
	});
	// Escape is handled here (the Elementor editor frame swallows the native `cancel`); preventing it keeps the native one from also closing an outer dialog.
	document.addEventListener('keydown', (event) => {
		const shown = event.key === 'Escape' && event.target.closest?.('dialog.uniblocks-dialog[open]');
		if (shown) event.preventDefault(), shown.close();
	});
	document.addEventListener('close', ({ target }) => target.matches?.('dialog.uniblocks-dialog') && openers.get(target)?.focus?.({ preventScroll: true }), true);
	// Auto open, once per page view, and only as often as `repeat` allows; storage that is blocked counts as never shown.
	document.querySelectorAll('dialog.uniblocks-dialog[id]').forEach((dialog) => {
		const { uniblocksBlockDialogDelay: delay, uniblocksBlockDialogScroll: scroll, uniblocksBlockDialogExit: exit, uniblocksBlockDialogRepeat: repeat = 'always' } = dialog.dataset;
		const key = 'uniblocks-popup-' + (dialog.hasAttribute('data-uniblocks-dialog-page') ? location.pathname + '#' : '') + dialog.id;
		const days = repeat.startsWith('days:') && parseInt(repeat.slice(5), 10) * 864e5;
		const store = repeat === 'session' ? 'sessionStorage' : days ? 'localStorage' : '';
		const read = () => { try { return store ? window[store].getItem(key) : null; } catch { return null; } };
		if (repeat === 'session' ? read() : days && Date.now() - read() < days) return;
		let done = false;
		const auto = () => done || document.querySelector('dialog[open]') || ((done = true), open(dialog), store && (() => { try { window[store].setItem(key, String(Date.now())); } catch {} })());
		if (delay !== undefined) setTimeout(auto, parseFloat(delay) * 1000 || 0);
		if (scroll !== undefined) addEventListener('scroll', function seen() { if (scrollY >= ((document.documentElement.scrollHeight - innerHeight) * parseFloat(scroll)) / 100) removeEventListener('scroll', seen), auto(); }, { passive: true });
		if (exit !== undefined && matchMedia('(pointer: fine)').matches) document.addEventListener('mouseout', (event) => !event.relatedTarget && event.clientY <= 0 && auto());
	});
})();
