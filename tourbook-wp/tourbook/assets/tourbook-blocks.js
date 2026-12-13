/*
 * Tour editor only.
 * 1. Block style "Day label" for paragraphs (second way to the day-label look, next to the class tb-date and the XS size).
 * 2. Lock check (plugin 1.3.65): if the editor or a block carries a lock (templateLock, or a block "lock" that stops
 *    moving or removing), it is removed so paragraphs can be added, moved and deleted. What it found is written to the
 *    browser console as "[Tour Book] editor check" (open it with F12 or Cmd+Option+J) to help find the cause.
 */
wp.domReady( function () {
	wp.blocks.registerBlockStyle( 'core/paragraph', { name: 'tb-date', label: 'Day label' } );

	var tries = 0;
	var timer = setInterval( function () {
		var be = wp.data.dispatch( 'core/block-editor' );
		var sel = wp.data.select( 'core/block-editor' );
		if ( ! be || ! sel || ! sel.getSettings || ! sel.getBlocks ) {
			if ( ++tries > 40 ) { clearInterval( timer ); }
			return;
		}
		if ( ! sel.getBlocks().length && ++tries < 20 ) { return; } // wait until the content is loaded
		clearInterval( timer );
		try {
			var s = sel.getSettings(), found = { templateLock: s.templateLock || false, lockedBlocks: 0, invalidBlocks: 0, blocks: sel.getBlocks().length };
			if ( s.templateLock ) {
				be.updateSettings( { templateLock: false } );
			}
			( function walk( list ) {
				list.forEach( function ( b ) {
					var l = b.attributes && b.attributes.lock;
					if ( l && ( l.move || l.remove ) ) {
						found.lockedBlocks++;
						be.updateBlockAttributes( b.clientId, { lock: { move: false, remove: false } } );
					}
					if ( b.isValid === false ) { found.invalidBlocks++; }
					if ( b.innerBlocks && b.innerBlocks.length ) { walk( b.innerBlocks ); }
				} );
			} )( sel.getBlocks() );
			if ( window.console && console.info ) { console.info( '[Tour Book] editor check', found ); }
		} catch ( e ) {
			if ( window.console && console.warn ) { console.warn( '[Tour Book] editor check failed', e ); }
		}
	}, 500 );
} );
