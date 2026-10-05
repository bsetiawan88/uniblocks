/**
 * Library loader helper (`"helpers": ["library"]`): loads a third-party library only after a click.
 *
 * Markup: print `Html::library('<name>')` on a button: `data-uniblocks-library="<name>"` and
 * `data-uniblocks-src="<url of the bundled file>"`. Optionally `aria-describedby="<id>"` of an
 * `aria-live` element, and `data-uniblocks-error="<message>"` shown there when the load fails.
 * Nothing is requested before the click. A file loads once per URL; only a URL of this site is accepted.
 * When the library is ready the button fires `uniblocks:library` (bubbles to the component root)
 * with `detail.name`; when it fails the button works again, so a second click tries again.
 */
(() => {
	const loads = new Map();
	const load = (url) => {
		if (!loads.has(url)) {
			const script = Object.assign(document.createElement('script'), { src: url });
			loads.set(url, new Promise((resolve, reject) => Object.assign(script, { onload: resolve, onerror: reject })).catch((error) => {
				loads.delete(url);
				script.remove();
				throw error;
			}));
			document.head.append(script);
		}
		return loads.get(url);
	};
	document.addEventListener('click', async ({ target }) => {
		const button = target.closest('[data-uniblocks-library]');
		if (!button || button.disabled) return;
		const url = new URL(button.dataset.uniblocksBlockSrc ?? '', location.href);
		if (url.origin !== location.origin) return;
		const status = document.getElementById(button.getAttribute('aria-describedby') ?? '');
		button.disabled = true;
		if (status) status.textContent = '';
		try {
			await load(url.href);
			button.dispatchEvent(new CustomEvent('uniblocks:library', { bubbles: true, detail: { name: button.dataset.uniblocksBlockLibrary } }));
		} catch {
			button.disabled = false;
			if (status) status.textContent = button.dataset.uniblocksBlockError ?? '';
		}
	});
})();
