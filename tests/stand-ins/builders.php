<?php
/**
 * TEST-ONLY stand-ins for the page builder classes the adapters extend and call.
 *
 * Loaded by `run-tests.php` alone, never by the plugin. Each stand-in keeps the
 * name and the signature of the real symbol (Elementor 4.4, Beaver Builder
 * 2.11) and only records what it is given, so a test can read it back (the
 * cache-clearing calls in `uniblocks_calls`, like the runner's stubs). The
 * version constants of the builders stay undefined: both adapters keep
 * reporting their builder as absent.
 *
 * @package Uniblocks
 */

namespace Elementor {

	/**
	 * Control types and tabs, as `Elementor\Controls_Manager` names them.
	 */
	class Controls_Manager {
		const TAB_CONTENT = 'content';
		const TAB_STYLE   = 'style';
		const TAB_ADVANCED = 'advanced';
		const SECTION     = 'section';
		const TEXT        = 'text';
		const WYSIWYG     = 'wysiwyg';
		const CODE        = 'code';
		const SWITCHER    = 'switcher';
		const SELECT      = 'select';
		const SELECT2     = 'select2';
		const COLOR       = 'color';
		const REPEATER    = 'repeater';
		const NUMBER      = 'number';
		const URL         = 'url';
		const MEDIA       = 'media';
		const GALLERY     = 'gallery';
		const DATE_TIME   = 'date_time';
	}

	/**
	 * Files manager: `clear_cache()` deletes Elementor's generated CSS files and their post meta.
	 */
	class Files_Manager_Stand_In {
		public function clear_cache() {
			$GLOBALS['uniblocks_calls'][__METHOD__][] = func_get_args();
		}
	}

	/**
	 * Elements manager: `add_category()` keeps the categories a builder would show.
	 */
	class Elements_Manager {
		public $categories = array();

		public function add_category($name, array $args = array()) {
			$this->categories[$name] = $args;
		}
	}

	/**
	 * Data manager v2: `run()` answers a Global (`globals/colors?id=…`) from `$GLOBALS['uniblocks_elementor_globals']`.
	 */
	class Data_Manager_Stand_In {
		public function run($command) {
			return $GLOBALS['uniblocks_elementor_globals'][$command] ?? array();
		}
	}

	/**
	 * Plugin singleton: `Plugin::$instance->files_manager` and `data_manager_v2`, null until Elementor is set up.
	 */
	class Plugin {
		public static $instance = null;
		public $files_manager;
		public $data_manager_v2;

		public static function instance() {
			if (null === self::$instance) {
				self::$instance                  = new self();
				self::$instance->files_manager   = new Files_Manager_Stand_In();
				self::$instance->data_manager_v2 = new Data_Manager_Stand_In();
			}
			return self::$instance;
		}
	}

	/**
	 * Control stack: records controls the way Elementor stores them, each with the tab and section it was added in.
	 */
	abstract class Controls_Stack {

		/**
		 * Recorded controls keyed by control id; null until first read.
		 *
		 * @var array|null
		 */
		private $controls = null;

		/**
		 * Tab and section of the section being filled.
		 *
		 * @var array
		 */
		private $current_section = array();

		/**
		 * Like Elementor: the controls register on first read.
		 *
		 * @param string|null $control_id Control id, or null for every control.
		 * @return array|null
		 */
		public function get_controls($control_id = null) {
			if (null === $this->controls) {
				$this->controls = array();
				$this->register_controls();
			}
			return null === $control_id ? $this->controls : ($this->controls[$control_id] ?? null);
		}

		public function start_controls_section($section_id, array $args = array()) {
			$this->add_control($section_id, array('type' => Controls_Manager::SECTION) + $args);
			$this->current_section = array('tab' => $args['tab'] ?? Controls_Manager::TAB_CONTENT, 'section' => $section_id);
		}

		public function end_controls_section() {
			$this->current_section = array();
		}

		public function add_control($id, array $args, $options = array()) {
			$this->controls[$id] = $args + $this->current_section + array('name' => $id);
			return true;
		}

