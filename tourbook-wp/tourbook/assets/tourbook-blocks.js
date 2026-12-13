/*
 * Tour editor only.
 * 1. Block style "Day label" for paragraphs (second way to the day-label look, next to the class tb-date and the XS size).
 * 2. Lock check: if the editor or a block carries a lock (templateLock, or a block "lock" that stops moving or
 *    removing), it is removed so paragraphs can be added, moved and deleted.
 * 3. A visible notice in the editor (no console needed): plugin version, what the lock check found, and any script
 *    error of the page. No notice at all = this file was not loaded (old plugin version, cache or script optimiser).
 *    The same result is also written to the browser console as "[Tour Book] editor check".
 */
( function () {
	window.tourbookEditorRan = true;
	var errors = [];
	window.addEventListener( 'error', function ( e ) {
		if ( errors.length < 5 ) {
			errors.push( String( e.message || 'error' ) + ( e.filename ? ' (' + String( e.filename ).split( '/' ).slice( -2 ).join( '/' ) + ':' + e.lineno + ')' : '' ) );
		}
	} );

	function pill( text ) {
		var p = document.getElementById( 'tb-editor-pill' );
		if ( p ) { p.textContent = text; }
	}

	function notice( text, status ) {
		try {
			wp.data.dispatch( 'core/notices' ).createNotice( status || 'info', text, { isDismissible: true, type: 'default' } );
		} catch ( e ) { /* the console line below still tells */ }
	}

	wp.domReady( function () {
		var ver = ( window.tourbookEditor && window.tourbookEditor.version ) || '?';
		try {
			wp.blocks.registerBlockStyle( 'core/paragraph', { name: 'tb-date', label: 'Day label' } );
		} catch ( e ) {
			errors.push( 'block style: ' + e.message );
		}

		var tries = 0;
		var timer = setInterval( function () {
			var be = wp.data.dispatch( 'core/block-editor' );
			var sel = wp.data.select( 'core/block-editor' );
			if ( ! be || ! sel || ! sel.getSettings || ! sel.getBlocks ) {
				if ( ++tries > 40 ) {
					clearInterval( timer );
					pill( 'Tour Book ' + ver + ': the block editor did not start in 20 seconds.' );
					( function () { var pe = document.getElementById( 'tb-editor-pill' ); if ( pe ) { pe.style.display = 'block'; } } )();
					notice( 'Tour Book ' + ver + ': the block editor did not start in 20 seconds.', 'warning' );
				}
				return;
			}
			if ( ! sel.getBlocks().length && ++tries < 20 ) { return; } // wait until the content is loaded
			clearInterval( timer );
			var found = { version: ver, templateLock: false, lockedBlocks: 0, invalidBlocks: 0, blocks: 0 };
			try {
				var s = sel.getSettings();
				found.templateLock = s.templateLock || false;
				if ( s.templateLock ) {
					be.updateSettings( { templateLock: false } );
				}
				( function walk( list ) {
					list.forEach( function ( b ) {
						found.blocks++;
						var l = b.attributes && b.attributes.lock;
						if ( l && ( l.move || l.remove ) ) {
							found.lockedBlocks++;
							be.updateBlockAttributes( b.clientId, { lock: { move: false, remove: false } } );
						}
						if ( b.isValid === false ) { found.invalidBlocks++; }
						if ( b.innerBlocks && b.innerBlocks.length ) { walk( b.innerBlocks ); }
					} );
				} )( sel.getBlocks() );
			} catch ( e ) {
				errors.push( 'check: ' + e.message );
			}
			found.errors = errors.slice();
			if ( window.console && console.info ) { console.info( '[Tour Book] editor check', found ); }
			var msg = 'Tour Book ' + ver + ' editor check: template lock ' + ( found.templateLock ? 'FOUND and removed' : 'none' ) + ', locked blocks ' + found.lockedBlocks + ' (removed), invalid blocks ' + found.invalidBlocks + ', blocks ' + found.blocks + '.';
			if ( errors.length ) { msg += ' Script errors: ' + errors.join(' | '); }
			var problem = !! ( errors.length || found.invalidBlocks || found.templateLock || found.lockedBlocks );
			if ( problem || window.tourbookDebug ) {
				pill( msg );
				var pe = document.getElementById( 'tb-editor-pill' );
				if ( pe ) { pe.style.display = 'block'; }
				notice( msg, problem ? 'warning' : 'info' );
			}
			var st = document.getElementById( 'tb-editor-status' );
			if ( st ) { st.textContent = 'editor check ran: ' + msg.replace( /^Tour Book [^ ]+ editor check: /, '' ); }
			if ( window.tourbookEditor && window.tourbookEditor.noReport ) {
				notice( 'This tour page is built with Elementor and has no "Tour report" widget, so text written here is not shown on the page. Edit it with Elementor, or add the Tour report widget there.', 'warning' );
			}
		}, 500 );
	} );
} )();
