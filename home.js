/* Optional HTML-only front page placement. */
( function () {
	'use strict';
	const slot = document.getElementById( 'mspdb-home-slot' );
	const template = document.getElementById( 'mspdb-home-template' );
	if ( slot && ! slot.children.length && ! slot.textContent.trim() && template?.content?.querySelector( '.mspdb-home' ) && ! document.querySelector( '.mspdb-home' ) ) {
		slot.appendChild( template.content.cloneNode( true ) );
	}
}() );
