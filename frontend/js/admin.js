/**
 * Modul Frontend Panel Admin Dinas & Operator Sekolah:
 * - admin/sekolah.html (Data Sekolah / Data Sekolah Saya)
 * - admin/operator.html (Pengelolaan Operator — Admin Dinas)
 * - admin/kuota.html (Jalur dan Kuota — Admin Dinas)
 * - admin/verifikasi.html (Data Pendaftaran: Tambah/Buat Akun Siswa + Verifikasi KK untuk Admin Dinas)
 * - admin/seleksi.html (Verifikasi & Kalkulasi Jarak untuk Admin Dinas | Verifikasi Read-Only untuk Operator Sekolah)
 * - admin/jadwal.html (Edit Jadwal & Beranda — Admin Dinas)
 */
(() => {
    'use strict';

    const SLEMAN_CENTER = [-7.716, 110.355];

    document.addEventListener('DOMContentLoaded', () => {
        const page = document.body.getAttribute('data-page');
        if (!page || !page.startsWith('admin-')) return;

        const op = window.SPMB_AUTH.requireOperator();
        if (!op) return;

        if (page === 'admin-verifikasi') initVerifikasiPage(op);
        else if (page === 'admin-kuota') initKuotaPage(op);
        else if (page === 'admin-sekolah') initSekolahPage(op);
        else if (page === 'admin-operator') initOperatorPage(op);
        else if (page === 'admin-seleksi') initSeleksiPage(op);
        else if (page === 'admin-jadwal') initJadwalPage(op);
    });

    function buildPagination(container, currentPage, totalPages, onPage) {
        if (!container) return;
        let html = `<button type="button" class="page-btn" data-p="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''}>&larr;</button>`;
        for (let p = 1; p <= totalPages; p++) {
            html += `<button type="button" class="page-btn ${p === currentPage ? 'active' : ''}" data-p="${p}">${p}</button>`;
        }
        html += `<button type="button" class="page-btn" data-p="${currentPage + 1}" ${currentPage >= totalPages ? 'disabled' : ''}>&rarr;</button>`;
        container.innerHTML = html;
        container.querySelectorAll('[data-p]').forEach((b) => {
            b.addEventListener('click', () => {
                const t = Number(b.getAttribute('data-p'));
                if (t >= 1 && t <= totalPages) onPage(t);
            });
        });
    }

    /* ----------------------------------------------------------------------
     * 1. Data Sekolah (Screen 4 — Paginasi + Detail / Edit / Nonaktifkan)
     * -------------------------------------------------------------------- */
    function initSekolahPage(op) {
        const { escapeHtml, fetchSchools, createSekolah, updateSekolah, toggleSekolahStatus } = window.SPMB;
        const isAdmin = op.role === 'admin_dinas';

        const formWrap = document.getElementById('sekolah-crud-wrap');
        const form = document.getElementById('form-sekolah-crud');
        const tbody = document.getElementById('sekolah-table-body');
        const pager = document.getElementById('sch-pagination');
        const fQ = document.getElementById('sch-q');
        const fKap = document.getElementById('sch-kap');
        const modal = document.getElementById('admin-sch-modal');
        const modalTitle = document.getElementById('admin-sch-modal-title');
        const modalBody = document.getElementById('admin-sch-modal-body');

        let kapLoaded = false;
        let currentPage = 1;
        const perPage = 10;

        if (!isAdmin) {
            document.getElementById('btn-add-sekolah').style.display = 'none';
            document.getElementById('op-readonly-info').style.display = 'block';
            const schBc = document.getElementById('sch-bc-title');
            const schSub = document.getElementById('sch-subtitle');
            const schFilter = document.getElementById('sch-filter-bar');
            if (schBc) schBc.textContent = 'Data Sekolah Saya';
            if (schSub) schSub.textContent = `Informasi profil, koordinat lokasi, dan rincian kuota ${op.nama_sekolah}.`;
            if (schFilter) schFilter.style.display = 'none';
            if (pager) pager.style.display = 'none';
        }

        let map = null;
        let marker = null;
        function ensurePickerMap(lat, lon) {
            if (typeof L === 'undefined') return;
            if (!map) {
                map = L.map('sekolah-picker-map').setView([lat, lon], 12);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
                marker = L.circleMarker([lat, lon], { radius: 9, color: '#0b3970', fillColor: '#1565c0', fillOpacity: 0.92, weight: 3 }).addTo(map);
                map.on('click', (ev) => {
                    form.latitude.value = ev.latlng.lat.toFixed(7);
                    form.longitude.value = ev.latlng.lng.toFixed(7);
                    marker.setLatLng([ev.latlng.lat, ev.latlng.lng]);
                });
            } else {
                marker.setLatLng([lat, lon]);
                map.setView([lat, lon], 13);
            }
            setTimeout(() => map.invalidateSize(), 150);
        }

        async function render() {
            const res = await fetchSchools({ q: fQ.value.trim(), kapanewon: fKap.value });
            if (!kapLoaded && Array.isArray(res.kapanewon_list)) {
                kapLoaded = true;
                res.kapanewon_list.forEach((k) => fKap.add(new Option(k, k)));
            }
            let rows = res.data || [];
            if (!isAdmin) rows = rows.filter((s) => s.sekolah_id === op.sekolah_id);
            document.getElementById('sch-heading').textContent = isAdmin ? `Data Sekolah (${rows.length} SMP Negeri)` : `Data Sekolah Saya`;

            const totalPages = Math.max(1, Math.ceil(rows.length / perPage));
            if (currentPage > totalPages) currentPage = totalPages;
            const start = (currentPage - 1) * perPage;
            const slice = rows.slice(start, start + perPage);

            tbody.innerHTML = !slice.length
                ? '<tr><td colspan="6" class="empty-cell">Data sekolah tidak ditemukan.</td></tr>'
                : slice
                      .map((s, idx) => {
                          const isAktif = (s.status || 'Aktif') !== 'Nonaktif';
                          return `
                          <tr>
                              <td>${start + idx + 1}</td>
                              <td><code>${escapeHtml(s.npsn)}</code></td>
                              <td><strong>${escapeHtml(s.nama_sekolah)}</strong></td>
                              <td>${escapeHtml(s.kapanewon)}</td>
                              <td><span class="badge ${isAktif ? 'badge-success' : 'badge-danger'}">${isAktif ? 'Aktif' : 'Nonaktif'}</span></td>
                              <td>
                                  <div class="btn-group">
                                      <button type="button" class="btn btn-xs btn-detail" data-detail-sch="${s.sekolah_id}">Detail</button>
                                      ${
                                          isAdmin
                                              ? `<button type="button" class="btn btn-xs btn-edit" data-edit-sch="${s.sekolah_id}">Edit</button>
                                                 <button type="button" class="btn btn-xs btn-deactivate" data-toggle-sch="${s.sekolah_id}">${isAktif ? 'Nonaktifkan' : 'Aktifkan'}</button>`
                                              : ''
                                      }
                                  </div>
                              </td>
                          </tr>`;
                      })
                      .join('');

            tbody.querySelectorAll('[data-detail-sch]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const s = rows.find((x) => x.sekolah_id === Number(btn.getAttribute('data-detail-sch')));
                    if (!s) return;
                    modalTitle.textContent = s.nama_sekolah;
                    modalBody.innerHTML = `
                        <dl class="detail-list" style="margin-bottom:1rem;">
                            <dt>NPSN</dt><dd><code>${escapeHtml(s.npsn)}</code></dd>
                            <dt>Kapanewon</dt><dd>${escapeHtml(s.kapanewon)}</dd>
                            <dt>Koordinat</dt><dd><code>${s.latitude}, ${s.longitude}</code></dd>
                            <dt>Total Kuota</dt><dd><strong>${s.total_kuota} siswa</strong></dd>
                            <dt>Pendaftar</dt><dd>${s.total_pendaftar} siswa (${s.total_terseleksi} terseleksi)</dd>
                        </dl>
                        <div class="quota-mini-grid">
                            <div><span>Zonasi</span><strong>${s.kuota_zonasi}</strong></div>
                            <div><span>Afirmasi</span><strong>${s.kuota_afirmasi}</strong></div>
                            <div><span>Prestasi</span><strong>${s.kuota_prestasi}</strong></div>
                            <div><span>Perpindahan</span><strong>${s.kuota_perpindahan}</strong></div>
                        </div>
                    `;
                    modal.classList.add('is-open');
                });
            });

            if (isAdmin) {
                tbody.querySelectorAll('[data-edit-sch]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const s = rows.find((x) => x.sekolah_id === Number(btn.getAttribute('data-edit-sch')));
                        if (!s) return;
                        formWrap.style.display = 'grid';
                        document.getElementById('crud-title').textContent = `Edit Sekolah: ${s.nama_sekolah}`;
                        form.sekolah_id.value = String(s.sekolah_id);
                        form.npsn.value = s.npsn;
                        form.nama_sekolah.value = s.nama_sekolah;
                        form.kapanewon.value = s.kapanewon;
                        form.latitude.value = s.latitude;
                        form.longitude.value = s.longitude;
                        ensurePickerMap(s.latitude, s.longitude);
                        formWrap.scrollIntoView({ behavior: 'smooth' });
                    });
                });
                tbody.querySelectorAll('[data-toggle-sch]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const res = toggleSekolahStatus(Number(btn.getAttribute('data-toggle-sch')));
                        if (res && res.ok) {
                            window.SPMB_UI.notify('info', `Status ${res.data.nama_sekolah} diubah menjadi ${res.data.status}.`, 'flash-container', { scroll: false });
                        }
                        render();
                    });
                });
            }

            buildPagination(pager, currentPage, totalPages, (p) => {
                currentPage = p;
                render();
            });
        }

        function syncPickerFromInputs() {
            const lat = parseFloat(form.latitude.value);
            const lon = parseFloat(form.longitude.value);
            if (map && marker && Number.isFinite(lat) && lat >= -90 && lat <= 90 && Number.isFinite(lon) && lon >= -180 && lon <= 180) {
                marker.setLatLng([lat, lon]);
                map.panTo([lat, lon]);
            }
        }
        form.latitude.addEventListener('input', syncPickerFromInputs);
        form.latitude.addEventListener('change', syncPickerFromInputs);
        form.longitude.addEventListener('input', syncPickerFromInputs);
        form.longitude.addEventListener('change', syncPickerFromInputs);

        document.getElementById('btn-add-sekolah').addEventListener('click', () => {
            formWrap.style.display = 'grid';
            document.getElementById('crud-title').textContent = 'Tambah Sekolah Baru';
            form.reset();
            form.sekolah_id.value = '';
            form.latitude.value = SLEMAN_CENTER[0];
            form.longitude.value = SLEMAN_CENTER[1];
            ensurePickerMap(SLEMAN_CENTER[0], SLEMAN_CENTER[1]);
        });
        document.getElementById('btn-cancel-sekolah').addEventListener('click', () => { formWrap.style.display = 'none'; });
        document.getElementById('btn-close-admin-sch-modal').addEventListener('click', () => modal.classList.remove('is-open'));
        modal.addEventListener('click', (ev) => { if (ev.target === modal) modal.classList.remove('is-open'); });

        form.addEventListener('submit', (ev) => {
            ev.preventDefault();
            const id = form.sekolah_id.value;
            const payload = {
                npsn: form.npsn.value.trim(),
                nama_sekolah: form.nama_sekolah.value.trim(),
                kapanewon: form.kapanewon.value.trim(),
                latitude: parseFloat(form.latitude.value),
                longitude: parseFloat(form.longitude.value),
            };
            const res = id ? updateSekolah(Number(id), payload) : createSekolah(payload);
            if (!res.ok) return window.SPMB_UI.notify('danger', res.error);
            formWrap.style.display = 'none';
            window.SPMB_UI.notify('success', id ? `Data ${payload.nama_sekolah} berhasil diperbarui.` : `Sekolah ${payload.nama_sekolah} berhasil ditambahkan.`);
            render();
        });

        fQ.addEventListener('input', () => { currentPage = 1; render(); });
        fKap.addEventListener('change', () => { currentPage = 1; render(); });
        render();
    }

    /* ----------------------------------------------------------------------
     * 2. Pengelolaan Data Operator (Screen 5)
     * -------------------------------------------------------------------- */
    function initOperatorPage(op) {
        if (op.role !== 'admin_dinas') {
            window.SPMB.setFlash('warning', 'Halaman Data Operator khusus untuk Admin Dinas.');
            window.location.href = 'verifikasi.html';
            return;
        }
        const { escapeHtml, getStore, getOperatorsEnriched, createOperator, updateOperator, toggleOperatorStatus } = window.SPMB;

        const tbody = document.getElementById('op-table-body');
        const pager = document.getElementById('op-pagination');
        const fQ = document.getElementById('op-q');
        const formCard = document.getElementById('operator-form-card');
        const form = document.getElementById('form-operator-crud');
        const schSelect = document.getElementById('op_sekolah');

        getStore().sekolah.forEach((s) => schSelect.add(new Option(`${s.nama_sekolah} (${s.kapanewon})`, String(s.sekolah_id))));

        function syncSekolahFieldState() {
            const isDinas = form.role.value === 'admin_dinas';
            schSelect.disabled = isDinas;
        }
        form.role.addEventListener('change', syncSekolahFieldState);

        let currentPage = 1;
        const perPage = 10;

        function render() {
            const ql = fQ.value.trim().toLowerCase();
            let list = getOperatorsEnriched();
            if (ql) {
                list = list.filter(
                    (o) =>
                        o.nama_operator.toLowerCase().includes(ql) ||
                        o.email.toLowerCase().includes(ql) ||
                        o.nama_sekolah.toLowerCase().includes(ql)
                );
            }
            const totalPages = Math.max(1, Math.ceil(list.length / perPage));
            if (currentPage > totalPages) currentPage = totalPages;
            const start = (currentPage - 1) * perPage;
            const slice = list.slice(start, start + perPage);

            tbody.innerHTML = !slice.length
                ? '<tr><td colspan="6" class="empty-cell">Data operator tidak ditemukan.</td></tr>'
                : slice
                      .map((o, idx) => {
                          const aktif = (o.status || 'Aktif') !== 'Nonaktif';
                          const isSelf = o.operator_id === op.operator_id;
                          return `
                          <tr>
                              <td>${start + idx + 1}</td>
                              <td><strong>${escapeHtml(o.nama_operator)}</strong></td>
                              <td><code>${escapeHtml(o.email)}</code></td>
                              <td>${escapeHtml(o.nama_sekolah)}</td>
                              <td><span class="badge ${aktif ? 'badge-success' : 'badge-danger'}">${aktif ? 'Aktif' : 'Nonaktif'}</span></td>
                              <td>
                                  <div class="btn-group">
                                      <button type="button" class="btn btn-xs btn-edit" data-edit-op="${o.operator_id}">Edit</button>
                                      ${
                                          isSelf
                                              ? '<span class="badge badge-info">Akun Anda</span>'
                                              : `<button type="button" class="btn btn-xs btn-deactivate" data-reset-op="${o.operator_id}">${aktif ? 'Nonaktif' : 'Aktifkan'}</button>`
                                      }
                                  </div>
                              </td>
                          </tr>`;
                      })
                      .join('');

            tbody.querySelectorAll('[data-edit-op]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const o = list.find((x) => x.operator_id === Number(btn.getAttribute('data-edit-op')));
                    if (!o) return;
                    formCard.style.display = 'block';
                    document.getElementById('op-form-title').textContent = `Edit Operator: ${o.nama_operator}`;
                    form.operator_id.value = String(o.operator_id);
                    form.nama_operator.value = o.nama_operator;
                    form.email.value = o.email;
                    form.role.value = o.role;
                    if (o.sekolah_id) form.sekolah_id.value = String(o.sekolah_id);
                    syncSekolahFieldState();
                    formCard.scrollIntoView({ behavior: 'smooth' });
                });
            });
            tbody.querySelectorAll('[data-reset-op]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const targetId = Number(btn.getAttribute('data-reset-op'));
                    if (targetId === op.operator_id) return;
                    const res = toggleOperatorStatus(targetId);
                    if (res && res.ok) {
                        window.SPMB_UI.notify('info', `Status akun ${res.data.nama_operator} diubah menjadi ${res.data.status}.`, 'flash-container', { scroll: false });
                    }
                    render();
                });
            });

            buildPagination(pager, currentPage, totalPages, (p) => { currentPage = p; render(); });
        }

        document.getElementById('btn-add-operator').addEventListener('click', () => {
            formCard.style.display = 'block';
            document.getElementById('op-form-title').textContent = 'Buat Akun Operator Baru';
            form.reset();
            form.operator_id.value = '';
            syncSekolahFieldState();
        });
        document.getElementById('btn-cancel-operator').addEventListener('click', () => { formCard.style.display = 'none'; });

        form.addEventListener('submit', (ev) => {
            ev.preventDefault();
            const id = form.operator_id.value;
            const payload = {
                nama_operator: form.nama_operator.value.trim(),
                email: form.email.value.trim(),
                sekolah_id: form.role.value === 'admin_dinas' ? null : form.sekolah_id.value,
                role: form.role.value,
            };
            const res = id ? updateOperator(Number(id), payload) : createOperator(payload);
            if (!res.ok) return window.SPMB_UI.notify('danger', res.error);
            formCard.style.display = 'none';
            window.SPMB_UI.notify('success', id ? `Data operator ${payload.nama_operator} berhasil diperbarui.` : `Akun operator ${payload.nama_operator} berhasil dibuat.`);
            render();
        });

        fQ.addEventListener('input', () => { currentPage = 1; render(); });
        render();
    }

    /* ----------------------------------------------------------------------
     * 3. Jalur dan Kuota (Screen 6 — Tab Informasi Jalur & Tab Kuota Sekolah)
     * -------------------------------------------------------------------- */
    function initKuotaPage(op) {
        if (op.role !== 'admin_dinas') {
            window.SPMB.setFlash('warning', 'Halaman Jalur dan Kuota khusus untuk Admin Dinas Pendidikan.');
            window.location.href = 'verifikasi.html';
            return;
        }
        const { escapeHtml, formatNumber, fetchSchools, updateKuota, getJalurInfo, updateJalurInfo } = window.SPMB;
        const isAdmin = true;

        let activeTab = isAdmin ? 'jalur' : 'kuota';
        const tabJalur = document.getElementById('tab-info-jalur');
        const tabKuota = document.getElementById('tab-kuota-sekolah');
        const tabEmpty = document.getElementById('tab-empty-schools');
        const paneJalur = document.getElementById('pane-info-jalur');
        const paneKuota = document.getElementById('pane-kuota-sekolah');
        const jalurBody = document.getElementById('jalur-info-body');
        const fQ = document.getElementById('kuota-q');
        const fKap = document.getElementById('kuota-kap');
        const tbody = document.getElementById('kuota-table-body');
        let kapLoaded = false;

        if (!isAdmin && tabEmpty) tabEmpty.style.display = 'none';

        function setTab(mode) {
            activeTab = mode;
            tabJalur.classList.toggle('active', mode === 'jalur');
            tabKuota.classList.toggle('active', mode === 'kuota');
            tabEmpty.classList.toggle('active', mode === 'kosong');
            paneJalur.style.display = mode === 'jalur' ? 'block' : 'none';
            paneKuota.style.display = mode === 'jalur' ? 'none' : 'block';
            render();
        }

        function renderJalurTable() {
            const list = getJalurInfo();
            jalurBody.innerHTML = list
                .map(
                    (j, idx) => `
                <tr>
                    <td>${idx + 1}</td>
                    <td><strong>${escapeHtml(j.nama)}</strong></td>
                    <td>${escapeHtml(j.deskripsi)}</td>
                    <td><code>${escapeHtml(j.periode)}</code></td>
                    <td><span class="badge ${j.status === 'Aktif' ? 'badge-success' : 'badge-danger'}">${escapeHtml(j.status)}</span></td>
                    <td>${
                        isAdmin
                            ? `<button type="button" class="btn btn-xs btn-edit" data-toggle-jalur="${j.id}">${j.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan'}</button>`
                            : '<small class="muted">Resmi Dinas</small>'
                    }</td>
                </tr>`
                )
                .join('');

            jalurBody.querySelectorAll('[data-toggle-jalur]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = Number(btn.getAttribute('data-toggle-jalur'));
                    const item = getJalurInfo().find((x) => x.id === id);
                    if (!item) return;
                    const nextStatus = item.status === 'Aktif' ? 'Nonaktif' : 'Aktif';
                    updateJalurInfo(id, {
                        deskripsi: item.deskripsi,
                        periode: item.periode,
                        status: nextStatus,
                    });
                    window.SPMB_UI.notify('info', `Status jalur ${item.nama} diubah menjadi ${nextStatus}.`, 'flash-container', { scroll: false });
                    renderJalurTable();
                });
            });
        }

        async function render() {
            renderJalurTable();
            const res = await fetchSchools({
                q: isAdmin ? fQ.value.trim() : '',
                kapanewon: isAdmin ? fKap.value : '',
                filter: activeTab === 'kosong' ? 'kosong' : '',
            });
            if (!kapLoaded && Array.isArray(res.kapanewon_list)) {
                kapLoaded = true;
                res.kapanewon_list.forEach((k) => fKap.add(new Option(k, k)));
            }
            if (!isAdmin) document.getElementById('kuota-admin-controls').style.display = 'none';

            document.getElementById('kt-total').textContent = formatNumber(res.summary.kuota.total);
            document.getElementById('kt-zonasi').textContent = formatNumber(res.summary.kuota.Zonasi);
            document.getElementById('kt-afirmasi').textContent = formatNumber(res.summary.kuota.Afirmasi);
            document.getElementById('kt-prestasi').textContent = formatNumber(res.summary.kuota.Prestasi);

            let rows = res.data || [];
            if (!isAdmin) rows = rows.filter((s) => s.sekolah_id === op.sekolah_id);

            tbody.innerHTML = !rows.length
                ? '<tr><td colspan="8" class="empty-cell">Tidak ada sekolah sesuai filter.</td></tr>'
                : rows
                      .map(
                          (s) => `
                    <tr data-kuota-row="${s.sekolah_id}">
                        <td><strong>${escapeHtml(s.nama_sekolah)}</strong><br><small class="muted">NPSN ${escapeHtml(s.npsn)} &bull; ${escapeHtml(s.kapanewon)}</small></td>
                        <td><span class="badge ${s.total_pendaftar > 0 ? 'badge-info' : 'badge-warning'}">${s.total_pendaftar} daftar</span></td>
                        <td><input type="number" min="0" class="input-compact" data-k="zonasi" value="${s.kuota_zonasi}"></td>
                        <td><input type="number" min="0" class="input-compact" data-k="afirmasi" value="${s.kuota_afirmasi}"></td>
                        <td><input type="number" min="0" class="input-compact" data-k="prestasi" value="${s.kuota_prestasi}"></td>
                        <td><input type="number" min="0" class="input-compact" data-k="perpindahan" value="${s.kuota_perpindahan}"></td>
                        <td><strong data-row-total>${s.total_kuota}</strong></td>
                        <td><button type="button" class="btn btn-xs btn-primary" data-save-kuota="${s.sekolah_id}">Simpan</button></td>
                    </tr>`
                      )
                      .join('');

            tbody.querySelectorAll('tr[data-kuota-row]').forEach((tr) => {
                const inputs = tr.querySelectorAll('.input-compact');
                const totalCell = tr.querySelector('[data-row-total]');
                inputs.forEach((inp) => {
                    inp.addEventListener('input', () => {
                        let sum = 0;
                        inputs.forEach((el) => {
                            const val = Math.max(0, parseInt(el.value, 10) || 0);
                            if (el.value !== '' && Number(el.value) < 0) el.value = '0';
                            sum += val;
                        });
                        if (totalCell) totalCell.textContent = String(sum);
                    });
                });
            });

            tbody.querySelectorAll('[data-save-kuota]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = Number(btn.getAttribute('data-save-kuota'));
                    const tr = tbody.querySelector(`tr[data-kuota-row="${id}"]`);
                    const z = Math.max(0, parseInt(tr.querySelector('[data-k="zonasi"]').value, 10) || 0);
                    const a = Math.max(0, parseInt(tr.querySelector('[data-k="afirmasi"]').value, 10) || 0);
                    const p = Math.max(0, parseInt(tr.querySelector('[data-k="prestasi"]').value, 10) || 0);
                    const m = Math.max(0, parseInt(tr.querySelector('[data-k="perpindahan"]').value, 10) || 0);
                    updateKuota(id, {
                        kuota_zonasi: z,
                        kuota_afirmasi: a,
                        kuota_prestasi: p,
                        kuota_perpindahan: m,
                    });
                    const schName = tr.querySelector('strong') ? tr.querySelector('strong').textContent : 'Sekolah';
                    window.SPMB_UI.notify('success', `Kuota ${schName} berhasil disimpan (Total ${z + a + p + m} kursi).`, 'flash-container', { scroll: false });
                    btn.textContent = 'Tersimpan';
                    setTimeout(render, 350);
                });
            });
        }

        tabJalur.addEventListener('click', () => setTab('jalur'));
        tabKuota.addEventListener('click', () => setTab('kuota'));
        tabEmpty.addEventListener('click', () => setTab('kosong'));
        fQ.addEventListener('input', render);
        fKap.addEventListener('change', render);
        setTab(activeTab);
    }

    /* ----------------------------------------------------------------------
     * 4. Data Pendaftaran (Operator: Tambah/Daftarkan Siswa & Buat Akun | Admin: + Verifikasi KK)
     * -------------------------------------------------------------------- */
    function initVerifikasiPage(op) {
        const {
            escapeHtml,
            badgeClass,
            formatDateTime,
            haversineKm,
            getStore,
            fetchSeleksi,
            getDokumenByPendaftaran,
            getPendaftarList,
            registerSiswaByOperator,
            saveVerifikasi,
        } = window.SPMB;
        const isAdmin = op.role === 'admin_dinas';

        document.getElementById('op-scope-eyebrow').textContent = isAdmin ? 'Admin Dinas Pendidikan Sleman' : op.nama_sekolah;
        const pageTitle = document.getElementById('verif-page-title');
        const pageSub = document.getElementById('verif-page-subtitle');
        const topKalkulasiBtn = document.getElementById('btn-topbar-kalkulasi');
        const verifLogCard = document.getElementById('verif-log-card');
        const verifFormCol = document.getElementById('verif-form-column');
        const verifBottomGrid = document.getElementById('verif-bottom-grid');

        if (!isAdmin) {
            if (pageTitle) pageTitle.textContent = 'Data Pendaftaran';
            if (pageSub) pageSub.textContent = `Tambah data siswa, buat akun baru, dan daftarkan calon siswa ke ${op.nama_sekolah}.`;
            if (topKalkulasiBtn) topKalkulasiBtn.style.display = 'none';
            if (verifLogCard) verifLogCard.style.display = 'none';
            if (verifFormCol) verifFormCol.style.display = 'none';
            if (verifBottomGrid) verifBottomGrid.style.gridTemplateColumns = '1fr';
        } else {
            if (pageTitle) pageTitle.textContent = 'Data Pendaftaran & Verifikasi KK';
            if (pageSub) pageSub.textContent = 'Kelola data pendaftar seluruh SMP Negeri Sleman dan lakukan verifikasi hierarki KK.';
        }

        const fQ = document.getElementById('verif-q');
        const fJalur = document.getElementById('verif-jalur');
        const fStatus = document.getElementById('verif-status');
        const fMinDok = document.getElementById('verif-mindok');
        const tbody = document.getElementById('verif-table-body');
        const modalCard = document.getElementById('verif-editor-card');
        const form = document.getElementById('form-verifikasi-kk');
        const dukcapilBox = document.getElementById('dukcapil-result-box');
        const dukcapilBtn = document.getElementById('btn-mock-dukcapil');
        if (!isAdmin && dukcapilBtn) dukcapilBtn.style.display = 'none';

        let activeRow = null;
        let compareMap = null;
        let compareLayer = null;

        /* ---- Form Tambah Data Siswa, Buat Akun & Daftarkan Siswa ---- */
        const addCard = document.getElementById('op-add-siswa-card');
        const addForm = document.getElementById('form-op-add-siswa');
        const addSekolahSelect = document.getElementById('add_sekolah');
        const addBuatCheck = document.getElementById('add_buat_pendaftaran');
        const addRegFields = document.getElementById('add-reg-fields');
        const addMapCol = document.getElementById('add-map-col');
        const addLatInput = document.getElementById('add_lat');
        const addLonInput = document.getElementById('add_lon');
        const addLiveDist = document.getElementById('add-live-dist');
        const addSubmitBtn = document.getElementById('btn-submit-add-siswa');
        let addMap = null;
        let addDomMarker = null;
        let addSchMarker = null;
        let addLine = null;

        function populateAddSekolahSelect() {
            const schools = getStore()
                .sekolah.filter((s) => (s.status || 'Aktif') !== 'Nonaktif')
                .slice()
                .sort((a, b) => a.nama_sekolah.localeCompare(b.nama_sekolah));
            addSekolahSelect.innerHTML = '';
            if (isAdmin) {
                schools.forEach((s) => addSekolahSelect.add(new Option(`${s.nama_sekolah} (${s.kapanewon})`, String(s.sekolah_id))));
                addSekolahSelect.disabled = false;
            } else {
                const own = getStore().sekolah.find((s) => s.sekolah_id === op.sekolah_id);
                if (own) {
                    addSekolahSelect.add(new Option(`${own.nama_sekolah} (${own.kapanewon})`, String(own.sekolah_id)));
                    addSekolahSelect.value = String(own.sekolah_id);
                }
                addSekolahSelect.disabled = true;
            }
        }

        function getSelectedAddSchool() {
            const sid = Number(addSekolahSelect.value || op.sekolah_id || 1);
            return getStore().sekolah.find((s) => s.sekolah_id === sid) || getStore().sekolah[0] || null;
        }

        function refreshAddMapAndDist() {
            const school = getSelectedAddSchool();
            const lat = parseFloat(addLatInput.value);
            const lon = parseFloat(addLonInput.value);
            const valid = Number.isFinite(lat) && Number.isFinite(lon);

            if (addLiveDist) {
                addLiveDist.textContent = school && valid ? `${haversineKm(lat, lon, school.latitude, school.longitude).toFixed(3)} km` : '-- km';
            }

            if (typeof L === 'undefined' || !document.getElementById('op-add-siswa-map') || !addBuatCheck.checked) return;
            const centerLat = valid ? lat : (school ? school.latitude : SLEMAN_CENTER[0]);
            const centerLon = valid ? lon : (school ? school.longitude : SLEMAN_CENTER[1]);
            if (!addMap) {
                addMap = L.map('op-add-siswa-map').setView([centerLat, centerLon], 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(addMap);
                addMap.on('click', (ev) => {
                    addLatInput.value = ev.latlng.lat.toFixed(7);
                    addLonInput.value = ev.latlng.lng.toFixed(7);
                    refreshAddMapAndDist();
                });
            }
            if (valid) {
                if (!addDomMarker) {
                    addDomMarker = L.circleMarker([lat, lon], { radius: 8, color: '#1055a4', fillColor: '#2563eb', fillOpacity: 0.9, weight: 3 })
                        .addTo(addMap)
                        .bindPopup('Domisili Calon Siswa');
                } else {
                    addDomMarker.setLatLng([lat, lon]);
                }
            }
            if (school) {
                if (!addSchMarker) {
                    addSchMarker = L.circleMarker([school.latitude, school.longitude], { radius: 8, color: '#0b3970', fillColor: '#0f8a4b', fillOpacity: 0.95, weight: 3 }).addTo(addMap);
                } else {
                    addSchMarker.setLatLng([school.latitude, school.longitude]);
                }
                addSchMarker.bindPopup(`<strong>${escapeHtml(school.nama_sekolah)}</strong>`);
            }
            if (addLine) {
                addMap.removeLayer(addLine);
                addLine = null;
            }
            if (valid && school) {
                addLine = L.polyline([[lat, lon], [school.latitude, school.longitude]], { color: '#1055a4', weight: 3, dashArray: '6, 8' }).addTo(addMap);
            }
            setTimeout(() => {
                if (!addMap) return;
                addMap.invalidateSize();
                if (addLine) {
                    addMap.fitBounds(addLine.getBounds(), { padding: [35, 35], maxZoom: 15 });
                } else if (valid) {
                    addMap.setView([lat, lon], 13);
                }
            }, 150);
        }

        function syncAddModeVisibility() {
            const withReg = addBuatCheck.checked;
            addRegFields.style.display = withReg ? 'flex' : 'none';
            addMapCol.style.display = withReg ? 'block' : 'none';
            const gridParent = addForm.parentElement;
            if (gridParent) gridParent.style.gridTemplateColumns = withReg ? '' : '1fr';
            addSubmitBtn.textContent = withReg ? 'Simpan Akun & Daftarkan Siswa' : 'Buat Akun Siswa';
            if (withReg) setTimeout(refreshAddMapAndDist, 120);
        }

        function openAddSiswaPanel(prefill = null) {
            modalCard.style.display = 'none';
            activeRow = null;
            populateAddSekolahSelect();
            addForm.reset();
            window.SPMB_UI.clear('add-siswa-alert');
            addForm.password.value = 'pendaftar123';
            addBuatCheck.checked = true;
            if (prefill) {
                addForm.nik.value = prefill.nik || '';
                addForm.nomor_kk.value = prefill.nomor_kk || '';
                addForm.nama_lengkap.value = prefill.nama_lengkap || '';
                document.getElementById('add-siswa-title').textContent = `Daftarkan Siswa — ${prefill.nama_lengkap}`;
            } else {
                document.getElementById('add-siswa-title').textContent = 'Tambah Akun & Daftarkan Calon Siswa';
            }
            const sch = getSelectedAddSchool();
            addLatInput.value = sch ? (sch.latitude + 0.004).toFixed(7) : String(SLEMAN_CENTER[0]);
            addLonInput.value = sch ? (sch.longitude + 0.003).toFixed(7) : String(SLEMAN_CENTER[1]);
            addCard.style.display = 'block';
            syncAddModeVisibility();
            addCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        document.getElementById('btn-open-add-siswa').addEventListener('click', () => openAddSiswaPanel(null));
        document.getElementById('btn-close-add-siswa').addEventListener('click', () => { addCard.style.display = 'none'; });
        document.getElementById('btn-cancel-add-siswa').addEventListener('click', () => { addCard.style.display = 'none'; });
        addBuatCheck.addEventListener('change', syncAddModeVisibility);
        addSekolahSelect.addEventListener('change', refreshAddMapAndDist);
        addLatInput.addEventListener('input', refreshAddMapAndDist);
        addLonInput.addEventListener('input', refreshAddMapAndDist);

        addForm.addEventListener('submit', (ev) => {
            ev.preventDefault();
            const withReg = addBuatCheck.checked;
            const res = registerSiswaByOperator({
                nik: addForm.nik.value,
                nomor_kk: addForm.nomor_kk.value,
                nama_lengkap: addForm.nama_lengkap.value,
                password: addForm.password.value,
                sekolah_id: isAdmin ? Number(addSekolahSelect.value) : op.sekolah_id,
                jalur_pendaftaran: addForm.jalur_pendaftaran.value,
                lat_domisili: parseFloat(addLatInput.value),
                long_domisili: parseFloat(addLonInput.value),
                buat_pendaftaran: withReg,
            });
            if (!res.ok) {
                return window.SPMB_UI.notify('danger', res.error, 'add-siswa-alert', { scroll: false });
            }
            addCard.style.display = 'none';
            const nama = addForm.nama_lengkap.value.trim();
            const msg = withReg
                ? `Siswa ${nama} berhasil dibuatkan akun dan didaftarkan.`
                : `Akun siswa ${nama} berhasil dibuat dan siap digunakan login.`;
            window.SPMB_UI.notify('success', msg);
            render();
        });

        function renderCompareMap(row) {
            if (typeof L === 'undefined' || !document.getElementById('verif-compare-map')) return;
            if (!compareMap) {
                compareMap = L.map('verif-compare-map').setView([row.lat_domisili, row.long_domisili], 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(compareMap);
                compareLayer = L.layerGroup().addTo(compareMap);
            }
            compareLayer.clearLayers();
            L.circleMarker([row.lat_domisili, row.long_domisili], { radius: 8, color: '#1055a4', fillColor: '#2563eb', fillOpacity: 0.9, weight: 3 })
                .bindPopup(`<strong>Domisili ${escapeHtml(row.nama_lengkap)}</strong>`).addTo(compareLayer);
            L.circleMarker([row.sekolah_lat, row.sekolah_long], { radius: 8, color: '#0b3970', fillColor: '#0f8a4b', fillOpacity: 0.95, weight: 3 })
                .bindPopup(`<strong>${escapeHtml(row.nama_sekolah)}</strong>`).addTo(compareLayer);
            const poly = L.polyline([[row.lat_domisili, row.long_domisili], [row.sekolah_lat, row.sekolah_long]], { color: '#1055a4', weight: 3, dashArray: '6, 8' }).addTo(compareLayer);
            setTimeout(() => {
                compareMap.invalidateSize();
                compareMap.fitBounds(poly.getBounds(), { padding: [35, 35], maxZoom: 15 });
            }, 150);
        }

        if (isAdmin && dukcapilBtn) {
            dukcapilBtn.addEventListener('click', () => {
                if (!activeRow || !dukcapilBox) return;
                dukcapilBtn.disabled = true;
                dukcapilBtn.textContent = 'Memeriksa data Dukcapil...';
                setTimeout(() => {
                    const isMismatch = activeRow.nik.endsWith('0004');
                    const nikKepala = activeRow.nik_kepala_keluarga || `${activeRow.nik.slice(0, 6)}11${activeRow.nik.slice(8)}`;
                    const statusHierarki = isMismatch ? 'Tidak Valid - Famili Lain' : 'Valid - Anak Kandung';
                    const statusBerkas = isMismatch ? 'Ditolak' : 'Terverifikasi';
                    const lamaDomisili = isMismatch ? '4 Bulan (< 1 tahun)' : '6 Tahun 3 Bulan (Memenuhi >= 1 tahun)';
                    const catatan = isMismatch
                        ? 'Validasi Dukcapil: Status Famili Lain & domisili KK kurang dari 1 tahun.'
                        : 'Validasi Dukcapil: NIK, No. KK, & Hierarki Anak Kandung terkonfirmasi valid.';

                    form.nik_kepala_keluarga.value = nikKepala;
                    form.status_hierarki_kk.value = statusHierarki;
                    form.status_berkas.value = statusBerkas;
                    form.catatan_verifikasi.value = catatan;

                    dukcapilBox.style.display = 'block';
                    dukcapilBox.innerHTML = `
                        <div class="dukcapil-card ${isMismatch ? 'is-invalid' : ''}">
                            <div class="card-head-row" style="margin-bottom:.4rem;">
                                <strong>Hasil Pengecekan Hierarki KK &mdash; Disdukcapil Sleman</strong>
                                <span class="badge ${isMismatch ? 'badge-danger' : 'badge-success'}">${escapeHtml(statusHierarki)}</span>
                            </div>
                            <div class="tiny-meta">No. KK: <code>${escapeHtml(activeRow.nomor_kk)}</code> &bull; Lama Domisili KK: <strong>${escapeHtml(lamaDomisili)}</strong></div>
                            <ul class="kk-tree">
                                <li><span><strong>Kepala Keluarga</strong> &mdash; NIK <code>${escapeHtml(nikKepala)}</code></span><span class="badge badge-info">Tingkat 1</span></li>
                                <li><span><strong>${escapeHtml(activeRow.nama_lengkap)}</strong> &mdash; NIK <code>${escapeHtml(activeRow.nik)}</code></span><span class="badge ${isMismatch ? 'badge-danger' : 'badge-success'}">${isMismatch ? 'Famili Lain' : 'Anak Kandung'}</span></li>
                            </ul>
                        </div>
                    `;
                    dukcapilBtn.disabled = false;
                    const shieldSvg = (window.SPMB_ICONS && window.SPMB_ICONS.shieldCheck) || '';
                    dukcapilBtn.innerHTML = `${shieldSvg} Cek Validasi KK (Dukcapil)`;
                }, 320);
            });
        }

        async function render() {
            const allRes = await fetchSeleksi({ sekolah_id: isAdmin ? null : op.sekolah_id }, false);
            const allRows = allRes.data || [];

            document.getElementById('st-total').textContent = allRows.length;
            document.getElementById('st-wait').textContent = allRows.filter((r) => r.status_berkas === 'Dalam Verifikasi').length;
            document.getElementById('st-ok').textContent = allRows.filter((r) => r.status_berkas === 'Terverifikasi').length;
            document.getElementById('st-no').textContent = allRows.filter((r) => r.status_berkas === 'Ditolak').length;
            document.getElementById('st-sel').textContent = allRows.filter((r) => r.status_seleksi === 'Terseleksi').length;

            const filteredRes = await fetchSeleksi(
                {
                    sekolah_id: isAdmin ? null : op.sekolah_id,
                    q: fQ.value.trim(),
                    jalur: fJalur.value,
                    status_berkas: fStatus.value,
                    min_dokumen: Number(fMinDok.value || 0),
                },
                false
            );
            const rows = filteredRes.data || [];

            tbody.innerHTML = !rows.length
                ? '<tr><td colspan="7" class="empty-cell">Belum ada data pendaftar sesuai filter.</td></tr>'
                : rows
                      .map(
                          (r, idx) => `
                    <tr>
                        <td>${idx + 1}</td>
                        <td><strong>${escapeHtml(r.nama_lengkap)}</strong><br><small class="muted">NIK: ${escapeHtml(r.nik)}</small></td>
                        <td><code>${escapeHtml(r.nomor_kk)}</code></td>
                        <td><strong>${escapeHtml(r.nama_sekolah)}</strong><br><span class="badge badge-info">${escapeHtml(r.jalur_pendaftaran)}</span></td>
                        <td><strong>${Number(r.jarak_km).toFixed(2)} km</strong></td>
                        <td>
                            <span class="badge ${badgeClass(r.status_berkas)}">${escapeHtml(r.status_berkas)}</span>
                            <span class="badge ${badgeClass(r.status_seleksi)}">${escapeHtml(r.status_seleksi)}</span>
                        </td>
                        <td>
                            <button type="button" class="btn btn-xs btn-detail" data-open-verif="${r.pendaftaran_id}">${isAdmin ? 'Detail &amp; Verifikasi' : 'Lihat Detail'}</button>
                        </td>
                    </tr>`
                      )
                      .join('');

            tbody.querySelectorAll('[data-open-verif]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = Number(btn.getAttribute('data-open-verif'));
                    const match = allRows.find((x) => x.pendaftaran_id === id);
                    if (!match) return;
                    activeRow = match;
                    addCard.style.display = 'none';
                    if (dukcapilBox) { dukcapilBox.style.display = 'none'; dukcapilBox.innerHTML = ''; }
                    const docs = getDokumenByPendaftaran(id);
                    modalCard.style.display = 'block';
                    document.getElementById('verif-bc-leaf').textContent = `Detail (${match.nama_lengkap})`;
                    document.getElementById('verif-target-title').textContent = `Detail Pendaftaran — ${match.nama_lengkap}`;

                    document.getElementById('verif-detail-cards').innerHTML = `
                        <div class="card" style="background:var(--slate-50);box-shadow:none;">
                            <h3>Informasi Pendaftar</h3>
                            <dl class="detail-list">
                                <dt>Nama</dt><dd><strong>${escapeHtml(match.nama_lengkap)}</strong></dd>
                                <dt>NIK</dt><dd><code>${escapeHtml(match.nik)}</code></dd>
                                <dt>No. KK</dt><dd><code>${escapeHtml(match.nomor_kk)}</code></dd>
                                <dt>Berkas (${docs.length})</dt><dd>${docs.map((d) => `<code>${escapeHtml(d.jenis_dokumen)}</code>`).join(' ') || '<em>Belum ada</em>'}</dd>
                            </dl>
                        </div>
                        <div class="card" style="background:var(--slate-50);box-shadow:none;">
                            <h3>Informasi Pendaftaran</h3>
                            <dl class="detail-list">
                                <dt>Sekolah Tujuan</dt><dd><strong>${escapeHtml(match.nama_sekolah)}</strong></dd>
                                <dt>Jalur</dt><dd><span class="badge badge-info">${escapeHtml(match.jalur_pendaftaran)}</span></dd>
                                <dt>Jarak Domisili</dt><dd><strong>${Number(match.jarak_km).toFixed(3)} km</strong></dd>
                                <dt>Status</dt><dd><span class="badge ${badgeClass(match.status_berkas)}">${escapeHtml(match.status_berkas)}</span> <span class="badge ${badgeClass(match.status_seleksi)}">${escapeHtml(match.status_seleksi)}</span></dd>
                            </dl>
                        </div>
                    `;

                    const s2 = match.status_berkas === 'Terverifikasi' ? 'is-done' : match.status_berkas === 'Ditolak' ? 'is-danger' : 'is-active';
                    const s3 = match.status_seleksi === 'Terseleksi' ? 'is-done' : match.status_seleksi === 'Tidak Lolos' ? 'is-danger' : match.status_berkas === 'Terverifikasi' ? 'is-active' : '';
                    const s4 = match.status_seleksi !== 'Proses' ? 'is-done' : '';
                    document.getElementById('verif-stepper-horizontal').innerHTML = `
                        <div class="th-step is-done"><span class="th-dot">&#10003;</span><strong>Daftar</strong></div>
                        <div class="th-step ${s2}"><span class="th-dot">${s2 === 'is-done' ? '&#10003;' : '2'}</span><strong>Verifikasi KK</strong></div>
                        <div class="th-step ${s3}"><span class="th-dot">${s3 === 'is-done' ? '&#10003;' : '3'}</span><strong>Seleksi</strong></div>
                        <div class="th-step ${s4}"><span class="th-dot">${s4 === 'is-done' ? '&#10003;' : '4'}</span><strong>Pengumuman</strong></div>
                    `;

                    if (isAdmin) {
                        form.pendaftaran_id.value = String(match.pendaftaran_id);
                        form.nik_kepala_keluarga.value = match.nik_kepala_keluarga || '';
                        form.status_hierarki_kk.value = match.status_hierarki_kk || 'Valid - Anak Kandung';
                        form.status_berkas.value = match.status_berkas === 'Dalam Verifikasi' ? 'Terverifikasi' : match.status_berkas;
                        form.catatan_verifikasi.value = match.catatan_verifikasi || '';
                    }
                    renderCompareMap(match);
                    modalCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            });

            // Akun siswa yang sudah dibuat tapi belum memilih sekolah
            const unregCard = document.getElementById('unregistered-accounts-card');
            const unregBody = document.getElementById('unreg-table-body');
            const unregBadge = document.getElementById('unreg-count-badge');
            const unregList = getPendaftarList().filter((p) => !p.sudah_daftar);
            if (unregCard && unregBody) {
                unregCard.style.display = unregList.length ? 'block' : 'none';
                if (unregBadge) unregBadge.textContent = `${unregList.length} Akun`;
                unregBody.innerHTML = unregList
                    .map(
                        (u, idx) => `
                    <tr>
                        <td>${idx + 1}</td>
                        <td><strong>${escapeHtml(u.nama_lengkap)}</strong></td>
                        <td><code>${escapeHtml(u.nik)}</code></td>
                        <td><code>${escapeHtml(u.nomor_kk)}</code></td>
                        <td>${escapeHtml(formatDateTime(u.tanggal_daftar))}</td>
                        <td><button type="button" class="btn btn-xs btn-primary" data-reg-existing="${escapeHtml(u.nik)}">Daftarkan</button></td>
                    </tr>`
                    )
                    .join('');

                unregBody.querySelectorAll('[data-reg-existing]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const nik = btn.getAttribute('data-reg-existing');
                        const acc = unregList.find((x) => x.nik === nik);
                        if (acc) openAddSiswaPanel(acc);
                    });
                });
            }

            if (isAdmin) {
                const logRows = allRows.filter((r) => r.verifikasi_id);
                document.getElementById('verif-log-body').innerHTML = !logRows.length
                    ? '<tr><td colspan="6" class="empty-cell">Belum ada riwayat verifikasi.</td></tr>'
                    : logRows
                          .map(
                              (v) => `
                        <tr>
                            <td><strong>${escapeHtml(v.nama_lengkap)}</strong></td>
                            <td>${escapeHtml(v.nama_sekolah)}</td>
                            <td><code>${escapeHtml(v.nik_kepala_keluarga)}</code></td>
                            <td><span class="badge ${badgeClass(v.status_hierarki_kk)}">${escapeHtml(v.status_hierarki_kk)}</span></td>
                            <td>${escapeHtml(v.verifikator || op.nama)}</td>
                            <td>${escapeHtml(formatDateTime(v.waktu_verifikasi))}</td>
                        </tr>`
                          )
                          .join('');
            }
        }

        if (isAdmin) {
            form.addEventListener('submit', (ev) => {
                ev.preventDefault();
                const nikKk = form.nik_kepala_keluarga.value.replace(/\D+/g, '');
                if (nikKk.length !== 16) {
                    return window.SPMB_UI.notify('danger', 'NIK Kepala Keluarga harus terdiri dari tepat 16 digit angka.');
                }
                saveVerifikasi({
                    pendaftaran_id: Number(form.pendaftaran_id.value),
                    operator_id: op.operator_id,
                    nik_kepala_keluarga: nikKk,
                    status_hierarki_kk: form.status_hierarki_kk.value,
                    status_berkas: form.status_berkas.value,
                    catatan_verifikasi: form.catatan_verifikasi.value.trim(),
                });
                activeRow = null;
                modalCard.style.display = 'none';
                document.getElementById('verif-bc-leaf').textContent = 'Data Pendaftaran';
                window.SPMB_UI.notify(
                    'success',
                    'Hasil verifikasi KK tersimpan. Buka menu Verifikasi & Kalkulasi untuk memperbarui pemeringkatan seleksi.'
                );
                render();
            });
        }

        document.getElementById('btn-close-verif').addEventListener('click', () => {
            activeRow = null;
            modalCard.style.display = 'none';
            document.getElementById('verif-bc-leaf').textContent = 'Data Pendaftaran';
        });

        [fQ, fJalur, fStatus, fMinDok].forEach((el) => el.addEventListener('input', render));
        [fJalur, fStatus, fMinDok].forEach((el) => el.addEventListener('change', render));
        render();
    }

    /* ----------------------------------------------------------------------
     * 5. Verifikasi & Kalkulasi Jarak (Admin Dinas) | Verifikasi Read-Only (Operator Sekolah)
     * -------------------------------------------------------------------- */
    function initSeleksiPage(op) {
        const { escapeHtml, badgeClass, formatDateTime, fetchSchools, fetchSeleksi, runSeleksi } = window.SPMB;
        const isAdmin = op.role === 'admin_dinas';

        const adminControls = document.getElementById('admin-seleksi-controls');
        const opReadonlyWrap = document.getElementById('op-verif-readonly-wrap');
        const opFilterWrap = document.getElementById('opv-filter-jalur-wrap');
        const opFilterJalur = document.getElementById('opv-filter-jalur');
        const colMapTh = document.getElementById('sel-col-map');
        const targetSekolah = document.getElementById('sel-target-sekolah');
        const targetJalur = document.getElementById('sel-target-jalur');
        const resultBanner = document.getElementById('sel-result-banner');
        const tbody = document.getElementById('sel-ranking-body');

        const mapModal = document.getElementById('sel-map-modal');
        const mapTitle = document.getElementById('sel-map-title');
        const mapMeta = document.getElementById('sel-map-meta');
        let roMap = null;
        let roLayer = null;

        function openReadonlyMap(row) {
            if (!mapModal) return;
            mapTitle.textContent = `Verifikasi Jarak — ${row.nama_lengkap}`;
            mapMeta.textContent = `${row.nama_sekolah} (${row.jalur_pendaftaran}) • Jarak: ${Number(row.jarak_km).toFixed(3)} km • Status KK: ${row.status_hierarki_kk || 'Menunggu Verifikasi'}`;
            mapModal.classList.add('is-open');
            if (typeof L === 'undefined' || !document.getElementById('sel-readonly-map')) return;
            if (!roMap) {
                roMap = L.map('sel-readonly-map').setView([row.lat_domisili, row.long_domisili], 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(roMap);
                roLayer = L.layerGroup().addTo(roMap);
            }
            roLayer.clearLayers();
            L.circleMarker([row.lat_domisili, row.long_domisili], { radius: 8, color: '#1055a4', fillColor: '#2563eb', fillOpacity: 0.9, weight: 3 })
                .bindPopup(`<strong>Domisili ${escapeHtml(row.nama_lengkap)}</strong>`).addTo(roLayer);
            L.circleMarker([row.sekolah_lat, row.sekolah_long], { radius: 8, color: '#0b3970', fillColor: '#0f8a4b', fillOpacity: 0.95, weight: 3 })
                .bindPopup(`<strong>${escapeHtml(row.nama_sekolah)}</strong>`).addTo(roLayer);
            const poly = L.polyline([[row.lat_domisili, row.long_domisili], [row.sekolah_lat, row.sekolah_long]], { color: '#1055a4', weight: 3, dashArray: '6, 8' }).addTo(roLayer);
            setTimeout(() => {
                roMap.invalidateSize();
                roMap.fitBounds(poly.getBounds(), { padding: [35, 35], maxZoom: 15 });
            }, 150);
        }

        const closeMapBtn = document.getElementById('btn-close-sel-map');
        if (closeMapBtn && mapModal) {
            closeMapBtn.addEventListener('click', () => mapModal.classList.remove('is-open'));
            mapModal.addEventListener('click', (ev) => { if (ev.target === mapModal) mapModal.classList.remove('is-open'); });
        }

        if (!isAdmin) {
            document.title = 'Verifikasi Siswa — PPDB Online Sleman';
            const bc = document.getElementById('sel-bc-title');
            const eb = document.getElementById('sel-eyebrow');
            const pt = document.getElementById('sel-page-title');
            const ps = document.getElementById('sel-page-subtitle');
            const rh = document.getElementById('sel-ranking-heading');
            if (bc) bc.textContent = 'Verifikasi';
            if (eb) { eb.style.display = 'inline-flex'; eb.textContent = op.nama_sekolah; }
            if (pt) pt.textContent = 'Data Verifikasi Siswa';
            if (ps) ps.textContent = 'Daftar hasil verifikasi KK dan verifikasi jarak domisili siswa di sekolah Anda (hanya lihat).';
            if (rh) rh.textContent = 'Data Verifikasi Jarak & Hasil Seleksi';
            if (adminControls) adminControls.style.display = 'none';
            if (opReadonlyWrap) opReadonlyWrap.style.display = 'block';
            if (opFilterWrap) opFilterWrap.style.display = 'inline-flex';
            if (colMapTh) colMapTh.style.display = '';
        }

        async function loadDropdownAndTable() {
            if (isAdmin) {
                const schRes = await fetchSchools();
                if (targetSekolah.options.length <= 1) {
                    (schRes.data || []).forEach((s) => targetSekolah.add(new Option(`${s.nama_sekolah} (${s.kapanewon})`, String(s.sekolah_id))));
                }
            }

            const sekolahId = isAdmin ? (targetSekolah.value ? Number(targetSekolah.value) : null) : op.sekolah_id;
            const jalurVal = isAdmin ? targetJalur.value : (opFilterJalur ? opFilterJalur.value : '');
            const rankRes = await fetchSeleksi({ sekolah_id: sekolahId, jalur: jalurVal }, false);
            const rows = rankRes.data || [];

            if (!isAdmin) {
                const allSchoolRes = await fetchSeleksi({ sekolah_id: op.sekolah_id }, false);
                const allSchoolRows = allSchoolRes.data || [];
                document.getElementById('opv-total').textContent = allSchoolRows.length;
                document.getElementById('opv-ok').textContent = allSchoolRows.filter((r) => r.status_berkas === 'Terverifikasi').length;
                document.getElementById('opv-wait').textContent = allSchoolRows.filter((r) => r.status_berkas === 'Dalam Verifikasi').length;
                document.getElementById('opv-sel').textContent = allSchoolRows.filter((r) => r.status_seleksi === 'Terseleksi').length;

                const kkBody = document.getElementById('opv-kk-body');
                if (kkBody) {
                    kkBody.innerHTML = !allSchoolRows.length
                        ? '<tr><td colspan="7" class="empty-cell">Belum ada data siswa terdaftar di sekolah ini.</td></tr>'
                        : allSchoolRows
                              .map(
                                  (r, idx) => `
                            <tr>
                                <td>${idx + 1}</td>
                                <td><strong>${escapeHtml(r.nama_lengkap)}</strong><br><small class="muted">NIK: ${escapeHtml(r.nik)}</small></td>
                                <td><code>${escapeHtml(r.nomor_kk)}</code></td>
                                <td>${r.nik_kepala_keluarga ? `<code>${escapeHtml(r.nik_kepala_keluarga)}</code>` : '<span class="muted">Belum diperiksa</span>'}</td>
                                <td>${
                                    r.status_hierarki_kk
                                        ? `<span class="badge ${badgeClass(r.status_hierarki_kk)}">${escapeHtml(r.status_hierarki_kk)}</span>`
                                        : '<span class="badge badge-warning">Menunggu Verifikasi</span>'
                                }</td>
                                <td><span class="badge ${badgeClass(r.status_berkas)}">${escapeHtml(r.status_berkas)}</span></td>
                                <td>
                                    <div>${escapeHtml(r.catatan_verifikasi || '-')}</div>
                                    ${r.waktu_verifikasi ? `<small class="muted">${escapeHtml(formatDateTime(r.waktu_verifikasi))}</small>` : ''}
                                </td>
                            </tr>`
                              )
                              .join('');
                }
            }

            const colspan = isAdmin ? 8 : 9;
            tbody.innerHTML = !rows.length
                ? `<tr><td colspan="${colspan}" class="empty-cell">Belum ada data pendaftar pada cakupan ini.</td></tr>`
                : rows
                      .map(
                          (r) => `
                    <tr>
                        <td><strong>${r.peringkat ? '#' + r.peringkat : '-'}</strong></td>
                        <td><strong>${escapeHtml(r.nama_lengkap)}</strong><br><small class="muted">${escapeHtml(r.nik)}</small></td>
                        <td>${escapeHtml(r.nama_sekolah)}<br><small class="muted">${escapeHtml(r.kapanewon)}</small></td>
                        <td><span class="badge badge-info">${escapeHtml(r.jalur_pendaftaran)}</span></td>
                        <td><strong>${Number(r.jarak_km).toFixed(3)} km</strong></td>
                        <td>${r.kuota_jalur_sekolah}</td>
                        <td><span class="badge ${badgeClass(r.status_berkas)}">${escapeHtml(r.status_berkas)}</span></td>
                        <td><span class="badge ${badgeClass(r.status_seleksi)}">${escapeHtml(r.status_seleksi)}</span></td>
                        ${isAdmin ? '' : `<td><button type="button" class="btn btn-xs btn-detail" data-view-map="${r.pendaftaran_id}">Lihat Peta</button></td>`}
                    </tr>`
                      )
                      .join('');

            if (!isAdmin) {
                tbody.querySelectorAll('[data-view-map]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const pid = Number(btn.getAttribute('data-view-map'));
                        const match = rows.find((x) => x.pendaftaran_id === pid);
                        if (match) openReadonlyMap(match);
                    });
                });
            }
        }

        if (isAdmin) {
            document.getElementById('form-run-seleksi').addEventListener('submit', (ev) => {
                ev.preventDefault();
                const sekolahId = targetSekolah.value ? Number(targetSekolah.value) : null;
                const summary = runSeleksi(sekolahId, targetJalur.value);
                resultBanner.style.display = 'block';
                resultBanner.textContent = `Pemeringkatan selesai! ${summary.total_diproses} pendaftar diproses: ${summary.terseleksi} Terseleksi, ${summary.tidak_lolos} Tidak Lolos, ${summary.proses} Masih Proses.`;
                loadDropdownAndTable();
            });
            targetSekolah.addEventListener('change', loadDropdownAndTable);
            targetJalur.addEventListener('change', loadDropdownAndTable);
        } else if (opFilterJalur) {
            opFilterJalur.addEventListener('change', loadDropdownAndTable);
        }

        loadDropdownAndTable();
    }

    /* ----------------------------------------------------------------------
     * 6. Kelola Jadwal & Tampilan Beranda (Khusus Admin Dinas)
     * -------------------------------------------------------------------- */
    function initJadwalPage(op) {
        if (op.role !== 'admin_dinas') {
            window.SPMB.setFlash('warning', 'Halaman Jadwal & Beranda khusus untuk Admin Dinas Pendidikan.');
            window.location.href = 'verifikasi.html';
            return;
        }

        const { escapeHtml, getBerandaConfig, updateBerandaConfig, saveTahapanJadwal, deleteTahapanJadwal, resetBerandaConfig } = window.SPMB;
        const cfgForm = document.getElementById('form-beranda-config');
        const tahapForm = document.getElementById('form-tahapan-jadwal');
        const tahapTitle = document.getElementById('tahap-form-title');
        const tbody = document.getElementById('jadwal-table-body');
        const countBadge = document.getElementById('jadwal-count-badge');

        function loadConfigForm() {
            const cfg = getBerandaConfig();
            cfgForm.hero_badge.value = cfg.hero_badge || '';
            cfgForm.hero_title.value = cfg.hero_title || '';
            cfgForm.hero_subtitle.value = cfg.hero_subtitle || '';
            cfgForm.jadwal_ringkas.value = cfg.jadwal_ringkas || '';
            cfgForm.pengumuman_ringkas.value = cfg.pengumuman_ringkas || '';
        }

        function resetTahapForm() {
            tahapForm.reset();
            tahapForm.id.value = '';
            tahapTitle.textContent = 'Tambah / Edit Tahapan Jadwal';
        }

        function renderTahapan() {
            const cfg = getBerandaConfig();
            const list = cfg.tahapan_jadwal || [];
            if (countBadge) countBadge.textContent = `${list.length} Tahap`;

            tbody.innerHTML = !list.length
                ? '<tr><td colspan="6" class="empty-cell">Belum ada tahapan jadwal.</td></tr>'
                : list
                      .map((item, idx) => {
                          const cls = item.status === 'Aktif' ? 'badge-success' : item.status === 'Selesai' ? 'badge-info' : 'badge-warning';
                          return `
                        <tr>
                            <td>${idx + 1}</td>
                            <td><strong>${escapeHtml(item.tahap)}</strong></td>
                            <td><code>${escapeHtml(item.tanggal)}</code></td>
                            <td>${escapeHtml(item.keterangan || '-')}</td>
                            <td><span class="badge ${cls}">${escapeHtml(item.status || 'Aktif')}</span></td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-xs btn-edit" data-edit-tahap="${item.id}">Edit</button>
                                    <button type="button" class="btn btn-xs btn-deactivate" data-del-tahap="${item.id}">Hapus</button>
                                </div>
                            </td>
                        </tr>`;
                      })
                      .join('');

            tbody.querySelectorAll('[data-edit-tahap]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = Number(btn.getAttribute('data-edit-tahap'));
                    const match = list.find((x) => x.id === id);
                    if (!match) return;
                    tahapForm.id.value = String(match.id);
                    tahapForm.tahap.value = match.tahap;
                    tahapForm.tanggal.value = match.tanggal;
                    tahapForm.keterangan.value = match.keterangan || '';
                    tahapForm.status.value = match.status || 'Aktif';
                    tahapTitle.textContent = `Edit Tahap: ${match.tahap}`;
                    tahapForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                });
            });

            tbody.querySelectorAll('[data-del-tahap]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!confirm('Hapus tahapan jadwal ini dari beranda?')) return;
                    const delId = Number(btn.getAttribute('data-del-tahap'));
                    deleteTahapanJadwal(delId);
                    if (Number(tahapForm.id.value) === delId) resetTahapForm();
                    window.SPMB_UI.notify('info', 'Tahapan jadwal dihapus dari beranda.', 'flash-container', { scroll: false });
                    renderTahapan();
                });
            });
        }

        cfgForm.addEventListener('submit', (ev) => {
            ev.preventDefault();
            const res = updateBerandaConfig({
                hero_badge: cfgForm.hero_badge.value,
                hero_title: cfgForm.hero_title.value,
                hero_subtitle: cfgForm.hero_subtitle.value,
                jadwal_ringkas: cfgForm.jadwal_ringkas.value,
                pengumuman_ringkas: cfgForm.pengumuman_ringkas.value,
            });
            if (!res.ok) return window.SPMB_UI.notify('danger', res.error);
            window.SPMB_UI.notify('success', 'Perubahan beranda berhasil disimpan dan langsung tampil di halaman utama.');
        });

        tahapForm.addEventListener('submit', (ev) => {
            ev.preventDefault();
            const res = saveTahapanJadwal({
                id: tahapForm.id.value ? Number(tahapForm.id.value) : null,
                tahap: tahapForm.tahap.value,
                tanggal: tahapForm.tanggal.value,
                keterangan: tahapForm.keterangan.value,
                status: tahapForm.status.value,
            });
            if (!res.ok) return window.SPMB_UI.notify('danger', res.error);
            window.SPMB_UI.notify('success', tahapForm.id.value ? 'Tahapan jadwal berhasil diperbarui.' : 'Tahapan jadwal baru berhasil ditambahkan ke beranda.');
            resetTahapForm();
            renderTahapan();
        });

        document.getElementById('btn-reset-tahap').addEventListener('click', resetTahapForm);
        document.getElementById('btn-reset-beranda').addEventListener('click', () => {
            if (!confirm('Kembalikan tampilan beranda & jadwal ke pengaturan awal?')) return;
            resetBerandaConfig();
            loadConfigForm();
            resetTahapForm();
            renderTahapan();
            window.SPMB_UI.notify('info', 'Tampilan beranda dan jadwal dikembalikan ke pengaturan awal.');
        });

        loadConfigForm();
        renderTahapan();
    }
})();
