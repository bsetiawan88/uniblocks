<?php
/**
 * Button shape: the `shape` select of the Button and Button group components and the `buttonShape` of the Hero header and
 * Call to action components, which pass it on. `pill` adds a class whose radius is fully round unless a corner radius is set;
 * the default `rounded` keeps the markup as before. A select, so layouts may set it; a layout may set the corner radius only to
 * a whitelisted preset, never to an arbitrary size.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Renderer;

$css    = static fn(string $name) => (string) file_get_contents(UNIBLOCKS_PATH . "components/{$name}/style.css");
$pills  = static fn(string $html) => substr_count($html, '--pill');
$button = array('label' => 'Go');
check('button shape: the default and an unlisted shape keep the markup without a pill class', 0 === $pills(Renderer::render('button', $button)) && Renderer::render('button', $button) === Renderer::render('button', $button + array('shape' => 'rounded')) && Renderer::render('button', $button) === Renderer::render('button', $button + array('shape' => 'PILL')) && 0 === $pills(Renderer::render('button-group', array())) && 0 === $pills(Renderer::render('hero-header', array())) && 0 === $pills(Renderer::render('call-to-action', array())));
check('button shape: a pill button adds its class to the link', str_contains(Renderer::render('button', $button + array('shape' => 'pill')), 'class="uniblocks-button__link uniblocks-button__link--filled uniblocks-button__link--medium uniblocks-button__link--pill"'));
check('button shape: a pill button group adds its class to the root', str_contains(Renderer::render('button-group', array('shape' => 'pill')), 'class="uniblocks-button-group uniblocks-button-group--row uniblocks-button-group--left uniblocks-button-group--pill"'));
check('button shape: the hero header and the call to action pass their button shape on', 1 === $pills(Renderer::render('hero-header', array('buttonShape' => 'pill'))) && str_contains(Renderer::render('hero-header', array('buttonShape' => 'pill')), 'uniblocks-button-group--pill') && str_contains(Renderer::render('call-to-action', array('buttonShape' => 'pill')), 'uniblocks-button__link--pill'));
check('button shape: the pill rules round the ends fully unless a corner radius is set', str_contains($css('button'), ".uniblocks-button .uniblocks-button__link--pill {\n\tborder-radius: var(--uniblocks-button-radius, 999px);\n}") && str_contains($css('button-group'), ".uniblocks-button-group.uniblocks-button-group--pill .uniblocks-button-group__button {\n\tborder-radius: var(--uniblocks-button-radius, 999px);\n}"));
$doc = static fn(string $component, array $values) => array('name' => 'zz-layout', 'title' => 'Z', 'sections' => array(array('columns' => array(array(array('component' => $component, 'values' => $values))))));
check('button shape: a layout may set the shape and a whitelisted radius, not any radius', '' === Layouts::error($doc('button', array('shape' => 'pill')), 'zz-layout') && '' === Layouts::error($doc('hero-header', array('buttonShape' => 'pill')), 'zz-layout') && '' === Layouts::error($doc('button', array('radius' => 24)), 'zz-layout') && '' === Layouts::error($doc('button', array('radius' => 8)), 'zz-layout') && '' !== Layouts::error($doc('button', array('radius' => 999)), 'zz-layout') && '' !== Layouts::error($doc('button', array('radius' => 12)), 'zz-layout'));
