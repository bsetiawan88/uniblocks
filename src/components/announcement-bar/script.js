/* Announcement bar: a bar the visitor closed stays closed; the choice is kept in localStorage under a hash of its text (no cookie). */
(() => {
const KEY = 'uniblocks-announcement-';
const closed = (bar) => {
	try { return !!localStorage.getItem(KEY + bar.dataset.uniblocksBlockKey); } catch { return false; }
};
const hide = () => document.querySelectorAll('.uniblocks-announcement-bar[data-uniblocks-key]').forEach((bar) => (bar.hidden = closed(bar)));
document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', hide) : hide();
document.addEventListener('click', ({ target }) => {
	const bar = target.closest('.uniblocks-announcement-bar__close')?.closest('.uniblocks-announcement-bar');
	if (!bar) return;
	bar.hidden = true;
	try { localStorage.setItem(KEY + bar.dataset.uniblocksBlockKey, '1'); } catch { /* storage blocked: closed for this page only */ }
});
})();
