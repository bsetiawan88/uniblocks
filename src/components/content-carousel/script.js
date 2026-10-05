/* Content carousel: one dot per slide, counted in the browser because the server never parses the children's HTML. A `display: contents` child (the Elementor slot container) is looked through. */
(() => {
	const build = () => document.querySelectorAll('.uniblocks-content-carousel__dots:empty').forEach((box) => {
		const track = box.parentElement.querySelector('.uniblocks-carousel__track');
		const count = [...track.children].reduce((sum, child) => sum + (getComputedStyle(child).display === 'contents' ? child.children.length : 1), 0);
		for (let i = 0; i < count; i++) {
			const dot = Object.assign(document.createElement('button'), { type: 'button' });
			dot.dataset.uniblocksBlockCarouselDot = i;
			dot.setAttribute('aria-label', box.dataset.uniblocksBlockLabel.replace('%d', i + 1));
			dot.setAttribute('aria-current', String(i === 0));
			box.append(dot);
		}
	});
	document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', build) : build();
})();
