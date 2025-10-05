/**
 * Sidebar controls generated from a component's property schema.
 */
import apiFetch from '@wordpress/api-fetch';
import { ColorPaletteControl, MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import { BaseControl, Button, ComboboxControl, DateTimePicker, Dropdown, Flex, PanelBody, RangeControl, FormTokenField, SearchControl, SelectControl, Spinner, TextareaControl, TextControl, ToggleControl } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';

// Opt-in props of the current control styles; no-ops once they are the default.
const noMargin = { __nextHasNoMarginBottom: true };
const sized = { ...noMargin, __next40pxDefaultSize: true };

// A stored link or image as an object, whatever was stored.
const record = (value) => (value && typeof value === 'object' ? value : {});

// Paint and viewBox of each group of the icon file, as inline styles so that the editor's button styles cannot repaint an icon.
const groups = {
	stroke: { viewBox: '0 0 24 24', style: { fill: 'none', stroke: 'currentColor', strokeWidth: 2, strokeLinecap: 'round', strokeLinejoin: 'round' } },
	fill: { viewBox: '0 0 24 24', style: { fill: 'currentColor' } },
	material: { viewBox: '0 -960 960 960', style: { fill: 'currentColor' } },
};

// The icon file as a list of { name, group, markup } sorted by name, fetched once, when a picker first needs it. A failed fetch (an HTTP error included) gives no icons and is tried again on the next need.
let iconFile;
const loadIcons = () =>
	(iconFile ??= fetch(window.uniblocksBlock.iconsUrl)
		.then((response) => (response.ok ? response.json() : Promise.reject(response.status)))
		.then((file) => Object.keys(groups).flatMap((group) => Object.entries(file[group] ?? {}).map(([name, markup]) => ({ name, group, markup }))).sort((a, b) => (a.name < b.name ? -1 : 1)))
		.catch(() => {
			iconFile = undefined;
			return [];
		}));

// An icon of the file as an element. The markup is the plugin's own, built from an allow-list of shapes and attributes.
const drawIcon = ({ group, markup }) => <svg viewBox={groups[group].viewBox} width="24" height="24" style={groups[group].style} dangerouslySetInnerHTML={{ __html: markup }} />;

// Control map: property type => control. A new type is one entry here.
const controls = {
	text: ({ prop, value, onChange }) => <TextControl {...sized} label={prop.label} help={prop.help} value={value ?? ''} onChange={onChange} />,
	richtext: ({ prop, value, onChange }) => <TextareaControl {...noMargin} label={prop.label} help={__('Basic HTML is allowed.', 'uniblocks')} value={value ?? ''} onChange={onChange} />,
	code: ({ prop, value, onChange }) => <TextareaControl {...noMargin} label={prop.label} rows={8} style={{ fontFamily: 'monospace' }} help={__('Basic HTML is allowed.', 'uniblocks')} value={value ?? ''} onChange={onChange} />,
	boolean: ({ prop, value, onChange }) => <ToggleControl {...noMargin} label={prop.label} checked={!!value} onChange={onChange} />,
	select: ({ prop, value, onChange }) => <SelectControl {...sized} label={prop.label} value={value} options={prop.options} onChange={onChange} />,
	color: ({ prop, value, onChange }) => <ColorPaletteControl label={prop.label} value={value} enableAlpha={false} onChange={(color) => onChange(color ?? '')} />,
	repeater: (props) => <Repeater {...props} />,
	// A slider when the range is bounded, a number input otherwise; the fixed unit shows in the label and an emptied input clears the value. Without a default, the slider can be reset to no value.
	number: ({ prop, value, onChange }) => {
		const shared = { ...sized, label: prop.unit ? `${prop.label} (${prop.unit})` : prop.label, min: prop.min, max: prop.max, step: prop.step, onChange: (next) => onChange(next === '' || next === undefined ? undefined : Number(next)) };
		return prop.min !== undefined && prop.max !== undefined ? <RangeControl {...shared} value={Number.isFinite(value) ? value : undefined} initialPosition={prop.default ?? prop.min} allowReset={prop.default === undefined} /> : <TextControl {...shared} type="number" value={value ?? ''} />;
	},
	link: ({ prop, value, onChange }) => {
		const link = record(value);
		const set = (key) => (next) => onChange({ ...link, [key]: next });
		return (
			<Flex direction="column">
				<TextControl {...sized} type="url" label={prop.label} value={link.url ?? ''} onChange={set('url')} />
				<ToggleControl {...noMargin} label={__('Open in new tab', 'uniblocks')} checked={!!link.newTab} onChange={set('newTab')} />
				<ToggleControl {...noMargin} label={__('Add nofollow', 'uniblocks')} checked={!!link.nofollow} onChange={set('nofollow')} />
			</Flex>
		);
	},
	image: (props) => <MediaPicker {...props} types={['image']} pick={({ id, url, alt }) => ({ id, url, alt })} empty={{ id: 0, url: '', alt: '' }} select={__('Select image', 'uniblocks')} preview={({ url, alt }) => <img src={url} alt={alt ?? ''} style={{ maxWidth: '100%', height: 'auto' }} />} />,
	// A file of the media library of the property's kind (`mime`: video or audio), shown by its file name.
	media: (props) => <MediaPicker {...props} types={[props.prop.mime]} pick={({ id, url }) => ({ id, url })} empty={{ id: 0, url: '' }} select={__('Select file', 'uniblocks')} preview={({ url }) => <code style={{ wordBreak: 'break-all' }}>{url.split('/').pop()}</code>} />,
	icon: (props) => <IconPicker {...props} />,
	gallery: (props) => <GalleryPicker {...props} />,
	// Stored as `Y-m-d H:i`, the site's local time without a zone; the picker speaks `Y-m-dTH:i:s`.
	'date-time': (props) => <DateTimeField {...props} />,
	// A product id, 0 for the current product.
	product: (props) => <ProductPicker {...props} />,
	// An object of the site from `window.uniblocksBlock.pick` (Sources): one value, or a list of them when `multiple`.
	pick: (props) => <Pick {...props} />,
};

export const Field = (props) => controls[props.prop.type]?.(props) ?? null;

// The media library picker of `image` and `media`: the chosen file as `preview` draws it, a button opening the library on the `types` of file and one emptying the value. `pick` keeps the stored keys of the chosen file.
function MediaPicker({ prop, value, onChange, types, pick, empty, select, preview }) {
	const file = record(value);
	return (
		<BaseControl {...noMargin} label={prop.label}>
			<MediaUploadCheck>
				<MediaUpload
					allowedTypes={types}
					value={file.id}
					onSelect={(media) => onChange(pick(media))}
					render={({ open }) => (
						<Flex direction="column" align="flex-start">
							{file.url && preview(file)}
							<Flex justify="flex-start">
								<Button variant="secondary" onClick={open}>
									{file.url ? __('Replace', 'uniblocks') : select}
								</Button>
								{file.url && (
									<Button variant="tertiary" isDestructive onClick={() => onChange(empty)}>
										{__('Remove', 'uniblocks')}
									</Button>
								)}
							</Flex>
						</Flex>
					)}
				/>
			</MediaUploadCheck>
		</BaseControl>
	);
}

// The images of the media library as a thumbnail grid, picked in one library session (`multiple`, `gallery`) and stored as { id, url, alt } per image.
function GalleryPicker({ prop, value, onChange }) {
	const images = Array.isArray(value) ? value.map(record) : [];
	return (
		<BaseControl {...noMargin} label={prop.label}>
			<MediaUploadCheck>
				<MediaUpload
					multiple
					gallery
					allowedTypes={['image']}
					value={images.map(({ id }) => id)}
					onSelect={(media) => onChange(media.map(({ id, url, alt }) => ({ id, url, alt })))}
					render={({ open }) => (
						<Flex direction="column" align="flex-start">
							{images.length > 0 && (
								<div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 4 }}>
									{images.map(({ url, alt }, i) => (
										<img key={i} src={url} alt={alt ?? ''} style={{ width: '100%', aspectRatio: '1', objectFit: 'cover' }} />
									))}
								</div>
							)}
							<Flex justify="flex-start">
								<Button variant="secondary" onClick={open}>
									{images.length ? __('Edit gallery', 'uniblocks') : __('Create gallery', 'uniblocks')}
								</Button>
								{images.length > 0 && (
									<Button variant="tertiary" isDestructive onClick={() => onChange([])}>
										{__('Clear', 'uniblocks')}
									</Button>
								)}
							</Flex>
						</Flex>
					)}
				/>
			</MediaUploadCheck>
		</BaseControl>
	);
}

