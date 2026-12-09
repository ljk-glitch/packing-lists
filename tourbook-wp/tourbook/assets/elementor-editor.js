/* Tour book: in the Elementor editor, save a Tour details change at once and reload the preview. */
( function () {
	'use strict';
	var keys = [ 'tb_image', 'tb_date', 'tb_activity', 'tb_subtitle', 'tb_region', 'tb_start', 'tb_distance', 'tb_vert', 'tb_high', 'tb_time', 'tb_grade', 'tb_danger', 'tb_turned', 'tb_badge', 'tb_badge_text', 'tb_goal', 'tb_peaks', 'tb_featured', 'tb_conditions', 'tb_gear', 'tb_fueling', 'tb_photos' ];
	var timer = null;

	function save() {
		var doc = window.elementor && elementor.documents && elementor.documents.getCurrent ? elementor.documents.getCurrent() : null;
		var status = doc && doc.container && doc.container.settings ? doc.container.settings.get( 'post_status' ) : '';
		var cmd = 'publish' === status || 'private' === status || 'future' === status ? 'document/save/update' : 'document/save/draft';
		var run = window.$e && $e.run ? $e.run( cmd ) : null;
		if ( run && run.then ) {
			run.then( function () {
				elementor.reloadPreview();
			} );
		}
	}

	function changed() {
		clearTimeout( timer );
		timer = setTimeout( save, 1200 );
	}

	function hook() {
		if ( ! window.elementor || ! elementor.settings || ! elementor.settings.page || ! elementor.settings.page.addChangeCallback ) {
			return false;
		}
		keys.forEach( function ( k ) {
			elementor.settings.page.addChangeCallback( k, changed );
		} );
		return true;
	}

	if ( window.elementor && elementor.on ) {
		elementor.on( 'preview:loaded', function once() {
			if ( hook() ) {
				elementor.off( 'preview:loaded', once );
			}
		} );
	} else {
		window.addEventListener( 'elementor/init', hook );
	}
}() );
