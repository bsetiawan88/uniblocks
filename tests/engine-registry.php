<?php
/**
 * Registry tests: discovery, every rejection reason (cssVar rules included)
 * and label translation.
 *
 * Fixture definitions live in a temporary folder and go through
 * `Registry::load()`; nothing is written under `src/`.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;

$root  = sys_get_temp_dir() . '/uniblocks-tests-' . uniqid() . '/';
$valid = array(
	'title'       => 'Fixture',
	'description' => 'Fixture component.',
	'builders'    => array('gutenberg'),
	'properties'  => array(
		'heading' => array('type' => 'text', 'label' => 'Heading', 'default' => 'Hello'),
		'body'    => array('type' => 'richtext', 'label' => 'Body'),
		'wide'    => array('type' => 'boolean', 'label' => 'Wide', 'default' => false),
		'size'    => array('type' => 'select', 'label' => 'Size', 'options' => array('s' => 'Small', 'l' => 'Large'), 'default' => 's'),
		'accent'  => array('type' => 'color', 'label' => 'Accent', 'default' => ''),
		'rows'    => array(
			'type'   => 'repeater',
			'label'  => 'Rows',
			'fields' => array(
				'name' => array('type' => 'text', 'label' => 'Name'),
				'kind' => array('type' => 'select', 'label' => 'Kind', 'options' => array('a' => 'Alpha', 'b' => 'Beta')),
				'gap'  => array('type' => 'number', 'min' => -1.5, 'max' => 1.5),
				'to'   => array('type' => 'link'),
				'pic'  => array('type' => 'image'),
				'mark' => array('type' => 'icon'),
			),
		),
		'width'   => array('type' => 'number', 'label' => 'Width', 'unit' => 'px', 'min' => 0, 'max' => 100, 'step' => 0.5, 'default' => 50),
		'target'  => array('type' => 'link', 'label' => 'Target', 'default' => array('url' => 'https://example.test/', 'newTab' => true)),
		'photo'   => array('type' => 'image', 'label' => 'Photo', 'default' => array()),
		'badge'   => array('type' => 'icon', 'label' => 'Badge', 'default' => 'star'),
	),
);
$with  = static fn(array $properties) => array('properties' => $properties) + $valid;
$field = static fn(array $field, string $name = 'b') => $with(array('a' => array('type' => 'repeater', 'fields' => array($name => $field))));
$named = static fn(string $name) => $with(array($name => array('type' => 'text')));

// Write one fixture folder; returns the path of its component.json.
$write = static function (string $name, $definition, bool $render = true) use ($root): string {
	mkdir($root . $name, 0777, true);
	if ($render) file_put_contents($root . $name . '/render.php', '<?php');
	file_put_contents($root . $name . '/component.json', is_string($definition) ? $definition : json_encode($definition + array('name' => $name)));
	return $root . $name . '/component.json';
};

// Load one fixture; returns the reported message, or '' when it loaded without a report.
$report = static function (string $name, $definition, bool $render = true) use ($write): string {
	$GLOBALS['uniblocks_calls'] = array();
	$loaded = Registry::load($write($name, $definition, $render));
	$wrong  = $GLOBALS['uniblocks_calls']['_doing_it_wrong'] ?? array();
	if (null !== $loaded) return $wrong ? '(loaded, yet reported)' : '';
	return 1 === count($wrong) ? $wrong[0][1] : '(skipped without exactly one report)';
};

// Discovery of the real components.
$folders = array_map(static fn($file) => basename(dirname($file)), glob(UNIBLOCKS_PATH . 'components/*/component.json'));
check('registry: dir() is the components folder, dir(name) one component folder', UNIBLOCKS_PATH . 'components/' === Registry::dir() && UNIBLOCKS_PATH . 'components/accordion/' === Registry::dir('accordion'));
check('registry: every component folder in src/ is valid and keyed by its folder name', $folders === array_keys(Registry::all()) && in_array('accordion', $folders, true));
check('registry: get() returns the definition as written in component.json', json_decode((string) file_get_contents(Registry::dir('accordion') . 'component.json'), true) === array_replace(Registry::get('accordion'), array('properties' => without_entrance(Registry::get('accordion')['properties']))));
check('registry: get() of an unknown component is null', null === Registry::get('nope'));
check('registry: for_builder() keeps the components that list the builder', isset(Registry::for_builder('gutenberg')['accordion'], Registry::for_builder('elementor')['accordion']) && Registry::get('accordion') === Registry::for_builder('gutenberg')['accordion']);
check('registry: for_builder() of an unknown builder is empty', array() === Registry::for_builder('nope'));
check('registry: the supported property types', array('text', 'richtext', 'code', 'boolean', 'select', 'color', 'repeater', 'number', 'link', 'image', 'icon', 'media', 'gallery', 'date-time', 'product', 'pick') === Registry::TYPES);
check('registry: the reserved property names', array('className', 'style', 'anchor', 'align', 'lock', 'metadata') === Registry::RESERVED);

