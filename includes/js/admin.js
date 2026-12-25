( function () {
	'use strict';

	function remember( name ) {
		var expires = new Date( Date.now() + 365 * 24 * 60 * 60 * 1000 ).toUTCString();
		document.cookie = name + '=1; expires=' + expires + '; path=/; SameSite=Lax';
	}

	function hide( notice ) {
		notice.style.display = 'none';
	}

	document.querySelectorAll( '.notice.foyerly-theme-notice[data-foyerly-cookie]' ).forEach( function ( notice ) {
		var name = notice.getAttribute( 'data-foyerly-cookie' );
		notice.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '.button-secondary, .notice-dismiss' ) ) {
				remember( name );
				hide( notice );
			}
		} );
	} );
}() );
