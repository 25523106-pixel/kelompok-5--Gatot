/**
 * Frontend Portal Publik PPDB / SPMB Online Kabupaten Sleman.
 * Terhubung langsung ke backend PHP:
 *   - api/sekolah.php  (daftar sekolah, koordinat, kuota 4 jalur, total pendaftar)
 *   - api/seleksi.php  (pendaftar, jarak Haversine, status berkas & status seleksi)
 */
(() => {
    'use strict';

    const SLEMAN_CENTER = [-7.716, 110.355];
    const THEME_KEY = 'spmb_sleman_theme';

    const JADWAL_RESMI = [
        {
            nama: 'Pendaftaran Akun Siswa',
            tanggal: '16 – 18 Juni 2026',
            keterangan: 'Calon siswa atau operator sekolah membuat akun menggunakan NIK dan Nomor KK.',
            status: 'Aktif',
        },
        {
            nama: 'Pilih Sekolah & Unggah Berkas',
            tanggal: '16 – 19 Juni 2026',
            keterangan: 'Memilih SMP Negeri tujuan, jalur pendaftaran, titik domisili, serta unggah berkas persyaratan.',
            status: 'Aktif',
        },
        {
            nama: 'Verifikasi KK & Jarak Domisili',
            tanggal: '17 – 20 Juni 2026',
            keterangan: 'Pengecekan kesesuaian berkas, hierarki KK, dan jarak rumah ke sekolah tujuan.',
            status: 'Aktif',
        },
        {
            nama: 'Pengumuman Hasil Seleksi',
            tanggal: '22 Juni 2026',
            keterangan: 'Hasil pemeringkatan seluruh jalur diumumkan secara terbuka melalui beranda PPDB.',
            status: 'Mendatang',
        },
        {
            nama: 'Daftar Ulang Siswa Diterima',
            tanggal: '23 – 25 Juni 2026',
            keterangan: 'Siswa yang lolos seleksi melakukan daftar ulang di SMP Negeri tujuan masing-masing.',
            status: 'Mendatang',
        },
    ];

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatNumber(n) {
        return new Intl.NumberFormat('id-ID').format(Number(n) || 0);
    }

    function maskNik(nik) {
        const s = String(nik ?? '').trim();
        if (s.length < 10) return s;
        return `${s.slice(0, 6)}******${s.slice(-4)}`;
    }

    function haversineKm(lat1, lon1, lat2, lon2) {
        const toRad = (deg) => (deg * Math.PI) / 180;
        const r = 6371.0;
        const r1 = toRad(Number(lat1));
        const r2 = toRad(Number(lat2));
        const dLon = toRad(Number(lon2) - Number(lon1));
        const cosVal = Math.max(
            -1,
            Math.min(1, Math.cos(r1) * Math.cos(r2) * Math.cos(dLon) + Math.sin(r1) * Math.sin(r2))
        );
        return Math.round(r * Math.acos(cosVal) * 1000) / 1000;
    }

    function badgeClass(status) {
        const s = String(status || '').toLowerCase().trim();
        if (s === 'terverifikasi' || s === 'terseleksi' || s.startsWith('valid -')) return 'badge-success';
        if (s === 'ditolak' || s === 'tidak lolos' || s.startsWith('tidak valid')) return 'badge-danger';
        if (s === 'dalam verifikasi' || s === 'proses') return 'badge-warning';
        return 'badge-info';
    }

    function debounce(fn, delay) {
        let timer = null;
        return (...args) => {
            clearTimeout(timer);
            timer = setTimeout(() => fn(...args), delay);
        };
    }

    function normalizeSchool(raw) {
        const k = raw.kuota || {};
        const kuotaZonasi = Number(k['Zonasi'] ?? raw.kuota_zonasi ?? 0);
        const kuotaAfirmasi = Number(k['Afirmasi'] ?? raw.kuota_afirmasi ?? 0);
        const kuotaPrestasi = Number(k['Prestasi'] ?? raw.kuota_prestasi ?? 0);
        const kuotaPerpindahan = Number(k['Perpindahan Orang Tua'] ?? raw.kuota_perpindahan ?? 0);
        return {
            sekolah_id: Number(raw.sekolah_id),
            npsn: String(raw.npsn || ''),
            nama_sekolah: String(raw.nama_sekolah || ''),
            kapanewon: String(raw.kapanewon || ''),
            latitude: Number(raw.latitude),
            longitude: Number(raw.longitude),
            kuota_zonasi: kuotaZonasi,
            kuota_afirmasi: kuotaAfirmasi,
            kuota_prestasi: kuotaPrestasi,
            kuota_perpindahan: kuotaPerpindahan,
            total_kuota: kuotaZonasi + kuotaAfirmasi + kuotaPrestasi + kuotaPerpindahan,
            total_pendaftar: Number(raw.total_pendaftar || 0),
        };
    }

    function showNotice(type, message) {
        const box = document.getElementById('flash-container');
        if (!box) return;
        const cls = type === 'danger' ? 'alert-danger' : type === 'warning' ? 'alert-warning' : 'alert-info';
        box.innerHTML = `
            <div class="alert ${cls}" role="alert" style="margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;">
                <span>${escapeHtml(message)}</span>
                <button type="button" class="alert-close-btn" aria-label="Tutup">&times;</button>
            </div>`;
        const closeBtn = box.querySelector('.alert-close-btn');
        if (closeBtn) closeBtn.addEventListener('click', () => { box.innerHTML = ''; });
    }

    function initThemeAndNavbar() {
        const savedTheme = localStorage.getItem(THEME_KEY);
        if (savedTheme === 'light') {
            document.documentElement.removeAttribute('data-theme');
        } else {
            document.documentElement.setAttribute('data-theme', 'dark');
        }

        const themeBtn = document.getElementById('btn-theme-toggle');
        if (themeBtn) {
            const sunIcon = '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>';
            const moonIcon = '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
            const syncIcon = () => {
                const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                themeBtn.setAttribute('title', isDark ? 'Ganti ke Mode Terang' : 'Ganti ke Mode Gelap');
                themeBtn.innerHTML = `${isDark ? sunIcon : moonIcon}<span>${isDark ? 'Terang' : 'Gelap'}</span>`;
            };
            syncIcon();
            themeBtn.addEventListener('click', () => {
                const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                if (isDark) {
                    document.documentElement.removeAttribute('data-theme');
                    localStorage.setItem(THEME_KEY, 'light');
                } else {
                    document.documentElement.setAttribute('data-theme', 'dark');
                    localStorage.setItem(THEME_KEY, 'dark');
                }
                syncIcon();
            });
        }

        const navToggle = document.getElementById('nav-toggle');
        const navLinks = document.getElementById('nav-links');
        if (navToggle && navLinks) {
            navToggle.addEventListener('click', () => {
                navLinks.classList.toggle('is-open');
            });
            navLinks.querySelectorAll('a').forEach((a) => {
                a.addEventListener('click', () => navLinks.classList.remove('is-open'));
            });
        }
    }

    function renderJadwal(items) {
        const jadwalBody = document.getElementById('beranda-jadwal-body');
        if (!jadwalBody) return;
        const list = Array.isArray(items) && items.length ? items : JADWAL_RESMI;
        jadwalBody.innerHTML = list.map((item, idx) => {
            const label = item.nama ?? item.tahap ?? '';
            const status = item.status ?? 'Aktif';
            const cls = status === 'Aktif' ? 'badge-success' : status === 'Selesai' ? 'badge-info' : 'badge-warning';
            return `
                <tr>
                    <td>${idx + 1}</td>
                    <td><strong>${escapeHtml(label)}</strong></td>
                    <td><code>${escapeHtml(item.tanggal)}</code></td>
                    <td>${escapeHtml(item.keterangan)}</td>
                    <td><span class="badge ${cls}">${escapeHtml(status)}</span></td>
                </tr>`;
        }).join('');
    }

    async function loadBerandaJadwal() {
        try {
            const res = await fetch('api/sekolah.php?jadwal=1', { cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();
            if (data && data.beranda) {
                const map = {
                    'hero-label-status': data.beranda.label_status,
                    'hero-judul-utama': data.beranda.judul_utama,
                    'hero-deskripsi-singkat': data.beranda.deskripsi_singkat,
                    'hero-ringkasan-jadwal': data.beranda.ringkasan_jadwal,
                    'hero-ringkasan-pengumuman': data.beranda.ringkasan_pengumuman,
                };
                Object.entries(map).forEach(([id, val]) => {
                    const el = document.getElementById(id);
                    if (el && typeof val === 'string' && val.trim() !== '') {
                        el.textContent = val;
                    }
                });
            }
            if (data && Array.isArray(data.tahapan)) {
                renderJadwal(data.tahapan);
            }
        } catch (err) {
            // Gunakan fallback JADWAL_RESMI bila API belum terjangkau
        }
    }

    async function syncSessionNavbar() {
        const navLinks = document.getElementById('nav-links');
        if (!navLinks) return;
        try {
            const res = await fetch('api/sekolah.php?session=1', { cache: 'no-store', credentials: 'same-origin' });
            if (!res.ok) return;
            const sess = await res.json();
            if (!sess || !sess.logged_in) return;

            const themeBtn = document.getElementById('btn-theme-toggle');
            const themeHtml = themeBtn ? themeBtn.outerHTML : '';
            const hash = window.location.hash || '#beranda';
            const isInfo = hash === '#informasi-sekolah';

            if (sess.type === 'pendaftar') {
                navLinks.innerHTML = `
                    <a href="#beranda" class="${isInfo ? '' : 'active'}" data-nav-view="beranda">Beranda</a>
                    <a href="#informasi-sekolah" class="${isInfo ? 'active' : ''}" data-nav-view="informasi">Informasi Sekolah</a>
                    <a href="pendaftar/dashboard.php">Status Pendaftaran</a>
                    <a href="pendaftar/daftar_form.php">Formulir</a>
                    <a href="pendaftar/unggah_dokumen.php">Dokumen</a>
                    <span class="nav-user-pill">${escapeHtml(sess.nama)}</span>
                    <a href="auth/logout.php">Keluar</a>
                    ${themeHtml}
                `;
            } else if (sess.type === 'operator') {
                navLinks.innerHTML = `
                    <a href="#beranda" class="${isInfo ? '' : 'active'}" data-nav-view="beranda">Beranda</a>
                    <a href="#informasi-sekolah" class="${isInfo ? 'active' : ''}" data-nav-view="informasi">Informasi Sekolah</a>
                    <a href="admin/dashboard.php">Dashboard Admin</a>
                    <span class="nav-user-pill">${escapeHtml(sess.nama)}</span>
                    <a href="auth/logout.php">Keluar</a>
                    ${themeHtml}
                `;
            }

            // Re-attach theme toggle listener & mobile close listener
            const newThemeBtn = document.getElementById('btn-theme-toggle');
            if (newThemeBtn) {
                const syncIcon = () => {
                    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                    newThemeBtn.setAttribute('title', isDark ? 'Ganti ke Mode Terang' : 'Ganti ke Mode Gelap');
                    newThemeBtn.innerHTML = isDark
                        ? '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg><span>Terang</span>'
                        : '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg><span>Gelap</span>';
                };
                syncIcon();
                newThemeBtn.addEventListener('click', () => {
                    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                    if (isDark) {
                        document.documentElement.removeAttribute('data-theme');
                        localStorage.setItem(THEME_KEY, 'light');
                    } else {
                        document.documentElement.setAttribute('data-theme', 'dark');
                        localStorage.setItem(THEME_KEY, 'dark');
                    }
                    syncIcon();
                });
            }
            navLinks.querySelectorAll('a').forEach((a) => {
                a.addEventListener('click', () => navLinks.classList.remove('is-open'));
            });
            // Re-attach SPA view switchers for Beranda / Informasi Sekolah
            navLinks.querySelectorAll('[data-nav-view]').forEach((a) => {
                a.addEventListener('click', (e) => {
                    const view = a.getAttribute('data-nav-view');
                    if (typeof window.switchSpbView === 'function') {
                        e.preventDefault();
                        history.replaceState(null, '', view === 'informasi' ? '#informasi-sekolah' : '#beranda');
                        window.switchSpbView(view);
                    }
                });
            });
        } catch (err) {
            // Biarkan navbar tamu bila API belum terjangkau
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        initThemeAndNavbar();
        renderJadwal(JADWAL_RESMI);
        loadBerandaJadwal();
        syncSessionNavbar();

        // Elemen statistik
        const setTxt = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = formatNumber(val);
        };

        // Elemen peta & simulasi
        const simLabel = document.getElementById('sim-coords-label');
        const nearestBox = document.getElementById('nearest-schools-box');

        // Elemen direktori sekolah
        const infoQ = document.getElementById('info-q');
        const infoKap = document.getElementById('info-kap');
        const infoSekolahSelect = document.getElementById('info-sekolah-select');
        const infoSearchBtn = document.getElementById('info-search-btn');
        const infoBody = document.getElementById('info-table-body');
        const infoPager = document.getElementById('info-pagination');
        const infoCountBadge = document.getElementById('info-schools-count');
        const infoSubtitleCount = document.getElementById('info-subtitle-count');
        const modal = document.getElementById('school-detail-modal');
        const modalName = document.getElementById('modal-sch-name');
        const modalBody = document.getElementById('modal-sch-body');

        // Elemen seleksi & pemeringkatan
        const selQ = document.getElementById('seleksi-q');
        const selKap = document.getElementById('seleksi-kapanewon');
        const selSekolah = document.getElementById('seleksi-sekolah');
        const selJalur = document.getElementById('seleksi-jalur');
        const selStatus = document.getElementById('seleksi-status');
        const seleksiBody = document.getElementById('seleksi-table-body');
        const seleksiInfo = document.getElementById('seleksi-kuota-info');
        const seleksiPager = document.getElementById('seleksi-pagination');

        let allSchools = [];
        let allPendaftar = [];
        let filteredDir = [];
        let filteredSeleksi = [];
        let seleksiPage = 1;
        const SELEKSI_PER_PAGE = 10;
        let dirPage = 1;
        const DIR_PER_PAGE = 10;

        let map = null;
        let markersLayer = null;
        let simMarker = null;
        let simLine = null;
        let simCoords = null;

        if (typeof L !== 'undefined' && document.getElementById('portal-map')) {
            map = L.map('portal-map').setView(SLEMAN_CENTER, 11);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);
            markersLayer = L.layerGroup().addTo(map);
            map.on('click', (ev) => setSimCoords(ev.latlng.lat, ev.latlng.lng));
        }

        function computeSchoolsWithDistance() {
            const list = allSchools.map((s) => ({
                ...s,
                jarak_km: simCoords
                    ? haversineKm(simCoords.lat, simCoords.lon, s.latitude, s.longitude)
                    : null,
            }));
            if (simCoords) {
                list.sort((a, b) => a.jarak_km - b.jarak_km);
            }
            return list;
        }

        function drawLineToSchool(school) {
            if (!map || !simCoords || typeof L === 'undefined') return;
            if (simLine) map.removeLayer(simLine);
            simLine = L.polyline([[simCoords.lat, simCoords.lon], [school.latitude, school.longitude]], {
                color: '#1055a4',
                weight: 3,
                dashArray: '6, 8',
            }).addTo(map);
            map.fitBounds(simLine.getBounds(), { padding: [45, 45] });
        }

        function renderMarkers(schools) {
            if (!markersLayer || typeof L === 'undefined') return;
            markersLayer.clearLayers();
            schools.forEach((s) => {
                if (Number.isNaN(s.latitude) || Number.isNaN(s.longitude)) return;
                const m = L.circleMarker([s.latitude, s.longitude], {
                    radius: 6,
                    color: '#0b3970',
                    fillColor: '#1565c0',
                    fillOpacity: 0.9,
                    weight: 2,
                });
                const dist = typeof s.jarak_km === 'number'
                    ? `<br><strong>Jarak: ${s.jarak_km.toFixed(2)} km</strong>`
                    : '';
                m.bindPopup(`
                    <strong>${escapeHtml(s.nama_sekolah)}</strong><br>
                    <small>NPSN ${escapeHtml(s.npsn)} &bull; ${escapeHtml(s.kapanewon)}</small><br>
                    <small>Zonasi: ${s.kuota_zonasi} | Afirmasi: ${s.kuota_afirmasi} | Prestasi: ${s.kuota_prestasi} | Perpindahan: ${s.kuota_perpindahan}</small>
                    ${dist}
                `);
                m.addTo(markersLayer);
            });
        }

        function renderNearest(schools) {
            if (!nearestBox || !simCoords) return;
            const top5 = schools.slice(0, 5);
            if (!top5.length) {
                nearestBox.innerHTML = '<div class="empty-state"><p class="muted">Data sekolah belum tersedia.</p></div>';
                return;
            }
            nearestBox.innerHTML = top5.map((s, idx) => `
                <div class="sim-item" data-focus-school="${s.sekolah_id}">
                    <div>
                        <strong>#${idx + 1} ${escapeHtml(s.nama_sekolah)}</strong>
                        <div class="tiny-meta muted">Kapanewon ${escapeHtml(s.kapanewon)} &bull; Kuota Zonasi: <strong>${s.kuota_zonasi}</strong></div>
                    </div>
                    <span class="badge badge-info">${Number(s.jarak_km).toFixed(2)} km</span>
                </div>
            `).join('');
            nearestBox.querySelectorAll('[data-focus-school]').forEach((el) => {
                el.addEventListener('click', () => {
                    const id = Number(el.getAttribute('data-focus-school'));
                    const match = schools.find((item) => item.sekolah_id === id);
                    if (match) drawLineToSchool(match);
                });
            });
            drawLineToSchool(top5[0]);
        }

        function setSimCoords(lat, lon) {
            simCoords = {
                lat: Math.round(lat * 1e7) / 1e7,
                lon: Math.round(lon * 1e7) / 1e7,
            };
            if (simLabel) simLabel.textContent = `${simCoords.lat.toFixed(5)}, ${simCoords.lon.toFixed(5)}`;
            if (map && typeof L !== 'undefined') {
                if (!simMarker) {
                    simMarker = L.circleMarker([simCoords.lat, simCoords.lon], {
                        radius: 9,
                        color: '#1055a4',
                        fillColor: '#2563eb',
                        fillOpacity: 0.9,
                        weight: 3,
                    }).addTo(map);
                } else {
                    simMarker.setLatLng([simCoords.lat, simCoords.lon]);
                }
                simMarker.bindPopup('<strong>Titik Domisili Simulasi</strong>').openPopup();
                map.setView([simCoords.lat, simCoords.lon], 13);
            }
            const withDist = computeSchoolsWithDistance();
            renderMarkers(withDist);
            renderNearest(withDist);
        }

        function clearSimCoords() {
            simCoords = null;
            if (simLabel) simLabel.textContent = 'Belum dipilih';
            if (simMarker && map) { map.removeLayer(simMarker); simMarker = null; }
            if (simLine && map) { map.removeLayer(simLine); simLine = null; }
            if (nearestBox) {
                nearestBox.innerHTML = '<div class="empty-state"><p class="muted">Klik titik mana pun pada peta Sleman atau pilih tombol simulasi Kapanewon untuk menghitung jarak zonasi otomatis.</p></div>';
            }
            renderMarkers(allSchools);
        }

        function populateDropdowns() {
            const kapanewonList = [...new Set(allSchools.map((s) => s.kapanewon))].sort();

            if (infoKap) {
                infoKap.innerHTML = '<option value="">Semua Kapanewon</option>';
                kapanewonList.forEach((kap) => infoKap.add(new Option(kap, kap)));
            }
            rebuildInfoSekolahDropdown();
            if (selKap) {
                selKap.innerHTML = '<option value="">Semua Kapanewon</option>';
                kapanewonList.forEach((kap) => selKap.add(new Option(kap, kap)));
            }
            rebuildSekolahDropdown();
        }

        function rebuildInfoSekolahDropdown() {
            if (!infoSekolahSelect) return;
            const kap = infoKap ? infoKap.value : '';
            const prev = infoSekolahSelect.value;
            infoSekolahSelect.innerHTML = '<option value="">Semua Sekolah</option>';
            const subset = kap ? allSchools.filter((s) => s.kapanewon === kap) : allSchools;
            subset
                .slice()
                .sort((a, b) => a.nama_sekolah.localeCompare(b.nama_sekolah))
                .forEach((s) => {
                    infoSekolahSelect.add(new Option(s.nama_sekolah, String(s.sekolah_id)));
                });
            if ([...infoSekolahSelect.options].some((o) => o.value === prev)) {
                infoSekolahSelect.value = prev;
            }
        }

        function rebuildSekolahDropdown() {
            if (!selSekolah) return;
            const kap = selKap ? selKap.value : '';
            const prev = selSekolah.value;
            selSekolah.innerHTML = '<option value="">Semua SMP Negeri</option>';
            const subset = kap ? allSchools.filter((s) => s.kapanewon === kap) : allSchools;
            subset
                .slice()
                .sort((a, b) => a.nama_sekolah.localeCompare(b.nama_sekolah))
                .forEach((s) => {
                    selSekolah.add(new Option(`${s.nama_sekolah} (${s.kapanewon})`, String(s.sekolah_id)));
                });
            if ([...selSekolah.options].some((o) => o.value === prev)) {
                selSekolah.value = prev;
            }
        }

        function openSchoolModal(school) {
            if (!modal || !modalName || !modalBody || !school) return;
            const terseleksi = allPendaftar.filter(
                (p) => Number(p.sekolah_id) === school.sekolah_id && p.status_seleksi === 'Terseleksi'
            ).length;
            modalName.textContent = school.nama_sekolah;
            modalBody.innerHTML = `
                <dl class="detail-list" style="margin-bottom:1rem;">
                    <dt>NPSN</dt><dd><code>${escapeHtml(school.npsn)}</code></dd>
                    <dt>Kapanewon</dt><dd>${escapeHtml(school.kapanewon)}, Kabupaten Sleman</dd>
                    <dt>Koordinat Resmi</dt><dd><code>${school.latitude}, ${school.longitude}</code></dd>
                    <dt>Total Daya Tampung</dt><dd><strong>${formatNumber(school.total_kuota)} siswa</strong></dd>
                    <dt>Pendaftar Saat Ini</dt><dd>${formatNumber(school.total_pendaftar)} siswa (${formatNumber(terseleksi)} terseleksi)</dd>
                </dl>
                <h3>Rincian Kuota 4 Jalur</h3>
                <div class="quota-mini-grid">
                    <div><span>Zonasi</span><strong>${school.kuota_zonasi}</strong></div>
                    <div><span>Afirmasi</span><strong>${school.kuota_afirmasi}</strong></div>
                    <div><span>Prestasi</span><strong>${school.kuota_prestasi}</strong></div>
                    <div><span>Perpindahan</span><strong>${school.kuota_perpindahan}</strong></div>
                </div>
                <div style="margin-top:1.15rem;text-align:right;">
                    <a href="auth/login_pendaftar.php?sekolah_id=${encodeURIComponent(school.sekolah_id)}" class="btn btn-sm btn-primary">Daftar ke Sekolah Ini &rarr;</a>
                </div>
            `;
            modal.classList.add('is-open');
        }

        function applyDirektoriFilter() {
            const q = (infoQ?.value || '').trim().toLowerCase();
            const kap = infoKap?.value || '';
            const selectedId = infoSekolahSelect?.value || '';
            filteredDir = allSchools.filter((s) => {
                const matchKap = !kap || s.kapanewon === kap;
                const matchId = !selectedId || String(s.sekolah_id) === String(selectedId);
                const matchQ = !q
                    || s.nama_sekolah.toLowerCase().includes(q)
                    || s.npsn.toLowerCase().includes(q)
                    || s.kapanewon.toLowerCase().includes(q);
                return matchKap && matchId && matchQ;
            });
            dirPage = 1;
            renderDirektoriTable();
        }

        function renderDirektoriTable() {
            if (!infoBody) return;
            if (infoCountBadge) infoCountBadge.textContent = `${formatNumber(filteredDir.length)} Sekolah`;
            if (infoSubtitleCount) infoSubtitleCount.textContent = formatNumber(allSchools.length);

            const totalPages = Math.max(1, Math.ceil(filteredDir.length / DIR_PER_PAGE));
            if (dirPage > totalPages) dirPage = totalPages;
            const start = (dirPage - 1) * DIR_PER_PAGE;
            const slice = filteredDir.slice(start, start + DIR_PER_PAGE);

            if (!slice.length) {
                infoBody.innerHTML = '<tr><td colspan="7" class="empty-cell">Tidak ada sekolah sesuai kriteria pencarian.</td></tr>';
            } else {
                infoBody.innerHTML = slice.map((s, idx) => {
                    const rowNum = start + idx + 1;
                    const pendaftarCount = Number(s.total_pendaftar || 0);
                    const pendaftarBadge = pendaftarCount > 0
                        ? `<span class="badge-count-pos">${formatNumber(pendaftarCount)}</span>`
                        : `<span class="badge-count-zero"><i class="count-dot"></i>${formatNumber(pendaftarCount)}</span>`;
                    return `
                    <tr>
                        <td>${rowNum}</td>
                        <td><strong>${escapeHtml(s.nama_sekolah)}</strong></td>
                        <td><code class="info-npsn-pill">${escapeHtml(s.npsn)}</code></td>
                        <td>${escapeHtml(s.kapanewon)}</td>
                        <td><strong>${formatNumber(s.total_kuota)}</strong> <span class="muted">kursi</span></td>
                        <td>${pendaftarBadge}</td>
                        <td>
                            <button type="button" class="btn btn-xs btn-lihat-detail" data-view-sch="${s.sekolah_id}">Lihat Detail</button>
                        </td>
                    </tr>`;
                }).join('');

                infoBody.querySelectorAll('[data-view-sch]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const s = allSchools.find((item) => item.sekolah_id === Number(btn.getAttribute('data-view-sch')));
                        openSchoolModal(s);
                    });
                });
            }

            if (infoPager) {
                let html = `<button type="button" class="page-btn" data-pg="${dirPage - 1}" ${dirPage <= 1 ? 'disabled' : ''}>&larr;</button>`;
                for (let p = 1; p <= totalPages; p++) {
                    html += `<button type="button" class="page-btn ${p === dirPage ? 'active' : ''}" data-pg="${p}">${p}</button>`;
                }
                html += `<button type="button" class="page-btn" data-pg="${dirPage + 1}" ${dirPage >= totalPages ? 'disabled' : ''}>&rarr;</button>`;
                infoPager.innerHTML = html;
                infoPager.querySelectorAll('[data-pg]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const target = Number(btn.getAttribute('data-pg'));
                        if (target >= 1 && target <= totalPages) {
                            dirPage = target;
                            renderDirektoriTable();
                        }
                    });
                });
            }
        }

        async function loadSeleksi() {
            if (!seleksiBody) return;
            const q = (selQ?.value || '').trim().toLowerCase();
            const kap = selKap?.value || '';
            const sekolahId = selSekolah?.value || '';
            const jalur = selJalur?.value || '';
            const status = selStatus?.value || '';

            seleksiBody.innerHTML = '<tr><td colspan="7" class="empty-cell">Memuat data pemeringkatan...</td></tr>';

            try {
                let rows = [];
                if (sekolahId && jalur) {
                    const res = await fetch(`api/seleksi.php?sekolah_id=${encodeURIComponent(sekolahId)}&jalur=${encodeURIComponent(jalur)}`);
                    const json = await res.json();
                    if (json.status !== 'success') {
                        seleksiBody.innerHTML = `<tr><td colspan="7" class="empty-cell">${escapeHtml(json.message || 'Gagal memuat data seleksi.')}</td></tr>`;
                        return;
                    }
                    rows = (json.data || []).map((r) => ({
                        ...r,
                        kapanewon: json.sekolah?.kapanewon || '',
                    }));
                    if (seleksiInfo && json.sekolah) {
                        seleksiInfo.innerHTML = `
                            <strong>${escapeHtml(json.sekolah.nama_sekolah)}</strong> (NPSN: ${escapeHtml(json.sekolah.npsn)})
                            &mdash; Jalur <strong>${escapeHtml(json.jalur)}</strong>
                            | Daya Tampung Kuota: <strong>${Number(json.kuota)} kursi</strong>
                            | Pendaftar: <strong>${rows.length} siswa</strong>
                        `;
                        seleksiInfo.style.display = 'block';
                    }
                } else {
                    if (seleksiInfo) seleksiInfo.style.display = 'none';
                    rows = allPendaftar.slice();
                    if (kap) rows = rows.filter((r) => r.kapanewon === kap);
                    if (sekolahId) rows = rows.filter((r) => String(r.sekolah_id) === String(sekolahId));
                    if (jalur) rows = rows.filter((r) => r.jalur_pendaftaran === jalur);
                    rows.sort((a, b) => Number(a.jarak_km) - Number(b.jarak_km));
                }

                if (status) {
                    rows = rows.filter((r) => r.status_seleksi === status);
                }
                if (q) {
                    rows = rows.filter((r) =>
                        String(r.nama_lengkap || '').toLowerCase().includes(q)
                        || String(r.nama_sekolah || '').toLowerCase().includes(q)
                        || String(r.kapanewon || '').toLowerCase().includes(q)
                    );
                }

                filteredSeleksi = rows;
                seleksiPage = 1;
                renderSeleksiTable();
            } catch (err) {
                filteredSeleksi = [];
                seleksiBody.innerHTML = '<tr><td colspan="7" class="empty-cell">Gagal memuat pemeringkatan seleksi dari server.</td></tr>';
                if (seleksiPager) seleksiPager.innerHTML = '';
            }
        }

        function renderSeleksiTable() {
            if (!seleksiBody) return;
            if (!filteredSeleksi.length) {
                seleksiBody.innerHTML = '<tr><td colspan="7" class="empty-cell">Belum ada data pendaftar sesuai filter.</td></tr>';
                if (seleksiPager) seleksiPager.innerHTML = '';
                return;
            }

            const totalPages = Math.max(1, Math.ceil(filteredSeleksi.length / SELEKSI_PER_PAGE));
            if (seleksiPage > totalPages) seleksiPage = totalPages;
            if (seleksiPage < 1) seleksiPage = 1;

            const start = (seleksiPage - 1) * SELEKSI_PER_PAGE;
            const pageRows = filteredSeleksi.slice(start, start + SELEKSI_PER_PAGE);

            seleksiBody.innerHTML = pageRows.map((r, idx) => `
                <tr>
                    <td><strong>#${start + idx + 1}</strong></td>
                    <td><strong>${escapeHtml(r.nama_lengkap)}</strong><br><small class="muted">NIK: <code>${escapeHtml(maskNik(r.nik))}</code></small></td>
                    <td>${escapeHtml(r.nama_sekolah)}${r.kapanewon ? `<br><small class="muted">Kapanewon ${escapeHtml(r.kapanewon)}</small>` : ''}</td>
                    <td><span class="badge badge-info">${escapeHtml(r.jalur_pendaftaran)}</span></td>
                    <td><strong>${Number(r.jarak_km || 0).toFixed(2)} km</strong></td>
                    <td><span class="badge ${badgeClass(r.status_berkas)}">${escapeHtml(r.status_berkas)}</span></td>
                    <td><span class="badge ${badgeClass(r.status_seleksi)}">${escapeHtml(r.status_seleksi)}</span></td>
                </tr>
            `).join('');

            if (seleksiPager) {
                const pages = [];
                if (totalPages <= 7) {
                    for (let p = 1; p <= totalPages; p++) pages.push(p);
                } else {
                    const left = Math.max(2, seleksiPage - 1);
                    const right = Math.min(totalPages - 1, seleksiPage + 1);
                    pages.push(1);
                    if (seleksiPage <= 4) {
                        for (let p = 2; p <= 5; p++) pages.push(p);
                        pages.push('...');
                    } else if (seleksiPage >= totalPages - 3) {
                        pages.push('...');
                        for (let p = totalPages - 4; p <= totalPages - 1; p++) pages.push(p);
                    } else {
                        pages.push('...');
                        for (let p = left; p <= right; p++) pages.push(p);
                        pages.push('...');
                    }
                    pages.push(totalPages);
                }

                let html = `<button type="button" class="page-btn" data-sel-pg="${seleksiPage - 1}" ${seleksiPage <= 1 ? 'disabled' : ''}>&larr;</button>`;
                pages.forEach((p) => {
                    if (p === '...') {
                        html += `<span class="page-btn" style="pointer-events:none;opacity:0.6;">&hellip;</span>`;
                    } else {
                        html += `<button type="button" class="page-btn ${p === seleksiPage ? 'active' : ''}" data-sel-pg="${p}">${p}</button>`;
                    }
                });
                html += `<button type="button" class="page-btn" data-sel-pg="${seleksiPage + 1}" ${seleksiPage >= totalPages ? 'disabled' : ''}>&rarr;</button>`;
                seleksiPager.innerHTML = html;

                seleksiPager.querySelectorAll('[data-sel-pg]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const target = Number(btn.getAttribute('data-sel-pg'));
                        if (target >= 1 && target <= totalPages && target !== seleksiPage) {
                            seleksiPage = target;
                            renderSeleksiTable();
                        }
                    });
                });
            }
        }

        async function loadInitialData() {
            try {
                const [resSekolah, resSeleksi] = await Promise.all([
                    fetch('api/sekolah.php'),
                    fetch('api/seleksi.php'),
                ]);

                const jsonSekolah = await resSekolah.json();
                const jsonSeleksi = await resSeleksi.json();

                if (jsonSekolah.status === 'success') {
                    allSchools = (jsonSekolah.data || []).map(normalizeSchool);
                    const totalKapanewon = new Set(allSchools.map((s) => s.kapanewon)).size;
                    const kuotaZ = allSchools.reduce((acc, s) => acc + s.kuota_zonasi, 0);
                    const kuotaA = allSchools.reduce((acc, s) => acc + s.kuota_afirmasi, 0);
                    const kuotaP = allSchools.reduce((acc, s) => acc + s.kuota_prestasi, 0);
                    const kuotaPo = allSchools.reduce((acc, s) => acc + s.kuota_perpindahan, 0);

                    setTxt('stat-total-sekolah', allSchools.length);
                    setTxt('stat-total-kapanewon', totalKapanewon);
                    setTxt('stat-total-kuota', kuotaZ + kuotaA + kuotaP + kuotaPo);
                    setTxt('hero-fact-sekolah', allSchools.length);
                    setTxt('hero-fact-kapanewon', totalKapanewon);
                    setTxt('kuota-zonasi', kuotaZ);
                    setTxt('kuota-afirmasi', kuotaA);
                    setTxt('kuota-prestasi', kuotaP);
                    setTxt('kuota-perpindahan', kuotaPo);

                    populateDropdowns();
                    renderMarkers(allSchools);
                    applyDirektoriFilter();
                } else {
                    showNotice('warning', 'API sekolah mengembalikan status error.');
                }

                if (jsonSeleksi.status === 'success') {
                    allPendaftar = jsonSeleksi.data || [];
                    const terseleksi = allPendaftar.filter((p) => p.status_seleksi === 'Terseleksi').length;
                    setTxt('stat-total-pendaftar', allPendaftar.length);
                    setTxt('stat-total-terseleksi', terseleksi);
                    await loadSeleksi();
                } else {
                    if (seleksiBody) {
                        seleksiBody.innerHTML = '<tr><td colspan="7" class="empty-cell">Gagal memuat data pendaftar dari database.</td></tr>';
                    }
                }
            } catch (err) {
                showNotice('danger', 'Gagal terhubung ke API backend (api/sekolah.php & api/seleksi.php). Pastikan Apache & MySQL aktif dan file dijalankan melalui localhost.');
                if (infoBody) {
                    infoBody.innerHTML = '<tr><td colspan="7" class="empty-cell">Gagal memuat data sekolah. Pastikan server Apache &amp; MySQL aktif.</td></tr>';
                }
                if (seleksiBody) {
                    seleksiBody.innerHTML = '<tr><td colspan="7" class="empty-cell">Gagal memuat data seleksi. Pastikan server Apache &amp; MySQL aktif.</td></tr>';
                }
            }
        }

        // Event listeners simulasi peta
        document.querySelectorAll('[data-sim-lat]').forEach((btn) => {
            btn.addEventListener('click', () => {
                setSimCoords(Number(btn.getAttribute('data-sim-lat')), Number(btn.getAttribute('data-sim-lon')));
            });
        });
        const btnClear = document.getElementById('portal-btn-clear-sim');
        if (btnClear) btnClear.addEventListener('click', clearSimCoords);

        const btnGps = document.getElementById('portal-btn-gps');
        if (btnGps) {
            btnGps.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    showNotice('warning', 'Browser tidak mendukung GPS. Silakan klik lokasi rumah langsung pada peta.');
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => setSimCoords(pos.coords.latitude, pos.coords.longitude),
                    () => showNotice('warning', 'Gagal membaca GPS. Silakan klik lokasi rumah langsung pada peta.')
                );
            });
        }

        // Event listeners direktori sekolah
        if (infoQ) {
            infoQ.addEventListener('input', debounce(applyDirektoriFilter, 180));
            infoQ.addEventListener('keydown', (ev) => {
                if (ev.key === 'Enter') applyDirektoriFilter();
            });
        }
        if (infoKap) {
            infoKap.addEventListener('change', () => {
                rebuildInfoSekolahDropdown();
                applyDirektoriFilter();
            });
        }
        if (infoSekolahSelect) infoSekolahSelect.addEventListener('change', applyDirektoriFilter);
        if (infoSearchBtn) infoSearchBtn.addEventListener('click', applyDirektoriFilter);

        // Event listeners seleksi
        if (selQ) selQ.addEventListener('input', debounce(loadSeleksi, 200));
        if (selKap) {
            selKap.addEventListener('change', () => {
                rebuildSekolahDropdown();
                loadSeleksi();
            });
        }
        [selSekolah, selJalur, selStatus].forEach((el) => {
            if (el) el.addEventListener('change', loadSeleksi);
        });

        // Modal detail sekolah
        const closeModalBtn = document.getElementById('btn-close-sch-modal');
        if (closeModalBtn && modal) {
            closeModalBtn.addEventListener('click', () => modal.classList.remove('is-open'));
            modal.addEventListener('click', (ev) => {
                if (ev.target === modal) modal.classList.remove('is-open');
            });
        }

