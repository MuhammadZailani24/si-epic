<footer>
        <p>&copy; <?php echo date("Y"); ?> BKK Kelas 1 Banjarmasin. All Rights Reserved.<br>Di Buat Oleh Tim Kerja 4<br>Code By : Muhammad Zailani</p>
    </footer>

    <!-- Modal Pop-Up Daftar Fasyankes Aktif per Wilayah -->
    <div id="modalWilayahFaskes" class="modal" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(4px); justify-content: center; align-items: center; padding: 16px; box-sizing: border-box;">
        <div class="modal-content" style="background: #ffffff; border-radius: 14px; width: 100%; max-width: 500px; max-height: 85vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.2); border-top: 5px solid #0d9488; position: relative; padding: 0;">
            <div style="padding: 20px 24px 16px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                <div>
                    <span style="display: inline-block; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; color: #0d9488; background: #f0fdfa; border: 1px solid #99f6e4; padding: 3px 10px; border-radius: 999px; margin-bottom: 6px;">
                        Fasyankes Aktif Wilayah
                    </span>
                    <h2 id="modalWilayahJudul" style="margin: 0; font-size: 20px; color: #0f172a; line-height: 1.3;">Nama Wilayah</h2>
                    <p id="modalWilayahSubjudul" style="margin: 4px 0 0 0; font-size: 13px; color: #64748b;">Daftar fasilitas pelayanan kesehatan berstatus aktif</p>
                </div>
                <button type="button" onclick="closeModal('modalWilayahFaskes')" aria-label="Tutup" style="background: #f1f5f9; border: none; width: 34px; height: 34px; border-radius: 8px; font-size: 20px; font-weight: bold; color: #475569; cursor: pointer; flex-shrink: 0; line-height: 1;">&times;</button>
            </div>

            <div id="modalWilayahBody" style="padding: 18px 24px; overflow-y: auto; flex: 1;"></div>

            <div style="padding: 14px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; text-align: right;">
                <button type="button" onclick="closeModal('modalWilayahFaskes')" style="background: #0d9488; color: #ffffff; border: none; padding: 9px 20px; border-radius: 8px; font-weight: 700; font-size: 13.5px; cursor: pointer;">Tutup</button>
            </div>
        </div>
    </div>

    <style>
        .kabupaten-polygon {
            cursor: pointer !important;
        }
        .callout-label {
            cursor: pointer;
        }
    </style>

    <!-- Leaflet JS & TopoJSON -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/topojson-client@3"></script>

    <script>
    // Variabel global dataAktif agar bisa diisi secara real-time dari index.php
    window.dataAktif = {
        "BANJARMASIN": 0, "BANJAR BARU": 0, "BANJAR": 0, "BARITO KUALA": 0,
        "TANAH LAUT": 0, "TAPIN": 0, "HULU SUNGAI SELATAN": 0, "HULU SUNGAI TENGAH": 0,
        "HULU SUNGAI UTARA": 0, "TABALONG": 0, "BALANGAN": 0, "TANAH BUMBU": 0, "KOTABARU": 0
    };

    (function () {
        'use strict';

        function isMobile() { return window.innerWidth <= 768; }

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        var map = L.map('map-kalsel', {
            zoomControl: false,
            scrollWheelZoom: false,
            doubleClickZoom: false,
            touchZoom: false,
            dragging: false,
            keyboard: false,
            attributionControl: false,
            zoomSnap: 0,
            zoomAnimation: false,
            fadeAnimation: false
        });
        map.setView([-2.9, 115.4], 8, { animate: false });

        var regionColors = {
            "TABALONG": "#7CB342", "BALANGAN": "#E2573A", "HULU SUNGAI UTARA": "#D9A96B",
            "HULU SUNGAI TENGAH": "#3F8FD2", "HULU SUNGAI SELATAN": "#F2D13A", "TAPIN": "#6DB38F",
            "BARITO KUALA": "#F0A040", "BANJARMASIN": "#9C3D6B", "BANJAR BARU": "#EBE27A",
            "BANJAR": "#C9923A", "TANAH LAUT": "#3FA06B", "TANAH BUMBU": "#7BC043", "KOTABARU": "#2F7D3A"
        };

        var sideOverride = {
            "TABALONG": "left", "HULU SUNGAI UTARA": "left", "HULU SUNGAI SELATAN": "left",
            "TAPIN": "left", "BARITO KUALA": "left", "BANJARMASIN": "left",
            "BANJAR BARU": "left", "TANAH LAUT": "left",
            "BALANGAN": "right", "HULU SUNGAI TENGAH": "right", "KOTABARU": "right",
            "TANAH BUMBU": "right", "BANJAR": "right"
        };

        var kotaList = { "BANJARMASIN": 1, "BANJAR BARU": 1 };

        function normalizeName(raw) {
            var s = String(raw || '').toUpperCase().replace(/\s+/g, ' ').trim();
            if (/^(KABUPATEN |KAB\.? )?KOTA ?BARU$/.test(s)) return 'KOTABARU';
            s = s.replace(/^(KABUPATEN|KAB\.?|KOTA) /, '');
            if (s === 'BANJARBARU') s = 'BANJAR BARU';
            if (s === 'BARU') s = 'KOTABARU';
            return s;
        }
        function titleCase(s) {
            return s.toLowerCase().replace(/(^|\s)\S/g, function (c) { return c.toUpperCase(); });
        }
        function displayName(key) {
            return key === 'BANJAR BARU' ? 'Banjarbaru' : titleCase(key);
        }

        function canon(s) { return String(s || '').toUpperCase().replace(/[^A-Z0-9]/g, ''); }
        function getCounts(key) {
            var src = window.dataAktif || {};
            var v = src[key];
            if (v === undefined) {
                var ck = canon(key);
                for (var k in src) {
                    if (Object.prototype.hasOwnProperty.call(src, k) && canon(k) === ck) { v = src[k]; break; }
                }
            }
            if (v && typeof v === 'object') {
                return {
                    aktif: parseInt(v.aktif, 10) || 0,
                    tidak: parseInt(v.tidak_aktif, 10) || 0,
                    list_aktif: Array.isArray(v.list_aktif) ? v.list_aktif : []
                };
            }
            return { aktif: parseInt(v, 10) || 0, tidak: 0, list_aktif: [] };
        }

        function openWilayahModal(item) {
            var isKota = !!kotaList[item.key];
            var judulWilayah = (isKota ? 'Kota ' : 'Kabupaten ') + displayName(item.key);
            var info = getCounts(item.key);
            var listAktif = info.list_aktif || [];

            var judulEl = document.getElementById('modalWilayahJudul');
            var subjudulEl = document.getElementById('modalWilayahSubjudul');
            var bodyEl = document.getElementById('modalWilayahBody');

            if (!judulEl || !bodyEl) return;

            judulEl.textContent = judulWilayah;
            subjudulEl.textContent = 'Total ' + listAktif.length + ' Fasyankes berstatus aktif';

            if (listAktif.length > 0) {
                var html = '<ul style="list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 10px;">';
                listAktif.forEach(function (faskes, idx) {
                    var nama = typeof faskes === 'object' ? (faskes.nama_fasyankes || '-') : String(faskes);
                    var noIzin = (typeof faskes === 'object' && faskes.no_surat_izin) ? faskes.no_surat_izin : '';
                    html +=
                        '<li style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #10b981; border-radius: 10px;">' +
                            '<div style="display: flex; align-items: flex-start; gap: 10px;">' +
                                '<span style="background: #0d9488; color: #ffffff; font-size: 12px; font-weight: 700; min-width: 24px; height: 24px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; margin-top: 1px;">' + (idx + 1) + '</span>' +
                                '<div>' +
                                    '<div style="font-weight: 700; color: #1e293b; font-size: 14.5px;">' + escapeHtml(nama) + '</div>' +
                                    (noIzin ? '<div style="font-size: 12px; color: #64748b; margin-top: 2px;">No. Izin: ' + escapeHtml(noIzin) + '</div>' : '') +
                                '</div>' +
                            '</div>' +
                            '<span style="background: #dcfce7; color: #15803d; border: 1px solid #86efac; font-size: 11px; font-weight: 800; padding: 3px 9px; border-radius: 999px; white-space: nowrap;">AKTIF</span>' +
                        '</li>';
                });
                html += '</ul>';
                bodyEl.innerHTML = html;
            } else {
                bodyEl.innerHTML =
                    '<div style="text-align: center; padding: 30px 16px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px; color: #64748b;">' +
                        '<div style="font-size: 32px; margin-bottom: 8px;">🏥</div>' +
                        '<div style="font-weight: 700; color: #334155; font-size: 14.5px;">Belum Ada Fasyankes Aktif</div>' +
                        '<p style="margin: 4px 0 0 0; font-size: 13px;">Tidak terdapat Fasyankes berstatus aktif di ' + escapeHtml(judulWilayah) + ' saat ini.</p>' +
                    '</div>';
            }

            openModal('modalWilayahFaskes');
        }

        function chip(type, n, longText, shortText) {
            return '<span class="stat-chip chip-' + type + ' text-' + type + (n === 0 ? ' is-zero' : '') + '"' +
                   ' title="' + longText + ': ' + n + '">' +
                   '<span class="chip-num">' + n + '</span>' +
                   '<span class="chip-lbl"><span class="lbl-long">' + longText + '</span>' +
                   '<span class="lbl-short">' + shortText + '</span></span></span>';
        }
        function chipsHTML(c) {
            return chip('aktif', c.aktif, 'Aktif', 'Aktif') +
                   chip('nonaktif', c.tidak, 'Tidak aktif', 'Nonaktif');
        }

        function ringArea(r) {
            var a = 0;
            for (var i = 0, j = r.length - 1; i < r.length; j = i++) {
                a += r[j][0] * r[i][1] - r[i][0] * r[j][1];
            }
            return Math.abs(a / 2);
        }
        function thin(r, max) {
            if (r.length <= max) return r;
            var step = Math.ceil(r.length / max), out = [];
            for (var i = 0; i < r.length; i += step) out.push(r[i]);
            return out;
        }
        function inRings(x, y, rings) {
            var inside = false;
            rings.forEach(function (r) {
                for (var i = 0, j = r.length - 1; i < r.length; j = i++) {
                    var xi = r[i][0], yi = r[i][1], xj = r[j][0], yj = r[j][1];
                    if (((yi > y) !== (yj > y)) && (x < (xj - xi) * (y - yi) / (yj - yi) + xi)) inside = !inside;
                }
            });
            return inside;
        }
        function distSeg2(px, py, ax, ay, bx, by) {
            var dx = bx - ax, dy = by - ay, l = dx * dx + dy * dy;
            var t = l ? ((px - ax) * dx + (py - ay) * dy) / l : 0;
            t = Math.max(0, Math.min(1, t));
            var cx = ax + t * dx - px, cy = ay + t * dy - py;
            return cx * cx + cy * cy;
        }
        function findAnchor(geometry) {
            var polys = geometry.type === 'Polygon' ? [geometry.coordinates]
                      : geometry.type === 'MultiPolygon' ? geometry.coordinates : [];
            if (!polys.length) return null;

            var best = null, bestA = -1;
            polys.forEach(function (p) {
                var a = ringArea(p[0]);
                if (a > bestA) { bestA = a; best = p; }
            });

            var rings = best.map(function (r) { return thin(r, 360); });
            var minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
            rings[0].forEach(function (c) {
                if (c[0] < minX) minX = c[0]; if (c[0] > maxX) maxX = c[0];
                if (c[1] < minY) minY = c[1]; if (c[1] > maxY) maxY = c[1];
            });

            var N = 26, bestPt = null, bestD = -1;
            for (var ix = 0; ix < N; ix++) {
                for (var iy = 0; iy < N; iy++) {
                    var x = minX + (ix + 0.5) / N * (maxX - minX);
                    var y = minY + (iy + 0.5) / N * (maxY - minY);
                    if (!inRings(x, y, rings)) continue;
                    var d = Infinity;
                    rings.forEach(function (r) {
                        for (var i = 0, j = r.length - 1; i < r.length; j = i++) {
                            var dd = distSeg2(x, y, r[j][0], r[j][1], r[i][0], r[i][1]);
                            if (dd < d) d = dd;
                        }
                    });
                    if (d > bestD) { bestD = d; bestPt = [x, y]; }
                }
            }
            if (!bestPt) bestPt = [(minX + maxX) / 2, (minY + maxY) / 2];
            return { lat: bestPt[1], lng: bestPt[0], area: bestA };
        }

        var SVGNS = 'http://www.w3.org/2000/svg';
        var calloutBox = document.createElement('div');
        calloutBox.className = 'map-callouts';
        var calloutSvg = document.createElementNS(SVGNS, 'svg');
        calloutBox.appendChild(calloutSvg);
        map.getContainer().appendChild(calloutBox);

        var items = [];
        var itemsByKey = {};

        function setActive(item, on) {
            item.el.classList.toggle('is-active', on);
            var c = getCounts(item.key);
            item.el.classList.toggle('hover-aktif', on && c.aktif > 0);
            item.el.classList.toggle('hover-nonaktif', on && c.aktif <= 0);
            item.line.classList.toggle('is-active', on);
            item.dot.classList.toggle('is-active', on);
            item.layers.forEach(function (ly) {
                var node = ly.getElement && ly.getElement();
                if (node) node.classList.toggle('is-hover', on);
            });
        }

        var layoutQueued = false;
        function scheduleLayout() {
            if (layoutQueued) return;
            layoutQueued = true;
            requestAnimationFrame(function () { layoutQueued = false; layoutCallouts(); });
        }

        function applyStatus(item, c) {
            item.layers.forEach(function (ly) {
                var node = ly.getElement && ly.getElement();
                if (!node) return;
                node.classList.toggle('faskes-aktif', c.aktif > 0);
                node.classList.toggle('faskes-nonaktif', c.aktif <= 0);
            });
        }

        window.updateMapLabels = function () {
            var changed = false;
            items.forEach(function (it) {
                var c = getCounts(it.key);
                var sig = c.aktif + '|' + c.tidak;
                var badge = it.el.querySelector('.angka-aktif');
                if (badge && it.sig !== sig) {
                    badge.innerHTML = chipsHTML(c);
                    it.sig = sig;
                    changed = true;
                }
                applyStatus(it, c);
            });
            if (changed && geoBounds) scheduleLayout();
        };

        function createItem(key, namaAsli) {
            var isKota = !!kotaList[key];
            var el = document.createElement('div');
            el.className = 'callout-label';
            el.title = 'Klik untuk melihat Fasyankes aktif di ' + (isKota ? 'Kota ' : 'Kab. ') + displayName(key);
            var initialCounts = getCounts(key);
            el.innerHTML =
                '<span class="nama-kota"><span class="pre">' + (isKota ? 'Kota' : 'Kab.') + ' </span>' +
                displayName(key) + '</span>' +
                '<span class="angka-aktif">' + chipsHTML(initialCounts) + '</span>';
            calloutBox.appendChild(el);

            var line = document.createElementNS(SVGNS, 'path');
            line.setAttribute('class', 'callout-line');
            var dot = document.createElementNS(SVGNS, 'circle');
            dot.setAttribute('class', 'callout-dot');
            dot.setAttribute('r', 3);
            calloutSvg.appendChild(line);
            calloutSvg.appendChild(dot);

            var item = { key: key, el: el, line: line, dot: dot, layers: [], anchor: null, anchorArea: -1, side: null, sig: initialCounts.aktif + '|' + initialCounts.tidak };
            el.addEventListener('mouseenter', function () { setActive(item, true); });
            el.addEventListener('mouseleave', function () { setActive(item, false); });
            el.addEventListener('click', function (e) {
                e.stopPropagation();
                openWilayahModal(item);
            });
            items.push(item);
            itemsByKey[key] = item;
            return item;
        }

        function spread(list, H) {
            var gap = isMobile() ? 5 : 9, margin = 6, i, t = [];
            for (i = 0; i < list.length; i++) {
                var want = list[i].ay - list[i].h / 2;
                var minTop = i === 0 ? margin : t[i - 1] + list[i - 1].h + gap;
                t[i] = Math.max(want, minTop);
            }
            for (i = list.length - 1; i >= 0; i--) {
                var maxTop = (i === list.length - 1 ? H - margin : t[i + 1] - gap) - list[i].h;
                if (t[i] > maxTop) t[i] = maxTop;
            }
            for (i = 0; i < list.length; i++) list[i].y = t[i] + list[i].h / 2;
        }

        var geoBounds = null;

        function layoutCallouts() {
            if (!geoBounds || !items.length) return;
            map.invalidateSize({ animate: false });

            var size = map.getSize(), W = size.x, H = size.y;
            calloutSvg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);

            var maxLabelW = isMobile() ? 92 : 180;
            items.forEach(function (it) {
                it.el.style.maxWidth = maxLabelW + 'px';
                it.el.style.left = '0px';
                it.el.style.top = '0px';
            });
            var colW = 0;
            items.forEach(function (it) {
                it.w = it.el.offsetWidth;
                it.h = it.el.offsetHeight;
                if (it.w > colW) colW = it.w;
            });

            var edge = isMobile() ? 4 : 12;
            var padX = colW + edge + 12;
            map.fitBounds(geoBounds, {
                paddingTopLeft: [padX, 14],
                paddingBottomRight: [padX, 14],
                animate: false
            });

            var sw = map.latLngToContainerPoint(geoBounds.getSouthWest());
            var ne = map.latLngToContainerPoint(geoBounds.getNorthEast());
            var gapMap = isMobile() ? 8 : 18;
            var leftEdge = Math.max(colW + edge, Math.min(sw.x, ne.x) - gapMap);
            var rightEdge = Math.min(W - colW - edge, Math.max(sw.x, ne.x) + gapMap);

            var midX = (sw.x + ne.x) / 2;
            items.forEach(function (it) {
                var p = map.latLngToContainerPoint(L.latLng(it.anchor.lat, it.anchor.lng));
                it.ax = p.x; it.ay = p.y;
                it.side = sideOverride[it.key] || (p.x < midX ? 'left' : 'right');
            });

            ['left', 'right'].forEach(function (side) {
                var list = items.filter(function (it) { return it.side === side; })
                                .sort(function (a, b) { return a.ay - b.ay; });
                spread(list, H);
                list.forEach(function (it) {
                    var ex;
                    if (side === 'left') {
                        it.el.style.left = (leftEdge - it.w) + 'px';
                        ex = leftEdge + 5;
                    } else {
                        it.el.style.left = rightEdge + 'px';
                        ex = rightEdge - 5;
                    }
                    it.el.style.top = (it.y - it.h / 2) + 'px';
                    it.el.classList.remove('left', 'right');
                    it.el.classList.add(side);
                    it.line.setAttribute('d', 'M' + it.ax + ' ' + it.ay + ' L' + ex + ' ' + it.y);
                    it.dot.setAttribute('cx', it.ax);
                    it.dot.setAttribute('cy', it.ay);
                });
            });
        }

        var svgRenderer = L.svg({ padding: 0.5 }).addTo(map);

        (function addShadeDefs() {
            var svg = svgRenderer._container;
            var defs = document.createElementNS(SVGNS, 'defs');
            defs.innerHTML =
                '<linearGradient id="shadeGrad" x1="0" y1="0" x2="1" y2="1">' +
                '<stop offset="0" stop-color="#ffffff" stop-opacity="0.34"/>' +
                '<stop offset="0.5" stop-color="#ffffff" stop-opacity="0"/>' +
                '<stop offset="1" stop-color="#000000" stop-opacity="0.26"/>' +
                '</linearGradient>';
            svg.insertBefore(defs, svg.firstChild);
        })();

        var urlGeoJSON = 'assets/geojson/kalsel.geojson';

        fetch(urlGeoJSON)
            .then(function (response) { return response.json(); })
            .then(function (data) {
                var geojsonData = data.type === "Topology"
                    ? topojson.feature(data, data.objects[Object.keys(data.objects)[0]])
                    : data;

                var baseLayer = L.geoJSON(geojsonData, {
                    renderer: svgRenderer,
                    style: function (feature) {
                        var key = normalizeName(feature.properties.kabkot || feature.properties.kab_kota || "");
                        return {
                            fillColor: regionColors[key] || '#cccccc',
                            fillOpacity: 1,
                            weight: 1.4,
                            opacity: 1,
                            color: '#ffffff',
                            lineJoin: 'round',
                            className: 'kabupaten-polygon'
                        };
                    },
                    onEachFeature: function (feature, layer) {
                        var namaAsli = feature.properties.kabkot || feature.properties.kab_kota || "";
                        var key = normalizeName(namaAsli);
                        var item = itemsByKey[key] || createItem(key, namaAsli);
                        item.layers.push(layer);

                        var cand = feature.geometry ? findAnchor(feature.geometry) : null;
                        if (cand && cand.area > item.anchorArea) {
                            item.anchor = cand;
                            item.anchorArea = cand.area;
                        }
                        layer.on('mouseover', function () { setActive(item, true); });
                        layer.on('mouseout', function () { setActive(item, false); });
                        layer.on('click', function (e) {
                            if (e && e.originalEvent) {
                                L.DomEvent.stopPropagation(e.originalEvent);
                            }
                            openWilayahModal(item);
                        });
                    }
                }).addTo(map);

                L.geoJSON(geojsonData, {
                    renderer: svgRenderer,
                    interactive: false,
                    style: function () {
                        return { fill: true, fillColor: 'url(#shadeGrad)', fillOpacity: 1, stroke: false };
                    }
                }).addTo(map);

                items = items.filter(function (it) {
                    if (it.anchor) return true;
                    it.el.remove(); it.line.remove(); it.dot.remove();
                    return false;
                });

                geoBounds = baseLayer.getBounds();
                window.updateMapLabels();
                layoutCallouts();
                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(function () { layoutCallouts(); });
                }

                var t;
                window.addEventListener('resize', function () {
                    clearTimeout(t);
                    t = setTimeout(layoutCallouts, 150);
                });
            })
            .catch(function (err) {
                console.error('Gagal memuat peta Kalsel:', err);
            });
    })();

    function openModal(modalId) {
        document.getElementById(modalId).style.display = "flex";
        document.body.style.overflow = "hidden";
    }
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = "none";
        document.body.style.overflow = "auto";
    }
    window.addEventListener('click', function(event) {
        if (event.target && event.target.classList && event.target.classList.contains('modal')) {
            event.target.style.display = "none";
            document.body.style.overflow = "auto";
        }
    });
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            var modalWilayah = document.getElementById('modalWilayahFaskes');
            if (modalWilayah && modalWilayah.style.display === 'flex') {
                closeModal('modalWilayahFaskes');
            }
        }
    });
    </script>
</body>
</html>