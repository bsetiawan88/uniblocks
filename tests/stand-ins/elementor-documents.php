<?php
/**
 * TEST-ONLY stand-ins for the Elementor document API the layout reader and writer call (Elementor 4.4.2):
 * `Utils::generate_random_string()` (here a counter, `uniblocks_element_ids`, so the output is predictable),
 * `Plugin::$instance->documents->get()` (false for an unknown post), a document's `get_elements_data()`,
 * `save()`, `set_is_built_with_elementor()` and `get_edit_url()`, `Plugin::$instance->elements_manager->get_element()`
 * (null for an element type that is not registered), and `get_post_meta()` reading `uniblocks_meta` by key, as in `tests/post-dynamic-field.php`.
 *
 * @package Uniblocks
 */

namespace Elementor {

	if (!class_exists(Utils::class, false)) {
		class Utils {
			public static function generate_random_string() {
				return sprintf('el%05d', $GLOBALS['uniblocks_element_ids'] = ($GLOBALS['uniblocks_element_ids'] ?? 0) + 1);
			}
		}
	}

	/**
	 * A document: its stored elements, and the data of each save() call.
	 */
	class Document_Stand_In {
		public $saved = array();
		public $built = null;

		public function __construct(public array $elements = array(), public bool $saves = true) {}

		public function get_elements_data($status = 'publish') {
			return $this->elements;
		}

		public function set_is_built_with_elementor($is_built_with_elementor) {
			$this->built = $is_built_with_elementor;
		}

		public function save($data) {
			$this->saved[] = $data;
			return $this->saves;
		}

		public function get_edit_url() {
			return 'https://example.test/wp-admin/post.php?action=elementor';
		}
	}

	/**
	 * Documents manager: documents keyed by post id.
	 */
	class Documents_Manager_Stand_In {
		public $documents = array();

		public function get($post_id, $from_cache = true) {
			return $this->documents[$post_id] ?? false;
		}
	}

	/**
	 * Elements manager: the registered element and widget type names.
	 */
	class Element_Types_Stand_In {
		public $types = array();

		public function get_element(string $el_type, ?string $widget_type = null) {
			return in_array('widget' === $el_type ? $widget_type : $el_type, $this->types, true) ? (object) array('name' => $widget_type ?? $el_type) : null;
		}
	}

	/**
	 * Plugin instance with the documents and elements managers.
	 */
	class Plugin_Documents_Stand_In extends Plugin {
		public $documents;
		public $elements_manager;
	}
}

namespace {
	if (!function_exists('get_post_meta')) {
		function get_post_meta($id, $key, $single = false) {
			return $GLOBALS['uniblocks_meta'][$key] ?? '';
		}
	}
}
