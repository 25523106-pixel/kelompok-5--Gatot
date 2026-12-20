<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/pendaftaran_repo.php';
require_once __DIR__ . '/../repositories/dokumen_repo.php';
require_once __DIR__ . '/../repositories/verifikasi_repo.php';
require_once __DIR__ . '/../repositories/kuota_repo.php';

$user = require_pendaftar();
$pdo = get_db();

$pendaftaran = pendaftaran_find_by_nik($pdo, $user['nik']);
if (!$pendaftaran) {
    set_flash('info', 'Anda belum memilih sekolah tujuan. Silakan isi formulir pendaftaran.');
    redirect('pendaftar/daftar_form.php');
}

$pendaftaranId = (int)$pendaftaran['pendaftaran_id'];
$sekolahId     = (int)$pendaftaran['sekolah_id'];
$jalur         = (string)$pendaftaran['jalur_pendaftaran'];
$dokumenList   = dokumen_by_pendaftaran($pdo, $pendaftaranId);
$verifikasi    = verifikasi_find_by_pendaftaran($pdo, $pendaftaranId);
$flash         = get_flash();

// Nomor pendaftaran terformat (contoh: PS202600001)
$waktuDaftarTs = !empty($pendaftaran['waktu_daftar']) ? strtotime((string)$pendaftaran['waktu_daftar']) : time();
$tahunDaftar   = $waktuDaftarTs ? date('Y', $waktuDaftarTs) : date('Y');
$noPendaftaran = sprintf('PS%s%05d', $tahunDaftar, $pendaftaranId);

// Hitung jarak Haversine presisi 3 desimal (contoh: 0.143 km)
$jarak3 = (float)($pendaftaran['jarak_km'] ?? 0);
if (
    isset($pendaftaran['sekolah_lat'], $pendaftaran['sekolah_lng'], $pendaftaran['lat_domisili'], $pendaftaran['long_domisili'])
) {
    $r1   = deg2rad((float)$pendaftaran['sekolah_lat']);
    $r2   = deg2rad((float)$pendaftaran['lat_domisili']);
    $dLon = deg2rad((float)$pendaftaran['long_domisili'] - (float)$pendaftaran['sekolah_lng']);
    $cos  = max(-1.0, min(1.0, cos($r1) * cos($r2) * cos($dLon) + sin($r1) * sin($r2)));
    $jarak3 = 6371.0 * acos($cos);
}

// Hitung peringkat & kuota sesuai sekolah dan jalur
$kuotaJalur = kuota_get_jumlah($pdo, $sekolahId, $jalur);
$rankingList = pendaftaran_ranking_by_sekolah_jalur($pdo, $sekolahId, $jalur);
$peringkat = null;
foreach ($rankingList as $idx => $row) {
    if ((int)$row['pendaftaran_id'] === $pendaftaranId) {
        $peringkat = $idx + 1;
        break;
    }
}

