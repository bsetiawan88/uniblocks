/**
 * Carousel helper (`"helpers": ["carousel"]`, which loads the in-view helper too).
 *
 * Markup: a root `.uniblocks-carousel` with `data-uniblocks-in-view` holding a track
 * `.uniblocks-carousel__track` (`tabindex="0"`, each child a slide), optional buttons
 * `[data-uniblocks-carousel="prev|next"]` and dots `[data-uniblocks-carousel-dot="<index>"]`,
 * and optionally `data-uniblocks-autoplay="<ms>"` on the root.
 * The track scrolls by CSS scroll snap; the helper sets `aria-current` on the dot of the slide in view
 * and `disabled` on a button at an end. Autoplay starts when the root first enters the viewport and
 * pauses on hover, on focus and in a hidden tab; it never runs under `prefers-reduced-motion`.
 */
(() => {
	const reduce = matchMedia('(prefers-reduced-motion: reduce)');
	const TRACK = '.uniblocks-carousel__track';
	// A direct child with `display: contents` (the Elementor slot container) is looked through: its children are the slides.
	const slides = (track) => [...track.children].flatMap((child) => (getComputedStyle(child).display === 'contents' ? [...child.children] : [child]));
	const end = (track) => track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
	const current = (track) => end(track) && track.scrollLeft > 0 ? slides(track).length - 1 : slides(track).reduce((best, slide, i, all) => (Math.abs(slide.offsetLeft - track.scrollLeft) < Math.abs(all[best].offsetLeft - track.scrollLeft) ? i : best), 0);
	const go = (track, index) => slides(track)[index] && track.scrollTo({ left: slides(track)[index].offsetLeft });
	const update = (root) => {
		const track = root.querySelector(TRACK);
		if (!track) return;
		const at = current(track);
		root.querySelectorAll('[data-uniblocks-carousel-dot]').forEach((dot) => dot.setAttribute('aria-current', String(+dot.dataset.uniblocksBlockCarouselDot === at)));
		root.querySelectorAll('[data-uniblocks-carousel="prev"]').forEach((button) => (button.disabled = track.scrollLeft <= 0));
		root.querySelectorAll('[data-uniblocks-carousel="next"]').forEach((button) => (button.disabled = end(track)));
	};
	const autoplay = (root) => {
		const ms = parseInt(root.dataset.uniblocksBlockAutoplay, 10);
		const track = root.querySelector(TRACK);
		if (!(ms > 0) || !track || reduce.matches) return;
		let paused = false;
		for (const [type, value] of [['mouseenter', true], ['mouseleave', false], ['focusin', true], ['focusout', false]]) root.addEventListener(type, () => (paused = value));
		const timer = setInterval(() => {
			if (!root.isConnected) return clearInterval(timer);
			if (!paused && !document.hidden && !reduce.matches) go(track, end(track) ? 0 : current(track) + 1);
		}, ms);
	};

	document.addEventListener('click', (event) => {
		const control = event.target.closest('[data-uniblocks-carousel], [data-uniblocks-carousel-dot]');
		const track = control?.closest('.uniblocks-carousel')?.querySelector(TRACK);
		if (!track) return;
		const { uniblocksBlockCarousel: step, uniblocksBlockCarouselDot: dot } = control.dataset;
		go(track, dot !== undefined ? +dot : current(track) + (step === 'next' ? 1 : -1));
	});
	document.addEventListener('keydown', (event) => {
		if (!event.target.matches?.(TRACK) || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
		event.preventDefault();
		go(event.target, current(event.target) + (event.key === 'ArrowRight' ? 1 : -1));
	});
	// The scroll event does not bubble, so it is caught in the capture phase.
	document.addEventListener('scroll', ({ target }) => target.matches?.(TRACK) && update(target.closest('.uniblocks-carousel')), { capture: true, passive: true });
	document.addEventListener('uniblocks:in-view', ({ target }) => {
		if (!target.matches('.uniblocks-carousel')) return;
		update(target);
		autoplay(target);
	});
})();
