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
				$('#tb_gpx_remove').val('');
				$('#tb_gpx_name').text(a.filename || a.title);
				$('#tb_gpx_clear').prop('hidden', false);
			});
		}
		frame.open();
	});
	$('#tb_gpx_clear').on('click', function (e) {
		e.preventDefault();
		$('#tb_gpx').val('').trigger('change');
		$('#tb_gpx_remove').val('1');
		$('#tb_gpx_name').text(TourbookAdmin.none);
		$(this).prop('hidden', true);
	});
});

/* Tour Book editor: ordered tour photos (add, upload, drag to reorder). */
jQuery(function ($) {
	var $in = $('#tb_photos');
	if (!$in.length || !window.wp || !wp.media) {
		return;
	}
	function ids() {
		return $in.val() ? $in.val().split(',').filter(Boolean) : [];
	}
	function show(models) {
		var $l = $('#tb_photos_list').empty();
		models.forEach(function (a) {
			var s = a.sizes || {};
			var u = (s.thumbnail || s.medium || s.full || {}).url || a.url;
			$('<img>', { src: u, alt: '' }).css({ width: 72, height: 72, objectFit: 'cover', borderRadius: 4 }).appendTo($l);
		});
		$('#tb_photos_clear').prop('hidden', !models.length);
	}
	$('#tb_photos_pick').on('click', function (e) {
		e.preventDefault();
		var cur = ids();
		var frame = cur.length
			? wp.media.gallery.edit('[gallery ids="' + cur.join(',') + '"]')
			: wp.media({ frame: 'post', state: 'gallery', multiple: true, library: { type: 'image' } });
		frame.on('update', function (selection) {
			var list = selection.map(function (a) { return a.toJSON(); });
			$in.val(list.map(function (a) { return a.id; }).join(',')).trigger('change');
			show(list);
		});
		if (!cur.length) {
			frame.open();
		}
	});
	$('#tb_photos_clear').on('click', function (e) {
		e.preventDefault();
		$in.val('').trigger('change');
		show([]);
	});
});
