/**
 * In-view helper (`"helpers": ["in-view"]`).
 *
 * Markup: `data-uniblocks-in-view="<threshold>"` on an element (0 to 1, default 0.25).
 * Once the element enters the viewport it gets the class `is-in-view` and fires `uniblocks:in-view`
 * (bubbles) once, then it is no longer watched. Elements added later (builder previews) are found too.
 * An element with the class `uniblocks-entrance` (feature `entrance`, helper `motion`) first gets `is-entrance-ready`,
 * which is what hides it, so it stays visible without JavaScript or for a user who reduces motion.
 */
(() => {
	const SELECTOR = '[data-uniblocks-in-view]';
	const watched = new WeakSet();
	const observers = {};
	const mark = (element) => {
		element.classList.add('is-in-view');
		element.dispatchEvent(new CustomEvent('uniblocks:in-view', { bubbles: true }));
	};
	const observer = (threshold) =>
		(observers[threshold] ??= new IntersectionObserver((entries, self) =>
			entries.forEach(({ isIntersecting, target }) => {
				if (!isIntersecting) return;
				self.unobserve(target);
				mark(target);
			}), { threshold }));
	const scan = () =>
		document.querySelectorAll(SELECTOR).forEach((element) => {
			if (watched.has(element)) return;
			watched.add(element);
			element.classList.toggle('is-entrance-ready', element.classList.contains('uniblocks-entrance'));
			if ('IntersectionObserver' in window) observer(parseFloat(element.dataset.uniblocksBlockInView) || 0.25).observe(element);
			else mark(element);
		});
	scan();
	new MutationObserver(scan).observe(document.documentElement, { childList: true, subtree: true });
})();
