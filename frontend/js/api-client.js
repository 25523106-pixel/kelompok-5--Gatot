/**
 * API Client & State Store SPMB Sleman (Frontend Layer).
 * Otomatis mencoba endpoint backend (../backend/api/*) terlebih dahulu.
 * Selama folder backend/ masih kosong, otomatis memakai mode simulasi lokal (localStorage + SPMB_SEED_DATA)
 * sehingga seluruh tampilan & alur frontend tetap bisa didemokan secara interaktif.
 */
(() => {
    'use strict';

    const STORAGE_KEY = 'spmb_sleman_v2_frontend_store';
    const SESSION_KEY = 'spmb_sleman_v2_session';
    const FLASH_KEY = 'spmb_sleman_v2_flash';

    // Mode live backend aktif otomatis saat URL memakai ?api=live atau localStorage.spmb_use_backend = '1'
    // Selama folder backend/ masih kosong, hindari request 404 agar Console bersih.
    const ENABLE_LIVE_BACKEND = (() => {
        try {
            const p = new URLSearchParams(window.location.search).get('api');
            if (p === 'live') return true;
            return localStorage.getItem('spmb_use_backend') === '1';
        } catch (e) {
            return false;
        }
    })();

    const JALUR_LIST = ['Zonasi', 'Afirmasi', 'Prestasi', 'Perpindahan Orang Tua'];
    const STATUS_BERKAS_LIST = ['Dalam Verifikasi', 'Terverifikasi', 'Ditolak'];
    const JENIS_DOKUMEN_LIST = [
        'KK',
        'SKL',
        'Akta Kelahiran',
        'Kartu KIP',
        'Sertifikat Prestasi',
        'Surat Penugasan Orang Tua',
    ];
    const STATUS_HIERARKI_LIST = [
        'Valid - Anak Kandung',
        'Valid - Cucu / Famili (>= 1 Tahun)',
        'Tidak Valid - Famili Lain',
        'Tidak Valid - Data Tidak Cocok',
    ];

    function clone(obj) {
        return JSON.parse(JSON.stringify(obj));
    }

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

    function nowSql() {
        const d = new Date();
        const pad = (v) => String(v).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
    }

    function formatDateTime(dt) {
        if (!dt) return '-';
        const d = new Date(String(dt).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return String(dt);
        return d.toLocaleString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }) + ' WIB';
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
        return 'badge-warning';
    }

    function maskNik(nik) {
        const s = String(nik || '');
        if (s.length !== 16) return s;
        return `${s.slice(0, 6)}******${s.slice(-4)}`;
    }

    function getApiBase() {
        const rootPrefix = document.body.getAttribute('data-root') || './';
        return `${rootPrefix}../backend/api`;
    }

    function getStore() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && Array.isArray(parsed.sekolah) && parsed.sekolah.length > 0) {
                    return parsed;
                }
            }
        } catch (e) {
            // fallback to seed
        }
        const seed = clone(window.SPMB_SEED_DATA || {
            sekolah: [],
            operators: [],
            pendaftar: [],
            pendaftaran: [],
            dokumen: [],
            verifikasi: [],
        });
        // Tambahkan status aktif default & metadata jalur sesuai mockup Admin Dinas
        seed.sekolah.forEach((s) => {
            if (!s.status) s.status = 'Aktif';
        });
        seed.operators.forEach((o) => {
            if (!o.status) o.status = 'Aktif';
        });
        seed.jalur_info = [
            { id: 1, nama: 'Zonasi', deskripsi: 'Seleksi berdasarkan jarak lurus (Haversine) domisili KK ke SMP Negeri tujuan.', periode: '01 – 30 Juni 2026', status: 'Aktif' },
            { id: 2, nama: 'Afirmasi', deskripsi: 'Diperuntukkan bagi calon peserta didik dari keluarga kurang mampu (KIP/PKH) & disabilitas.', periode: '01 – 30 Juni 2026', status: 'Aktif' },
            { id: 3, nama: 'Prestasi', deskripsi: 'Seleksi berdasarkan capaian nilai akademik & sertifikat prestasi non-akademik.', periode: '01 – 30 Juni 2026', status: 'Aktif' },
            { id: 4, nama: 'Perpindahan Orang Tua', deskripsi: 'Bagi siswa yang mengikuti perpindahan tugas orang tua/wali dan anak guru.', periode: '01 – 30 Juni 2026', status: 'Aktif' },
        ];
        saveStore(seed);
        return seed;
    }

    function saveStore(store) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(store));
        } catch (e) {
            // ignore storage quota errors
        }
    }

    function resetDemoData() {
        localStorage.removeItem(STORAGE_KEY);
        return getStore();
    }

    function setFlash(type, message) {
        try {
            sessionStorage.setItem(FLASH_KEY, JSON.stringify({ type, message }));
        } catch (e) {
            // ignore
        }
    }

    function consumeFlash() {
        try {
            const raw = sessionStorage.getItem(FLASH_KEY);
            if (!raw) return null;
            sessionStorage.removeItem(FLASH_KEY);
            return JSON.parse(raw);
        } catch (e) {
            return null;
        }
    }

    function getSession() {
        try {
            const raw = sessionStorage.getItem(SESSION_KEY) || localStorage.getItem(SESSION_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch (e) {
            return null;
        }
    }

    function setSession(user) {
        const str = JSON.stringify(user);
        try {
            sessionStorage.setItem(SESSION_KEY, str);
            localStorage.setItem(SESSION_KEY, str);
        } catch (e) {
            // ignore
        }
    }

    function clearSession() {
        try {
            sessionStorage.removeItem(SESSION_KEY);
            localStorage.removeItem(SESSION_KEY);
        } catch (e) {
            // ignore
        }
    }

    function enrichSchools(store) {
        return store.sekolah.map((s) => {
            const regs = store.pendaftaran.filter((p) => p.sekolah_id === s.sekolah_id);
            const totalKuota =
                Number(s.kuota_zonasi || 0) +
                Number(s.kuota_afirmasi || 0) +
                Number(s.kuota_prestasi || 0) +
                Number(s.kuota_perpindahan || 0);
            return {
                ...s,
                total_kuota: totalKuota,
                total_pendaftar: regs.length,
                total_terverifikasi: regs.filter((p) => p.status_berkas === 'Terverifikasi').length,
                total_terseleksi: regs.filter((p) => p.status_seleksi === 'Terseleksi').length,
            };
        });
    }

    function getKuotaByJalur(school, jalur) {
        if (!school) return 0;
        if (jalur === 'Zonasi') return Number(school.kuota_zonasi || 0);
        if (jalur === 'Afirmasi') return Number(school.kuota_afirmasi || 0);
        if (jalur === 'Prestasi') return Number(school.kuota_prestasi || 0);
        if (jalur === 'Perpindahan Orang Tua') return Number(school.kuota_perpindahan || 0);
        return 0;
    }

    function enrichPendaftaran(store) {
        const schoolMap = new Map(store.sekolah.map((s) => [s.sekolah_id, s]));
        const pendaftarMap = new Map(store.pendaftar.map((p) => [p.nik, p]));
        const operatorMap = new Map(store.operators.map((o) => [o.operator_id, o]));
        const verifMap = new Map(store.verifikasi.map((v) => [v.pendaftaran_id, v]));

        return store.pendaftaran.map((pd) => {
            const s = schoolMap.get(pd.sekolah_id) || {};
            const pf = pendaftarMap.get(pd.nik) || {};
            const vk = verifMap.get(pd.pendaftaran_id) || null;
            const op = vk ? operatorMap.get(vk.operator_id) || {} : {};
            const docs = store.dokumen.filter((d) => d.pendaftaran_id === pd.pendaftaran_id);

            return {
                ...pd,
                nomor_kk: pf.nomor_kk || '',
                nama_lengkap: pf.nama_lengkap || '',
                npsn: s.npsn || '',
                nama_sekolah: s.nama_sekolah || '',
                kapanewon: s.kapanewon || '',
                sekolah_lat: s.latitude,
                sekolah_long: s.longitude,
                kuota_jalur_sekolah: getKuotaByJalur(s, pd.jalur_pendaftaran),
                jarak_km: haversineKm(pd.lat_domisili, pd.long_domisili, s.latitude, s.longitude),
                jumlah_dokumen: docs.length,
                verifikasi_id: vk ? vk.verifikasi_id : null,
                nik_kepala_keluarga: vk ? vk.nik_kepala_keluarga : null,
                status_hierarki_kk: vk ? vk.status_hierarki_kk : null,
                catatan_verifikasi: vk ? vk.catatan_verifikasi : null,
                waktu_verifikasi: vk ? vk.waktu_verifikasi : null,
                verifikator: op.nama_operator || null,
            };
        });
    }

    async function tryBackendJson(url) {
        if (!ENABLE_LIVE_BACKEND) return null;
        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!res.ok) return null;
            const ct = res.headers.get('content-type') || '';
            if (!ct.includes('application/json')) return null;
            const data = await res.json();
            return data && data.ok ? data : null;
        } catch (e) {
            return null;
        }
    }

    async function fetchSchools(filters = {}) {
        const params = new URLSearchParams();
        if (filters.q) params.set('q', filters.q);
        if (filters.kapanewon) params.set('kapanewon', filters.kapanewon);
        if (filters.filter) params.set('filter', filters.filter);
        if (filters.lat != null && filters.lon != null) {
            params.set('lat', String(filters.lat));
            params.set('lon', String(filters.lon));
        }

        const remote = await tryBackendJson(`${getApiBase()}/sekolah.php?${params.toString()}`);
        if (remote) {
            return { ...remote, source: 'backend' };
        }

        const store = getStore();
        const allSchools = enrichSchools(store);
        const kapanewonList = [...new Set(allSchools.map((s) => s.kapanewon))].sort();

        const kuotaTotals = allSchools.reduce(
            (acc, s) => {
                acc.Zonasi += s.kuota_zonasi;
                acc.Afirmasi += s.kuota_afirmasi;
                acc.Prestasi += s.kuota_prestasi;
                acc['Perpindahan Orang Tua'] += s.kuota_perpindahan;
                acc.total += s.total_kuota;
                return acc;
            },
            { Zonasi: 0, Afirmasi: 0, Prestasi: 0, 'Perpindahan Orang Tua': 0, total: 0 }
        );

        let list = allSchools.slice();
        if (filters.kapanewon) list = list.filter((s) => s.kapanewon === filters.kapanewon);
        if (filters.q) {
            const ql = filters.q.toLowerCase();
            list = list.filter(
                (s) =>
                    s.nama_sekolah.toLowerCase().includes(ql) ||
                    s.npsn.toLowerCase().includes(ql) ||
                    s.kapanewon.toLowerCase().includes(ql)
            );
        }
        if (filters.filter === 'kosong') list = list.filter((s) => s.total_pendaftar === 0);

        if (filters.lat != null && filters.lon != null) {
            list = list
                .map((s) => ({
                    ...s,
                    jarak_km: haversineKm(filters.lat, filters.lon, s.latitude, s.longitude),
                }))
                .sort((a, b) => a.jarak_km - b.jarak_km);
        } else {
            list.sort((a, b) => a.kapanewon.localeCompare(b.kapanewon) || a.nama_sekolah.localeCompare(b.nama_sekolah));
        }

        return {
            ok: true,
            source: 'frontend-demo',
            count: list.length,
            summary: {
                total_sekolah: allSchools.length,
                total_kapanewon: kapanewonList.length,
                kuota: kuotaTotals,
                pendaftaran: {
                    total: store.pendaftaran.length,
                    terverifikasi: store.pendaftaran.filter((p) => p.status_berkas === 'Terverifikasi').length,
                    terseleksi: store.pendaftaran.filter((p) => p.status_seleksi === 'Terseleksi').length,
                },
            },
            kapanewon_list: kapanewonList,
            data: list,
        };
    }

    async function fetchSeleksi(filters = {}, maskPublic = true) {
        const params = new URLSearchParams();
        if (filters.q) params.set('q', filters.q);
        if (filters.kapanewon) params.set('kapanewon', filters.kapanewon);
        if (filters.sekolah_id) params.set('sekolah_id', String(filters.sekolah_id));
        if (filters.jalur) params.set('jalur', filters.jalur);
        if (filters.status_seleksi) params.set('status_seleksi', filters.status_seleksi);

        if (maskPublic) {
            const remote = await tryBackendJson(`${getApiBase()}/seleksi.php?${params.toString()}`);
            if (remote) return { ...remote, source: 'backend' };
        }

        const store = getStore();
        let rows = enrichPendaftaran(store);

        if (filters.sekolah_id) rows = rows.filter((r) => r.sekolah_id === Number(filters.sekolah_id));
        if (filters.kapanewon) rows = rows.filter((r) => r.kapanewon === filters.kapanewon);
        if (filters.jalur) rows = rows.filter((r) => r.jalur_pendaftaran === filters.jalur);
        if (filters.status_berkas) rows = rows.filter((r) => r.status_berkas === filters.status_berkas);
        if (filters.status_seleksi) rows = rows.filter((r) => r.status_seleksi === filters.status_seleksi);
        if (filters.min_dokumen) rows = rows.filter((r) => r.jumlah_dokumen >= Number(filters.min_dokumen));
        if (filters.q) {
            const ql = filters.q.toLowerCase();
            rows = rows.filter(
                (r) =>
                    r.nama_lengkap.toLowerCase().includes(ql) ||
                    r.nik.includes(ql) ||
                    r.nama_sekolah.toLowerCase().includes(ql)
            );
        }

        const selOrder = { Terseleksi: 1, Proses: 2, 'Tidak Lolos': 3 };
        const berOrder = { Terverifikasi: 1, 'Dalam Verifikasi': 2, Ditolak: 3 };
        rows.sort(
            (a, b) =>
                (selOrder[a.status_seleksi] || 9) - (selOrder[b.status_seleksi] || 9) ||
                (berOrder[a.status_berkas] || 9) - (berOrder[b.status_berkas] || 9) ||
                a.jarak_km - b.jarak_km ||
                String(a.waktu_daftar).localeCompare(String(b.waktu_daftar))
        );

        const groupRanks = {};
        const data = rows.map((r) => {
            const gk = `${r.sekolah_id}|${r.jalur_pendaftaran}`;
            let rank = null;
            if (r.status_berkas === 'Terverifikasi') {
                groupRanks[gk] = (groupRanks[gk] || 0) + 1;
                rank = groupRanks[gk];
            }
            return {
                ...r,
                peringkat: rank,
                nik: maskPublic ? maskNik(r.nik) : r.nik,
            };
        });

        return { ok: true, source: 'frontend-demo', count: data.length, data };
    }

    function registerPendaftar({ nik, nomor_kk, nama_lengkap, password }) {
        const store = getStore();
        if (store.pendaftar.some((p) => p.nik === nik)) {
            return { ok: false, error: 'NIK sudah terdaftar. Silakan masuk menggunakan akun Anda.' };
        }
        const row = {
            nik,
            nomor_kk,
            nama_lengkap,
            password,
            tanggal_daftar: nowSql(),
        };
        store.pendaftar.push(row);
        saveStore(store);
        setSession({
            type: 'pendaftar',
            role: 'pendaftar',
            nik: row.nik,
            nomor_kk: row.nomor_kk,
            nama: row.nama_lengkap,
        });
        return { ok: true, data: row };
    }

    function loginPendaftar(nik, password) {
        const store = getStore();
        const found = store.pendaftar.find((p) => p.nik === nik && p.password === password);
        if (!found) return { ok: false, error: 'NIK tidak ditemukan atau kata sandi salah.' };
        setSession({
            type: 'pendaftar',
            role: 'pendaftar',
            nik: found.nik,
            nomor_kk: found.nomor_kk,
            nama: found.nama_lengkap,
        });
        return { ok: true, data: found };
    }

    function loginOperator(email, password) {
        const store = getStore();
        const found = store.operators.find((o) => o.email.toLowerCase() === email.toLowerCase().trim());
        if (!found) return { ok: false, error: 'Email operator tidak ditemukan.' };
        if (found.status === 'Nonaktif') {
            return { ok: false, error: 'Akun operator ini sedang dinonaktifkan oleh Admin Dinas.' };
        }
        const expected = found.role === 'admin_dinas' ? 'admin123' : 'operator123';
        if (password !== expected) return { ok: false, error: 'Kata sandi salah.' };

        const school = found.sekolah_id ? store.sekolah.find((s) => s.sekolah_id === found.sekolah_id) : null;
        setSession({
            type: 'operator',
            role: found.role,
            operator_id: found.operator_id,
            sekolah_id: found.sekolah_id,
            nama_sekolah: school ? school.nama_sekolah : 'Dinas Pendidikan Kab. Sleman',
            nama: found.nama_operator,
            email: found.email,
        });
        return { ok: true, data: found };
    }

    function getPendaftaranByNik(nik) {
        const store = getStore();
        return enrichPendaftaran(store).find((p) => p.nik === nik) || null;
    }

    function savePendaftaran({ nik, sekolah_id, jalur_pendaftaran, lat_domisili, long_domisili }) {
        const store = getStore();
        const sid = Number(sekolah_id);
        const lat = Number(lat_domisili);
        const lon = Number(long_domisili);
        const school = store.sekolah.find((s) => s.sekolah_id === sid);
        if (!school) return { ok: false, error: 'Pilih SMP Negeri tujuan yang valid.' };
        if (!JALUR_LIST.includes(jalur_pendaftaran)) return { ok: false, error: 'Pilih jalur pendaftaran yang valid.' };
        if (!Number.isFinite(lat) || lat < -90 || lat > 90) return { ok: false, error: 'Latitude domisili harus berada di antara -90 dan 90.' };
        if (!Number.isFinite(lon) || lon < -180 || lon > 180) return { ok: false, error: 'Longitude domisili harus berada di antara -180 dan 180.' };

        const idx = store.pendaftaran.findIndex((p) => p.nik === nik);
        if (idx !== -1) {
            if (store.pendaftaran[idx].status_berkas !== 'Dalam Verifikasi') {
                return { ok: false, error: 'Pendaftaran sudah diverifikasi sehingga tidak dapat diubah.' };
            }
            if (school.status === 'Nonaktif' && store.pendaftaran[idx].sekolah_id !== sid) {
                return { ok: false, error: 'Sekolah tujuan sedang dinonaktifkan.' };
            }
            store.pendaftaran[idx] = {
                ...store.pendaftaran[idx],
                sekolah_id: sid,
                jalur_pendaftaran,
                lat_domisili: lat,
                long_domisili: lon,
            };
            saveStore(store);
            return { ok: true, pendaftaran_id: store.pendaftaran[idx].pendaftaran_id };
        }
        if (school.status === 'Nonaktif') {
            return { ok: false, error: 'Sekolah tujuan sedang dinonaktifkan.' };
        }
        const nextId = store.pendaftaran.reduce((max, p) => Math.max(max, p.pendaftaran_id), 0) + 1;
        store.pendaftaran.push({
            pendaftaran_id: nextId,
            nik,
            sekolah_id: sid,
            jalur_pendaftaran,
            lat_domisili: lat,
            long_domisili: lon,
            status_berkas: 'Dalam Verifikasi',
            status_seleksi: 'Proses',
            waktu_daftar: nowSql(),
        });
        saveStore(store);
        return { ok: true, pendaftaran_id: nextId };
    }

    function getDokumenByPendaftaran(pendaftaranId) {
        return getStore().dokumen
            .filter((d) => d.pendaftaran_id === Number(pendaftaranId))
            .sort((a, b) => String(b.waktu_unggah).localeCompare(String(a.waktu_unggah)));
    }

    function addDokumen({ pendaftaran_id, jenis_dokumen, file_name }) {
        const store = getStore();
        const nextId = store.dokumen.reduce((max, d) => Math.max(max, d.dokumen_id), 0) + 1;
        const safeName = String(file_name || 'dokumen.pdf').replace(/[^a-zA-Z0-9._-]/g, '_');
        store.dokumen.push({
            dokumen_id: nextId,
            pendaftaran_id: Number(pendaftaran_id),
            jenis_dokumen,
            file_path: `/uploads/${safeName}`,
            waktu_unggah: nowSql(),
        });
        saveStore(store);
        return { ok: true };
    }

    function deleteDokumen(dokumenId, pendaftaranId) {
        const store = getStore();
        store.dokumen = store.dokumen.filter(
            (d) => !(d.dokumen_id === Number(dokumenId) && d.pendaftaran_id === Number(pendaftaranId))
        );
        saveStore(store);
        return { ok: true };
    }

    function saveVerifikasi({ pendaftaran_id, operator_id, nik_kepala_keluarga, status_hierarki_kk, catatan_verifikasi, status_berkas }) {
        const store = getStore();
        const pd = store.pendaftaran.find((p) => p.pendaftaran_id === Number(pendaftaran_id));
        if (!pd) return { ok: false, error: 'Data pendaftaran tidak ditemukan.' };

        const existingIdx = store.verifikasi.findIndex((v) => v.pendaftaran_id === Number(pendaftaran_id));
        if (existingIdx !== -1) {
            store.verifikasi[existingIdx] = {
                ...store.verifikasi[existingIdx],
                operator_id: Number(operator_id),
                nik_kepala_keluarga,
                status_hierarki_kk,
                catatan_verifikasi: catatan_verifikasi || '',
                waktu_verifikasi: nowSql(),
            };
        } else {
            const nextId = store.verifikasi.reduce((max, v) => Math.max(max, v.verifikasi_id), 0) + 1;
            store.verifikasi.push({
                verifikasi_id: nextId,
                pendaftaran_id: Number(pendaftaran_id),
                operator_id: Number(operator_id),
                nik_kepala_keluarga,
                status_hierarki_kk,
                catatan_verifikasi: catatan_verifikasi || '',
                waktu_verifikasi: nowSql(),
            });
        }

        pd.status_berkas = status_berkas;
        pd.status_seleksi = status_berkas === 'Ditolak' ? 'Tidak Lolos' : 'Proses';
        saveStore(store);
        return { ok: true };
    }

    function updateKuota(sekolahId, kuota) {
        const store = getStore();
        const s = store.sekolah.find((item) => item.sekolah_id === Number(sekolahId));
        if (!s) return { ok: false, error: 'Sekolah tidak ditemukan.' };
        s.kuota_zonasi = Math.max(0, Number(kuota.kuota_zonasi || 0));
        s.kuota_afirmasi = Math.max(0, Number(kuota.kuota_afirmasi || 0));
        s.kuota_prestasi = Math.max(0, Number(kuota.kuota_prestasi || 0));
        s.kuota_perpindahan = Math.max(0, Number(kuota.kuota_perpindahan || 0));
        saveStore(store);
        return { ok: true };
    }

    function validateSekolahPayload(data) {
        const npsn = String(data.npsn || '').trim();
        const nama = String(data.nama_sekolah || '').trim();
        const kap = String(data.kapanewon || '').trim();
        const lat = Number(data.latitude);
        const lon = Number(data.longitude);
        if (!/^\d{8}$/.test(npsn)) return 'NPSN harus terdiri dari 8 digit angka.';
        if (nama.length < 3) return 'Nama sekolah minimal 3 karakter.';
        if (kap.length < 2) return 'Kapanewon wajib diisi.';
        if (!Number.isFinite(lat) || lat < -90 || lat > 90) return 'Latitude harus berupa angka antara -90 dan 90.';
        if (!Number.isFinite(lon) || lon < -180 || lon > 180) return 'Longitude harus berupa angka antara -180 dan 180.';
        return null;
    }

    function createSekolah(data) {
        const err = validateSekolahPayload(data);
        if (err) return { ok: false, error: err };
        const store = getStore();
        if (store.sekolah.some((s) => s.npsn === data.npsn.trim())) {
            return { ok: false, error: 'NPSN sudah terdaftar pada sekolah lain.' };
        }
        const nextId = store.sekolah.reduce((max, s) => Math.max(max, s.sekolah_id), 0) + 1;
        store.sekolah.push({
            sekolah_id: nextId,
            npsn: data.npsn.trim(),
            nama_sekolah: data.nama_sekolah.trim(),
            kapanewon: data.kapanewon.trim(),
            latitude: Number(data.latitude),
            longitude: Number(data.longitude),
            status: 'Aktif',
            kuota_zonasi: Math.max(0, Number(data.kuota_zonasi ?? 52)),
            kuota_afirmasi: Math.max(0, Number(data.kuota_afirmasi ?? 26)),
            kuota_prestasi: Math.max(0, Number(data.kuota_prestasi ?? 45)),
            kuota_perpindahan: Math.max(0, Number(data.kuota_perpindahan ?? 5)),
        });
        saveStore(store);
        return { ok: true, sekolah_id: nextId };
    }

    function updateSekolah(sekolahId, data) {
        const err = validateSekolahPayload(data);
        if (err) return { ok: false, error: err };
        const store = getStore();
        const s = store.sekolah.find((item) => item.sekolah_id === Number(sekolahId));
        if (!s) return { ok: false, error: 'Sekolah tidak ditemukan.' };
        if (store.sekolah.some((item) => item.npsn === data.npsn.trim() && item.sekolah_id !== s.sekolah_id)) {
            return { ok: false, error: 'NPSN sudah digunakan sekolah lain.' };
        }
        s.npsn = data.npsn.trim();
        s.nama_sekolah = data.nama_sekolah.trim();
        s.kapanewon = data.kapanewon.trim();
        s.latitude = Number(data.latitude);
        s.longitude = Number(data.longitude);
        saveStore(store);
        return { ok: true };
    }

    function deleteSekolah(sekolahId) {
        const store = getStore();
        const id = Number(sekolahId);
        if (store.pendaftaran.some((p) => p.sekolah_id === id)) {
            return { ok: false, error: 'Sekolah tidak dapat dihapus karena sudah memiliki data pendaftaran siswa.' };
        }
        if (store.operators.some((o) => o.sekolah_id === id)) {
            return { ok: false, error: 'Sekolah tidak dapat dihapus karena masih terhubung dengan operator sekolah.' };
        }
        store.sekolah = store.sekolah.filter((s) => s.sekolah_id !== id);
        saveStore(store);
        return { ok: true };
    }

    function runSeleksi(sekolahId = null, jalur = '') {
        const store = getStore();
        const enriched = enrichPendaftaran(store).filter((r) => {
            if (sekolahId && r.sekolah_id !== Number(sekolahId)) return false;
            if (jalur && r.jalur_pendaftaran !== jalur) return false;
            return true;
        });

        const groups = {};
        enriched.forEach((r) => {
            const key = `${r.sekolah_id}|${r.jalur_pendaftaran}`;
            if (!groups[key]) groups[key] = [];
            groups[key].push(r);
        });

        const summary = { total_diproses: enriched.length, terseleksi: 0, tidak_lolos: 0, proses: 0 };

        Object.values(groups).forEach((items) => {
            items.sort(
                (a, b) => a.jarak_km - b.jarak_km || String(a.waktu_daftar).localeCompare(String(b.waktu_daftar))
            );
            const kuota = items[0].kuota_jalur_sekolah;
            let rank = 0;
            items.forEach((item) => {
                const target = store.pendaftaran.find((p) => p.pendaftaran_id === item.pendaftaran_id);
                if (!target) return;
                if (item.status_berkas === 'Ditolak') {
                    target.status_seleksi = 'Tidak Lolos';
                    summary.tidak_lolos++;
                } else if (item.status_berkas === 'Terverifikasi') {
                    rank++;
                    if (rank <= kuota) {
                        target.status_seleksi = 'Terseleksi';
                        summary.terseleksi++;
                    } else {
                        target.status_seleksi = 'Tidak Lolos';
                        summary.tidak_lolos++;
                    }
                } else {
                    target.status_seleksi = 'Proses';
                    summary.proses++;
                }
            });
        });

        saveStore(store);
        return summary;
    }

    function toggleSekolahStatus(sekolahId) {
        const store = getStore();
        const s = store.sekolah.find((item) => item.sekolah_id === Number(sekolahId));
        if (!s) return { ok: false, error: 'Sekolah tidak ditemukan.' };
        s.status = s.status === 'Nonaktif' ? 'Aktif' : 'Nonaktif';
        saveStore(store);
        return { ok: true, status: s.status, data: s };
    }

    function getOperatorsEnriched() {
        const store = getStore();
        const schoolMap = new Map(store.sekolah.map((s) => [s.sekolah_id, s]));
        return store.operators.map((o) => ({
            ...o,
            status: o.status || 'Aktif',
            nama_sekolah: o.sekolah_id ? (schoolMap.get(o.sekolah_id)?.nama_sekolah || '-') : 'Dinas Pendidikan Sleman',
        }));
    }

    function createOperator({ nama_operator, email, sekolah_id, role }) {
        const nama = String(nama_operator || '').trim();
        const mail = String(email || '').trim();
        if (nama.length < 3) return { ok: false, error: 'Nama operator minimal 3 karakter.' };
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail)) return { ok: false, error: 'Format email operator tidak valid.' };
        const store = getStore();
        if (store.operators.some((o) => o.email.toLowerCase() === mail.toLowerCase())) {
            return { ok: false, error: 'Email operator sudah terdaftar.' };
        }
        const nextId = store.operators.reduce((m, o) => Math.max(m, o.operator_id), 0) + 1;
        store.operators.push({
            operator_id: nextId,
            sekolah_id: role === 'admin_dinas' ? null : Number(sekolah_id || 1),
            nama_operator: nama,
            email: mail,
            role: role || 'operator_sekolah',
            status: 'Aktif',
        });
        saveStore(store);
        return { ok: true };
    }

    function updateOperator(operatorId, { nama_operator, email, sekolah_id, role, status }) {
        const nama = String(nama_operator || '').trim();
        const mail = String(email || '').trim();
        if (nama.length < 3) return { ok: false, error: 'Nama operator minimal 3 karakter.' };
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail)) return { ok: false, error: 'Format email operator tidak valid.' };
        const store = getStore();
        const op = store.operators.find((o) => o.operator_id === Number(operatorId));
        if (!op) return { ok: false, error: 'Operator tidak ditemukan.' };
        if (store.operators.some((o) => o.email.toLowerCase() === mail.toLowerCase() && o.operator_id !== op.operator_id)) {
            return { ok: false, error: 'Email tersebut sudah digunakan operator lain.' };
        }
        op.nama_operator = nama;
        op.email = mail;
        if (role) op.role = role;
        op.sekolah_id = op.role === 'admin_dinas' ? null : Number(sekolah_id || op.sekolah_id || 1);
        if (status) op.status = status;
        saveStore(store);
        return { ok: true };
    }

    function toggleOperatorStatus(operatorId) {
        const store = getStore();
        const op = store.operators.find((o) => o.operator_id === Number(operatorId));
        if (!op) return { ok: false, error: 'Operator tidak ditemukan.' };
        op.status = op.status === 'Nonaktif' ? 'Aktif' : 'Nonaktif';
        saveStore(store);
        return { ok: true, status: op.status, data: op };
    }

    function getJalurInfo() {
        const store = getStore();
        if (!Array.isArray(store.jalur_info)) {
            store.jalur_info = [
                { id: 1, nama: 'Zonasi', deskripsi: 'Jarak lurus Haversine dari domisili KK ke SMP Negeri tujuan.', periode: '01 – 30 Juni 2026', status: 'Aktif' },
                { id: 2, nama: 'Afirmasi', deskripsi: 'Keluarga kurang mampu (KIP/PKH) dan penyandang disabilitas.', periode: '01 – 30 Juni 2026', status: 'Aktif' },
                { id: 3, nama: 'Prestasi', deskripsi: 'Capaian nilai akademik dan sertifikat prestasi non-akademik.', periode: '01 – 30 Juni 2026', status: 'Aktif' },
                { id: 4, nama: 'Perpindahan Orang Tua', deskripsi: 'Perpindahan tugas orang tua/wali dan anak guru.', periode: '01 – 30 Juni 2026', status: 'Aktif' },
            ];
            saveStore(store);
        }
        return store.jalur_info;
    }

    function updateJalurInfo(id, { deskripsi, periode, status }) {
        const store = getStore();
        const list = getJalurInfo();
        const j = list.find((item) => item.id === Number(id));
        if (!j) return { ok: false };
        j.deskripsi = deskripsi;
        j.periode = periode;
        j.status = status;
        store.jalur_info = list;
        saveStore(store);
        return { ok: true };
    }

    window.SPMB = {
        JALUR_LIST,
        STATUS_BERKAS_LIST,
        JENIS_DOKUMEN_LIST,
        STATUS_HIERARKI_LIST,
        escapeHtml,
        formatNumber,
        formatDateTime,
        haversineKm,
        badgeClass,
        maskNik,
        getStore,
        resetDemoData,
        setFlash,
        consumeFlash,
        getSession,
        clearSession,
        fetchSchools,
        fetchSeleksi,
        registerPendaftar,
        loginPendaftar,
        loginOperator,
        getPendaftaranByNik,
        savePendaftaran,
        getDokumenByPendaftaran,
        addDokumen,
        deleteDokumen,
        saveVerifikasi,
        updateKuota,
        createSekolah,
        updateSekolah,
        deleteSekolah,
        toggleSekolahStatus,
        getOperatorsEnriched,
        createOperator,
        updateOperator,
        toggleOperatorStatus,
        getJalurInfo,
        updateJalurInfo,
        runSeleksi,
    };
})();
