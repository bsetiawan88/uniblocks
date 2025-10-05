/* Tabs: click selects a tab; arrows, Home and End move between tabs (WAI-ARIA tabs pattern). */
(() => {
const select = (tab) => {
	const root = tab.closest('.uniblocks-tabs');
	root.querySelectorAll(':scope > .uniblocks-tabs__list > [role="tab"]').forEach((item) => {
		const on = item === tab;
		item.setAttribute('aria-selected', on);
		item.tabIndex = on ? 0 : -1;
		root.querySelector(`:scope > [id="${item.getAttribute('aria-controls')}"]`).hidden = !on;
	});
	tab.focus();
};
document.addEventListener('click', ({ target }) => {
	const tab = target.closest('.uniblocks-tabs [role="tab"]');
	if (tab) select(tab);
});
document.addEventListener('keydown', (event) => {
	const tab = event.target.closest?.('.uniblocks-tabs [role="tab"]');
	const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key];
	if (!tab || (!step && event.key !== 'Home' && event.key !== 'End')) return;
	const tabs = [...tab.parentElement.children];
	const index = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (tabs.indexOf(tab) + step + tabs.length) % tabs.length;
	event.preventDefault();
	select(tabs[index]);
});
})();
