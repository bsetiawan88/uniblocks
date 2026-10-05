/* Video: a click on the play button of a YouTube or Vimeo video puts the player in place of the poster. Nothing is
	requested from either host before that click: the button carries "<provider>:<video id>" only (Vimeo with
	":<hash>" for an unlisted video), and the player address is built here from a fixed host and an id of that form. */
document.addEventListener('click', ({ target }) => {
	const hosts = { youtube: 'https://www.youtube-nocookie.com/embed/', vimeo: 'https://player.vimeo.com/video/' };
	const button = target.closest('.uniblocks-video__play');
	const [, provider, id, hash] = /^(youtube|vimeo):([\w-]+)(?::([\da-fA-F]+))?$/.exec(button?.dataset.uniblocksBlockVideo ?? '') ?? [];
	if (!provider) return;
	const player = Object.assign(document.createElement('iframe'), {
		className: 'uniblocks-video__player',
		src: hosts[provider] + id + '?autoplay=1' + (hash ? '&h=' + hash : ''),
		title: button.dataset.uniblocksBlockTitle ?? '',
		allow: 'autoplay; encrypted-media; picture-in-picture',
		allowFullscreen: true,
		referrerPolicy: 'strict-origin-when-cross-origin',
	});
	button.replaceWith(player);
	player.focus();
});
