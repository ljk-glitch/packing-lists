/* Tour Book front end: tour filters, peak sorting, profile read-out and the route map. */
(function () {
	'use strict';
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var fmt = function (n, d) { return Number(n).toLocaleString(document.documentElement.lang || undefined, { maximumFractionDigits: d || 0, minimumFractionDigits: d || 0 }); };

	function once(el) { if (el.dataset.tbOn) { return false; } el.dataset.tbOn = '1'; return true; }

	var galleryImages = '.tb-gal img, .tb-mosaic img, .tb-photos img, .single-tour .elementor-widget-image-gallery img';
	function init(root) {
	$$(galleryImages, root).forEach(function (img) {
		if (img.closest('a, button')) { return; }
		img.setAttribute('role', 'button');
		img.tabIndex = 0;
		if (!img.alt && !img.hasAttribute('aria-label')) { img.setAttribute('aria-label', 'Open photo'); }
	});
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
		var reset = box.querySelector('.tb-reset');
		if (reset) {
			reset.addEventListener('click', function () {
				state = { activity: '', year: '' };
				$$('button[data-f]', box).forEach(function (o) { var on = o.dataset.v === ''; o.classList.toggle('is-on', on); o.setAttribute('aria-pressed', on ? 'true' : 'false'); });
				$$('select[data-f]', box).forEach(function (o) { o.value = ''; });
				apply();
			});
		}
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

	/* Summit register: search, sort, show all */
	$$('.tb-reg', root).filter(once).forEach(function (box) {
		var list = box.querySelector('ol'), input = box.querySelector('.tb-rs input'), more = box.querySelector('.tb-more'),
			info = box.querySelector('.tb-rinfo'), none = box.querySelector('.tb-rnone');
		if (!list) { return; }
		var rows = $$('li', list), total = rows.length;
		var norm = function (v) { return String(v || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim(); };
		function filter() {
			var q = input ? norm(input.value) : '', n = 0;
			box.classList.toggle('is-search', !!q);
			rows.forEach(function (r) {
				var hit = !q || (r.dataset.q || '').indexOf(q) !== -1;
				r.hidden = !hit;
				if (hit) { n++; }
			});
			if (q) { box.classList.add('is-open'); } else if (!box.dataset.opened) { box.classList.remove('is-open'); }
			if (more) { more.hidden = !!q || !!box.dataset.opened; }
			if (none) { none.hidden = n > 0; }
			if (info) { info.textContent = q ? info.dataset.of.replace('%1$s', n).replace('%2$s', total) : info.dataset.all; }
		}
		function relimit() {
			var lim = +box.dataset.limit || 0;
			rows.forEach(function (r, i) { r.classList.toggle('tb-over', !!lim && i >= lim); });
		}
		if (input) { input.addEventListener('input', filter); }
		$$('.tb-rt button', box).forEach(function (b) {
			b.addEventListener('click', function () {
				var k = b.dataset.k;
				$$('.tb-rt button', box).forEach(function (o) { var on = o === b; o.classList.toggle('is-on', on); o.setAttribute('aria-pressed', on ? 'true' : 'false'); });
				rows.sort(function (a, c) {
					if (k === 'name') { return a.dataset.name.localeCompare(c.dataset.name); }
					if (k === 'last') { return (c.dataset.last || '').localeCompare(a.dataset.last || ''); }
					return (+c.dataset[k] || 0) - (+a.dataset[k] || 0) || (+c.dataset.height || 0) - (+a.dataset.height || 0);
				});
				rows.forEach(function (r) { list.appendChild(r); });
				relimit();
			});
		});
		if (more) {
			more.addEventListener('click', function () {
				box.dataset.opened = '1'; box.classList.add('is-open'); more.hidden = true; more.setAttribute('aria-expanded', 'true');
			});
		}
	});

	/* Elevation profile read-out */
	$$('.tb-profile svg', root).filter(once).forEach(function (svg) {
		var P = JSON.parse(svg.dataset.profile || '[]');
		if (!P.length) { return; }
		var vb = svg.viewBox.baseVal, x0 = +svg.dataset.x0, x1 = +svg.dataset.x1, lo = +svg.dataset.lo, hi = +svg.dataset.hi,
			pt = +svg.dataset.pt, pb = +svg.dataset.pb, km = P[P.length - 1][0];
		var g = svg.querySelector('.tb-hover'), line = g.querySelector('line'), dot = g.querySelector('circle');
		var out = svg.closest('figure').querySelector('.tb-readout');
		var PM = []; try { PM = JSON.parse(svg.dataset.pm || '[]'); } catch (err) { PM = []; }
		var mark = null;
		/* The matching point on the route map (public route points only, see tourbook_profile_map_points). */
		function onMap(i) {
			var m = document.querySelector('.tb-map');
			var ll = PM[i];
			if (!m || !m.tbMap || !window.L || !ll) { if (mark) { mark.remove(); mark = null; } return; }
			if (!mark) { mark = L.circleMarker(ll, { radius: 7, color: '#fff', weight: 2, fillColor: '#111', fillOpacity: 1, interactive: false }).addTo(m.tbMap); } else { mark.setLatLng(ll); }
		}
		function offMap() { if (mark) { mark.remove(); mark = null; } }
		function at(clientX) {
			var r = svg.getBoundingClientRect();
			var vx = (clientX - r.left) / r.width * vb.width;
			var d = Math.max(0, Math.min(km, (vx - x0) / (x1 - x0) * km));
			var best = P[0], bi = 0;
			for (var i = 1; i < P.length; i++) { if (Math.abs(P[i][0] - d) < Math.abs(best[0] - d)) { best = P[i]; bi = i; } }
			var X = x0 + best[0] / km * (x1 - x0), Y = vb.height - pb - (best[1] - lo) / (hi - lo) * (vb.height - pt - pb);
			line.setAttribute('x1', X); line.setAttribute('x2', X);
			dot.setAttribute('cx', X); dot.setAttribute('cy', Y);
			g.removeAttribute('hidden');
			out.textContent = fmt(best[0], 1) + ' km · ' + fmt(best[1]) + ' m';
			if (PM.length) { onMap(bi); }
		}
		svg.addEventListener('pointermove', function (e) { at(e.clientX); });
		svg.addEventListener('pointerdown', function (e) { at(e.clientX); });
		/* Mouse: everything goes away when the pointer leaves. Touch: the point stays after lifting the finger (pointerleave follows every touch end) until the next touch. */
		svg.addEventListener('pointerleave', function (e) { if (e.pointerType && e.pointerType !== 'mouse') { return; } g.setAttribute('hidden', ''); out.textContent = ''; offMap(); });
	});

	/* Summit labels on the profile: keep them inside the box, lift the ones that would overlap,
	   and switch to numbers with a list below when even that does not fit. */
	$$('.tb-profile.tb-has-sum', root).filter(function (f) { return !f.dataset.tbSum && (f.dataset.tbSum = '1'); }).forEach(function (fig) {
		var pbox = fig.querySelector('.tb-pbox'), labels = $$('.tb-sl', fig);
		function fit(num) {
			fig.classList.toggle('tb-sum-num', num);
			pbox.style.marginTop = '';
			var B = pbox.getBoundingClientRect(), placed = [], ok = true, minTop = B.top;
			labels.forEach(function (l) {
				l.style.setProperty('--dx', '0px'); l.style.setProperty('--lift', '0px');
				var r = l.getBoundingClientRect(), dx = 0;
				if (r.left < B.left) { dx = B.left - r.left; } else if (r.right > B.right) { dx = B.right - r.right; }
				l.style.setProperty('--dx', dx + 'px');
				var R = { l: r.left + dx - 3, r: r.right + dx + 3, t: r.top, b: r.bottom }, step = r.height + 3, lift = 0, tries = num ? 6 : 2;
				function hit(k) { return placed.some(function (p) { return R.l < p.r && R.r > p.l && R.t - k < p.b && R.b - k > p.t; }); }
				while (hit(lift) && tries-- > 0) { lift += step; }
				if (hit(lift)) { ok = false; }
				l.style.setProperty('--lift', lift + 'px');
				placed.push({ l: R.l, r: R.r, t: R.t - lift, b: R.b - lift });
				minTop = Math.min(minTop, R.t - lift);
			});
			if (minTop < B.top) { pbox.style.marginTop = Math.ceil(B.top - minTop) + 'px'; }
			return ok;
		}
		function layout() { if (!fit(false)) { fit(true); } }
		layout();
		var t;
		window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(layout, 120); });
		if (document.fonts && document.fonts.ready) { document.fonts.ready.then(layout); }
	});

	maps(root);
	mosaics(root);
	}

	/* Route map (Leaflet, swisstopo map in Switzerland, OpenTopoMap elsewhere) */
	/* Mosaic: each photo gets a share of its row that matches its shape. */
	function mosaics(root) {
		var sel = '.tb-mosaic, .single-tour .elementor-widget-image-gallery';
		var boxes = $$(sel, root);
		if (root.matches && root.matches(sel)) { boxes.unshift(root); }
		boxes.filter(function (b) { return !b.dataset.tbMo && (b.dataset.tbMo = '1'); }).forEach(function (box) {
			var grid = box.classList.contains('tb-mosaic') ? box : box.querySelector('.gallery');
			if (!grid) { return; }
			var items = $$('.tb-gi, .gallery-item', grid);
			function layout() {
				var cs = getComputedStyle(grid);
				if (cs.display !== 'grid') { return; }
				var gap = parseFloat(cs.columnGap) || 0;
				grid.classList.add('tb-mas-on');
				items.forEach(function (it) { it.style.gridRowEnd = ''; });
				var hs = items.map(function (it) { return it.getBoundingClientRect().height; });
				items.forEach(function (it, k) { it.style.gridRowEnd = 'span ' + Math.max(1, Math.ceil((hs[k] + gap) / 2)); });
				lastI = first ? first.clientWidth : 0;
			}
			layout();
			$$('img', grid).forEach(function (im) { if (!im.complete) { im.addEventListener('load', layout); } });
			var t;
			window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(layout, 120); });
			// Re-layout when the box or the column width changes (e.g. the phone column setting arrives
			// after the first layout, or the editor switches device): both change a photo's width.
			var first = items[0], lastW = grid.clientWidth, lastI = first ? first.clientWidth : 0;
			if (window.ResizeObserver) {
				var ro = new ResizeObserver(function () {
					var w = grid.clientWidth, iw = first ? first.clientWidth : 0;
					if (w === lastW && iw === lastI) { return; }
					lastW = w; lastI = iw; clearTimeout(t); t = setTimeout(layout, 60);
				});
				ro.observe(grid);
				if (first) { ro.observe(first); }
			}
			window.addEventListener('load', layout);
		});
	}

	/* Tap a photo in a tour gallery to see it big; swipe or arrows for the next one. */
	function big(img) {
		var a = img.closest('a');
		if (a && /\.(jpe?g|png|webp|gif|avif|heic)(\?|$)/i.test(a.href)) { return a.href; }
		var best = img.currentSrc || img.src, bw = 0;
		(img.getAttribute('srcset') || '').split(',').forEach(function (c) {
			var p = c.trim().split(/\s+/), w = parseInt(p[1], 10) || 0;
			if (w > bw) { bw = w; best = p[0]; }
		});
		return best;
	}
	function lightbox(list, i, opener) {
		var overflow = document.documentElement.style.overflow;
		var box = document.createElement('div');
		box.className = 'tb-lb-box';
		box.setAttribute('role', 'dialog');
		box.setAttribute('aria-modal', 'true');
		box.setAttribute('aria-label', 'Photo gallery');
		box.innerHTML = '<img alt=""><figcaption></figcaption><button class="tb-x" aria-label="Close">×</button><button class="tb-prev" aria-label="Previous">‹</button><button class="tb-next" aria-label="Next">›</button>';
		var pic = box.querySelector('img'), cap = box.querySelector('figcaption');
		function show(n) { i = (n + list.length) % list.length; pic.src = big(list[i]); pic.alt = list[i].alt || ''; var f = list[i].closest('figure'), c = f && f.querySelector('figcaption'); cap.textContent = c ? c.textContent.trim() : ''; }
		function close() {
			box.remove();
			document.removeEventListener('keydown', key);
			document.documentElement.style.overflow = overflow;
			if (opener.isConnected) { opener.focus({ preventScroll: true }); }
		}
		function key(e) {
			if (e.key === 'Tab') {
				var controls = $$('button', box).filter(function (b) { return b.getClientRects().length; });
				var n = controls.indexOf(document.activeElement);
				e.preventDefault();
				controls[(n + (e.shiftKey ? -1 : 1) + controls.length) % controls.length].focus();
			} else if (e.key === 'Escape') { close(); }
			else if (e.key === 'ArrowRight') { show(i + 1); }
			else if (e.key === 'ArrowLeft') { show(i - 1); }
		}
		box.addEventListener('click', function (e) {
			if (e.target.classList.contains('tb-prev')) { show(i - 1); } else if (e.target.classList.contains('tb-next') || (e.target === pic && list.length > 1)) { show(i + 1); } else { close(); }
		});
		var x0 = null;
		box.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
		box.addEventListener('touchend', function (e) {
			if (x0 === null) { return; }
			var dx = e.changedTouches[0].clientX - x0; x0 = null;
			if (Math.abs(dx) > 40) { e.preventDefault(); show(dx < 0 ? i + 1 : i - 1); }
		});
		document.addEventListener('keydown', key);
		document.documentElement.style.overflow = 'hidden';
		document.body.appendChild(box);
		show(i);
		box.querySelector('.tb-x').focus();
	}
	document.addEventListener('keydown', function (e) {
		if ((e.key === 'Enter' || e.key === ' ') && e.target.matches && e.target.matches(galleryImages) && !e.target.closest('a, button')) {
			e.preventDefault();
			e.target.click();
		}
	});
	document.addEventListener('click', function (e) {
		if (!e.target.closest) { return; }
		var opener = e.target.closest('a, button');
		var img = e.target.closest(galleryImages) || (opener && opener.querySelector(galleryImages));
		if (!img) { return; }
		var link = img.closest('a');
		if (link && link.dataset.elementorOpenLightbox && link.dataset.elementorOpenLightbox !== 'no' && !img.closest('.tb-gal, .tb-mosaic')) { return; }
		e.preventDefault();
		var gal = img.closest('.tb-gal, .tb-mosaic, .tb-photos, .elementor-widget-image-gallery');
		var list = $$('img', gal);
		lightbox(list, Math.max(0, list.indexOf(img)), opener || img);
	});

	/* When the map can't load (blocked script, no network, tile server down) say so instead of a grey box. */
	function mapFail(el) {
		if (el.querySelector('.tb-map-err')) { return; }
		var m = document.createElement('p');
		m.className = 'tb-map-err';
		m.textContent = 'The map could not load right now. The route is still in the elevation profile and the GPX download.';
		if (el.classList.contains('tb-imap')) { m.textContent = 'The map could not load right now. All tours are listed below.'; }
		el.appendChild(m);
		el.classList.add('tb-map-off');
	}
	function watchTiles(map, el) {
		var ok = false, bad = 0;
		map.eachLayer(function (l) {
			if (!l.on || !l.getTileUrl) { return; }
			l.on('tileload', function () { ok = true; var e = el.querySelector('.tb-map-err'); if (e) { e.remove(); el.classList.remove('tb-map-off'); } });
			l.on('tileerror', function () { bad++; if (!ok && bad >= 4) { mapFail(el); } });
		});
		setTimeout(function () { if (!ok && navigator.onLine === false) { mapFail(el); } }, 6000);
	}
	/* A plain sketch of the route under the map: shows while tiles load, when they can't, and in a PDF / print where lazy maps never start. */
	function sketch(el) {
		if (el.dataset.tbSketch || !el.classList.contains('tb-map')) { return; }
		var line, lines; try { line = JSON.parse(el.dataset.line || '[]'); lines = el.dataset.lines ? JSON.parse(el.dataset.lines) : [line]; } catch (e) { return; }
		if (line.length < 2) { return; }
		el.dataset.tbSketch = '1';
		var la = line.map(function (p) { return p[0]; }), lo = line.map(function (p) { return p[1]; });
		var a0 = Math.min.apply(null, la), a1 = Math.max.apply(null, la), o0 = Math.min.apply(null, lo), o1 = Math.max.apply(null, lo);
		var k = Math.cos((a0 + a1) / 2 * Math.PI / 180), W = (o1 - o0) * k || 1e-6, H = (a1 - a0) || 1e-6, S = 1000, sc = (S - 80) / Math.max(W, H);
		var ox = (S - W * sc) / 2, oy = (S - H * sc) / 2;
		var ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS(ns, 'svg');
		svg.setAttribute('viewBox', '0 0 ' + S + ' ' + S); svg.setAttribute('preserveAspectRatio', 'xMidYMid meet'); svg.setAttribute('class', 'tb-sketch'); svg.setAttribute('aria-hidden', 'true');
		lines.forEach(function (ln, i) { /* one polyline per stage: stages are never joined */
			var pts = ln.map(function (p) { return (ox + (p[1] - o0) * k * sc).toFixed(1) + ',' + (oy + (a1 - p[0]) * sc).toFixed(1); }).join(' ');
			var pl = document.createElementNS(ns, 'polyline'); pl.setAttribute('points', pts); pl.setAttribute('fill', 'none'); pl.setAttribute('stroke', el.dataset.winter === '1' ? '#1b5fcf' : '#d2352b'); pl.setAttribute('stroke-width', '6'); pl.setAttribute('stroke-linejoin', 'round'); pl.setAttribute('vector-effect', 'non-scaling-stroke');
			if (i % 2) { pl.setAttribute('stroke-opacity', '.6'); }
			svg.appendChild(pl);
		});
		el.insertBefore(svg, el.firstChild);
	}
	/* Print / save as PDF: start every map now (they are lazy) and give tiles a moment. */
	window.addEventListener('beforeprint', function () {
		$$('.tb-map, .tb-imap').forEach(function (e) { delete e.dataset.tbWait; });
		if (window.L) { document.tbLazy = true; maps(document); document.tbLazy = false; }
		$$('.tb-map').forEach(sketch);
	});
	function maps(root) {
		$$('.tb-map', root).forEach(sketch);
		if (window.IntersectionObserver && !root.tbLazy) {
			var els = $$('.tb-map, .tb-imap', root).filter(function (e) { return !e.dataset.tbOn && !e.dataset.tbWait; });
			if (els.length) {
				var io = new IntersectionObserver(function (entries) {
					entries.forEach(function (en) {
						if (!en.isIntersecting) { return; }
						io.unobserve(en.target);
						delete en.target.dataset.tbWait;
						var box = en.target.parentNode || document;
						box.tbLazy = true; maps(box); box.tbLazy = false;
					});
				}, { rootMargin: '300px' });
				els.forEach(function (e) { e.dataset.tbWait = '1'; io.observe(e); });
				return;
			}
		}
		if (!window.L) {
			window.addEventListener('load', function () {
				if (window.L) { maps(root); } else { $$('.tb-map, .tb-imap', root).forEach(mapFail); }
			});
			return;
		}
		indexMaps(root);
		$$('.tb-map', root).filter(function (e) { return !e.dataset.tbWait; }).filter(once).forEach(function (el) {
			var line = JSON.parse(el.dataset.line || '[]');
			var lines = el.dataset.lines ? JSON.parse(el.dataset.lines) : [line];
			if (line.length < 2) { return; }
			var inCH = line.every(function (p) { return p[0] > 45.7 && p[0] < 47.9 && p[1] > 5.8 && p[1] < 10.6; });
			var swiss = L.tileLayer('https://wmts.geo.admin.ch/1.0.0/ch.swisstopo.pixelkarte-farbe/default/current/3857/{z}/{x}/{y}.jpeg', {
				maxZoom: 18, attribution: '© <a href="https://www.swisstopo.admin.ch/">swisstopo</a>'
			});
			var topo = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
				maxZoom: 17, subdomains: 'abc', attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>, <a href="https://opentopomap.org">OpenTopoMap</a>'
			});
			var map = L.map(el, { scrollWheelZoom: false, layers: [inCH ? swiss : topo] });
			el.tbMap = map; /* the elevation profile puts its scrub marker on this map */
			L.control.layers({ 'swisstopo': swiss, 'OpenTopoMap': topo }, null, { position: 'topright' }).addTo(map);
			var color = el.dataset.winter === '1' ? '#1b5fcf' : '#d2352b';
			var route = L.featureGroup();
			lines.forEach(function (ln, i) { /* one line per stage (multi-day): subtle alternating tone, small stage number at each start */
				L.polyline(ln, { color: '#fff', weight: 7, opacity: 0.85 }).addTo(map);
				route.addLayer(L.polyline(ln, { color: color, weight: 4, opacity: i % 2 ? 0.65 : 1 }).addTo(map));
				if (lines.length > 1) { L.marker(ln[0], { icon: L.divIcon({ className: 'tb-stage-n', html: String(i + 1), iconSize: [18, 18] }), interactive: false, keyboard: false }).addTo(map); }
			});
			L.circleMarker(line[0], { radius: 6, color: '#fff', weight: 2, fillColor: '#111', fillOpacity: 1 }).addTo(map).bindTooltip(tip(el.dataset.start || 'Start'));
			map.fitBounds(route.getBounds(), { padding: [24, 24] });
			watchTiles(map, el);
		});
	}
	/* Tour index map: a dot per tour at its high point. */
	function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
	function safeUrl(u) { return /^https?:\/\//i.test(String(u || '')) ? String(u) : ''; }
	function tip(text) { var s = document.createElement('span'); s.textContent = text; return s; }
	function indexMaps(root) {
		if (!window.L) { return; }
		$$('.tb-imap', root).filter(function (e) { return !e.dataset.tbWait; }).filter(once).forEach(function (el) {
			var pins = JSON.parse(el.dataset.pins || '[]');
			if (!pins.length) { return; }
			var swiss = L.tileLayer('https://wmts.geo.admin.ch/1.0.0/ch.swisstopo.pixelkarte-grau/default/current/3857/{z}/{x}/{y}.jpeg', {
				maxZoom: 18, attribution: '© <a href="https://www.swisstopo.admin.ch/">swisstopo</a>'
			});
			var colour = L.tileLayer('https://wmts.geo.admin.ch/1.0.0/ch.swisstopo.pixelkarte-farbe/default/current/3857/{z}/{x}/{y}.jpeg', {
				maxZoom: 18, attribution: '© <a href="https://www.swisstopo.admin.ch/">swisstopo</a>'
			});
			var topo = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
				maxZoom: 17, subdomains: 'abc', attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>, <a href="https://opentopomap.org">OpenTopoMap</a>'
			});
			var map = L.map(el, { scrollWheelZoom: false, layers: [swiss] });
			L.control.layers({ 'swisstopo grey': swiss, 'swisstopo': colour, 'OpenTopoMap': topo }, null, { position: 'topright' }).addTo(map);
			var group = L.featureGroup().addTo(map);
			pins.forEach(function (p) {
				var c = p.w ? '#2f5d9e' : '#b4532a';
				var u = safeUrl(p.u), im = safeUrl(p.i);
				if (!u) { return; }
				var html = '<a class="tb-pop" href="' + esc(u) + '">' + (im ? '<img src="' + esc(im) + '" alt="" loading="lazy">' : '') +
					'<span class="tb-pop-k" style="color:' + c + '">' + esc(p.k) + ' · ' + esc(p.d) + '</span><b>' + esc(p.t) + '</b></a>';
				L.circleMarker(p.p, { radius: 7, color: '#fff', weight: 2, fillColor: c, fillOpacity: 1 }).addTo(group)
					.bindPopup(html, { className: 'tb-popup', maxWidth: 240, minWidth: 200, closeButton: false });
			});
			if (!group.getLayers().length) { map.setView([46.8, 8.2], 7); watchTiles(map, el); return; }
			var b = group.getBounds();
			if (group.getLayers().length === 1) { map.setView(b.getCenter(), 11); } else { map.fitBounds(b, { padding: [28, 28], maxZoom: 12 }); }
			watchTiles(map, el);
		});
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { init(document); }); } else { init(document); }

	/* Elementor: widgets are re-rendered in the editor preview, so set them up again each time. */
	window.addEventListener('elementor/frontend/init', function () {
		if (!window.elementorFrontend || !elementorFrontend.hooks) { return; }
		elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {
			var el = $scope && $scope[0];
			if (el && (el.classList.contains('elementor-widget-image-gallery') || el.querySelector('.tb-map, .tb-imap, .tb-profile, .tb-tours, .tb-peaks, .tb-reg, .tb-mosaic'))) { init(el); }
		});
	});
})();
