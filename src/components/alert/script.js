/* Alert: the dismiss button hides its box. */
document.addEventListener('click', ({ target }) => {
	const alert = target.closest('.uniblocks-alert__dismiss')?.closest('.uniblocks-alert');
	if (alert) alert.hidden = true;
});
