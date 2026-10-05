/**
 * Lightbox helper (`"helpers": ["lightbox"]`).
 *
 * Markup: a link `<a href="<image>" data-uniblocks-lightbox="<group>">` (optional `data-uniblocks-caption`).
 * With `data-uniblocks-lightbox-template="<id>"` the dialog shows a clone of the content of that `<template>` instead.
 * Previous and next walk the links of the same group on the page. One native <dialog> is made on first use:
 * `showModal()` keeps the focus inside (on an `[autofocus]` element of the content, else on Close) and the page inert, Escape closes it and the focus returns to the link.
 * The button labels come from `window.uniblocksBlockLightbox` ({ close, previous, next }).
 */
(() => {
	const labels = { close: 'Close', previous: 'Previous', next: 'Next', ...window.uniblocksBlockLightbox };
	let dialog, stage, caption, opener, group, at;
	const build = () => {
		dialog = document.createElement('dialog');
		dialog.className = 'uniblocks-lightbox';
		dialog.innerHTML = '<div class="uniblocks-lightbox__stage"></div><p class="uniblocks-lightbox__caption"></p>' + [['close', '×'], ['previous', '‹'], ['next', '›']].map(([action, glyph]) => `<button type="button" data-uniblocks-lightbox-action="${action}" aria-label="${labels[action]}">${glyph}</button>`).join('');
		[stage, caption] = [dialog.children[0], dialog.children[1]];
		dialog.addEventListener('close', () => {
			stage.replaceChildren();
			opener?.focus();
		});
		dialog.addEventListener('click', ({ target }) => {
			const action = target.closest('[data-uniblocks-lightbox-action]')?.dataset.uniblocksBlockLightboxAction;
			if (action === 'close' || target === dialog) dialog.close();
			else if (action) show(at + (action === 'next' ? 1 : -1));
		});
		dialog.addEventListener('keydown', (event) => {
			if (event.key === 'Escape') (event.preventDefault(), dialog.close());
			else if (group.length > 1 && ['ArrowLeft', 'ArrowRight'].includes(event.key) && !event.target.matches('input, textarea, select')) show(at + (event.key === 'ArrowRight' ? 1 : -1));
		});
		document.body.append(dialog);
	};
	const show = (index) => {
		at = (index + group.length) % group.length;
		const link = group[at];
		const template = document.getElementById(link.dataset.uniblocksBlockLightboxTemplate ?? '');
		stage.replaceChildren(template?.tagName === 'TEMPLATE' ? template.content.cloneNode(true) : Object.assign(new Image(), { src: link.href, alt: link.querySelector('img')?.alt ?? '' }));
		caption.textContent = link.dataset.uniblocksBlockCaption ?? '';
		dialog.querySelectorAll('[data-uniblocks-lightbox-action="previous"], [data-uniblocks-lightbox-action="next"]').forEach((button) => (button.hidden = group.length < 2));
		if (!dialog.open) (dialog.showModal(), (stage.querySelector('[autofocus]') ?? dialog.querySelector('[data-uniblocks-lightbox-action="close"]')).focus());
	};
	document.addEventListener('click', (event) => {
		const link = event.target.closest('a[data-uniblocks-lightbox]');
		if (!link || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey) return;
		event.preventDefault();
		if (!dialog) build();
		opener = link;
		group = [...document.querySelectorAll('a[data-uniblocks-lightbox]')].filter((other) => other.dataset.uniblocksBlockLightbox === link.dataset.uniblocksBlockLightbox);
		show(group.indexOf(link));
	});
})();
