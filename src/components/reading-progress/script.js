/* Reading progress: the bar scales with the share of the page scrolled; one passive listener, updates in animation frames. */
(() => {
const sync = () => {
	const max = document.documentElement.scrollHeight - innerHeight;
	const share = max > 0 ? Math.min(1, Math.max(0, scrollY / max)) : 0;
	document.querySelectorAll('.uniblocks-reading-progress').forEach((root) => {
		root.setAttribute('aria-valuenow', Math.round(share * 100));
		root.firstElementChild.style.transform = `scaleX(${share})`;
	});
};
let frame = 0;
const queue = () => (frame ||= requestAnimationFrame(() => ((frame = 0), sync())));
addEventListener('scroll', queue, { passive: true });
addEventListener('resize', queue);
document.addEventListener('DOMContentLoaded', sync);
})();
