/**
 * Tooltip helper (feature `tooltip`, `Features::wrap()`): the bubble opens through CSS on hover and focus; this adds
 * Escape to hide it (`is-dismissed` until the pointer or focus leaves) and a tap on touch screens (`is-open`, closed
 * by a tap elsewhere).
 */
(() => {
	const TIP = '.uniblocks-has-tip';
	const each = (selector, callback) => document.querySelectorAll(selector).forEach(callback);
	document.addEventListener('keydown', (event) => {
		if ('Escape' !== event.key) return;
		each(`${TIP}:is(:hover, :focus-within, .is-open)`, (tip) => tip.classList.remove('is-open') || tip.classList.add('is-dismissed'));
	});
	['mouseleave', 'focusout'].forEach((type) => document.addEventListener(type, (event) => {
		const tip = event.target.closest?.(TIP);
		if (tip && !tip.contains(event.relatedTarget)) tip.classList.remove('is-dismissed');
	}, true));
	document.addEventListener('pointerdown', (event) => {
		if ('touch' !== event.pointerType) return;
		const open = event.target.closest?.(TIP);
		each(`${TIP}.is-open`, (tip) => tip !== open && tip.classList.remove('is-open'));
		open?.classList.toggle('is-open');
	});
})();
