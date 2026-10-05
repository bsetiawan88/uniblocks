<?php
/**
 * Stand-ins for the block parser and serializer of WordPress core (parse_blocks(), serialize_block(), serialize_blocks()),
 * enough for the block grammar the Gutenberg layout writes and reads: nested and void blocks with JSON attributes,
 * freeform HTML between top-level blocks. Test-only.
 *
 * @package Uniblocks
 */

if (!function_exists('parse_blocks')) {
	function parse_blocks($content) {
		preg_match_all('/<!--\s+(\/)?wp:([a-z][a-z0-9_-]*\/)?([a-z][a-z0-9_-]*)\s+(\{(?:[^}]+|}+(?=})|(?!}\s+\/?-->).)*?}\s+)?(\/)?-->/s', $content, $tokens, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);
		$output = array();
		$stack  = array();
		$offset = 0;
		$html   = static function (string $html) use (&$stack, &$output) {
			if ('' === $html) return;
			if (!$stack) $output[] = array('blockName' => null, 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => $html, 'innerContent' => array($html));
			else {
				$stack[count($stack) - 1]['innerHTML']     .= $html;
				$stack[count($stack) - 1]['innerContent'][] = $html;
			}
		};
		$add = static function (array $block) use (&$stack, &$output) {
			if (!$stack) return $output[] = $block;
			$stack[count($stack) - 1]['innerBlocks'][]  = $block;
			$stack[count($stack) - 1]['innerContent'][] = null;
		};
		foreach ($tokens as $token) {
			$html(substr($content, $offset, $token[0][1] - $offset));
			$offset = $token[0][1] + strlen($token[0][0]);
			if (null !== $token[1][0]) {
				$add(array_pop($stack));
				continue;
			}
			$block = array('blockName' => ($token[2][0] ?? 'core/') . $token[3][0], 'attrs' => null === $token[4][0] ? array() : (array) json_decode($token[4][0], true), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array());
			if (null !== $token[5][0]) $add($block);
			else $stack[] = $block;
		}
		$html(substr($content, $offset));
		return $output;
	}
}

if (!function_exists('serialize_block')) {
	function serialize_block($block) {
		$content = '';
		$index   = 0;
		foreach ($block['innerContent'] as $chunk) $content .= is_string($chunk) ? $chunk : serialize_block($block['innerBlocks'][$index++]);
		if (null === $block['blockName']) return $content;
		$name  = str_starts_with($block['blockName'], 'core/') ? substr($block['blockName'], 5) : $block['blockName'];
		$attrs = empty($block['attrs']) ? '' : strtr(json_encode($block['attrs'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), array('--' => '\\u002d\\u002d', '<' => '\\u003c', '>' => '\\u003e', '&' => '\\u0026', '\\"' => '\\u0022')) . ' ';
		return '' === $content ? "<!-- wp:$name $attrs/-->" : "<!-- wp:$name $attrs-->$content<!-- /wp:$name -->";
	}
}

if (!function_exists('serialize_blocks')) {
	function serialize_blocks($blocks) {
		return implode('', array_map('serialize_block', $blocks));
	}
}
