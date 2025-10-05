/* Image accordion: a click (or keyboard activation) opens a panel and closes its siblings. */
document.addEventListener('click', ({ target }) => {
	const button = target.closest('.uniblocks-image-accordion__button');
	if (!button) return;
	button.closest('.uniblocks-image-accordion').querySelectorAll('.uniblocks-image-accordion__item').forEach((item) => {
		const open = item === button.parentElement;
		item.classList.toggle('is-open', open);
		item.querySelector('.uniblocks-image-accordion__button').setAttribute('aria-expanded', open);
	});
});
