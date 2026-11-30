/**
 * Location map: highlight the matching pin and result card on hover or keyboard focus.
 * Progressive enhancement only: pins are plain links and the map works without JavaScript.
 */
( function () {
	var map = document.querySelector( '.nvhc-map' );
	if ( ! map ) {
		return;
	}
	function toggle( id, on ) {
		document.querySelectorAll( '.nvhc-pin[data-loc="' + id + '"], .nvhc-card--location[data-loc="' + id + '"]' ).forEach( function ( el ) {
			el.classList.toggle( 'is-highlighted', on );
		} );
	}
	document.querySelectorAll( '.nvhc-pin, .nvhc-card--location[data-loc]' ).forEach( function ( el ) {
		var id = el.getAttribute( 'data-loc' );
		[ 'mouseenter', 'focusin' ].forEach( function ( e ) { el.addEventListener( e, function () { toggle( id, true ); } ); } );
		[ 'mouseleave', 'focusout' ].forEach( function ( e ) { el.addEventListener( e, function () { toggle( id, false ); } ); } );
	} );
}() );