// Helper format tanggal Indonesia ringkas (contoh: 15 Jun 2026, 08.30 WIB)
function format_waktu_id(?string $datetime): string
{
    if (!$datetime) {
        return '-';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return $datetime;
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $m = (int)date('n', $ts);
    return sprintf('%d %s %s, %s WIB', (int)date('j', $ts), $bulan[$m] ?? date('M', $ts), date('Y', $ts), date('H.i', $ts));
}

$statusBerkas  = (string)$pendaftaran['status_berkas'];
$statusSeleksi = (string)$pendaftaran['status_seleksi'];

$step2State = match ($statusBerkas) {
    'Terverifikasi' => 'done',
    'Ditolak'       => 'danger',
    default         => 'pending',
};
$step3State = match ($statusSeleksi) {
    'Terseleksi'  => 'done',
    'Tidak Lolos' => 'danger',
    default       => 'pending',
};

$step2Desc = $verifikasi
    ? format_waktu_id($verifikasi['waktu_verifikasi'] ?? null)
        . ' • ' . (string)$verifikasi['status_hierarki_kk']
        . (!empty($verifikasi['verifikator']) ? ' (' . (string)$verifikasi['verifikator'] . ')' : '')
    : 'Berkas Anda sedang dalam antrean verifikasi operator sekolah tujuan.';

if ($statusSeleksi === 'Terseleksi') {
    $step3Desc = $peringkat !== null && $kuotaJalur > 0
        ? "Selamat! Anda masuk peringkat #{$peringkat} dari kuota {$kuotaJalur} kursi."
        : 'Selamat! Anda dinyatakan terseleksi pada jalur ' . $jalur . '.';
} elseif ($statusSeleksi === 'Tidak Lolos') {
    $step3Desc = $statusBerkas === 'Ditolak'
        ? 'Berkas pendaftaran ditolak saat verifikasi. Periksa catatan operator atau kelola dokumen.'
        : ($peringkat !== null && $kuotaJalur > 0
            ? "Peringkat Anda (#{$peringkat}) berada di luar kuota {$kuotaJalur} kursi."
            : 'Mohon maaf, Anda belum masuk dalam kuota seleksi.');
} else {
    $step3Desc = $peringkat !== null && $kuotaJalur > 0
        ? "Posisi sementara peringkat #{$peringkat} dari kuota {$kuotaJalur} kursi. Menunggu hasil akhir seleksi."
        : 'Menunggu proses pemeringkatan dan pengumuman hasil seleksi.';
}

$namaUser = (string)($pendaftaran['nama_lengkap'] ?? ($user['nama_lengkap'] ?? 'Pendaftar'));
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pendaftaran SPMB Sleman — PPDB Online</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body data-page="pendaftar-dashboard" data-active="status" class="status-page-body">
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
                <a href="dashboard.php" class="active">Status Pendaftaran</a>
                <a href="daftar_form.php">Formulir</a>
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

        <!-- Header Halaman -->
        <div class="status-page-head">
            <div>
                <span class="status-eyebrow">DASHBOARD CALON PESERTA DIDIK</span>
                <h1>Status Pendaftaran SPMB Sleman</h1>
                <p>Pantau progres berkas, hasil verifikasi hierarki KK, serta hasil pemeringkatan seleksi.</p>
            </div>
            <div class="status-head-actions">
                <button type="button" class="btn btn-outline-light btn-print-status" onclick="window.print()">Cetak Bukti Pendaftaran</button>
                <a href="daftar_form.php" class="btn btn-primary">Lihat Formulir</a>
            </div>
        </div>

        <!-- Kartu Utama Ringkasan & Timeline -->
        <section class="card status-summary-card">
            <div class="status-top-grid">
                <div class="status-kpi-box">
                    <span class="status-kpi-label">Nomor Pendaftaran</span>
                    <strong class="status-kpi-value"><?= e($noPendaftaran) ?></strong>
                </div>
                <div class="status-kpi-box">
                    <span class="status-kpi-label">Sekolah Tujuan</span>
                    <strong class="status-kpi-value"><?= e((string)$pendaftaran['nama_sekolah']) ?></strong>
                </div>
            </div>

            <div class="status-body-grid">
                <ol class="status-timeline">
                    <li class="timeline-item is-done">
                        <span class="timeline-marker" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                        <div class="timeline-content">
                            <h3>Pendaftaran Diterima</h3>
                            <p><?= e(format_waktu_id($pendaftaran['waktu_daftar'] ?? null)) ?> &bull; Jalur <?= e($jalur) ?> (<?= number_format($jarak3, 2) ?> km)</p>
                        </div>
                    </li>

                    <li class="timeline-item is-<?= $step2State ?>">
                        <span class="timeline-marker" aria-hidden="true">
                            <?php if ($step2State === 'done'): ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <?php elseif ($step2State === 'danger'): ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            <?php else: ?>
                                <span class="marker-dot"></span>
                            <?php endif; ?>
                        </span>
                        <div class="timeline-content">
                            <h3>Verifikasi KK: <?= e($statusBerkas) ?></h3>
                            <p><?= e($step2Desc) ?></p>
                        </div>
                    </li>

                    <li class="timeline-item is-<?= $step3State ?>">
                        <span class="timeline-marker" aria-hidden="true">
                            <?php if ($step3State === 'done'): ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <?php elseif ($step3State === 'danger'): ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            <?php else: ?>
                                <span class="marker-dot"></span>
                            <?php endif; ?>
                        </span>
                        <div class="timeline-content">
                            <h3>Hasil Seleksi: <?= e($statusSeleksi) ?></h3>
                            <p><?= e($step3Desc) ?></p>
                        </div>
                    </li>
                </ol>

                <div class="status-illustration" aria-hidden="true">
                    <svg viewBox="0 0 220 220" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="110" cy="112" r="88" fill="#E6EEF8"/>
                        <rect x="54" y="42" width="112" height="140" rx="16" fill="#FFFFFF" stroke="#C7D7EE" stroke-width="4"/>
                        <rect x="86" y="28" width="48" height="24" rx="8" fill="#2563EB"/>
                        <!-- Baris 1 -->
                        <circle cx="78" cy="82" r="10" fill="#16A34A"/>
                        <path d="M74 82.5L77 85.5L82.5 79" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="98" y="77" width="48" height="10" rx="5" fill="#CBD5E1"/>
                        <!-- Baris 2 -->
                        <circle cx="78" cy="114" r="10" fill="#16A34A"/>
                        <path d="M74 114.5L77 117.5L82.5 111" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="98" y="109" width="42" height="10" rx="5" fill="#CBD5E1"/>
                        <!-- Baris 3 -->
                        <circle cx="78" cy="146" r="10" fill="#2563EB"/>
                        <rect x="98" y="141" width="38" height="10" rx="5" fill="#CBD5E1"/>
                        <!-- Lencana centang biru kanan bawah -->
                        <circle cx="164" cy="160" r="24" fill="#1D4ED8" stroke="#E6EEF8" stroke-width="5"/>
                        <path d="M153.5 160.5L161 168L174.5 153" stroke="#FFFFFF" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
            </div>
        </section>

        <!-- Dua Kartu Bawah: Detail Bukti & Dokumen Terlampir -->
        <div class="status-bottom-grid">
            <section class="card status-detail-card">
                <h2>Detail Bukti Pendaftaran</h2>
                <dl class="status-detail-list">
                    <dt>Nomor Pendaftaran</dt>
                    <dd><code class="status-pill-code"><?= e($noPendaftaran) ?></code></dd>

                    <dt>Nama Lengkap</dt>
                    <dd><strong><?= e((string)$pendaftaran['nama_lengkap']) ?></strong></dd>

                    <dt>NIK</dt>
                    <dd><code class="status-pill-code"><?= e((string)$pendaftaran['nik']) ?></code></dd>

                    <dt>Nomor KK</dt>
                    <dd><code class="status-pill-code"><?= e((string)$pendaftaran['nomor_kk']) ?></code></dd>

                    <dt>Sekolah Tujuan</dt>
                    <dd><strong><?= e((string)$pendaftaran['nama_sekolah']) ?></strong> <span class="muted">(NPSN <?= e((string)$pendaftaran['npsn']) ?>)</span></dd>

                    <dt>Kapanewon</dt>
                    <dd><?= e((string)$pendaftaran['kapanewon']) ?></dd>

                    <dt>Jalur Pendaftaran</dt>
                    <dd><span class="status-pill-blue"><?= e($jalur) ?></span></dd>

                    <dt>Jarak Zonasi</dt>
                    <dd><strong><?= number_format($jarak3, 3) ?> km</strong></dd>
                </dl>
            </section>

            <section class="card status-docs-card">
                <div class="status-docs-head">
                    <h2>Dokumen Terlampir (<?= count($dokumenList) ?>)</h2>
                    <a href="unggah_dokumen.php" class="status-manage-link">Kelola Dokumen &rarr;</a>
                </div>

                <?php if (empty($dokumenList)): ?>
                    <div class="status-docs-empty">
                        <p>Belum ada dokumen yang diunggah. Segera unggah Kartu Keluarga (KK) dan SKL Anda.</p>
                        <a href="unggah_dokumen.php" class="btn btn-sm btn-primary">Unggah Dokumen</a>
                    </div>
                <?php else: ?>
                    <div class="status-doc-grid">
                        <?php foreach ($dokumenList as $d): ?>
                            <a href="<?= e(BASE_URL . (string)$d['file_path']) ?>" target="_blank" rel="noopener" class="status-doc-card" title="Buka <?= e(basename((string)$d['file_path'])) ?>">
                                <strong><?= e((string)$d['jenis_dokumen']) ?></strong>
                                <span><?= e(basename((string)$d['file_path'])) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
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
        })();
    </script>
</body>
</html>