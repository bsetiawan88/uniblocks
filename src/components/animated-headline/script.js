/* Animated headline: once in view the active word advances every 2.5 s; hovering the headline pauses it; reduced motion keeps the first word. */
(() => {
const step = (root) => {
	if (!root.isConnected || root.matches(':hover')) return;
	const words = [...root.querySelectorAll('.uniblocks-animated-headline__word')];
	const next = words[(words.findIndex((word) => word.classList.contains('is-active')) + 1) % words.length];
	words.forEach((word) => word.classList.toggle('is-active', word === next));
};
document.addEventListener('uniblocks:in-view', ({ target }) => {
	if (target.matches('.uniblocks-animated-headline') && !matchMedia('(prefers-reduced-motion: reduce)').matches) setInterval(step, 2500, target);
});
})();