// Valid fixtures.
check('registry loads: a definition using every property type', '' === $report('fixture', $valid));
check('registry loads: the definition comes back as written', $valid + array('name' => 'fixture') === array_replace(Registry::load($root . 'fixture/component.json'), array('properties' => without_entrance(Registry::load($root . 'fixture/component.json')['properties']))));
check('registry loads: no title, description, labels or defaults', '' === $report('bare', array('properties' => array('a' => array('type' => 'text'), 'b' => array('type' => 'select', 'options' => array('x' => 'X'))))));
check('registry loads: an empty property map', '' === $report('empty', array('properties' => array())));
check('registry loads: camelCase names, also ones that only resemble a reserved name', '' === $report('names', array('properties' => array_fill_keys(array('a', 'x9', 'titleTag2', 'aBC', 'alignment', 'classname', 'styleName', 'anchorId'), array('type' => 'text')))));
check('registry loads: a number without bounds, with integer, float and negative ones', '' === $report('numbers', array('properties' => array('a' => array('type' => 'number'), 'b' => array('type' => 'number', 'min' => -10, 'max' => 10, 'step' => 2, 'default' => -4), 'c' => array('type' => 'number', 'min' => 0.5, 'step' => 0.25, 'default' => 1.75, 'unit' => 'rem')))));
check('registry loads: a number whose min equals its max', '' === $report('number-point', array('properties' => array('a' => array('type' => 'number', 'min' => 5, 'max' => 5), 'b' => array('type' => 'number', 'min' => -0.5, 'max' => -0.5)))));
check('registry: presets must be a non-empty list of unique integers on a number property',
	'' === $report('presets-ok', $with(array('size' => array('type' => 'number', 'unit' => 'px', 'presets' => array(40, 52)))))
	&& str_contains($report('presets-twice', $with(array('size' => array('type' => 'number', 'presets' => array(40, 40))))), 'presets')
	&& str_contains($report('presets-text', $with(array('size' => array('type' => 'text', 'presets' => array(40))))), 'presets')
	&& str_contains($report('presets-empty', $with(array('size' => array('type' => 'number', 'presets' => array())))), 'presets')
	&& str_contains($report('presets-string', $with(array('size' => array('type' => 'number', 'presets' => array('40'))))), 'presets')
	&& str_contains($report('presets-min', $with(array('size' => array('type' => 'number', 'min' => 51, 'presets' => array(40))))), 'presets'));
