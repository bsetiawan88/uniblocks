/* Map: a click on the button puts the map in place of its placeholder. Nothing is requested from Google before that
	click: the button carries the encoded address only, and the map address is built here on the one fixed host. */
document.addEventListener('click', ({ target }) => {
	const button = target.closest('.uniblocks-map__load');
	const query = button?.dataset.uniblocksBlockMap ?? '';
	if (!/^[\w.~%-]+$/.test(query)) return;
	const map = Object.assign(document.createElement('iframe'), {
		className: 'uniblocks-map__embed',
		src: 'https://www.google.com/maps?q=' + query + '&output=embed',
		title: button.dataset.uniblocksBlockTitle ?? '',
		loading: 'lazy',
		referrerPolicy: 'no-referrer-when-downgrade',
	});
	button.closest('.uniblocks-map__placeholder').replaceWith(map);
	map.focus();
});
