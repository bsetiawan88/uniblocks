/* Counter: the server prints the end value; once in view the number counts from the start to it (skipped under reduced motion). */
(() => {
const format = (value, separator) => (separator ? value.toLocaleString(document.documentElement.lang || undefined) : String(value));
document.addEventListener('uniblocks:in-view', ({ target }) => {
	if (!target.matches('.uniblocks-counter') || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
	const { uniblocksBlockStart: from, uniblocksBlockEnd: to, uniblocksBlockDuration: duration, uniblocksBlockSeparator: separator } = target.dataset;
	const out = target.querySelector('.uniblocks-counter__value');
	const final = out.textContent;
	const begin = performance.now();
	const frame = (now) => {
		const share = Math.min(1, (now - begin) / duration);
		out.textContent = share < 1 ? format(Math.round(+from + (to - from) * share), separator) : final;
		if (share < 1) requestAnimationFrame(frame);
	};
	if (+duration > 0) requestAnimationFrame(frame);
});
})();
