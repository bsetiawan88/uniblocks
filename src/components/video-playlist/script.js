/* Video playlist: a list button puts the poster and play button of its video in the player area; a click on the play
	button puts the player in place of them. Nothing is requested from YouTube or Vimeo before that click: the page
	carries the player address in the play button only, and an address of another host is never loaded. */
document.addEventListener('click', ({ target }) => {
	const item = target.closest('.uniblocks-video-playlist__item');
	if (item) {
		const root = item.closest('.uniblocks-video-playlist');
		root.querySelectorAll('.uniblocks-video-playlist__item').forEach((other) => other.removeAttribute('aria-current'));
		item.setAttribute('aria-current', 'true');
		root.querySelector('.uniblocks-video-playlist__stage').replaceChildren(item.nextElementSibling.content.cloneNode(true));
		return;
	}
	const button = target.closest('.uniblocks-video-playlist__play');
	const { uniblocksBlockKind: kind, uniblocksBlockSrc: src, uniblocksBlockTitle: title } = button?.dataset ?? {};
	if (!button || (kind === 'embed' ? !/^https:\/\/(www\.youtube-nocookie\.com\/embed|player\.vimeo\.com\/video)\//.test(src) : kind !== 'file')) return;
	const player = kind === 'file'
		? Object.assign(document.createElement('video'), { src, title, controls: true, autoplay: true, playsInline: true })
		: Object.assign(document.createElement('iframe'), { src, title, allow: 'autoplay; encrypted-media; picture-in-picture', allowFullscreen: true, referrerPolicy: 'strict-origin-when-cross-origin' });
	player.className = 'uniblocks-video-playlist__player';
	button.replaceWith(player);
	player.focus();
});
