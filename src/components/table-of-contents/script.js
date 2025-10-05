/* Table of contents: lists the headings of the container (levels from `data-uniblocks-levels`), gives a heading
	without an id one, and shows the component only when there is a heading. A link moves the focus to its heading. */
(() => {
const slug = (text) => text.toLowerCase().trim().replace(/[^\p{L}\p{N}]+/gu, '-').replace(/^-|-$/g, '') || 'section';
// The text a heading shows and reads: parts hidden from assistive technology (the rotating words of an animated headline) are left out.
const label = (heading) => {
	const copy = heading.cloneNode(true);
	copy.querySelectorAll('[aria-hidden="true"]').forEach((node) => node.remove());
	return copy.textContent.replace(/\s+/g, ' ').trim();
};
const build = () =>
	document.querySelectorAll('.uniblocks-table-of-contents').forEach((root) => {
		const [min, max] = root.dataset.uniblocksBlockLevels.split('-').map(Number);
		let scope = document.body;
		try { scope = document.querySelector(root.dataset.uniblocksBlockContainer) ?? scope; } catch { /* an invalid selector lists the whole page */ }
		const headings = [...scope.querySelectorAll(Array.from({ length: max - min + 1 }, (_, i) => `h${min + i}`).join())].filter((heading) => !root.contains(heading) && !heading.closest('[aria-hidden="true"]') && label(heading));
		root.querySelector('ol').replaceChildren(...headings.map((heading) => {
			if (!heading.id) {
				const base = slug(label(heading));
				let id = base;
				for (let n = 2; document.getElementById(id); n++) id = `${base}-${n}`;
				heading.id = id;
			}
			const link = Object.assign(document.createElement('a'), { className: 'uniblocks-table-of-contents__link', href: '#' + encodeURIComponent(heading.id), textContent: label(heading) });
			const item = document.createElement('li');
			item.style.setProperty('--uniblocks-toc-level', heading.tagName[1] - min);
			item.append(link);
			return item;
		}));
		root.hidden = !headings.length;
	});
document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', build) : build();
document.addEventListener('click', ({ target }) => {
	const link = target.closest('.uniblocks-table-of-contents__link');
	const heading = link && document.getElementById(decodeURIComponent(link.hash.slice(1)));
	if (!heading) return;
	heading.tabIndex = -1;
	heading.focus({ preventScroll: true });
});
})();