check('registry loads: an icon without a default, with an empty one, with a stroke and with a brand icon', '' === $report('icons', array('properties' => array('a' => array('type' => 'icon'), 'b' => array('type' => 'icon', 'default' => ''), 'c' => array('type' => 'icon', 'default' => 'arrow-right'), 'd' => array('type' => 'icon', 'default' => 'brand-facebook')))));
check('registry loads: style properties, a colour and numbers with a cssVar', '' === $report('styles', array('properties' => array('a' => array('type' => 'color', 'cssVar' => '--uniblocks-accent'), 'b' => array('type' => 'number', 'unit' => 'px', 'min' => 0, 'cssVar' => '--uniblocks-size-2'), 'c' => array('type' => 'number', 'default' => 1.5, 'cssVar' => '--uniblocks-a'), 'd' => array('type' => 'color'), 'e' => array('type' => 'repeater', 'fields' => array('f' => array('type' => 'color')))))));
check('registry: the cssVar name rule and the style properties of the real components', '/^--uniblocks-[a-z0-9-]+$/D' === Registry::CSS_VAR && array('accordion' => array('accentColor' => '--uniblocks-accent', 'textColor' => '--uniblocks-accordion-color'), 'image' => array('maxWidth' => '--uniblocks-image-max-width', 'height' => '--uniblocks-image-height', 'radius' => '--uniblocks-image-radius', 'frameColor' => '--uniblocks-image-frame-color'), 'info-box' => array('titleColor' => '--uniblocks-info-box-title-color', 'titleGap' => '--uniblocks-info-box-title-gap', 'titleSize' => '--uniblocks-info-box-title-size', 'textColor' => '--uniblocks-info-box-text-color', 'textSize' => '--uniblocks-info-box-text-size', 'accentColor' => '--uniblocks-accent', 'iconSize' => '--uniblocks-info-box-icon-size', 'iconPadding' => '--uniblocks-info-box-icon-padding', 'iconBorderWidth' => '--uniblocks-info-box-icon-border-width', 'iconBorderColor' => '--uniblocks-info-box-icon-border-color', 'backgroundColor' => '--uniblocks-info-box-bg', 'imageHeight' => '--uniblocks-info-box-image-height', 'tilePadding' => '--uniblocks-info-box-tile-padding')) === array_map(static fn($definition) => array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $definition['properties'])), array_intersect_key(Registry::all(), array_flip(array('accordion', 'image', 'info-box')))));
check('registry loads: number units of lowercase letters or a percent sign, and an empty one', '/^[a-z%]*$/D' === Registry::UNIT && '' === $report('units', array('properties' => array('a' => array('type' => 'number', 'unit' => 'px'), 'b' => array('type' => 'number', 'unit' => '%'), 'c' => array('type' => 'number', 'unit' => 'rem'), 'd' => array('type' => 'number', 'unit' => ''), 'e' => array('type' => 'number', 'unit' => 'vw', 'cssVar' => '--uniblocks-e'), 'f' => array('type' => 'repeater', 'fields' => array('g' => array('type' => 'number', 'unit' => 'ms')))))));
check('registry loads: a list of other components it requires, or one name', '' === $report('requires', array('requires' => array('star-rating', 'x9')) + $valid) && '' === $report('requires-one', array('requires' => 'star-rating') + $valid) && '' === $report('requires-none', array('requires' => array()) + $valid));
check('registry loads: a media file limited to video or to audio, with an object default and inside a repeater', array('video', 'audio') === Registry::MIMES && '' === $report('media', $with(array('a' => array('type' => 'media', 'mime' => 'video'), 'b' => array('type' => 'media', 'mime' => 'audio', 'default' => array('id' => 0, 'url' => 'https://example.test/a.mp3')), 'c' => array('type' => 'repeater', 'fields' => array('d' => array('type' => 'media', 'mime' => 'audio')))))));
check('registry: load() does not add to the registry', null === Registry::get('fixture') && $folders === array_keys(Registry::all()));

