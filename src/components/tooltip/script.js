/* Tooltip: a click trigger toggles its tip (class `is-open`); Escape (also over a hovered tip, WCAG 1.4.13) and a click elsewhere close every open tip. */
(() => {
const closeAll = (except) => document.querySelectorAll('.uniblocks-tooltip.is-open').forEach((tip) => tip !== except && tip.classList.remove('is-open'));
document.addEventListener('click', ({ target }) => {
	const root = target.closest('.uniblocks-tooltip--click');
	closeAll(root);
	if (root && target.closest('.uniblocks-tooltip__trigger')) root.classList.toggle('is-open');
});
document.addEventListener('keydown', ({ key }) => {
	if (key !== 'Escape') return;
	closeAll();
	document.querySelectorAll('.uniblocks-tooltip--hover:is(:hover, :focus-within)').forEach((tip) => tip.classList.add('is-dismissed'));
});
for (const type of ['mouseleave', 'focusout']) document.addEventListener(type, ({ target }) => target.closest?.('.uniblocks-tooltip')?.classList.remove('is-dismissed'), true);
})();
