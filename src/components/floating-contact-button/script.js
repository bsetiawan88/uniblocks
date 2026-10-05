/* Floating contact button: the toggle opens and closes the list of links (`aria-expanded`); Escape and a click elsewhere close it. */
(() => {
const set = (root, open) => {
	root.querySelector('.uniblocks-floating-contact-button__toggle').setAttribute('aria-expanded', open);
	root.querySelector('.uniblocks-floating-contact-button__list').hidden = !open;
};
document.addEventListener('click', ({ target }) => {
	const root = target.closest('.uniblocks-floating-contact-button');
	document.querySelectorAll('.uniblocks-floating-contact-button').forEach((other) => other !== root && set(other, false));
	if (target.closest('.uniblocks-floating-contact-button__toggle')) set(root, root.querySelector('.uniblocks-floating-contact-button__toggle').getAttribute('aria-expanded') !== 'true');
});
document.addEventListener('keydown', ({ key, target }) => {
	const root = target.closest('.uniblocks-floating-contact-button');
	if (key !== 'Escape' || !root) return;
	set(root, false);
	root.querySelector('.uniblocks-floating-contact-button__toggle').focus();
});
})();
