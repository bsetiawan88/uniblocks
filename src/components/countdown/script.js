/* Countdown: ticks every second. Fixed mode counts to a timestamp; per-visitor mode keeps its end time in localStorage (no cookie). The polite summary changes once an hour. */
(() => {
const ends = new WeakMap();
const endOf = (root) => {
	const { uniblocksBlockEnd: fixed, uniblocksBlockDuration: duration } = root.dataset;
	if (fixed) return Date.parse(fixed);
	const key = `uniblocks-countdown:${location.pathname}:${duration}`;
	try {
		const saved = +localStorage.getItem(key);
		if (saved) return saved;
		localStorage.setItem(key, Date.now() + duration * 1000);
	} catch (error) {}
	return Date.now() + duration * 1000;
};
const tick = () =>
	document.querySelectorAll('.uniblocks-countdown:not(.is-expired)').forEach((root) => {
		if (!ends.has(root)) ends.set(root, endOf(root));
		let left = Math.max(0, Math.ceil((ends.get(root) - Date.now()) / 1000));
		const summary = [];
		root.querySelectorAll('[data-uniblocks-unit]').forEach((unit) => {
			const value = Math.floor(left / unit.dataset.uniblocksBlockUnit);
			left -= value * unit.dataset.uniblocksBlockUnit;
			unit.firstElementChild.textContent = String(value).padStart(2, '0');
			summary.push(`${value} ${unit.lastElementChild.textContent}`);
		});
		const hour = Math.floor((ends.get(root) - Date.now()) / 3600000);
		if (root.dataset.hour !== String(hour)) {
			root.dataset.hour = hour;
			root.querySelector('.uniblocks-countdown__summary').textContent = summary.join(', ');
		}
		if (ends.get(root) > Date.now()) return;
		root.classList.add('is-expired');
		root.hidden = root.dataset.uniblocksBlockExpiry === 'hide';
		root.querySelector('.uniblocks-countdown__message')?.removeAttribute('hidden');
		root.querySelector('.uniblocks-countdown__summary').textContent = root.querySelector('.uniblocks-countdown__message')?.textContent ?? '';
	});
tick();
setInterval(tick, 1000);
})();
