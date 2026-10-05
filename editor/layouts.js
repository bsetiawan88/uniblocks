/**
 * The sidebar "Import template" of the post editor (also in the Options menu): the layouts Gutenberg can write
 * (GET uniblocks/v1/layouts), and on a pick that layout's blocks (GET .../layouts/<name>, nothing saved) appended
 * at the end of the post. The CSS of their section designs, which the canvas only holds for saved posts, goes into
 * the canvas as one <style> until the next load. A whole-page layout also puts the page on the canvas template when the
 * page can use it. A page another builder owns (Elementor or Beaver Builder: their editor hides the blocks and their
 * page replaces them) is handed back to the block editor after a confirm: Beaver's layout block removed, or Elementor's
 * copy of its layout removed and its mode switched off and saved, then the editor reloaded, as Elementor's own "Edit with
 * WordPress" does. PluginSidebar is read from the wp.editor global at run time: importing @wordpress/editor would load
 * wp-editor in the widgets screen too, where it must not run.
 */
import apiFetch from '@wordpress/api-fetch';
import { icon } from './icon';
import { parse } from '@wordpress/blocks';
import { Button, Notice, SearchControl, Spinner } from '@wordpress/components';
import { dispatch, select, subscribe, useSelect } from '@wordpress/data';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { registerPlugin } from '@wordpress/plugins';

const { PluginSidebar, PluginSidebarMoreMenuItem } = window.wp.editor ?? {};
const NAME = 'uniblocks-layouts';
const PATH = '/uniblocks/v1/layouts';
const BUILDERS = { elementor: 'Elementor', beaver: 'Beaver Builder' };
let css = '';

// Keep the inserted sections' CSS in the canvas (the iframe's document, the page's when the canvas is not framed), again after the canvas is rebuilt.
const paint = () => {
	const doc = document.querySelector('iframe[name="editor-canvas"]')?.contentDocument ?? document;
	const style = doc.getElementById(NAME);
	if (!doc.head || style?.textContent === css) return;
	(style ?? doc.head.appendChild(Object.assign(doc.createElement('style'), { id: NAME }))).textContent = css;
};

const addCss = (more) => {
	if (!more || css.includes(more)) return;
	if (!css) subscribe(paint);
	css += more;
	paint();
};

function Library() {
	const [list, setList] = useState(null);
	const [search, setSearch] = useState('');
	const [busy, setBusy] = useState('');
	const [error, setError] = useState('');
	useEffect(() => void apiFetch({ path: `${PATH}?builder=gutenberg` }).then(setList, (e) => setList([]) || setError(e.message)), []);
	const insert = (name) => {
		setBusy(name);
		setError('');
		apiFetch({ path: `${PATH}/${name}?builder=gutenberg&post=${select('core/editor').getCurrentPostId()}` })
			.then((layout) => {
				const owners = layout.owners.map((slug) => BUILDERS[slug] ?? slug).join(', ');
				/* translators: %s: page builder names. */
				if (owners && !window.confirm(sprintf(__('This page is built with %s, which hides these blocks. Import the template into the WordPress editor instead? The builder layout stays saved in that builder, but its copy here is replaced and it is no longer shown.', 'uniblocks'), owners))) return;
				const blocks = dispatch('core/block-editor');
				const editor = dispatch('core/editor');
				addCss(layout.css);
				// Without the other builder's copy of its layout in the post content: all of it for Elementor, Beaver's layout block.
				if (layout.owners.length) blocks.resetBlocks([...select('core/block-editor').getBlocks().filter((block) => !layout.owners.includes('elementor') && 'fl-builder/layout' !== block.name), ...parse(layout.fragment)]);
				else blocks.insertBlocks(parse(layout.fragment));
				if (select('core/editor').getEditorSettings().availableTemplates?.[layout.page.template]) editor.editPost({ template: layout.page.template });
				if (!layout.owners.includes('elementor')) return;
				editor.editPost({ gutenberg_elementor_mode: false });
				return editor.savePost().then(() => window.location.reload());
			})
			.catch((e) => setError(e.message))
			.finally(() => setBusy(''));
	};
	const term = search.toLowerCase();
	return (
		<div style={{ padding: 16 }}>
			{error && <Notice status="error" isDismissible={false}>{error}</Notice>}
			<SearchControl label={__('Search layouts', 'uniblocks')} value={search} onChange={setSearch} />
			{!list ? <Spinner /> : list.filter((layout) => `${layout.title} ${layout.category}`.toLowerCase().includes(term)).map((layout) => (
				<Button key={layout.name} onClick={() => insert(layout.name)} disabled={!!busy} style={{ display: 'block', width: '100%', height: 'auto', padding: 0, marginBottom: 16, textAlign: 'left' }}>
					{layout.thumbnail && <img src={layout.thumbnail} alt="" loading="lazy" style={{ display: 'block', width: '100%' }} />}
					{layout.title} {busy === layout.name && <Spinner />}
				</Button>
			))}
		</div>
	);
}

// Only in an editor that edits a post (a numeric id): the site editor's templates have string ids.
if (PluginSidebar) registerPlugin(NAME, {
	render: () => Number.isInteger(useSelect((s) => s('core/editor').getCurrentPostId(), [])) && (
		<>
			<PluginSidebarMoreMenuItem target={NAME} icon={icon}>{__('Import template', 'uniblocks')}</PluginSidebarMoreMenuItem>
			<PluginSidebar name={NAME} title={__('Import template', 'uniblocks')} icon={icon}><Library /></PluginSidebar>
		</>
	),
});
