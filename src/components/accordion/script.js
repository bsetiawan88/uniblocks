/* Accordion: opening an item closes its siblings unless the root allows multiple open items. */
document.addEventListener('toggle', ({ target }) => {
	if (!target.open || !target.matches('.uniblocks-accordion:not([data-uniblocks-multiple]) > details')) return;
	target.parentElement.querySelectorAll(':scope > details[open]').forEach((item) => {
		if (item !== target) item.open = false;
	});
}, true);
