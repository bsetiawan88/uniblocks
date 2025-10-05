/* Filterable gallery: a category button hides the other items; hidden items also leave the lightbox group. */
document.addEventListener('click', ({ target }) => {
	const button = target.closest('.uniblocks-filterable-gallery [data-uniblocks-filter]');
	if (!button) return;
	const root = button.closest('.uniblocks-filterable-gallery');
	root.querySelectorAll('[data-uniblocks-filter]').forEach((other) => other.setAttribute('aria-pressed', other === button));
	root.querySelectorAll('[data-uniblocks-category]').forEach((item) => {
		const show = !button.dataset.uniblocksBlockFilter || item.dataset.uniblocksBlockCategory === button.dataset.uniblocksBlockFilter;
		item.hidden = !show;
		if (show) item.dataset.uniblocksBlockLightbox = item.dataset.uniblocksBlockGroup;
		else delete item.dataset.uniblocksBlockLightbox;
	});
});