// Every rejection reason: [folder, definition, expected reason, has render.php].
$name_rule = 'name must equal the folder name and match ' . Registry::NAME;
$bad_label = 'has a label or option label that is not a string';
$bad_name  = 'has a name that is reserved (className, style, anchor, align, lock, metadata) or does not match /^[a-z][A-Za-z0-9]*$/';
$bad_icon  = 'has a default that is not an icon of the library';
$bad_var   = 'has a cssVar that does not match /^--uniblocks-[a-z0-9-]+$/D';
$var_type  = 'has a cssVar but is not a color or a number';
$bad_unit  = 'has a unit that does not match /^[a-z%]*$/D';
$bad_mime  = 'has a mime that is not one of: video, audio';
$nested    = array('type' => 'repeater', 'fields' => array('c' => array('type' => 'text')));
$cases     = array(
	'JSON that does not parse'               => array('json-broken', '{"name": "json-broken",', 'component.json is not a JSON object'),
	'JSON that is not an object'             => array('json-scalar', '"json-scalar"', 'component.json is not a JSON object'),
	'an empty file'                          => array('json-empty', '', 'component.json is not a JSON object'),
	'a name that differs from the folder'    => array('name-differs', array('name' => 'other') + $valid, $name_rule),
	'a missing name'                         => array('name-missing', (string) json_encode($valid), $name_rule),
	'a folder name with capitals'            => array('Bad_Name', $valid, $name_rule),
	'a folder name starting with a digit'    => array('9lives', $valid, $name_rule),
	'a folder without render.php'            => array('no-render', $valid, 'render.php is missing', false),
	'a title that is not a string'           => array('bad-title', array('title' => array('x')) + $valid, 'title is not a string'),
	'a description that is not a string'     => array('bad-description', array('description' => 7) + $valid, 'description is not a string'),
	'requires that is not a name'            => array('bad-requires', array('requires' => array('star-rating', 5)) + $valid, 'requires is not a list of names of other components'),
	'requires that is not a component name'  => array('bad-requires-name', array('requires' => array('../star-rating')) + $valid, 'requires is not a list of names of other components'),
	'requires that names itself'             => array('bad-requires-self', array('requires' => array('bad-requires-self')) + $valid, 'requires is not a list of names of other components'),
	'missing properties'                     => array('no-properties', array_diff_key($valid, array('properties' => 1)), 'properties is missing'),
	'properties that are not an object'      => array('bad-properties', array('properties' => 'x') + $valid, 'properties is missing'),
	'an unknown property type'               => array('bad-type', $with(array('a' => array('type' => 'bogus'))), 'property "a" has an unknown type'),
	'a property without a type'              => array('no-type', $with(array('a' => array('label' => 'A'))), 'property "a" has an unknown type'),
	'a type that is not a string'            => array('type-list', $with(array('a' => array('type' => array('text')))), 'property "a" has an unknown type'),
	'a property that is not an object'       => array('bad-property', $with(array('a' => 'text')), 'property "a" has an unknown type'),
	'a select without options'               => array('select-bare', $with(array('a' => array('type' => 'select'))), 'property "a" has no options'),
	'a select with empty options'            => array('select-empty', $with(array('a' => array('type' => 'select', 'options' => array()))), 'property "a" has no options'),
	'a select whose options are a string'    => array('select-string', $with(array('a' => array('type' => 'select', 'options' => 'x'))), 'property "a" has no options'),
	'a repeater without fields'              => array('repeater-bare', $with(array('a' => array('type' => 'repeater'))), 'property "a" has no fields'),
	'a repeater with empty fields'           => array('repeater-empty', $with(array('a' => array('type' => 'repeater', 'fields' => array()))), 'property "a" has no fields'),
	'a repeater whose fields are a string'   => array('repeater-string', $with(array('a' => array('type' => 'repeater', 'fields' => 'x'))), 'property "a" has no fields'),
	'a label that is a number'               => array('label-number', $with(array('a' => array('type' => 'text', 'label' => 5))), 'property "a" ' . $bad_label),
	'a label that is a list'                 => array('label-list', $with(array('a' => array('type' => 'boolean', 'label' => array('x')))), 'property "a" ' . $bad_label),
	'a label that is a boolean'              => array('label-boolean', $with(array('a' => array('type' => 'color', 'label' => false))), 'property "a" ' . $bad_label),
	'an option label that is a list'         => array('option-list', $with(array('a' => array('type' => 'select', 'options' => array('x' => array('X'))))), 'property "a" ' . $bad_label),
	'an option label that is a number'       => array('option-number', $with(array('a' => array('type' => 'select', 'label' => 'A', 'options' => array('x' => 'X', 'y' => 2)))), 'property "a" ' . $bad_label),
	'a repeater field of an unknown type'    => array('field-type', $field(array('type' => 'bogus')), 'property "b" has an unknown type'),
	'a repeater field select without options' => array('field-select', $field(array('type' => 'select', 'options' => array())), 'property "b" has no options'),
	'a repeater field label that is a list'  => array('field-label', $field(array('type' => 'text', 'label' => array('x'))), 'property "b" ' . $bad_label),
	'a repeater field option label that is a number' => array('field-option', $field(array('type' => 'select', 'options' => array('x' => 1))), 'property "b" ' . $bad_label),
	'an invalid property after valid ones'   => array('last-property', $with($valid['properties'] + array('z' => array('type' => 'bogus'))), 'property "z" has an unknown type'),
	'a property name starting with a capital' => array('name-capital', $named('Title'), 'property "Title" ' . $bad_name),
	'a property name starting with a digit'  => array('name-digit', $named('9lives'), 'property "9lives" ' . $bad_name),
	'a property name with an underscore'     => array('name-underscore', $named('my_field'), 'property "my_field" ' . $bad_name),
	'a property name with a hyphen'          => array('name-hyphen', $named('my-field'), 'property "my-field" ' . $bad_name),
	'a property name with a space'           => array('name-space', $named('my field'), 'property "my field" ' . $bad_name),
	'a property name with markup'            => array('name-markup', $named('a"><b>'), 'property "a"><b>" ' . $bad_name),
	'an empty property name'                 => array('name-empty', $named(''), 'property "" ' . $bad_name),
	'properties given as a list'             => array('name-list', $with(array(array('type' => 'text'))), 'property "0" ' . $bad_name),
	'a repeater field name with an underscore' => array('field-name', $field(array('type' => 'text'), 'my_field'), 'property "my_field" ' . $bad_name),
	'a badly named property before a bad type' => array('name-first', $with(array('my_field' => array('type' => 'bogus'))), 'property "my_field" ' . $bad_name),
	'a repeater inside a repeater'           => array('nested', $field($nested), 'property "b" is a repeater inside a repeater'),
	'a repeater inside a repeater, without fields' => array('nested-bare', $field(array('type' => 'repeater')), 'property "b" is a repeater inside a repeater'),
	'a number whose min is a string'         => array('number-min', $with(array('a' => array('type' => 'number', 'min' => '0'))), 'property "a" has a min that is not a number'),
	'a number whose max is a list'           => array('number-max', $with(array('a' => array('type' => 'number', 'min' => 0, 'max' => array(10)))), 'property "a" has a max that is not a number'),
	'a number whose step is a boolean'       => array('number-step', $with(array('a' => array('type' => 'number', 'step' => true))), 'property "a" has a step that is not a number'),
	'a number whose default is a string'     => array('number-default', $with(array('a' => array('type' => 'number', 'default' => '10'))), 'property "a" has a default that is not a number'),
	'a number field whose max is a string'   => array('field-number', $field(array('type' => 'number', 'max' => 'x')), 'property "b" has a max that is not a number'),
	'a number unit with a capital'           => array('unit-capital', $with(array('a' => array('type' => 'number', 'unit' => 'PX'))), 'property "a" ' . $bad_unit),
	'a number unit with a space'             => array('unit-space', $with(array('a' => array('type' => 'number', 'unit' => 'p x'))), 'property "a" ' . $bad_unit),
	'a number unit with a digit'             => array('unit-digit', $with(array('a' => array('type' => 'number', 'unit' => 'px2'))), 'property "a" ' . $bad_unit),
	'a number unit ending in a line break'   => array('unit-newline', $with(array('a' => array('type' => 'number', 'unit' => "px\n"))), 'property "a" ' . $bad_unit),
	'a number unit carrying a declaration'   => array('unit-inject', $with(array('a' => array('type' => 'number', 'unit' => 'px;color:red', 'cssVar' => '--uniblocks-a'))), 'property "a" ' . $bad_unit),
	'a number unit closing the rule'         => array('unit-brace', $with(array('a' => array('type' => 'number', 'unit' => 'px}body{display:none', 'cssVar' => '--uniblocks-a'))), 'property "a" ' . $bad_unit),
	'a number unit carrying markup'          => array('unit-markup', $with(array('a' => array('type' => 'number', 'unit' => '"><script>'))), 'property "a" ' . $bad_unit),
	'a number field unit with a capital'     => array('field-unit', $field(array('type' => 'number', 'unit' => 'Em')), 'property "b" ' . $bad_unit),
	'a unit that is not a string'            => array('unit-number', $with(array('a' => array('type' => 'number', 'unit' => 5))), 'property "a" has a unit that is not a string'),
	'a link default that is a string'        => array('link-default', $with(array('a' => array('type' => 'link', 'default' => 'https://example.test/'))), 'property "a" has a default that is not an object'),
	'an image default that is a number'      => array('image-default', $with(array('a' => array('type' => 'image', 'default' => 12))), 'property "a" has a default that is not an object'),
	'an image field default that is a string' => array('field-image', $field(array('type' => 'image', 'default' => 'x.jpg')), 'property "b" has a default that is not an object'),
	'a media file without a kind'            => array('media-mime', $with(array('a' => array('type' => 'media'))), 'property "a" ' . $bad_mime),
	'a media file of a kind that is not listed' => array('media-image', $with(array('a' => array('type' => 'media', 'mime' => 'image'))), 'property "a" ' . $bad_mime),
	'a media file of a full MIME type'       => array('media-full', $with(array('a' => array('type' => 'media', 'mime' => 'video/mp4'))), 'property "a" ' . $bad_mime),
	'a media file whose kind is a list'      => array('media-list', $with(array('a' => array('type' => 'media', 'mime' => array('video')))), 'property "a" ' . $bad_mime),
	'a media field of a kind in capitals'    => array('field-media', $field(array('type' => 'media', 'mime' => 'Video')), 'property "b" ' . $bad_mime),
	'a media default that is a string'       => array('media-default', $with(array('a' => array('type' => 'media', 'mime' => 'video', 'default' => 'https://example.test/a.mp4'))), 'property "a" has a default that is not an object'),
	'a number whose min is greater than its max' => array('number-range', $with(array('a' => array('type' => 'number', 'min' => 10, 'max' => 5))), 'property "a" has a min that is greater than its max'),
	'a number whose float min is greater than its max' => array('number-range-float', $with(array('a' => array('type' => 'number', 'min' => 0.5, 'max' => 0.25, 'default' => 0.3))), 'property "a" has a min that is greater than its max'),
	'a number field whose min is greater than its max' => array('field-range', $field(array('type' => 'number', 'min' => 1, 'max' => -1)), 'property "b" has a min that is greater than its max'),
	'an icon default that is not in the library' => array('icon-default', $with(array('a' => array('type' => 'icon', 'default' => 'no-such-icon'))), 'property "a" ' . $bad_icon),
	'an icon default in the wrong case'      => array('icon-case', $with(array('a' => array('type' => 'icon', 'default' => 'Star'))), 'property "a" ' . $bad_icon),
	'an icon default that is markup'         => array('icon-markup', $with(array('a' => array('type' => 'icon', 'default' => '<svg onload=alert(1)>'))), 'property "a" ' . $bad_icon),
	'an icon default that is a list'         => array('icon-list', $with(array('a' => array('type' => 'icon', 'default' => array('star')))), 'property "a" ' . $bad_icon),
	'an icon default that is a number'       => array('icon-number', $with(array('a' => array('type' => 'icon', 'default' => 0))), 'property "a" ' . $bad_icon),
	'a cssVar that is a number'              => array('var-number', $with(array('a' => array('type' => 'color', 'cssVar' => 5))), 'property "a" ' . $bad_var),
	'a cssVar that is a list'                => array('var-list', $with(array('a' => array('type' => 'color', 'cssVar' => array('--uniblocks-a')))), 'property "a" ' . $bad_var),
	'a cssVar that is null'                  => array('var-null', $with(array('a' => array('type' => 'number', 'cssVar' => null))), 'property "a" ' . $bad_var),
	'a cssVar that is true'                  => array('var-true', $with(array('a' => array('type' => 'number', 'cssVar' => true))), 'property "a" ' . $bad_var),
	'an empty cssVar'                        => array('var-empty', $with(array('a' => array('type' => 'color', 'cssVar' => ''))), 'property "a" ' . $bad_var),
	'a cssVar without the --uniblocks- prefix'     => array('var-prefix', $with(array('a' => array('type' => 'color', 'cssVar' => '--accent'))), 'property "a" ' . $bad_var),
	'a cssVar that is only the prefix'       => array('var-bare', $with(array('a' => array('type' => 'color', 'cssVar' => '--uniblocks-'))), 'property "a" ' . $bad_var),
	'a cssVar without the leading dashes'    => array('var-dashes', $with(array('a' => array('type' => 'color', 'cssVar' => 'uniblocks-accent'))), 'property "a" ' . $bad_var),
	'a cssVar with a capital'                => array('var-capital', $with(array('a' => array('type' => 'color', 'cssVar' => '--uniblocks-Accent'))), 'property "a" ' . $bad_var),
	'a cssVar with an underscore'            => array('var-underscore', $with(array('a' => array('type' => 'number', 'cssVar' => '--uniblocks-icon_size'))), 'property "a" ' . $bad_var),
	'a cssVar with a space'                  => array('var-space', $with(array('a' => array('type' => 'number', 'cssVar' => '--uniblocks-a b'))), 'property "a" ' . $bad_var),
	'a cssVar ending in a line break'        => array('var-newline', $with(array('a' => array('type' => 'color', 'cssVar' => "--uniblocks-a\n"))), 'property "a" ' . $bad_var),
	'a cssVar carrying a declaration'        => array('var-inject', $with(array('a' => array('type' => 'color', 'cssVar' => '--uniblocks-a:red;color'))), 'property "a" ' . $bad_var),
	'a cssVar carrying markup'               => array('var-markup', $with(array('a' => array('type' => 'color', 'cssVar' => '--uniblocks-a"><script>'))), 'property "a" ' . $bad_var),
	'a cssVar on a text'                     => array('var-text', $with(array('a' => array('type' => 'text', 'cssVar' => '--uniblocks-a'))), 'property "a" ' . $var_type),
	'a cssVar on a boolean'                  => array('var-boolean', $with(array('a' => array('type' => 'boolean', 'cssVar' => '--uniblocks-a'))), 'property "a" ' . $var_type),
	'a cssVar on a select'                   => array('var-select', $with(array('a' => array('type' => 'select', 'options' => array('x' => 'X'), 'cssVar' => '--uniblocks-a'))), 'property "a" ' . $var_type),
	'a cssVar on a richtext, a link, an image and an icon' => array('var-others', $with(array('a' => array('type' => 'color', 'cssVar' => '--uniblocks-a'), 'b' => array('type' => 'icon', 'cssVar' => '--uniblocks-b'))), 'property "b" ' . $var_type),
	'a cssVar on a repeater'                 => array('var-repeater', $with(array('a' => array('type' => 'repeater', 'fields' => array('b' => array('type' => 'text')), 'cssVar' => '--uniblocks-a'))), 'property "a" ' . $var_type),
	'a cssVar on a repeater colour field'    => array('var-field', $field(array('type' => 'color', 'cssVar' => '--uniblocks-a')), 'property "b" has a cssVar inside a repeater'),
	'a cssVar on a repeater number field'    => array('var-field-number', $field(array('type' => 'number', 'cssVar' => '--uniblocks-a')), 'property "b" has a cssVar inside a repeater'),
	'a badly named cssVar on a repeater field' => array('var-field-name', $field(array('type' => 'color', 'cssVar' => '--accent')), 'property "b" ' . $bad_var),
	'a cssVar used by two properties'        => array('var-twice', $with(array('a' => array('type' => 'color', 'cssVar' => '--uniblocks-a'), 'b' => array('type' => 'text'), 'c' => array('type' => 'color', 'cssVar' => '--uniblocks-a'))), 'property "c" has a cssVar that another property uses'),
	'a cssVar used by a colour and a number' => array('var-twice-types', $with(array('a' => array('type' => 'number', 'cssVar' => '--uniblocks-a'), 'b' => array('type' => 'color', 'cssVar' => '--uniblocks-a'))), 'property "b" has a cssVar that another property uses'),
	'an icon field default that is not in the library' => array('field-icon', $field(array('type' => 'icon', 'default' => 'no-such-icon')), 'property "b" ' . $bad_icon),
);
foreach (Registry::RESERVED as $name) $cases += array("the reserved property name $name" => array('reserved-' . strtolower($name), $named($name), "property \"$name\" $bad_name"), "the reserved repeater field name $name" => array('reserved-field-' . strtolower($name), $field(array('type' => 'text'), $name), "property \"$name\" $bad_name"));
foreach ($cases as $label => $case) check("registry rejects: $label", sprintf('Component "%s": %s.', $case[0], $case[2]) === $report($case[0], $case[1], $case[3] ?? true));