		/**
		 * Like Elementor with its default breakpoints: one control per device, the desktop one under the given id.
		 */
		final public function add_responsive_control($id, array $args, $options = array()) {
			foreach (array('desktop' => '', 'tablet' => '_tablet', 'mobile' => '_mobile') as $device => $suffix) $this->add_control($id . $suffix, array('responsive' => array('max' => $device)) + $args, $options);
		}

		protected function register_controls() {}
	}

	/**
	 * Repeater: a control stack without sections.
	 */
	class Repeater extends Controls_Stack {}

	/**
	 * Widget base: keeps the settings of the element data and prints the widget through `render()`.
	 */
	abstract class Widget_Base extends Controls_Stack {

		/**
		 * Element settings.
		 *
		 * @var array
		 */
		private $settings;

		public function __construct($data = array(), $args = null) {
			$this->settings = $data['settings'] ?? array();
		}

		abstract public function get_name();

		public function get_settings_for_display($setting_key = null) {
			return null === $setting_key ? $this->settings : ($this->settings[$setting_key] ?? null);
		}

		/**
		 * Render attributes added through `add_render_attribute()`: element => name => values.
		 *
		 * @var array
		 */
		private $render_attributes = array();

		/**
		 * Like Elementor, the render attributes are added before the widget prints.
		 */
		public function render_content() {
			$this->add_render_attributes();
			$this->render();
		}

		protected function add_render_attributes() {}

		public function add_render_attribute($element, $key = null, $value = null, $overwrite = false) {
			$this->render_attributes[$element][$key] = $overwrite ? (array) $value : array_merge($this->render_attributes[$element][$key] ?? array(), (array) $value);
		}

		public function get_render_attributes($element = null) {
			return null === $element ? $this->render_attributes : ($this->render_attributes[$element] ?? array());
		}

		protected function render() {}
	}
}

namespace {

	/**
	 * Module base: the public properties and methods of `FLBuilderModule` the adapter touches.
	 */
	class FLBuilderModule {
		public $slug;
		public $name;
		public $description;
		public $category;
		public $icon;
		public $partial_refresh;
		public $clone_instance = false;
		public $render         = null;
		public $css_callback   = null;
		public $css            = array();
		public $js             = array();
		public $form           = array();
		public $node;
		public $settings;

		public function __construct($params) {
			foreach (array('slug', 'name', 'description', 'category', 'icon', 'partial_refresh') as $key) $this->$key = $params[$key] ?? null;
		}

		public function add_css($handle, $src = null, $deps = null, $ver = null, $media = null) {
			$this->css[$handle] = array($src, $deps, $ver, $media);
		}

		public function add_js($handle, $src = null, $deps = null, $ver = null, $in_footer = null) {
			$this->js[$handle] = array($src, $deps, $ver, $in_footer);
		}

		public function enqueue_scripts() {}
	}

	/**
	 * Registry: keeps the module objects with their forms, the settings forms and the global settings.
	 */
	class FLBuilderModel {
		public static $modules        = array();
		public static $settings_forms = array();

		public static function register_module($class, $form) {
			$class->form                  = $form;
			self::$modules[$class->slug] = $class;
		}

		public static function register_settings_form($id, $form) {
			self::$settings_forms[$id] = $form;
		}

		// Deletes the cached layout CSS and JS of every post.
		public static function delete_asset_cache_for_all_posts($parts = '*') {
			$GLOBALS['uniblocks_calls'][__METHOD__][] = array($parts);
		}

		// Whether the builder is open; `uniblocks_beaver_active` switches it on.
		public static function is_builder_active() {
			return !empty($GLOBALS['uniblocks_beaver_active']);
		}

		// Like Beaver Builder: a registered object flagged `clone_instance` is cloned per node.
		public static function create_module_instance($type) {
			return clone self::$modules[$type];
		}

		// Beaver Builder's default breakpoints; `uniblocks_beaver_responsive` switches responsive CSS off.
		public static function get_global_settings($cached = true) {
			return (object) array('responsive_enabled' => $GLOBALS['uniblocks_beaver_responsive'] ?? true, 'large_breakpoint' => 1200, 'medium_breakpoint' => 992, 'responsive_breakpoint' => 768);
		}

