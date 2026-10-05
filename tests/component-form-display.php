<?php
/**
 * Form (display only) component tests (R36): the definition, the look of a form without any of a working one (no form
 * element, action, method, field name or script; read-only controls; a type="button" button), the fields of each type,
 * nothing to show, hostile input and the style variables.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$def    = Registry::get('form-display');
$render = static fn(array $raw = array()) => Renderer::render('form-display', $raw);
$html   = $render();
check('form display: the definition loads for the three builders with its properties in order', is_array($def) && array('title', 'titleTag', 'fields', 'buttonLabel', 'buttonIcon', 'backgroundColor', 'titleColor', 'titleSize', 'fieldBackground', 'fieldBorderColor', 'accentColor', 'buttonTextColor', 'radius', 'padding') === array_slice(array_keys($def['properties']), 0, 14) && array('label', 'type', 'placeholder', 'options') === array_keys($def['properties']['fields']['fields']) && isset(Registry::for_builder('gutenberg')['form-display'], Registry::for_builder('elementor')['form-display'], Registry::for_builder('beaver')['form-display']));
check('form display: no form element, action, method, field name, submit or script; the component ships no script', array() === array_filter(array('<form', 'action=', 'method=', 'name=', 'type="submit"', '<script', 'onclick', 'href='), static fn($part) => str_contains($html, $part)) && !is_file(UNIBLOCKS_PATH . 'components/form-display/script.js') && !is_file(dirname(__DIR__) . '/src/components/form-display/script.js'));
check('form display: the defaults print the title, three read-only fields out of the tab order and a button that does nothing', str_contains($html, '<h3 class="uniblocks-form-display__title">Request a Reservation</h3>') && 3 === substr_count($html, ' readonly tabindex="-1">') && 1 === substr_count($html, '<textarea') && str_contains($html, '<button class="uniblocks-form-display__button" type="button" tabindex="-1" aria-disabled="true">Send</button>') && str_contains($html, 'role="group" aria-label="Request a Reservation"'));
$all = $render(array('title' => '', 'fields' => array(array('label' => 'Date', 'type' => 'date'), array('label' => 'Guests', 'type' => 'select', 'options' => '1–2, 3–4,,5+'), array('label' => 'Phone', 'type' => 'tel', 'placeholder' => '+62'), array('label' => '', 'type' => 'text', 'placeholder' => ''))));
check('form display: a date, a disabled select of its comma-separated options and a phone field; an empty field and an empty title are left out', str_contains($all, 'type="date"') && str_contains($all, '<select class="uniblocks-form-display__control" disabled tabindex="-1"><option>1–2</option><option>3–4</option><option>5+</option></select>') && str_contains($all, 'type="tel" placeholder="+62"') && 3 === substr_count($all, '<label') && !str_contains($all, '__title'));
check('form display: nothing to show prints nothing', '' === $render(array('title' => '', 'fields' => array(), 'buttonLabel' => '')));
$evil = $render(array('title' => '<b>x</b>', 'titleTag' => 'script', 'fields' => array(array('label' => '<i>', 'type' => 'hidden', 'placeholder' => '"><script>'))));
check('form display: hostile input is escaped, a tag or type outside the options falls back', !str_contains($evil, '<b>') && !str_contains($evil, '<script') && str_contains($evil, '<h3 ') && str_contains($evil, 'type="text"') && str_contains($evil, 'placeholder="&quot;&gt;"'));
check('form display: style properties feed their variables, an invalid colour is dropped', str_contains($render(array('accentColor' => '#bd4d0b', 'radius' => 16, 'backgroundColor' => 'red')), 'style="--uniblocks-form-display-accent:#bd4d0b;--uniblocks-form-display-radius:16px"'));