// Tutup modal dengan tombol Escape
        document.addEventListener('keydown', (ev) => {
            if (ev.key === 'Escape') {
                if (modal) modal.classList.remove('is-open');
            }
        });


        // ---------------- SPA View Router (Beranda <-> Informasi Sekolah) ----------------
        const viewBeranda = document.getElementById('view-beranda');
        const viewInformasi = document.getElementById('view-informasi');
        const navBerandaLink = document.querySelector('#nav-links a[data-nav-view="beranda"]');
        const navInfoLink = document.querySelector('#nav-links a[data-nav-view="informasi"]');

        window.switchSpbView = setActiveView;
        function setActiveView(viewName, scrollTargetId = null) {
            if (!viewBeranda || !viewInformasi) return;
            const showInfo = viewName === 'informasi';
            viewBeranda.hidden = showInfo;
            viewInformasi.hidden = !showInfo;
            viewBeranda.classList.toggle('is-active', !showInfo);
            viewInformasi.classList.toggle('is-active', showInfo);

            const curBerandaLink = document.querySelector('#nav-links a[data-nav-view="beranda"]');
            const curInfoLink = document.querySelector('#nav-links a[data-nav-view="informasi"]');
            if (curBerandaLink) curBerandaLink.classList.toggle('active', !showInfo);
            if (curInfoLink) curInfoLink.classList.toggle('active', showInfo);

            if (showInfo) {
                window.scrollTo({ top: 0, behavior: 'auto' });
            } else {
                if (map) {
                    setTimeout(() => map.invalidateSize(), 80);
                }
                if (scrollTargetId) {
                    const targetEl = document.getElementById(scrollTargetId);
                    if (targetEl) {
                        setTimeout(() => targetEl.scrollIntoView({ behavior: 'smooth' }), 30);
                        return;
                    }
                }
                window.scrollTo({ top: 0, behavior: 'auto' });
            }
        }

        function syncViewFromHash() {
            const hash = (window.location.hash || '').replace(/^#/, '');
            if (hash === 'informasi-sekolah') {
                setActiveView('informasi');
            } else if (hash === 'beranda' || hash === '') {
                setActiveView('beranda');
            } else {
                setActiveView('beranda', hash);
            }
        }

        window.addEventListener('hashchange', syncViewFromHash);
        syncViewFromHash();

        loadInitialData();
    });
})();