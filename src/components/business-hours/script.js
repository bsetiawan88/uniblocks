/* Business hours: marks the rows of today. The day is the visitor's own, read here and not on the server, where a
	cached page would keep the day it was built on. Rows that arrive later, as in an editor preview, are marked too. */
{
	const mark = () => {
		const day = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'][new Date().getDay()];
		document.querySelectorAll(`.uniblocks-business-hours__row[data-uniblocks-day="${day}"]:not(.uniblocks-business-hours__row--today)`).forEach((row) => {
			row.classList.add('uniblocks-business-hours__row--today');
			row.setAttribute('aria-current', 'date');
		});
	};
	mark();
	new MutationObserver(mark).observe(document.documentElement, { childList: true, subtree: true });
}
