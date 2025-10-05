/* Code block: shows the copy button when the clipboard exists, copies the code and says so in the live region. */
(() => {
const sync = () => navigator.clipboard && document.querySelectorAll('.uniblocks-code-block__copy[hidden]').forEach((button) => (button.hidden = false));
document.addEventListener('click', ({ target }) => {
	const button = target.closest('.uniblocks-code-block__copy');
	const root = button?.closest('.uniblocks-code-block');
	if (!root) return;
	navigator.clipboard.writeText(root.querySelector('code').textContent).then(() => {
		const status = root.querySelector('.uniblocks-code-block__status');
		status.textContent = root.dataset.uniblocksBlockCopied;
		setTimeout(() => (status.textContent = ''), 2000);
	});
});
document.addEventListener('DOMContentLoaded', sync);
new MutationObserver(sync).observe(document.documentElement, { childList: true, subtree: true });
})();
