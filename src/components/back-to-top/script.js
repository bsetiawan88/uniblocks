/* Back to top: shows the button after its offset (class `is-visible`); a click scrolls to the top and focuses the page start. */
(() => {
const sync = () =>
	document.querySelectorAll('.uniblocks-back-to-top').forEach((button) =>
		button.classList.toggle('is-visible', window.scrollY > (parseInt(button.dataset.uniblocksBlockOffset, 10) || 0)));
let frame = 0;
window.addEventListener('scroll', () => (frame ||= requestAnimationFrame(() => ((frame = 0), sync()))), { passive: true });
document.addEventListener('DOMContentLoaded', sync);
document.addEventListener('click', ({ target }) => {
	if (!target.closest('.uniblocks-back-to-top')) return;
	window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
	document.body.setAttribute('tabindex', '-1');
	document.body.focus({ preventScroll: true });
});
})();
