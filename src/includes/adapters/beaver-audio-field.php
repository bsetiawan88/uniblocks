<?php
/**
 * Beaver Builder field `uniblocks_audio_file` (`Beaver::AUDIO_FIELD`): one audio file of the media library.
 *
 * An Underscore template that Beaver Builder prints through its
 * `fl_builder_custom_fields` filter and renders for each field; the picker is
 * `assets/js/beaver-audio-field.js`. The hidden input stores the attachment id.
 * A module saved with the former playlist field holds a list of ids (an
 * array, or its JSON): the form shows its first id, which a save keeps alone.
 *
 * @package Uniblocks
 */

if (!defined('ABSPATH')) exit;
?>
<#
var id   = +( String( _.isObject( data.value ) ? _.values( data.value )[0] : data.value ).match( /\d+/ ) || [ '' ] )[0] || '';
var file = id && FLBuilderSettingsConfig.attachments[ id ];
#>
<div class="uniblocks-audio-field fl-builder-custom-field">
	<span class="uniblocks-audio-field-name"<# if ( id && ! file ) { #> data-id="{{id}}"<# } #>>{{ file ? file.filename : '' }}</span>
	<a class="uniblocks-audio-field-select" href="javascript:void(0);" onclick="return false;" data-title="<?php esc_attr_e('Select Audio File', 'uniblocks'); ?>"><?php esc_html_e('Select Audio File', 'uniblocks'); ?></a>
	<a class="uniblocks-audio-field-remove" href="javascript:void(0);" onclick="return false;"<# if ( ! id ) { #> style="display:none"<# } #>><?php esc_html_e('Remove', 'uniblocks'); ?></a>
	<input name="{{data.name}}" type="hidden" value="{{id}}" />
</div>