		// Node ids from a counter (`uniblocks_node_ids`), so a written layout is predictable.
		public static function generate_node_id() {
			return sprintf('fl%05d', $GLOBALS['uniblocks_node_ids'] = ($GLOBALS['uniblocks_node_ids'] ?? 0) + 1);
		}

		// Like Beaver Builder: a copy of the nodes of the post meta `_fl_builder_data` (published) or `_fl_builder_draft`, from `uniblocks_meta`.
		public static function get_layout_data($status = null, $post_id = null, $copy = true) {
			$data = $GLOBALS['uniblocks_meta']['published' === $status ? '_fl_builder_data' : '_fl_builder_draft'] ?? array();
			return is_array($data) ? unserialize(serialize($data)) : array();
		}

		// Like Beaver Builder: slash_settings() slashes every string of the nodes in place (their objects are the caller's), a draft gives a version to
		// each module new to it (FLBuilderModuleDeprecations), then update_metadata() stores them unslashed. The call is recorded.
		public static function update_layout_data($data, $status = null, $post_id = null) {
			$GLOBALS['uniblocks_calls']['FLBuilderModel'][] = array(__FUNCTION__, $status, $post_id);
			self::slash($data);
			$previous = 'draft' === $status ? self::get_layout_data('draft', $post_id) : array();
			foreach ('draft' === $status ? $data : array() as $id => $node) if ('module' === $node->type && !isset($node->version) && !isset($previous[$id])) $node->version = 1;
			$stored = unserialize(serialize($data));
			self::slash($stored, false);
			$GLOBALS['uniblocks_meta']['published' === $status ? '_fl_builder_data' : '_fl_builder_draft'] = $stored;
		}

		// Saves a revision of the post when its layout changed; recorded.
		public static function save_layout_revision($post_id) {
			$GLOBALS['uniblocks_calls']['FLBuilderModel'][] = array(__FUNCTION__, $post_id);
		}

		// Deletes the cached layout CSS and JS of one post; recorded.
		public static function delete_all_asset_cache($post_id = false) {
			$GLOBALS['uniblocks_calls']['FLBuilderModel'][] = array(__FUNCTION__, $post_id);
		}

		// The post open in the builder, from `uniblocks_beaver_post`.
		public static function get_post_id($force_globals = false) {
			return $GLOBALS['uniblocks_beaver_post'] ?? 0;
		}

		public static function get_edit_url($post_id = false, $include_ui = true) {
			return "https://example.test/?p=$post_id&fl_builder";
		}

		// Add (or strip) slashes on every string of a value, objects included, in place.
		private static function slash(&$value, bool $add = true) {
			if (is_string($value)) $value = $add ? addslashes($value) : stripslashes($value);
			elseif (is_array($value) || is_object($value)) foreach ($value as &$item) self::slash($item, $add);
		}
	}

	/**
	 * The aliases of `FLBuilder` the adapter calls.
	 */
	class FLBuilder {
		public static function register_module($class, $form) {
			FLBuilderModel::register_module($class, $form);
		}

		public static function register_settings_form($id, $form) {
			FLBuilderModel::register_settings_form($id, $form);
		}
	}

	/**
	 * Whether Beaver Builder renders its UI in an iframe; `$enabled` switches it.
	 */
	class FLBuilderUIIFrame {
		public static $enabled = true;

		public static function is_enabled() {
			return self::$enabled;
		}
	}

	/**
	 * Breakpoint helpers of `FLBuilderCSS`.
	 */
	class FLBuilderCSS {
		public static function get_breakpoints() {
			return array('', 'large', 'medium', 'responsive');
		}

		public static function media_value($media) {
			$settings = FLBuilderModel::get_global_settings();
			return in_array($media, array('large', 'medium', 'responsive'), true) ? 'max-width: ' . $settings->{$media . '_breakpoint'} . 'px' : ('default' === $media ? '' : $media);
		}
	}

	/**
	 * Colour helpers of `FLBuilderColor`: a bare hex value gets its "#", anything else is returned untouched.
	 */
	class FLBuilderColor {
		public static function is_hex_value($value) {
			return ctype_xdigit(ltrim(trim($value), '#'));
		}

		public static function hex_or_rgb($color) {
			return self::is_hex_value($color) ? '#' . ltrim(trim($color), '#') : $color;
		}
	}
}
