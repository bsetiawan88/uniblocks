/**
 * Picker of the Beaver Builder field `uniblocks_audio_file`: one audio file of the media library, stored as its attachment id.
 *
 * Loaded in the builder's layout window, where Beaver Builder runs its own
 * pickers; the settings forms live in the parent window (the same window when
 * the builder has no iframe). The hidden input's `change` event is what
 * Beaver Builder saves and previews.
 *
 * @package Uniblocks
 */
( function ( $ ) {
	var doc   = window.parent.document;
	var frame = null;
	var wrap  = null;
	var kind;

	// Upload parameters of the media library: Beaver Builder checks an upload's extension against `fl_upload_type`.
	var params = function () {
		return window.parent._wpPluploadSettings.defaults.multipart_params;
	};

	// Store an id (or none) with its file name, and show the Remove link only when there is a file.
	var set = function ( id, name ) {
		wrap.find( '.uniblocks-audio-field-name' ).text( name ).removeAttr( 'data-id' );
		wrap.find( '.uniblocks-audio-field-remove' ).toggle( !! id );
		wrap.find( 'input[type=hidden]' ).val( id ).trigger( 'change' );
	};

	// The name of a saved file the builder did not send along is read from the media library.
	var names = function () {
		$( '.uniblocks-audio-field-name[data-id]', doc ).each( function () {
			var el   = $( this );
			var file = wp.media.attachment( el.attr( 'data-id' ) );
			var show = function () {
				el.text( file.get( 'filename' ) || '' );
			};
			file.get( 'filename' ) ? show() : file.fetch().then( show );
		} );
	};

	$( 'body', doc ).on( 'click', '.uniblocks-audio-field-select', function () {
		if ( ! FLBuilderConfig.userCaps.canUpload ) return FLBuilder.alert( FLBuilderStrings.uploadBlocked ), false;
		wrap = $( this ).closest( '.uniblocks-audio-field' );
		kind = params().fl_upload_type;
		params().fl_upload_type = 'audio';
		if ( ! frame ) {
			frame = wp.media( { title: $( this ).attr( 'data-title' ), button: { text: $( this ).attr( 'data-title' ) }, library: { type: 'audio' }, multiple: false } );
			frame.on( 'select', function () {
				var file = frame.state().get( 'selection' ).first().toJSON();
				FLBuilderSettingsConfig.attachments[ file.id ] = file;
				set( file.id, file.filename );
			} );
			// The other pickers of the builder get back the upload type they had set.
			frame.on( 'close', function () {
				undefined === kind ? delete params().fl_upload_type : params().fl_upload_type = kind;
			} );
		}
		frame.open();
	} );

	$( 'body', doc ).on( 'click', '.uniblocks-audio-field-remove', function () {
		wrap = $( this ).closest( '.uniblocks-audio-field' );
		if ( frame ) frame.state().get( 'selection' ).reset();
		set( '', '' );
	} );

	$( function () {
		FLBuilder.addHook( 'settings-form-init', names );
	} );
} )( jQuery );
