/* Navigation menu: a button next to each link that has a submenu, a toggle below the breakpoint; Escape closes and returns the focus to the button. */
(() => {
const roots = '.uniblocks-navigation-menu';
const setup = (root) => {
	const icon = root.querySelector('template')?.innerHTML ?? '';
	root.querySelectorAll('.menu-item-has-children > a').forEach((link) => {
		const button = Object.assign(document.createElement('button'), { type: 'button', className: 'uniblocks-navigation-menu__sub-toggle', innerHTML: icon });
		button.setAttribute('aria-expanded', 'false');
		button.setAttribute('aria-label', root.dataset.uniblocksBlockSubmenuLabel);
		link.after(button);
	});
	if (+root.dataset.uniblocksBlockBreakpoint) {
		const query = matchMedia(`(max-width: ${root.dataset.uniblocksBlockBreakpoint}px)`);
		const sync = () => root.classList.toggle('is-mobile', query.matches);
		query.addEventListener('change', sync);
		sync();
	}
};
const set = (button, open) => {
	button.setAttribute('aria-expanded', open);
	(button.closest('li') ?? button.closest(roots)).classList.toggle('is-open', open);
};
const closeAll = (root) => root.querySelectorAll('[aria-expanded="true"]').forEach((button) => set(button, false));
document.addEventListener('DOMContentLoaded', () => document.querySelectorAll(roots).forEach(setup));
document.addEventListener('click', ({ target }) => {
	const button = target.closest?.('.uniblocks-navigation-menu__toggle, .uniblocks-navigation-menu__sub-toggle');
	if (button) set(button, button.getAttribute('aria-expanded') !== 'true');
	document.querySelectorAll(roots).forEach((root) => root.contains(target) || closeAll(root));
});
document.addEventListener('keydown', ({ key, target }) => {
	const root = target.closest?.(roots);
	if (key !== 'Escape' || !root) return;
	const open = [...root.querySelectorAll('[aria-expanded="true"]')].filter((button) => button.closest('li')?.contains(target) || !button.closest('li'));
	closeAll(root);
	open.at(-1)?.focus();
});
})();