// A product of the store: "Current product" (0) plus the matches of the public Store API (published products only; two typed characters start a debounced search, the latest request wins). The label of a saved id is loaded once.
function ProductPicker({ prop, value, onChange }) {
	const id = Number(value) || 0;
	const [names, setNames] = useState({});
	const [found, setFound] = useState([]);
	const [term, setTerm] = useState('');
	const fetchProducts = (query) => apiFetch({ path: `/wc/store/v1/products?per_page=20&${query}` }).catch(() => []);
	const remember = (items) => setNames((known) => ({ ...known, ...Object.fromEntries(items.map((item) => [item.id, decodeEntities(item.name)])) }));

	useEffect(() => {
		let stale = false;
		const timer = setTimeout(() => term.trim().length > 1 && fetchProducts(`search=${encodeURIComponent(term.trim())}`).then((items) => !stale && (remember(items), setFound(items.map((item) => item.id)))), 300);
		return () => {
			stale = true;
			clearTimeout(timer);
		};
	}, [term]);

	useEffect(() => {
		if (id && !(id in names)) fetchProducts(`include=${id}`).then((items) => (items.length ? remember(items) : setNames((known) => ({ ...known, [id]: sprintf(__('Product #%d not found', 'uniblocks'), id) }))));
	}, [id]);

	const options = [0, ...found, ...(id && !found.includes(id) ? [id] : [])].map((key) => ({ value: String(key), label: key ? names[key] ?? `#${key}` : __('Current product', 'uniblocks') }));
	return <ComboboxControl {...sized} label={prop.label} value={String(id)} options={options} onFilterValueChange={setTerm} onChange={(next) => onChange(Number(next) || 0)} />;
}

