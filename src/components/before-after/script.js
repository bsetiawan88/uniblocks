/* Before / after: the range input moves the reveal line through a custom property. */
document.addEventListener('input', ({ target }) => {
	if (target.matches('.uniblocks-before-after__range')) target.closest('.uniblocks-before-after').style.setProperty('--uniblocks-before-after-position', `${target.value}%`);
});
