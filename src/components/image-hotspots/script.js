/* Image hotspots: one popover open at a time; a click elsewhere or Escape closes it. */
(() => {
const close = (except) => document.querySelectorAll('.uniblocks-image-hotspots__button[aria-expanded="true"]').forEach((button) => {
	if (button === except) return;
	button.setAttribute('aria-expanded', false);
	button.nextElementSibling.hidden = true;
});
document.addEventListener('click', ({ target }) => {
	const button = target.closest('.uniblocks-image-hotspots__button');
	if (!target.closest('.uniblocks-image-hotspots__popover')) close(button);
	if (!button) return;
	const open = button.getAttribute('aria-expanded') !== 'true';
	button.setAttribute('aria-expanded', open);
	button.nextElementSibling.hidden = !open;
});
document.addEventListener('keydown', ({ key, target }) => {
	if (key !== 'Escape') return;
	const button = target.closest?.('.uniblocks-image-hotspots__point')?.querySelector('.uniblocks-image-hotspots__button');
	close();
	button?.focus();
});
})();