// A select (or tokens when `multiple`) over the options of the property's source; an id source stores numbers. A saved value missing from the options shows as `#value` and is kept.
function Pick({ prop, value, onChange }) {
	const { ids = [], options: all = {} } = window.uniblocksBlock.pick ?? {};
	const options = (all[prop.from] ?? []).map((o) => ({ ...o, label: decodeEntities(o.label) }));
	const cast = (v) => (ids.includes(prop.from) ? Number(v) || 0 : String(v));
	const label = (v) => options.find((o) => String(o.value) === String(v))?.label ?? `#${v}`;
	if (!prop.multiple) {
		const saved = value && !options.some((o) => String(o.value) === String(value)) ? [{ value, label: label(value) }] : [];
		return <SelectControl {...sized} label={prop.label} value={String(value || '')} options={[{ value: '', label: '—' }, ...saved, ...options].map((o) => ({ value: String(o.value), label: o.label }))} onChange={(v) => onChange(cast(v))} />;
	}
	const list = Array.isArray(value) ? value : [];
	return <FormTokenField {...sized} label={prop.label} value={list.map(label)} suggestions={options.map((o) => o.label)} __experimentalExpandOnFocus onChange={(tokens) => onChange(tokens.map((t) => { const text = t?.value ?? t; return options.find((o) => o.label === text)?.value ?? (text.startsWith('#') ? cast(text.slice(1)) : undefined); }).filter((v) => v !== undefined && v !== 0 && v !== ''))} />;
}

// A button showing the chosen date and time, which opens the date and time picker, and one clearing it.
function DateTimeField({ prop, value, onChange }) {
	return (
		<BaseControl {...noMargin} label={prop.label}>
			<Flex justify="flex-start">
				<Dropdown
					popoverProps={{ placement: 'left-start' }}
					renderToggle={({ isOpen, onToggle }) => (
						<Button variant="secondary" aria-expanded={isOpen} onClick={onToggle}>
							{value || __('Select date and time', 'uniblocks')}
						</Button>
					)}
					renderContent={() => <DateTimePicker is12Hour={false} currentDate={value ? value.replace(' ', 'T') : undefined} onChange={(date) => onChange(date ? date.slice(0, 16).replace('T', ' ') : '')} />}
				/>
				{value && (
					<Button variant="tertiary" isDestructive onClick={() => onChange('')}>
						{__('Clear', 'uniblocks')}
					</Button>
				)}
			</Flex>
		</BaseControl>
	);
}

