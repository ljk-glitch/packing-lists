/* Tour editor only: the block style "Day label" for paragraphs (second way to the day-label look, next to the class tb-date and the XS size). */
wp.domReady( function () {
	wp.blocks.registerBlockStyle( 'core/paragraph', { name: 'tb-date', label: 'Day label' } );
} );
