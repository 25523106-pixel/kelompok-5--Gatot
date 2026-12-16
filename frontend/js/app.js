/**
 * Logika Portal Publik:
 * - frontend/index.html (Beranda: Statistik, 4 Jalur, Peta 54 SMPN + Simulasi Zonasi, Papan Seleksi)
 * - frontend/informasi-sekolah.html (Direktori berpaginasi + Modal Lihat Detail Sekolah)
 */
(() => {
    'use strict';

    const SLEMAN_CENTER = [-7.716, 110.355];

    function debounce(fn, delay) {
        let timer = null;
        return (...args) => {
            clearTimeout(timer);
            timer = setTimeout(() => fn(...args), delay);
        };
    }

    document.addEventListener('DOMContentLoaded', () => {
        const page = document.body.getAttribute('data-page');
        if (page === 'portal') initBerandaPortal();
        else if (page === 'info-sekolah') initInformasiSekolah();
    });

    function initBerandaPortal() {
        const { escapeHtml, formatNumber, badgeClass, fetchSchools, fetchSeleksi, getBerandaConfig } = window.SPMB;

        function renderBerandaConfig() {
            if (typeof getBerandaConfig !== 'function') return;
            const cfg = getBerandaConfig();
            const setTxt = (id, val) => { const el = document.getElementById(id); if (el && val) el.textContent = val; };
            setTxt('beranda-hero-badge', cfg.hero_badge);
            setTxt('beranda-hero-title', cfg.hero_title);
            setTxt('beranda-hero-subtitle', cfg.hero_subtitle);
            setTxt('beranda-jadwal-ringkas', cfg.jadwal_ringkas);
            setTxt('beranda-pengumuman-ringkas', cfg.pengumuman_ringkas);

            const jadwalBody = document.getElementById('beranda-jadwal-body');
            if (jadwalBody) {
                const items = Array.isArray(cfg.tahapan_jadwal) ? cfg.tahapan_jadwal : [];
                jadwalBody.innerHTML = !items.length
                    ? '<tr><td colspan="5" class="empty-cell">Belum ada jadwal yang dipublikasikan.</td></tr>'
                    : items
                          .map((item, idx) => {
                              const cls = item.status === 'Aktif' ? 'badge-success' : item.status === 'Selesai' ? 'badge-info' : 'badge-warning';
                              return `
                            <tr>
                                <td>${idx + 1}</td>
                                <td><strong>${escapeHtml(item.tahap)}</strong></td>
                                <td><code>${escapeHtml(item.tanggal)}</code></td>
                                <td>${escapeHtml(item.keterangan || '-')}</td>
                                <td><span class="badge ${cls}">${escapeHtml(item.status || 'Aktif')}</span></td>
                            </tr>`;
                          })
                          .join('');
            }
        }
        renderBerandaConfig();

        const seleksiBody = document.getElementById('seleksi-table-body');
        const simLabel = document.getElementById('sim-coords-label');
        const nearestBox = document.getElementById('nearest-schools-box');

        const selQ = document.getElementById('seleksi-q');
        const selKap = document.getElementById('seleksi-kapanewon');
        const selSekolah = document.getElementById('seleksi-sekolah');
        const selJalur = document.getElementById('seleksi-jalur');
        const selStatus = document.getElementById('seleksi-status');

        let map = null;
        let markersLayer = null;
        let simMarker = null;
        let simLine = null;
        let simCoords = null;
        let dropdownsReady = false;
        let lastSchools = [];
        let allSchoolsCache = [];

        function rebuildSekolahDropdown() {
            if (!selSekolah) return;
            const selectedKap = selKap ? selKap.value : '';
            const prevVal = selSekolah.value;
            selSekolah.innerHTML = '<option value="">Semua SMP Negeri</option>';
            const filtered = selectedKap
                ? allSchoolsCache.filter((s) => s.kapanewon === selectedKap)
                : allSchoolsCache;
            let kept = false;
            filtered.forEach((s) => {
                selSekolah.add(new Option(`${s.nama_sekolah} (${s.kapanewon})`, String(s.sekolah_id)));
                if (String(s.sekolah_id) === prevVal) kept = true;
            });
            selSekolah.value = kept ? prevVal : '';
        }

        if (typeof L !== 'undefined' && document.getElementById('portal-map')) {
            map = L.map('portal-map').setView(SLEMAN_CENTER, 11);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);
            markersLayer = L.layerGroup().addTo(map);
            map.on('click', (ev) => setSimCoords(ev.latlng.lat, ev.latlng.lng));
        }

        function setSimCoords(lat, lon) {
            simCoords = { lat: Math.round(lat * 1e7) / 1e7, lon: Math.round(lon * 1e7) / 1e7 };
            if (simLabel) simLabel.textContent = `${simCoords.lat.toFixed(5)}, ${simCoords.lon.toFixed(5)}`;
            if (map && typeof L !== 'undefined') {
                if (!simMarker) {
                    simMarker = L.circleMarker([simCoords.lat, simCoords.lon], {
                        radius: 9, color: '#1055a4', fillColor: '#2563eb', fillOpacity: 0.9, weight: 3,
                    }).addTo(map);
                } else {
                    simMarker.setLatLng([simCoords.lat, simCoords.lon]);
                }
                simMarker.bindPopup('<strong>Titik Domisili Simulasi</strong>').openPopup();
                map.setView([simCoords.lat, simCoords.lon], 13);
            }
            loadSchools();
        }

        function clearSimCoords() {
            simCoords = null;
            if (simLabel) simLabel.textContent = 'Belum dipilih';
            if (simMarker && map) { map.removeLayer(simMarker); simMarker = null; }
            if (simLine && map) { map.removeLayer(simLine); simLine = null; }
            if (nearestBox) {
                nearestBox.innerHTML = '<div class="empty-state"><p class="muted">Klik titik mana pun pada peta Sleman atau pilih tombol simulasi Kapanewon.</p></div>';
            }
            loadSchools();
        }

        function drawLineToSchool(school) {
            if (!map || !simCoords || typeof L === 'undefined') return;
            if (simLine) map.removeLayer(simLine);
            simLine = L.polyline([[simCoords.lat, simCoords.lon], [school.latitude, school.longitude]], {
                color: '#1055a4', weight: 3, dashArray: '6, 8',
            }).addTo(map);
            map.fitBounds(simLine.getBounds(), { padding: [45, 45] });
        }

        function renderNearest(schools) {
            if (!nearestBox || !simCoords) return;
            const top5 = schools.slice(0, 5);
            nearestBox.innerHTML = top5
                .map(
                    (s, idx) => `
                <div class="sim-item" data-focus-school="${s.sekolah_id}">
                    <div>
                        <strong>#${idx + 1} ${escapeHtml(s.nama_sekolah)}</strong>
                        <div class="tiny-meta muted">Kapanewon ${escapeHtml(s.kapanewon)} &bull; Kuota Zonasi: <strong>${s.kuota_zonasi}</strong></div>
                    </div>
                    <span class="badge badge-info">${Number(s.jarak_km).toFixed(2)} km</span>
                </div>`
                )
                .join('');
            nearestBox.querySelectorAll('[data-focus-school]').forEach((el) => {
                el.addEventListener('click', () => {
                    const match = lastSchools.find((item) => item.sekolah_id === Number(el.getAttribute('data-focus-school')));
                    if (match) drawLineToSchool(match);
                });
            });
            if (top5[0]) drawLineToSchool(top5[0]);
        }

        function renderMarkers(schools) {
            if (!markersLayer || typeof L === 'undefined') return;
            markersLayer.clearLayers();
            schools.forEach((s) => {
                const m = L.circleMarker([s.latitude, s.longitude], {
                    radius: 6, color: '#0b3970', fillColor: '#1565c0', fillOpacity: 0.9, weight: 2,
                });
                const dist = typeof s.jarak_km === 'number' ? `<br><strong>Jarak: ${s.jarak_km.toFixed(2)} km</strong>` : '';
                m.bindPopup(`
                    <strong>${escapeHtml(s.nama_sekolah)}</strong><br>
                    <small>NPSN ${escapeHtml(s.npsn)} &bull; ${escapeHtml(s.kapanewon)}</small><br>
                    <small>Zonasi: ${s.kuota_zonasi} | Afirmasi: ${s.kuota_afirmasi} | Prestasi: ${s.kuota_prestasi} | Perpindahan: ${s.kuota_perpindahan}</small>
                    ${dist}
                `);
                m.addTo(markersLayer);
            });
        }

        async function loadSchools() {
            const res = await fetchSchools({
                lat: simCoords ? simCoords.lat : null,
                lon: simCoords ? simCoords.lon : null,
            });
            lastSchools = res.data || [];

            if (res.summary) {
                const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = formatNumber(v); };
                setTxt('stat-total-sekolah', res.summary.total_sekolah);
                setTxt('stat-total-kapanewon', res.summary.total_kapanewon);
                setTxt('stat-total-kuota', res.summary.kuota.total);
                setTxt('stat-total-pendaftar', res.summary.pendaftaran.total);
                setTxt('kuota-zonasi', res.summary.kuota.Zonasi);
                setTxt('kuota-afirmasi', res.summary.kuota.Afirmasi);
                setTxt('kuota-prestasi', res.summary.kuota.Prestasi);
                setTxt('kuota-perpindahan', res.summary.kuota['Perpindahan Orang Tua']);
            }

            if (!dropdownsReady && Array.isArray(res.kapanewon_list)) {
                dropdownsReady = true;
                allSchoolsCache = lastSchools.slice().sort((a, b) => a.nama_sekolah.localeCompare(b.nama_sekolah));
                res.kapanewon_list.forEach((kap) => { if (selKap) selKap.add(new Option(kap, kap)); });
                rebuildSekolahDropdown();
            }

            renderMarkers(lastSchools);
            if (simCoords) renderNearest(lastSchools);
        }

        async function loadSeleksi() {
            const res = await fetchSeleksi(
                {
                    q: selQ ? selQ.value.trim() : '',
                    kapanewon: selKap ? selKap.value : '',
                    sekolah_id: selSekolah ? selSekolah.value : '',
                    jalur: selJalur ? selJalur.value : '',
                    status_seleksi: selStatus ? selStatus.value : '',
                },
                true
            );
            const rows = res.data || [];
            if (!seleksiBody) return;
            seleksiBody.innerHTML = !rows.length
                ? '<tr><td colspan="7" class="empty-cell">Belum ada data pendaftar sesuai filter.</td></tr>'
                : rows
                      .map(
                          (r) => `
                    <tr>
                        <td><strong>${r.peringkat ? '#' + r.peringkat : '-'}</strong></td>
                        <td><strong>${escapeHtml(r.nama_lengkap)}</strong><br><small class="muted">NIK: ${escapeHtml(r.nik)}</small></td>
                        <td>${escapeHtml(r.nama_sekolah)}<br><small class="muted">Kapanewon ${escapeHtml(r.kapanewon)}</small></td>
                        <td><span class="badge badge-info">${escapeHtml(r.jalur_pendaftaran)}</span></td>
                        <td><strong>${Number(r.jarak_km).toFixed(3)} km</strong></td>
                        <td><span class="badge ${badgeClass(r.status_berkas)}">${escapeHtml(r.status_berkas)}</span></td>
                        <td><span class="badge ${badgeClass(r.status_seleksi)}">${escapeHtml(r.status_seleksi)}</span></td>
                    </tr>`
                      )
                      .join('');
        }

        const debSel = debounce(loadSeleksi, 200);
        if (selQ) selQ.addEventListener('input', debSel);
        if (selKap) {
            selKap.addEventListener('change', () => {
                rebuildSekolahDropdown();
                loadSeleksi();
            });
        }
        [selSekolah, selJalur, selStatus].forEach((el) => { if (el) el.addEventListener('change', loadSeleksi); });

        document.querySelectorAll('[data-sim-lat]').forEach((btn) => {
            btn.addEventListener('click', () => setSimCoords(Number(btn.getAttribute('data-sim-lat')), Number(btn.getAttribute('data-sim-lon'))));
        });
        const clr = document.getElementById('portal-btn-clear-sim');
        if (clr) clr.addEventListener('click', clearSimCoords);
        const gps = document.getElementById('portal-btn-gps');
        if (gps) {
            gps.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    return window.SPMB_UI.notify('warning', 'Browser tidak mendukung GPS. Silakan klik lokasi rumah langsung pada peta.');
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => setSimCoords(pos.coords.latitude, pos.coords.longitude),
                    () => window.SPMB_UI.notify('warning', 'Gagal membaca GPS. Silakan klik lokasi rumah langsung pada peta.')
                );
            });
        }

        loadSchools();
        loadSeleksi();
    }

    /* ---------------- Screen 2: Informasi Sekolah (Paginated + Detail Modal) ---------------- */
    function initInformasiSekolah() {
        const { escapeHtml, fetchSchools } = window.SPMB;
        const qInput = document.getElementById('info-q');
        const kapSelect = document.getElementById('info-kap');
        const modeSelect = document.getElementById('info-mode');
        const cariBtn = document.getElementById('btn-info-cari');
        const tbody = document.getElementById('info-table-body');
        const pager = document.getElementById('info-pagination');
        const countBadge = document.getElementById('info-schools-count');
        const modal = document.getElementById('school-detail-modal');
        const modalName = document.getElementById('modal-sch-name');
        const modalBody = document.getElementById('modal-sch-body');

        let kapReady = false;
        let currentPage = 1;
        const perPage = 10;
        let allFiltered = [];

        function renderPage() {
            const totalPages = Math.max(1, Math.ceil(allFiltered.length / perPage));
            if (currentPage > totalPages) currentPage = totalPages;
            const start = (currentPage - 1) * perPage;
            const slice = allFiltered.slice(start, start + perPage);

            if (!slice.length) {
                tbody.innerHTML = '<tr><td colspan="7" class="empty-cell">Sekolah tidak ditemukan.</td></tr>';
            } else {
                tbody.innerHTML = slice
                    .map(
                        (s, i) => `
                    <tr>
                        <td>${start + i + 1}</td>
                        <td><strong>${escapeHtml(s.nama_sekolah)}</strong></td>
                        <td><code>${escapeHtml(s.npsn)}</code></td>
                        <td>${escapeHtml(s.kapanewon)}</td>
                        <td><strong>${s.total_kuota}</strong> kursi</td>
                        <td><span class="badge ${s.total_pendaftar > 0 ? 'badge-info' : 'badge-warning'}">${s.total_pendaftar}</span></td>
                        <td><button type="button" class="btn btn-xs btn-detail" data-view-sch="${s.sekolah_id}">Lihat Detail</button></td>
                    </tr>`
                    )
                    .join('');

                tbody.querySelectorAll('[data-view-sch]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const s = allFiltered.find((x) => x.sekolah_id === Number(btn.getAttribute('data-view-sch')));
                        if (!s) return;
                        modalName.textContent = s.nama_sekolah;
                        modalBody.innerHTML = `
                            <dl class="detail-list" style="margin-bottom:1rem;">
                                <dt>NPSN</dt><dd><code>${escapeHtml(s.npsn)}</code></dd>
                                <dt>Kapanewon</dt><dd>${escapeHtml(s.kapanewon)}, Kabupaten Sleman</dd>
                                <dt>Koordinat Resmi</dt><dd><code>${s.latitude}, ${s.longitude}</code></dd>
                                <dt>Total Daya Tampung</dt><dd><strong>${s.total_kuota} siswa</strong></dd>
                                <dt>Pendaftar Saat Ini</dt><dd>${s.total_pendaftar} siswa (${s.total_terseleksi} terseleksi)</dd>
                            </dl>
                            <h3>Rincian Kuota 4 Jalur</h3>
                            <div class="quota-mini-grid">
                                <div><span>Zonasi</span><strong>${s.kuota_zonasi}</strong></div>
                                <div><span>Afirmasi</span><strong>${s.kuota_afirmasi}</strong></div>
                                <div><span>Prestasi</span><strong>${s.kuota_prestasi}</strong></div>
                                <div><span>Perpindahan</span><strong>${s.kuota_perpindahan}</strong></div>
                            </div>
                            <div style="margin-top:1.15rem;text-align:right;">
                                <a href="login.html" class="btn btn-sm btn-primary">Daftar ke Sekolah Ini &rarr;</a>
                            </div>
                        `;
                        modal.classList.add('is-open');
                    });
                });
            }

            let pgHtml = `<button type="button" class="page-btn" data-pg="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''}>&larr;</button>`;
            for (let p = 1; p <= totalPages; p++) {
                pgHtml += `<button type="button" class="page-btn ${p === currentPage ? 'active' : ''}" data-pg="${p}">${p}</button>`;
            }
            pgHtml += `<button type="button" class="page-btn" data-pg="${currentPage + 1}" ${currentPage >= totalPages ? 'disabled' : ''}>&rarr;</button>`;
            pager.innerHTML = pgHtml;
            pager.querySelectorAll('[data-pg]').forEach((b) => {
                b.addEventListener('click', () => {
                    const target = Number(b.getAttribute('data-pg'));
                    if (target >= 1 && target <= totalPages) {
                        currentPage = target;
                        renderPage();
                    }
                });
            });
        }

        async function load() {
            const res = await fetchSchools({
                q: qInput.value.trim(),
                kapanewon: kapSelect.value,
                filter: modeSelect.value,
            });
            if (!kapReady && Array.isArray(res.kapanewon_list)) {
                kapReady = true;
                res.kapanewon_list.forEach((k) => kapSelect.add(new Option(k, k)));
            }
            allFiltered = res.data || [];
            countBadge.textContent = `${allFiltered.length} Sekolah`;
            currentPage = 1;
            renderPage();
        }

        const debLoad = debounce(load, 200);
        qInput.addEventListener('input', debLoad);
        kapSelect.addEventListener('change', load);
        modeSelect.addEventListener('change', load);
        cariBtn.addEventListener('click', load);
        document.getElementById('btn-close-sch-modal').addEventListener('click', () => modal.classList.remove('is-open'));
        modal.addEventListener('click', (ev) => { if (ev.target === modal) modal.classList.remove('is-open'); });

        load();
    }
})();
