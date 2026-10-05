/**
 * Sticky helper (feature `sticky`): `.uniblocks-sticky--top|bottom` sticks through CSS alone; this marks the
 * element `is-stuck` once it is pinned after the page moved, the only hook a component may style (for example a nav
 * bar that turns solid while stuck). An element that merely sits at a viewport edge on load is not stuck: a top one
 * needs `scrollY > 0`, a bottom one needs the page not to be at its end. One scroll (passive) and one resize listener
 * coalesce through a single animation frame.
 */
(() => {
	const TOP = '.uniblocks-sticky--top';
	const BOTTOM = '.uniblocks-sticky--bottom';
	const EDGE = 1;
	const edge = (element, side) => parseFloat(getComputedStyle(element)[side]) || 0;
	const scrolledFromStart = () => window.scrollY > 0;
	const scrolledToEnd = () => document.documentElement.scrollHeight - (window.scrollY + window.innerHeight) <= EDGE;
	const update = () => {
		const moved = scrolledFromStart();
		const end = scrolledToEnd();
		document.querySelectorAll(TOP).forEach((element) => element.classList.toggle('is-stuck', moved && element.getBoundingClientRect().top <= edge(element, 'top') + EDGE));
		document.querySelectorAll(BOTTOM).forEach((element) => element.classList.toggle('is-stuck', !end && element.getBoundingClientRect().bottom >= window.innerHeight - edge(element, 'bottom') - EDGE));
	};
	let frame = 0;
	const schedule = () => {
		frame ||= requestAnimationFrame(() => {
			frame = 0;
			update();
		});
	};
	window.addEventListener('scroll', schedule, { passive: true });
	window.addEventListener('resize', schedule);
	requestAnimationFrame(update);
})();
