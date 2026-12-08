/* Tour Book front end: tour filters, peak sorting, profile read-out and the route map. */
(function () {
	'use strict';
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var fmt = function (n, d) { return Number(n).toLocaleString(document.documentElement.lang || undefined, { maximumFractionDigits: d || 0, minimumFractionDigits: d || 0 }); };

	function once(el) { if (el.dataset.tbOn) { return false; } el.dataset.tbOn = '1'; return true; }

	function init(root) {
	/* Tour list filters */
	$$('.tb-tours', root).filter(once).forEach(function (box) {
		var state = { activity: '', year: '' };
		var cards = $$('.tb-card', box), empty = box.querySelector('.tb-empty');
		function apply() {
			var shown = 0;
			cards.forEach(function (c) {
				var ok = (!state.activity || c.dataset.activity === state.activity) && (!state.year || c.dataset.year === state.year);
				c.hidden = !ok;
				if (ok) { shown++; }
			});
			if (empty) { empty.hidden = shown > 0; }
		}
		$$('button[data-f]', box).forEach(function (b) {
			b.addEventListener('click', function () {
				state[b.dataset.f] = b.dataset.v;
				$$('button[data-f="' + b.dataset.f + '"]', box).forEach(function (o) {
					var on = o === b;
					o.classList.toggle('is-on', on);
					o.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				apply();
			});
		});
		$$('select[data-f]', box).forEach(function (s) {
			s.addEventListener('change', function () { state[s.dataset.f] = s.value; apply(); });
		});
	});

	/* Peak register sorting */
	$$('.tb-peaks', root).filter(once).forEach(function (box) {
		var sel = box.querySelector('.tb-sort'), body = box.querySelector('tbody');
		if (!sel || !body) { return; }
		sel.addEventListener('change', function () {
			var k = sel.value, rows = $$('tr', body);
			rows.sort(function (a, b) {
				if (k === 'name') { return a.dataset.name.localeCompare(b.dataset.name); }
				if (k === 'last') { return (b.dataset.last || '').localeCompare(a.dataset.last || ''); }
				return (+b.dataset[k] || 0) - (+a.dataset[k] || 0);
			});
			rows.forEach(function (r) { body.appendChild(r); });
		});
	});

	/* Elevation profile read-out */
	$$('.tb-profile svg', root).filter(once).forEach(function (svg) {
		var P = JSON.parse(svg.dataset.profile || '[]');
		if (!P.length) { return; }
		var vb = svg.viewBox.baseVal, x0 = +svg.dataset.x0, x1 = +svg.dataset.x1, lo = +svg.dataset.lo, hi = +svg.dataset.hi,
			pt = +svg.dataset.pt, pb = +svg.dataset.pb, km = P[P.length - 1][0];
		var g = svg.querySelector('.tb-hover'), line = g.querySelector('line'), dot = g.querySelector('circle');
		var out = svg.closest('figure').querySelector('.tb-readout');
		function at(clientX) {
			var r = svg.getBoundingClientRect();
			var vx = (clientX - r.left) / r.width * vb.width;
			var d = Math.max(0, Math.min(km, (vx - x0) / (x1 - x0) * km));
			var best = P[0];
			for (var i = 1; i < P.length; i++) { if (Math.abs(P[i][0] - d) < Math.abs(best[0] - d)) { best = P[i]; } }
			var X = x0 + best[0] / km * (x1 - x0), Y = vb.height - pb - (best[1] - lo) / (hi - lo) * (vb.height - pt - pb);
			line.setAttribute('x1', X); line.setAttribute('x2', X);
			dot.setAttribute('cx', X); dot.setAttribute('cy', Y);
			g.removeAttribute('hidden');
			out.textContent = fmt(best[0], 1) + ' km · ' + fmt(best[1]) + ' m';
		}
		svg.addEventListener('pointermove', function (e) { at(e.clientX); });
		svg.addEventListener('pointerdown', function (e) { at(e.clientX); });
		svg.addEventListener('pointerleave', function () { g.setAttribute('hidden', ''); out.textContent = ''; });
	});

	maps(root);
	}

	/* Route map (Leaflet, swisstopo map in Switzerland, OpenTopoMap elsewhere) */
	function maps(root) {
		if (!window.L) { window.addEventListener('load', function () { if (window.L) { maps(root); } }); return; }
		$$('.tb-map', root).filter(once).forEach(function (el) {
			var line = JSON.parse(el.dataset.line || '[]');
			if (line.length < 2) { return; }
			var inCH = line.every(function (p) { return p[0] > 45.7 && p[0] < 47.9 && p[1] > 5.8 && p[1] < 10.6; });
			var swiss = L.tileLayer('https://wmts.geo.admin.ch/1.0.0/ch.swisstopo.pixelkarte-farbe/default/current/3857/{z}/{x}/{y}.jpeg', {
				maxZoom: 18, attribution: '© <a href="https://www.swisstopo.admin.ch/">swisstopo</a>'
			});
			var topo = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
				maxZoom: 17, subdomains: 'abc', attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>, <a href="https://opentopomap.org">OpenTopoMap</a>'
			});
			var map = L.map(el, { scrollWheelZoom: false, layers: [inCH ? swiss : topo] });
			L.control.layers({ 'swisstopo': swiss, 'OpenTopoMap': topo }, null, { position: 'topright' }).addTo(map);
			var color = el.dataset.winter === '1' ? '#1b5fcf' : '#d2352b';
			L.polyline(line, { color: '#fff', weight: 7, opacity: 0.85 }).addTo(map);
			var route = L.polyline(line, { color: color, weight: 4 }).addTo(map);
			L.circleMarker(line[0], { radius: 6, color: '#fff', weight: 2, fillColor: '#111', fillOpacity: 1 }).addTo(map).bindTooltip(el.dataset.start || 'Start');
			map.fitBounds(route.getBounds(), { padding: [24, 24] });
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { init(document); }); } else { init(document); }

	/* Elementor: widgets are re-rendered in the editor preview, so set them up again each time. */
	window.addEventListener('elementor/frontend/init', function () {
		if (!window.elementorFrontend || !elementorFrontend.hooks) { return; }
		elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {
			var el = $scope && $scope[0];
			if (el && el.querySelector('.tb-map, .tb-profile, .tb-tours, .tb-peaks')) { init(el); }
		});
	});
})();
