<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/sekolah_repo.php';
require_once __DIR__ . '/../repositories/kuota_repo.php';
require_once __DIR__ . '/../repositories/pendaftaran_repo.php';

$user = require_pendaftar();
$pdo = get_db();

$existing = pendaftaran_find_by_nik($pdo, $user['nik']);
if ($existing) {
    set_flash('info', 'Anda sudah mengirimkan formulir pendaftaran. Silakan kelola berkas atau pantau status.');
    redirect('pendaftar/dashboard.php');
}

$daftarSekolah = sekolah_all($pdo);
$errors = [];
$flash = get_flash();
$old = [
    'sekolah_id'        => isset($_GET['sekolah_id']) ? (int)$_GET['sekolah_id'] : '',
    'jalur_pendaftaran' => 'Zonasi',
    'lat_domisili'      => '-7.7160000',
    'long_domisili'     => '110.3550000',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $old['sekolah_id'] = (int)($_POST['sekolah_id'] ?? 0);
    $old['jalur_pendaftaran'] = trim($_POST['jalur_pendaftaran'] ?? '');
    $old['lat_domisili'] = trim($_POST['lat_domisili'] ?? '');
    $old['long_domisili'] = trim($_POST['long_domisili'] ?? '');

    $sekolah = sekolah_find($pdo, $old['sekolah_id']);
    if (!$sekolah) {
        $errors[] = 'Sekolah tujuan wajib dipilih.';
    }
    if (!in_array($old['jalur_pendaftaran'], JALUR_PENDAFTARAN_LIST, true)) {
        $errors[] = 'Jalur pendaftaran tidak valid.';
    }
    if (!is_numeric($old['lat_domisili']) || (float)$old['lat_domisili'] < -90 || (float)$old['lat_domisili'] > 90) {
        $errors[] = 'Latitude domisili harus berupa angka valid (-90 s.d. 90).';
    }
    if (!is_numeric($old['long_domisili']) || (float)$old['long_domisili'] < -180 || (float)$old['long_domisili'] > 180) {
        $errors[] = 'Longitude domisili harus berupa angka valid (-180 s.d. 180).';
    }

    if (empty($errors)) {
        pendaftaran_create($pdo, [
            'nik'               => $user['nik'],
            'sekolah_id'        => $old['sekolah_id'],
            'jalur_pendaftaran' => $old['jalur_pendaftaran'],
            'lat_domisili'      => (float)$old['lat_domisili'],
            'long_domisili'     => (float)$old['long_domisili'],
        ]);

        set_flash('success', 'Pendaftaran sekolah berhasil disimpan! Silakan unggah dokumen persyaratan.');
        redirect('pendaftar/unggah_dokumen.php');
    }
}

