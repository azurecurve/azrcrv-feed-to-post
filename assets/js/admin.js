( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var taxonomySelects = document.querySelectorAll( '.azrcrv-ftp-taxonomy-select' );

		taxonomySelects.forEach( function ( taxonomySelect ) {
			taxonomySelect.addEventListener( 'change', function () {
				var url = new URL( window.location.href );
				url.searchParams.set( 'selected_taxonomy', taxonomySelect.value );
				window.location.href = url.toString();
			} );
		} );
	} );
} )();