// A button showing the chosen icon and its name, which opens a searchable grid of every icon.
function IconPicker({ prop, value, onChange }) {
	const [icons, setIcons] = useState();
	const [search, setSearch] = useState('');
	const load = () => loadIcons().then(setIcons);
	const chosen = icons?.find((icon) => icon.name === value);
	const term = search.trim().toLowerCase().replace(/\s+/g, '-');
	const found = icons?.filter((icon) => icon.name.includes(term));

	// The button draws the chosen icon, so a control that has one needs the file before it is opened.
	useEffect(() => {
		if (value) load();
	}, [value]);

	return (
		<BaseControl {...noMargin} label={prop.label}>
			<Flex justify="flex-start">
				<Dropdown
					popoverProps={{ placement: 'left-start' }}
					onToggle={(open) => open && load()}
					renderToggle={({ isOpen, onToggle }) => (
						<Button variant="secondary" icon={chosen && drawIcon(chosen)} aria-expanded={isOpen} onClick={onToggle}>
							{value || __('None', 'uniblocks')}
						</Button>
					)}
					renderContent={({ onClose }) => (
						<div style={{ width: 264 }}>
							<SearchControl {...noMargin} label={__('Search icons', 'uniblocks')} value={search} onChange={setSearch} />
							{!found && <Spinner />}
							{found?.length === 0 && <p>{__('No icons found.', 'uniblocks')}</p>}
							<div style={{ display: 'grid', gridTemplateColumns: 'repeat(6, 1fr)', gap: 4, maxHeight: 264, marginTop: 8, overflowY: 'auto' }}>
								{found?.map((icon) => (
									<Button
										key={icon.name}
										icon={drawIcon(icon)}
										label={icon.name}
										isPressed={icon.name === value}
										onClick={() => {
											onChange(icon.name);
											onClose();
										}}
									/>
								))}
							</div>
						</div>
					)}
				/>
				{value && (
					<Button variant="tertiary" isDestructive onClick={() => onChange('')}>
						{__('Remove', 'uniblocks')}
					</Button>
				)}
			</Flex>
		</BaseControl>
	);
}

function Repeater({ prop, value, onChange }) {
	const rows = Array.isArray(value) ? value : [];
	const [open, setOpen] = useState(-1);

	// Replace `count` rows from `start` with `items` in a copy of the list, then show row `show`.
	const change = (show, start, count, ...items) => {
		const next = [...rows];
		next.splice(start, count, ...items);
		onChange(next);
		setOpen(show);
	};

	return (
		<BaseControl {...noMargin} label={prop.label}>
			{rows.map((row, i) => (
				<PanelBody key={i} title={row?.[prop.titleField] || `${prop.label} ${i + 1}`} opened={open === i} onToggle={() => setOpen(open === i ? -1 : i)}>
					{prop.fields.map((field) => (
						<Field key={field.name} prop={field} value={row?.[field.name]} onChange={(fieldValue) => change(i, i, 1, { ...row, [field.name]: fieldValue })} />
					))}
					<Flex justify="flex-start">
						<Button size="small" icon="arrow-up-alt2" label={__('Move up', 'uniblocks')} disabled={i === 0} onClick={() => change(i - 1, i - 1, 2, row, rows[i - 1])} />
						<Button size="small" icon="arrow-down-alt2" label={__('Move down', 'uniblocks')} disabled={i === rows.length - 1} onClick={() => change(i + 1, i, 2, rows[i + 1], row)} />
						<Button size="small" icon="admin-page" label={__('Duplicate', 'uniblocks')} onClick={() => change(i + 1, i + 1, 0, { ...row })} />
						<Button size="small" icon="trash" label={__('Remove', 'uniblocks')} isDestructive onClick={() => change(-1, i, 1)} />
					</Flex>
				</PanelBody>
			))}
			<Button variant="secondary" onClick={() => change(rows.length, rows.length, 0, Object.fromEntries(prop.fields.map((field) => [field.name, field.default ?? ''])))}>
				{__('Add item', 'uniblocks')}
			</Button>
		</BaseControl>
	);
}
