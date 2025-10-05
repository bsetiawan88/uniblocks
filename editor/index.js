/**
 * One generic Gutenberg editor script for every component.
 *
 * The server registration supplies title, category and attributes, the icon is the plugin's cube (Brand::icon()); this
 * adds the sidebar controls built from the schema (style properties in the
 * Styles tab, the others in Settings; a panel only when it has controls) and
 * a server-rendered preview. A slot component (`slot`) shows its children instead: inner blocks, saved as
 * `<InnerBlocks.Content />` and handed to its template as `$content`.
 */
import { InnerBlocks, InspectorControls, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { getBlockType, registerBlockType, updateCategory } from '@wordpress/blocks';
import { PanelBody } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useEffect, useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import DefaultServerSideRender from '@wordpress/server-side-render';
import { Field } from './fields';
import { icon } from './icon';
import './layouts';

const { components } = window.uniblocksBlock;

// The default export is the component; fall back to the module's named member where it is not.
const ServerSideRender = DefaultServerSideRender.ServerSideRender ?? DefaultServerSideRender;

// The preview is live, so keep links inside it from navigating the editor away.
const blockLinks = (event) => event.target.closest('a') && event.preventDefault();

// Keep the <details> opened or closed in the canvas that way when a new server-rendered preview replaces them.
// Returns the ref of the element holding the preview. Items are told apart by their position in the block.
function useKeptDetails() {
	const ref = useRef();
	useEffect(() => {
		const root = ref.current;
		const all = () => [...root.querySelectorAll('details')];
		const seen = new WeakSet();
		const kept = {};
		let initial = [];

		// New preview markup: note the state the server gave each item, then put the kept states back; a kept state
		// the server now gives itself is dropped, so it cannot override a later change of the server's. Setting
		// `open` changes an attribute only, so it never brings this child-list observer back.
		const restore = () => {
			const items = all();
			if (items.every((item) => seen.has(item))) return;
			initial = items.map((item) => item.open);
			items.forEach((item, index) => {
				seen.add(item);
				if (kept[index] === item.open) delete kept[index];
				else if (index in kept) item.open = kept[index];
			});
		};

		// A toggle by the user, by the component's script or by restore(): keep the state of an item while it
		// differs from the server's. This only reads, so the component's script always has the last word.
		const remember = ({ target }) => {
			const index = all().indexOf(target);
			if (index < 0) return;
			if (target.open === initial[index]) delete kept[index];
			else kept[index] = target.open;
		};

		const observer = new root.ownerDocument.defaultView.MutationObserver(restore);
		restore();
		observer.observe(root, { childList: true, subtree: true });
		root.addEventListener('toggle', remember, true);
		return () => {
			observer.disconnect();
			root.removeEventListener('toggle', remember, true);
		};
	}, []);
	return ref;
}

// The sidebar controls: style properties (those with a `cssVar`) in the Styles tab, the engine features' (those with a `feature`) in Link & effects, the others in Settings.
function Controls({ name, attributes, setAttributes }) {
	const fields = (match) => components[name].properties.filter(match).map((prop) => <Field key={prop.name} prop={prop} value={attributes[prop.name]} onChange={(value) => setAttributes({ [prop.name]: value })} />);
	const contentFields = fields((prop) => !prop.cssVar && !prop.feature);
	const styleFields = fields((prop) => !!prop.cssVar && !prop.feature);
	const featureFields = fields((prop) => !!prop.feature);
	return (
		<>
			{contentFields.length > 0 && (
				<InspectorControls>
					<PanelBody title={__('Settings', 'uniblocks')}>{contentFields}</PanelBody>
				</InspectorControls>
			)}
			{featureFields.length > 0 && (
				<InspectorControls>
					<PanelBody title={__('Link & effects', 'uniblocks')} initialOpen={false}>
						{featureFields}
					</PanelBody>
				</InspectorControls>
			)}
			{styleFields.length > 0 && (
				<InspectorControls group="styles">
					<PanelBody title={__('Style', 'uniblocks')}>{styleFields}</PanelBody>
				</InspectorControls>
			)}
		</>
	);
}

function Edit(props) {
	const ref = useKeptDetails();
	// A core Query Loop item (postId context) or else the edited post gives the preview its current post (the site editor has a template id, a string: no post_id, the newest post stands in).
	const edited = useSelect((select) => select('core/editor')?.getCurrentPostId(), []);
	const id = props.context?.postId ?? edited;
	return (
		<>
			<Controls {...props} />
			<div {...useBlockProps({ ref })} onClickCapture={blockLinks}>
				<ServerSideRender block={props.name} attributes={props.attributes} httpMethod="POST" urlQueryArgs={Number.isInteger(id) ? { post_id: id } : undefined} />
			</div>
		</>
	);
}

// A slot block: the root class, the component title and its children, open and inline (inner blocks cannot come from ServerSideRender).
function SlotEdit(props) {
	const root = 'uniblocks-' + props.name.split('/')[1];
	return (
		<div {...useBlockProps({ className: root })}>
			<Controls {...props} />
			<small>{getBlockType(props.name)?.title}</small>
			<div {...useInnerBlocksProps({ className: 'uniblocks-slot' })} />
		</div>
	);
}

updateCategory('uniblocks', { icon });
Object.keys(components).forEach((name) => registerBlockType(name, { icon: <span dangerouslySetInnerHTML={{ __html: components[name].icon }} />, ...(components[name].slot ? { edit: SlotEdit, save: () => <InnerBlocks.Content /> } : { edit: Edit, save: () => null }) }));
