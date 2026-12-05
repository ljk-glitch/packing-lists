/* Tour Book editor: pick a GPX file from the media library. */
jQuery(function ($) {
	var frame;
	$('#tb_gpx_pick').on('click', function (e) {
		e.preventDefault();
		if (!frame) {
			frame = wp.media({ title: TourbookAdmin.pick, button: { text: TourbookAdmin.use }, multiple: false });
			frame.on('select', function () {
				var a = frame.state().get('selection').first().toJSON();
				$('#tb_gpx').val(a.id).trigger('change');
				$('#tb_gpx_name').text(a.filename || a.title);
				$('#tb_gpx_clear').prop('hidden', false);
			});
		}
		frame.open();
	});
	$('#tb_gpx_clear').on('click', function (e) {
		e.preventDefault();
		$('#tb_gpx').val('').trigger('change');
		$('#tb_gpx_name').text(TourbookAdmin.none);
		$(this).prop('hidden', true);
	});
});
