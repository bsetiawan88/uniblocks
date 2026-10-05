/* Data table: adds sort buttons to the header cells and a search field with a live row count, once per table. */
(() => {
const init = (root) => {
	root.dataset.ready = '1';
	const table = root.querySelector('table');
	const body = table.tBodies[0];
	const rows = [...body.rows];
	const count = document.createElement('span');
	count.className = 'uniblocks-data-table__count';
	count.setAttribute('role', 'status');
	const label = root.dataset.uniblocksBlockSearch;
	if (label) {
		const input = document.createElement('input');
		input.type = 'search';
		input.placeholder = input.ariaLabel = label;
		input.className = 'uniblocks-data-table__search';
		input.addEventListener('input', () => {
			const term = input.value.toLowerCase();
			const shown = rows.filter((row) => (row.hidden = !row.textContent.toLowerCase().includes(term))).length;
			count.textContent = root.dataset.uniblocksBlockCount.replace('%d', rows.length - shown);
		});
		root.prepend(input, count);
	}
	if (root.hasAttribute('data-uniblocks-sortable'))
		table.querySelectorAll('thead th').forEach((th, column) => {
			const button = document.createElement('button');
			button.type = 'button';
			button.className = 'uniblocks-data-table__sort';
			button.textContent = th.textContent;
			th.replaceChildren(button);
			button.addEventListener('click', () => {
				const dir = th.ariaSort === 'ascending' ? -1 : 1;
				table.querySelectorAll('thead th').forEach((other) => other.removeAttribute('aria-sort'));
				th.ariaSort = dir > 0 ? 'ascending' : 'descending';
				rows.sort((a, b) => dir * a.cells[column].textContent.localeCompare(b.cells[column].textContent, undefined, { numeric: true })).forEach((row) => body.append(row));
			});
		});
};
const sync = () => document.querySelectorAll('.uniblocks-data-table:not([data-ready])').forEach(init);
document.addEventListener('DOMContentLoaded', sync);
new MutationObserver(sync).observe(document.documentElement, { childList: true, subtree: true });
})();