$namaUser = (string)($user['nama_lengkap'] ?? 'Pendaftar');
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pendaftaran Sekolah — PPDB Online</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body data-page="pendaftar-form" data-active="form" class="status-page-body">
    <header class="topbar" id="app-navbar">
        <div class="container topbar-inner">
            <a href="../index.html#beranda" class="brand">
                <img class="brand-crest" src="../assets/logo-sleman.jpg" alt="Logo Kabupaten Sleman">
                <span>
                    <strong>PPDB Online</strong>
                    <small>Kabupaten Sleman</small>
                </span>
            </a>

            <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Buka menu navigasi">
                <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>

            <nav class="nav-links" id="nav-links">
                <a href="../index.html#beranda">Beranda</a>
                <a href="../index.html#informasi-sekolah">Informasi Sekolah</a>
                <a href="dashboard.php">Status Pendaftaran</a>
                <a href="daftar_form.php" class="active">Formulir</a>
                <a href="unggah_dokumen.php">Dokumen</a>
                <span class="nav-user-pill"><?= e($namaUser) ?></span>
                <a href="../auth/logout.php">Keluar</a>
                <button type="button" class="theme-toggle-btn" id="btn-theme-toggle" title="Ganti ke Mode Terang" aria-label="Ganti tema"><svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l1.41 1.41"/></svg><span>Terang</span></button>
            </nav>
        </div>
    </header>

    <main class="container status-main">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert" style="margin-bottom:1.25rem;">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="status-page-head">
            <div>
                <span class="status-eyebrow">DASHBOARD CALON PESERTA DIDIK</span>
                <h1>Formulir Pendaftaran Sekolah</h1>
                <p>Pilih SMP Negeri tujuan, jalur pendaftaran, dan titik koordinat domisili sesuai Kartu Keluarga.</p>
            </div>
        </div>

        <section class="card status-form-card">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" style="margin-bottom:1.25rem;">
                    <ul style="margin:0;padding-left:1.2rem;">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="status-identity-grid">
                <div class="status-kpi-box">
                    <span class="status-kpi-label">NIK Pendaftar</span>
                    <strong class="status-identity-val"><?= e((string)$user['nik']) ?></strong>
                </div>
                <div class="status-kpi-box">
                    <span class="status-kpi-label">Nomor KK</span>
                    <strong class="status-identity-val"><?= e((string)$user['nomor_kk']) ?></strong>
                </div>
                <div class="status-kpi-box">
                    <span class="status-kpi-label">Nama Lengkap</span>
                    <strong class="status-identity-val"><?= e((string)$user['nama_lengkap']) ?></strong>
                </div>
            </div>

            <form method="POST" class="status-form">
                <?= csrf_field() ?>

                <div class="status-field">
                    <label for="sekolah_id">Pilih Sekolah Tujuan (SMP Negeri Kab. Sleman)</label>
                    <select name="sekolah_id" id="sekolah_id" required>
                        <option value="">-- Pilih Sekolah Tujuan --</option>
                        <?php foreach ($daftarSekolah as $s): ?>
                            <option value="<?= (int)$s['sekolah_id'] ?>"
                                    data-lat="<?= e((string)$s['latitude']) ?>"
                                    data-lng="<?= e((string)$s['longitude']) ?>"
                                    <?= (int)$old['sekolah_id'] === (int)$s['sekolah_id'] ? 'selected' : '' ?>>
                                [<?= e((string)$s['kapanewon']) ?>] <?= e((string)$s['nama_sekolah']) ?> (NPSN: <?= e((string)$s['npsn']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="status-field">
                    <label for="jalur_pendaftaran">Jalur Pendaftaran</label>
                    <select name="jalur_pendaftaran" id="jalur_pendaftaran" required>
                        <?php foreach (JALUR_PENDAFTARAN_LIST as $jalur): ?>
                            <option value="<?= e($jalur) ?>" <?= $old['jalur_pendaftaran'] === $jalur ? 'selected' : '' ?>>
                                <?= e($jalur) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="status-form-row">
                    <div class="status-field">
                        <label for="lat_domisili">Latitude Domisili (Sesuai KK)</label>
                        <input type="text" name="lat_domisili" id="lat_domisili" value="<?= e((string)$old['lat_domisili']) ?>" required>
                    </div>
                    <div class="status-field">
                        <label for="long_domisili">Longitude Domisili (Sesuai KK)</label>
                        <input type="text" name="long_domisili" id="long_domisili" value="<?= e((string)$old['long_domisili']) ?>" required>
                    </div>
                </div>

                <div class="status-gps-row">
                    <button type="button" id="btnGps" class="btn btn-sm btn-outline-light btn-print-status">
                        Ambil Koordinat GPS Saat Ini
                    </button>
                    <div class="status-jarak-preview" id="previewJarak">
                        Estimasi jarak ke sekolah: -
                    </div>
                </div>

                <button type="submit" class="btn btn-primary status-submit-btn">Simpan Pendaftaran</button>
            </form>
        </section>
    </main>

    <footer class="status-footer">
        <div class="container status-footer-inner">
            <div>
                <strong>SPMB / PPDB SMP Negeri Kabupaten Sleman 2026/2027</strong>
                <small>Kelompok 5 Gatot (PABW Informatika UII)</small>
            </div>
            <small class="status-footer-right">Dinas Pendidikan Kabupaten Sleman</small>
        </div>
    </footer>

    <script>
        (() => {
            const THEME_KEY = 'spmb_sleman_theme';
            const savedTheme = localStorage.getItem(THEME_KEY);
            if (savedTheme === 'light') {
                document.documentElement.removeAttribute('data-theme');
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
            }

            const themeBtn = document.getElementById('btn-theme-toggle');
            if (themeBtn) {
                const sunIcon = '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l1.41 1.41"/></svg>';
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
                navToggle.addEventListener('click', () => navLinks.classList.toggle('is-open'));
                navLinks.querySelectorAll('a').forEach((a) => {
                    a.addEventListener('click', () => navLinks.classList.remove('is-open'));
                });
            }

            const selSekolah = document.getElementById('sekolah_id');
            const inLat = document.getElementById('lat_domisili');
            const inLng = document.getElementById('long_domisili');
            const preview = document.getElementById('previewJarak');

            function hitungJarak() {
                const opt = selSekolah.options[selSekolah.selectedIndex];
                if (!opt || !opt.dataset.lat) {
                    preview.textContent = 'Estimasi jarak ke sekolah: -';
                    return;
                }
                const lat1 = parseFloat(opt.dataset.lat) * Math.PI / 180;
                const lng1 = parseFloat(opt.dataset.lng) * Math.PI / 180;
                const lat2 = parseFloat(inLat.value) * Math.PI / 180;
                const lng2 = parseFloat(inLng.value) * Math.PI / 180;

                if (isNaN(lat2) || isNaN(lng2)) return;

                const val = Math.min(1, Math.max(-1,
                    Math.cos(lat1) * Math.cos(lat2) * Math.cos(lng2 - lng1) +
                    Math.sin(lat1) * Math.sin(lat2)
                ));
                const km = (6371 * Math.acos(val)).toFixed(2);
                preview.textContent = 'Estimasi jarak ke sekolah: ' + km + ' km';
            }

            selSekolah.addEventListener('change', hitungJarak);
            inLat.addEventListener('input', hitungJarak);
            inLng.addEventListener('input', hitungJarak);

            document.getElementById('btnGps').addEventListener('click', () => {
                if (!navigator.geolocation) {
                    alert('Browser tidak mendukung geolocation.');
                    return;
                }
                navigator.geolocation.getCurrentPosition((pos) => {
                    inLat.value = pos.coords.latitude.toFixed(7);
                    inLng.value = pos.coords.longitude.toFixed(7);
                    hitungJarak();
                }, () => {
                    alert('Gagal mengambil lokasi GPS. Silakan isi koordinat secara manual.');
                });
            });

            hitungJarak();
        })();
    </script>
</body>
</html>