/**
 * Modul Frontend Portal Pendaftar:
 * - daftar-form.html (pilih sekolah, jalur, pin domisili peta Leaflet & jarak Haversine)
 * - unggah-dokumen.html (checklist jalur & unggah/hapus berkas)
 * - status-pendaftaran.html (stepper 5 tahap, hasil verifikasi KK, cetak bukti)
 */
(() => {
    'use strict';

    const SLEMAN_CENTER = [-7.716, 110.355];

    document.addEventListener('DOMContentLoaded', () => {
        const page = document.body.getAttribute('data-page');
        if (!page || !page.startsWith('pendaftar-')) return;

        const user = window.SPMB_AUTH.requirePendaftar();
        if (!user) return;

        if (page === 'pendaftar-daftar') initDaftarForm(user);
        else if (page === 'pendaftar-dokumen') initUnggahDokumen(user);
        else if (page === 'pendaftar-status') initStatusPage(user);
    });

    function initDaftarForm(user) {
        const { escapeHtml, haversineKm, getStore, getPendaftaranByNik, savePendaftaran, setFlash } = window.SPMB;
        const store = getStore();
        const existing = getPendaftaranByNik(user.nik);
        const schools = store.sekolah
            .filter((s) => (s.status || 'Aktif') !== 'Nonaktif' || (existing && s.sekolah_id === existing.sekolah_id))
            .slice()
            .sort((a, b) => a.kapanewon.localeCompare(b.kapanewon) || a.nama_sekolah.localeCompare(b.nama_sekolah));
        const locked = Boolean(existing && existing.status_berkas !== 'Dalam Verifikasi');

        document.getElementById('id-nama').textContent = user.nama;
        document.getElementById('id-nik').textContent = user.nik;
        document.getElementById('id-kk').textContent = user.nomor_kk;

        const submitBtn = document.getElementById('btn-submit-daftar');
        if (locked) {
            const lockEl = document.getElementById('lock-banner');
            lockEl.style.display = 'block';
            lockEl.innerHTML = `Berkas Anda saat ini berstatus <strong>${escapeHtml(existing.status_berkas)}</strong>. Formulir sudah terkunci.`;
            if (submitBtn) submitBtn.style.display = 'none';
            document.getElementById('btn-use-gps').style.display = 'none';
        } else if (existing && submitBtn) {
            submitBtn.textContent = 'Perbarui Formulir & Lanjut Unggah Berkas';
        }

        const select = document.getElementById('sekolah_id');
        const byKap = {};
        schools.forEach((s) => {
            if (!byKap[s.kapanewon]) byKap[s.kapanewon] = [];
            byKap[s.kapanewon].push(s);
        });
        Object.keys(byKap).sort().forEach((kap) => {
            const og = document.createElement('optgroup');
            og.label = `Kapanewon ${kap}`;
            byKap[kap].forEach((s) => og.appendChild(new Option(`${s.nama_sekolah} (NPSN ${s.npsn})`, String(s.sekolah_id))));
            select.appendChild(og);
        });

        const latInput = document.getElementById('lat_domisili');
        const lonInput = document.getElementById('long_domisili');
        const distLabel = document.getElementById('live-distance-km');
        const quotaPreview = document.getElementById('selected-school-quota');

        const defaultSchoolId = existing
            ? existing.sekolah_id
            : (schools.find((s) => s.sekolah_id === 43) || schools[0] || {}).sekolah_id || '';
        select.value = String(defaultSchoolId);
        latInput.value = String(existing ? existing.lat_domisili : -7.685);
        lonInput.value = String(existing ? existing.long_domisili : 110.34);

        const defaultJalur = existing ? existing.jalur_pendaftaran : 'Zonasi';
        document.querySelectorAll('input[name="jalur_pendaftaran"]').forEach((r) => {
            r.checked = r.value === defaultJalur;
            if (locked) r.disabled = true;
        });
        if (locked) {
            select.disabled = true;
            latInput.readOnly = true;
            lonInput.readOnly = true;
        }

        let map = null;
        let domMarker = null;
        let schoolMarker = null;
        let line = null;

        function refreshMapAndDistance() {
            const school = schools.find((s) => s.sekolah_id === Number(select.value)) || null;
            const lat = parseFloat(latInput.value);
            const lon = parseFloat(lonInput.value);

            if (school) {
                quotaPreview.innerHTML = `
                    <strong>Kuota Resmi ${escapeHtml(school.nama_sekolah)}</strong> (Kapanewon ${escapeHtml(school.kapanewon)})
                    <div class="quota-mini-grid">
                        <div><span>Zonasi</span><strong>${school.kuota_zonasi}</strong></div>
                        <div><span>Afirmasi</span><strong>${school.kuota_afirmasi}</strong></div>
                        <div><span>Prestasi</span><strong>${school.kuota_prestasi}</strong></div>
                        <div><span>Perpindahan</span><strong>${school.kuota_perpindahan}</strong></div>
                    </div>
                `;
            }

            const validCoords = Number.isFinite(lat) && Number.isFinite(lon);
            distLabel.textContent = school && validCoords ? `${haversineKm(lat, lon, school.latitude, school.longitude).toFixed(3)} km` : '-- km';

            if (map && typeof L !== 'undefined') {
                if (validCoords) {
                    if (!domMarker) {
                        domMarker = L.circleMarker([lat, lon], { radius: 9, color: '#1d4ed8', fillColor: '#3b82f6', fillOpacity: 0.9, weight: 3 })
                            .addTo(map)
                            .bindPopup('Titik Domisili Siswa');
                    } else {
                        domMarker.setLatLng([lat, lon]);
                    }
                }
                if (school) {
                    if (!schoolMarker) {
                        schoolMarker = L.circleMarker([school.latitude, school.longitude], { radius: 9, color: '#0b3970', fillColor: '#0f8a4b', fillOpacity: 0.95, weight: 3 }).addTo(map);
                    } else {
                        schoolMarker.setLatLng([school.latitude, school.longitude]);
                    }
                    schoolMarker.bindPopup(`<strong>${escapeHtml(school.nama_sekolah)}</strong>`);
                }
                if (line) {
                    map.removeLayer(line);
                    line = null;
                }
                if (validCoords && school) {
                    line = L.polyline([[lat, lon], [school.latitude, school.longitude]], { color: '#1055a4', weight: 3, dashArray: '6, 8' }).addTo(map);
                    map.fitBounds(line.getBounds(), { padding: [45, 45], maxZoom: 15 });
                }
            }
        }

        if (typeof L !== 'undefined') {
            map = L.map('domisili-map').setView([parseFloat(latInput.value) || SLEMAN_CENTER[0], parseFloat(lonInput.value) || SLEMAN_CENTER[1]], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
            if (!locked) {
                map.on('click', (ev) => {
                    latInput.value = ev.latlng.lat.toFixed(7);
                    lonInput.value = ev.latlng.lng.toFixed(7);
                    refreshMapAndDistance();
                });
            }
        }

        select.addEventListener('change', refreshMapAndDistance);
        latInput.addEventListener('input', refreshMapAndDistance);
        latInput.addEventListener('change', refreshMapAndDistance);
        lonInput.addEventListener('input', refreshMapAndDistance);
        lonInput.addEventListener('change', refreshMapAndDistance);

        const gpsBtn = document.getElementById('btn-use-gps');
        if (gpsBtn && !locked) {
            gpsBtn.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    return window.SPMB_UI.notify('warning', 'Browser tidak mendukung GPS. Klik langsung lokasi rumah pada peta.', 'form-alert');
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        latInput.value = pos.coords.latitude.toFixed(7);
                        lonInput.value = pos.coords.longitude.toFixed(7);
                        window.SPMB_UI.clear('form-alert');
                        refreshMapAndDistance();
                    },
                    () => window.SPMB_UI.notify('warning', 'Gagal membaca GPS. Silakan klik langsung lokasi rumah pada peta.', 'form-alert')
                );
            });
        }

        document.getElementById('daftar-form').addEventListener('submit', (ev) => {
            ev.preventDefault();
            if (locked) return;
            const sekolahId = Number(select.value);
            const lat = parseFloat(latInput.value);
            const lon = parseFloat(lonInput.value);

            if (!sekolahId) {
                return window.SPMB_UI.notify('danger', 'Silakan pilih SMP Negeri tujuan terlebih dahulu.', 'form-alert');
            }
            if (!Number.isFinite(lat) || lat < -90 || lat > 90 || !Number.isFinite(lon) || lon < -180 || lon > 180) {
                return window.SPMB_UI.notify('danger', 'Koordinat domisili tidak valid. Klik titik lokasi rumah pada peta.', 'form-alert');
            }

            const jalurEl = document.querySelector('input[name="jalur_pendaftaran"]:checked');
            const res = savePendaftaran({
                nik: user.nik,
                sekolah_id: sekolahId,
                jalur_pendaftaran: jalurEl ? jalurEl.value : 'Zonasi',
                lat_domisili: lat,
                long_domisili: lon,
            });
            if (!res.ok) return window.SPMB_UI.notify('danger', res.error, 'form-alert');
            setFlash('success', 'Formulir pendaftaran berhasil disimpan! Langkah berikutnya: unggah berkas persyaratan.');
            window.location.href = 'unggah-dokumen.html';
        });

        refreshMapAndDistance();
    }

    function initUnggahDokumen(user) {
        const { escapeHtml, badgeClass, formatDateTime, getPendaftaranByNik, getDokumenByPendaftaran, addDokumen, deleteDokumen, setFlash } = window.SPMB;
        const pd = getPendaftaranByNik(user.nik);
        if (!pd) {
            setFlash('warning', 'Lengkapi formulir pemilihan sekolah terlebih dahulu.');
            window.location.href = 'daftar-form.html';
            return;
        }

        const locked = pd.status_berkas !== 'Dalam Verifikasi';
        document.getElementById('doc-subtitle').innerHTML = `
            Tujuan: <strong>${escapeHtml(pd.nama_sekolah)}</strong> &bull;
            Jalur: <strong>${escapeHtml(pd.jalur_pendaftaran)}</strong> &bull;
            Status Berkas: <span class="badge ${badgeClass(pd.status_berkas)}">${escapeHtml(pd.status_berkas)}</span>
        `;
        document.getElementById('checklist-title').textContent = `Checklist Kelengkapan Jalur ${pd.jalur_pendaftaran}`;

        const reqDocs = ['KK', 'SKL'];
        if (pd.jalur_pendaftaran === 'Afirmasi') reqDocs.push('Kartu KIP');
        else if (pd.jalur_pendaftaran === 'Prestasi') reqDocs.push('Sertifikat Prestasi');
        else if (pd.jalur_pendaftaran === 'Perpindahan Orang Tua') reqDocs.push('Surat Penugasan Orang Tua');

        if (locked) {
            document.getElementById('upload-form-wrap').innerHTML =
                '<div class="alert alert-info">Unggah dokumen dikunci karena berkas sudah diproses oleh verifikator.</div>';
        }

        function renderDocs() {
            const list = getDokumenByPendaftaran(pd.pendaftaran_id);
            const types = list.map((d) => d.jenis_dokumen.toLowerCase());

            document.getElementById('checklist-ul').innerHTML = reqDocs
                .map((req) => {
                    const done = types.includes(req.toLowerCase());
                    return `<li class="${done ? 'is-done' : ''}"><span class="check-dot">${done ? '&#10003;' : '!'}</span><span><strong>${escapeHtml(req)}</strong> &mdash; ${done ? 'Sudah diunggah' : 'Wajib dilengkapi'}</span></li>`;
                })
                .join('');

            document.getElementById('doc-count-heading').textContent = `Berkas Terunggah (${list.length})`;
            const badge = document.getElementById('doc-status-badge');
            badge.className = `badge ${list.length >= 2 ? 'badge-success' : 'badge-warning'}`;
            badge.textContent = list.length >= 2 ? 'Minimal 2 Berkas Terpenuhi' : 'Lengkapi Minimal KK & SKL';

            const tbody = document.getElementById('doc-table-body');
            if (!list.length) {
                tbody.innerHTML = '<tr><td colspan="4" class="empty-cell">Belum ada dokumen terunggah.</td></tr>';
                return;
            }
            tbody.innerHTML = list
                .map(
                    (d) => `
                <tr>
                    <td><strong>${escapeHtml(d.jenis_dokumen)}</strong></td>
                    <td><code>${escapeHtml(d.file_path.split('/').pop())}</code></td>
                    <td>${escapeHtml(formatDateTime(d.waktu_unggah))}</td>
                    <td>${locked ? '-' : `<button type="button" class="btn btn-xs btn-danger-outline" data-del-doc="${d.dokumen_id}">Hapus</button>`}</td>
                </tr>`
                )
                .join('');

            tbody.querySelectorAll('[data-del-doc]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!confirm('Hapus dokumen ini?')) return;
                    deleteDokumen(Number(btn.getAttribute('data-del-doc')), pd.pendaftaran_id);
                    window.SPMB_UI.notify('info', 'Dokumen berhasil dihapus.', 'upload-alert', { scroll: false });
                    renderDocs();
                });
            });
        }

        const form = document.getElementById('form-upload-dokumen');
        const dropzone = document.getElementById('upload-dropzone');
        const fileInput = document.getElementById('berkas');
        const previewBox = document.getElementById('upload-preview-box');
        let selectedFile = null;
        let lastPreviewUrl = null;

        function revokeLastPreview() {
            if (lastPreviewUrl) {
                URL.revokeObjectURL(lastPreviewUrl);
                lastPreviewUrl = null;
            }
        }

        function showSelectedPreview(file) {
            revokeLastPreview();
            selectedFile = file || null;
            if (!previewBox) return;
            if (!file) {
                previewBox.style.display = 'none';
                previewBox.innerHTML = '';
                return;
            }
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!['pdf', 'jpg', 'jpeg', 'png'].includes(ext)) {
                window.SPMB_UI.notify('danger', 'Format berkas tidak didukung. Gunakan file PDF, JPG, JPEG, atau PNG.', 'upload-alert', { scroll: false });
                selectedFile = null;
                if (fileInput) fileInput.value = '';
                previewBox.style.display = 'none';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                window.SPMB_UI.notify('danger', 'Ukuran berkas melebihi batas maksimal 5 MB.', 'upload-alert', { scroll: false });
                selectedFile = null;
                if (fileInput) fileInput.value = '';
                previewBox.style.display = 'none';
                return;
            }

            window.SPMB_UI.clear('upload-alert');
            const sizeKb = (file.size / 1024).toFixed(1);
            previewBox.style.display = 'flex';
            if (file.type && file.type.startsWith('image/')) {
                lastPreviewUrl = URL.createObjectURL(file);
                previewBox.innerHTML = `<img src="${lastPreviewUrl}" alt="Pratinjau"><div><strong>${escapeHtml(file.name)}</strong><div class="tiny-meta muted">${sizeKb} KB &bull; Siap diunggah</div></div>`;
            } else {
                previewBox.innerHTML = `<span class="badge badge-info">PDF</span><div><strong>${escapeHtml(file.name)}</strong><div class="tiny-meta muted">${sizeKb} KB &bull; Siap diunggah</div></div>`;
            }
        }

        if (dropzone && fileInput && !locked) {
            dropzone.addEventListener('click', () => fileInput.click());
            fileInput.addEventListener('change', () => showSelectedPreview(fileInput.files[0]));
            dropzone.addEventListener('dragover', (ev) => {
                ev.preventDefault();
                dropzone.classList.add('is-dragover');
            });
            dropzone.addEventListener('dragleave', () => dropzone.classList.remove('is-dragover'));
            dropzone.addEventListener('drop', (ev) => {
                ev.preventDefault();
                dropzone.classList.remove('is-dragover');
                if (ev.dataTransfer && ev.dataTransfer.files[0]) {
                    showSelectedPreview(ev.dataTransfer.files[0]);
                }
            });
        }

        if (form && !locked) {
            form.addEventListener('submit', (ev) => {
                ev.preventDefault();
                const jenis = form.jenis_dokumen.value;
                const file = selectedFile || (fileInput ? fileInput.files[0] : null);
                if (!file) {
                    return window.SPMB_UI.notify('danger', 'Pilih atau tarik file PDF, JPG, atau PNG terlebih dahulu.', 'upload-alert', { scroll: false });
                }
                addDokumen({ pendaftaran_id: pd.pendaftaran_id, jenis_dokumen: jenis, file_name: file.name });
                selectedFile = null;
                form.reset();
                if (fileInput) fileInput.value = '';
                showSelectedPreview(null);
                window.SPMB_UI.notify('success', `Dokumen ${jenis} (${file.name}) berhasil diunggah.`, 'upload-alert', { scroll: false });
                renderDocs();
            });
        }

        renderDocs();
    }

    async function initStatusPage(user) {
        const { escapeHtml, badgeClass, formatDateTime, getPendaftaranByNik, getDokumenByPendaftaran, fetchSeleksi } = window.SPMB;
        const pd = getPendaftaranByNik(user.nik);
        const container = document.getElementById('status-content');
        const printBtn = document.getElementById('btn-print-bukti');
        const editFormLink = document.getElementById('btn-edit-form-link');

        if (!pd) {
            if (printBtn) printBtn.style.display = 'none';
            if (editFormLink) editFormLink.textContent = 'Isi Formulir Pendaftaran';
            container.innerHTML = `
                <section class="card empty-hero">
                    <h2>Anda Belum Mengajukan Pendaftaran Sekolah</h2>
                    <p class="muted">Akun Anda (NIK <code>${escapeHtml(user.nik)}</code>) sudah aktif. Silakan pilih SMP Negeri tujuan dan titik domisili.</p>
                    <a href="daftar-form.html" class="btn btn-primary">Mulai Pendaftaran Sekarang &rarr;</a>
                </section>
            `;
            return;
        }
        if (editFormLink && pd.status_berkas !== 'Dalam Verifikasi') {
            editFormLink.textContent = 'Lihat Formulir';
        }

        const docs = getDokumenByPendaftaran(pd.pendaftaran_id);
        const rankRes = await fetchSeleksi({ sekolah_id: pd.sekolah_id, jalur: pd.jalur_pendaftaran }, false);
        const myRankRow = (rankRes.data || []).find((r) => r.pendaftaran_id === pd.pendaftaran_id);
        const peringkat = myRankRow && myRankRow.peringkat ? `#${myRankRow.peringkat}` : '-';

        const noDaftar = `PS2026${String(pd.pendaftaran_id).padStart(5, '0')}`;
        const vStatus = pd.status_berkas === 'Terverifikasi' ? 'is-done' : pd.status_berkas === 'Ditolak' ? 'is-danger' : 'is-active';
        const sStatus = pd.status_seleksi === 'Terseleksi' ? 'is-done' : pd.status_seleksi === 'Tidak Lolos' ? 'is-danger' : 'is-active';

        container.innerHTML = `
            <!-- Screen 9 Mockup Layout: Status Pendaftaran Saya -->
            <section class="card" style="margin-bottom:1.4rem;">
                <div class="status-summary-grid">
                    <div class="status-highlight-box">
                        <small>Nomor Pendaftaran</small>
                        <strong>${noDaftar}</strong>
                    </div>
                    <div class="status-highlight-box">
                        <small>Sekolah Tujuan</small>
                        <strong>${escapeHtml(pd.nama_sekolah)}</strong>
                    </div>
                </div>

                <div class="grid-2-asymmetric" style="align-items:center;">
                    <ul class="timeline-vertical">
                        <li class="tv-item is-done">
                            <span class="tv-dot">&#10003;</span>
                            <div>
                                <h3 class="text-success">Pendaftaran Diterima</h3>
                                <p>${escapeHtml(formatDateTime(pd.waktu_daftar))} &bull; Jalur ${escapeHtml(pd.jalur_pendaftaran)} (${Number(pd.jarak_km).toFixed(2)} km)</p>
                            </div>
                        </li>
                        <li class="tv-item ${vStatus}">
                            <span class="tv-dot">${vStatus === 'is-done' ? '&#10003;' : vStatus === 'is-danger' ? '!' : '2'}</span>
                            <div>
                                <h3 class="${vStatus === 'is-done' ? 'text-blue' : vStatus === 'is-danger' ? 'text-danger' : ''}">
                                    Verifikasi KK: ${escapeHtml(pd.status_berkas)}
                                </h3>
                                <p>${
                                    pd.verifikasi_id
                                        ? `${escapeHtml(formatDateTime(pd.waktu_verifikasi))} &bull; ${escapeHtml(pd.status_hierarki_kk)} (${escapeHtml(pd.verifikator)})`
                                        : `Berkas terunggah (${docs.length} file) &mdash; Menunggu verifikasi operator ${escapeHtml(pd.nama_sekolah)}`
                                }</p>
                            </div>
                        </li>
                        <li class="tv-item ${sStatus}">
                            <span class="tv-dot">${sStatus === 'is-done' ? '&#10003;' : sStatus === 'is-danger' ? '!' : '3'}</span>
                            <div>
                                <h3 class="${sStatus === 'is-done' ? 'text-success' : sStatus === 'is-danger' ? 'text-danger' : 'text-blue'}">
                                    ${pd.status_seleksi === 'Proses' ? 'Dalam Proses Seleksi' : `Hasil Seleksi: ${escapeHtml(pd.status_seleksi)}`}
                                </h3>
                                <p>${
                                    pd.status_seleksi === 'Terseleksi'
                                        ? `Selamat! Anda masuk peringkat ${peringkat} dari kuota ${pd.kuota_jalur_sekolah} kursi.`
                                        : pd.status_seleksi === 'Tidak Lolos'
                                            ? 'Mohon maaf, berkas ditolak atau di luar batas kuota jalur.'
                                            : `Peringkat sementara ${peringkat} / Kuota ${pd.kuota_jalur_sekolah}. Mohon menunggu hasil seleksi.`
                                }</p>
                            </div>
                        </li>
                    </ul>

                    <div style="text-align:center;">
                        <img src="../../assets/ilustrasi-status.svg" alt="Ilustrasi Status Pendaftaran" style="max-width:210px;height:auto;">
                    </div>
                </div>
            </section>

            <div class="grid-2">
                <section class="card">
                    <h2>Detail Bukti Pendaftaran</h2>
                    <dl class="detail-list">
                        <dt>Nomor Pendaftaran</dt><dd><code>${noDaftar}</code></dd>
                        <dt>Nama Lengkap</dt><dd><strong>${escapeHtml(pd.nama_lengkap)}</strong></dd>
                        <dt>NIK</dt><dd><code>${escapeHtml(pd.nik)}</code></dd>
                        <dt>Nomor KK</dt><dd><code>${escapeHtml(pd.nomor_kk)}</code></dd>
                        <dt>Sekolah Tujuan</dt><dd><strong>${escapeHtml(pd.nama_sekolah)}</strong> (NPSN ${escapeHtml(pd.npsn)})</dd>
                        <dt>Kapanewon</dt><dd>${escapeHtml(pd.kapanewon)}</dd>
                        <dt>Jalur Pendaftaran</dt><dd><span class="badge badge-info">${escapeHtml(pd.jalur_pendaftaran)}</span></dd>
                        <dt>Jarak Zonasi</dt><dd><strong>${Number(pd.jarak_km).toFixed(3)} km</strong></dd>
                    </dl>
                </section>

                <section class="card">
                    <div class="card-head-row">
                        <h2>Dokumen Terlampir (${docs.length})</h2>
                        <a href="unggah-dokumen.html" class="link no-print">Kelola Dokumen &rarr;</a>
                    </div>
                    ${
                        !docs.length
                            ? '<p class="muted">Belum ada berkas terunggah.</p>'
                            : `<ul class="doc-pills">${docs.map((d) => `<li><strong>${escapeHtml(d.jenis_dokumen)}</strong><small>${escapeHtml(d.file_path.split('/').pop())}</small></li>`).join('')}</ul>`
                    }
                    ${
                        pd.catatan_verifikasi
                            ? `<hr class="divider"><p class="muted" style="margin:0;"><strong>Catatan Operator:</strong> ${escapeHtml(pd.catatan_verifikasi)}</p>`
                            : ''
                    }
                </section>
            </div>
        `;
    }
})();