$GLOBALS['uniblocks_calls'] = array();
Registry::load($root . 'bad-title/component.json');
check('registry: a rejection is reported through _doing_it_wrong as Registry::all, since 0.2.0',array('Uniblocks\Engine\Registry::all', 'Component "bad-title": title is not a string.', '0.2.0') === $GLOBALS['uniblocks_calls']['_doing_it_wrong'][0]);

// Translation: every label goes through __() with the plugin text domain; nothing else does.
$mark = static fn(string $text) => '[uniblocks]' . $text;
$GLOBALS['uniblocks_mark_i18n'] = true;
$translated = Registry::load($root . 'fixture/component.json');
$GLOBALS['uniblocks_mark_i18n'] = false;
$strip = static function ($value) use (&$strip) {
	return is_array($value) ? array_map($strip, $value) : (is_string($value) ? str_replace('[uniblocks]', '', $value) : $value);
};
check('registry translates: title and description', $mark('Fixture') === $translated['title'] && $mark('Fixture component.') === $translated['description']);
check('registry translates: property labels', array_map($mark, array('Heading', 'Body', 'Wide', 'Size', 'Accent', 'Rows', 'Width', 'Target', 'Photo', 'Badge')) === array_column(without_entrance($translated['properties']), 'label'));
check('registry translates: select option labels, option values unchanged', array('s' => $mark('Small'), 'l' => $mark('Large')) === $translated['properties']['size']['options']);
check('registry translates: repeater field labels and their option labels', $mark('Name') === $translated['properties']['rows']['fields']['name']['label'] && array('a' => $mark('Alpha'), 'b' => $mark('Beta')) === $translated['properties']['rows']['fields']['kind']['options']);
check('registry translates: names, types, builders and defaults stay as written', 'fixture' === $translated['name'] && array('gutenberg') === $translated['builders'] && 'Hello' === $translated['properties']['heading']['default'] && 's' === $translated['properties']['size']['default'] && 'select' === $translated['properties']['size']['type'] && 'px' === $translated['properties']['width']['unit'] && 'https://example.test/' === $translated['properties']['target']['default']['url'] && 'star' === $translated['properties']['badge']['default']);
check('registry translates: the definition keeps its shape', $valid + array('name' => 'fixture') === $strip(array_replace($translated, array('properties' => without_entrance($translated['properties'])))));
$GLOBALS['uniblocks_mark_i18n'] = true;
$bare = Registry::load($root . 'bare/component.json');
$GLOBALS['uniblocks_mark_i18n'] = false;
check('registry translates: a missing title, description or label is not invented', !isset($bare['title']) && !isset($bare['description']) && !isset($bare['properties']['a']['label']) && array('x' => $mark('X')) === $bare['properties']['b']['options']);

// Remove the fixtures.
foreach (glob($root . '*/*') as $file) unlink($file);
foreach (glob($root . '*') as $dir) rmdir($dir);
rmdir($root);
