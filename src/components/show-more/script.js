/* Show more: the button appears only when the content is taller than its collapsed height, and toggles it. */
(() => {
const sync = () =>
	document.querySelectorAll('.uniblocks-show-more').forEach((root) => {
		const content = root.firstElementChild;
		const button = root.lastElementChild;
		if (button.getAttribute('aria-expanded') === 'true') return;
		button.hidden = content.scrollHeight <= content.clientHeight + 1;
		root.classList.toggle('is-collapsible', !button.hidden);
	});
document.addEventListener('click', ({ target }) => {
	const button = target.closest('.uniblocks-show-more__button');
	if (!button) return;
	const root = button.parentElement;
	const open = button.getAttribute('aria-expanded') !== 'true';
	button.setAttribute('aria-expanded', open);
	button.textContent = root.dataset[open ? 'uniblocksBlockLess' : 'uniblocksBlockMore'];
	root.classList.toggle('is-open', open);
});
document.addEventListener('DOMContentLoaded', sync);
window.addEventListener('load', sync);
window.addEventListener('resize', sync);
new MutationObserver(sync).observe(document.documentElement, { childList: true, subtree: true });
})();
