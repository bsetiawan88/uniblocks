/**
 * Elementor editor: the "Import template" button of the top bar's tools menu (`elementorV2.editorAppBar.toolsMenu`, Elementor 4.4.2)
 * opens a dialog of the layouts Elementor can write (GET uniblocks/v1/layouts?builder=elementor, fetched on the first open):
 * thumbnail, title, a search over title and category. A pick fetches that layout's elements for the current document
 * (GET .../layouts/<name>?builder=elementor&post=<id>, nothing saved) and inserts them with Elementor's own
 * `document/elements/import` command; the user saves. On a page with content it first asks, as Beaver Builder's template
 * picker does, with its wording and its primary Cancel (back to the list, nothing fetched): replace the existing layout
 * (after Beaver's warning, `document/elements/empty` first, its own undo step) or append the template at the end.
 * A whole-page layout also sets the page settings of its response (`page`: Elementor's canvas, title hidden), which
 * Elementor applies by reloading its preview.
 */
(() => {
	const { apiFetch, i18n: { __ } } = wp;
	const PATH = '/uniblocks/v1/layouts';
	const el = (tag, props = {}, ...children) => {
		const node = Object.assign(document.createElement(tag), props);
		node.append(...children);
		return node;
	};
	const search = el('input', { type: 'search', className: 'uniblocks-layouts__search', placeholder: __('Search layouts', 'uniblocks') });
	const error = el('p', { className: 'uniblocks-layouts__error' });
	const grid = el('div', { className: 'uniblocks-layouts__grid' });
	const close = el('button', { type: 'button', className: 'uniblocks-layouts__close eicon-close', title: __('Close', 'uniblocks') });
	const dialog = el('dialog', { className: 'uniblocks-layouts' }, el('header', {}, el('h2', {}, __('Import template', 'uniblocks')), close), search, error, grid);
	const action = (value, label, className = '') => el('button', { value, className: `uniblocks-layouts__action ${className}`, autofocus: !value }, label);
	const choice = el('dialog', { className: 'uniblocks-layouts uniblocks-layouts--choice' }, el('form', { method: 'dialog' }, el('h2', {}, __('What would you like to do?', 'uniblocks')), action('replace', __('Replace Existing Layout', 'uniblocks')), action('append', __('Append New Layout', 'uniblocks')), action('', __('Cancel', 'uniblocks'), 'is-primary')));
	let list = null;
	let picked = null;
	close.onclick = () => dialog.close();
	search.oninput = () => grid.querySelectorAll('button').forEach((card) => (card.hidden = !card.dataset.search.includes(search.value.toLowerCase())));

	const insert = (layout, replace = false) => {
		error.textContent = '';
		dialog.classList.add('is-busy');
		apiFetch({ path: `${PATH}/${layout.name}?builder=elementor&post=${elementor.documents.getCurrent().id}` })
			.then((data) => {
				if (replace) $e.run('document/elements/empty', { force: true });
				$e.run('document/elements/import', { model: new Backbone.Model({ title: data.title }), data: { content: data.fragment }, options: {} });
				if (Object.keys(data.page).length) $e.run('document/elements/settings', { container: elementor.documents.getCurrent().container, settings: data.page, options: { external: true } });
				dialog.close();
			})
			.catch((e) => (error.textContent = e.message))
			.finally(() => dialog.classList.remove('is-busy'));
	};

	// Beaver's choice (FLBuilder._requestTemplateInsert): only for a page with content; Escape or Cancel inserts nothing.
	const ask = (layout) => {
		if (!elementor.elements.length) return insert(layout);
		picked = layout;
		choice.returnValue = '';
		choice.showModal();
	};
	choice.onclose = () => {
		const replace = 'replace' === choice.returnValue;
		if ('append' === choice.returnValue || (replace && window.confirm(__('Warning! Changing the template will replace your existing layout. Do you really want to do this?', 'uniblocks')))) insert(picked, replace);
	};

	const card = (layout) => {
		const button = el('button', { type: 'button', className: 'uniblocks-layouts__card', onclick: () => ask(layout) }, layout.thumbnail ? el('img', { src: layout.thumbnail, alt: '', loading: 'lazy' }) : '', el('span', {}, layout.title), el('small', {}, layout.category));
		button.dataset.search = `${layout.title} ${layout.category}`.toLowerCase();
		return button;
	};

	const open = () => {
		dialog.isConnected || document.body.append(dialog, choice);
		dialog.showModal();
		if (list) return;
		grid.replaceChildren(__('Loading…', 'uniblocks'));
		list = apiFetch({ path: `${PATH}?builder=elementor` }).then(
			(layouts) => grid.replaceChildren(...layouts.map(card)),
			(e) => (list = null) || grid.replaceChildren() || (error.textContent = e.message)
		);
	};

	const CubeIcon = (props) => wp.element.createElement('span', { ...props, className: ['uniblocks-cube-icon', props.className].filter(Boolean).join(' ') });
	elementorV2.editorAppBar.toolsMenu.registerAction({ id: 'uniblocks-layouts', priority: 7, useProps: () => ({ title: __('Import template', 'uniblocks'), icon: CubeIcon, onClick: open }) });
})();
