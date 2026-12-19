<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/pendaftaran_repo.php';
require_once __DIR__ . '/../repositories/dokumen_repo.php';

$user = require_pendaftar();
$pdo = get_db();

$pendaftaran = pendaftaran_find_by_nik($pdo, $user['nik']);
if (!$pendaftaran) {
    set_flash('warning', 'Silakan lengkapi formulir pemilihan sekolah terlebih dahulu.');
    redirect('pendaftar/daftar_form.php');
}

$pendaftaranId = (int)$pendaftaran['pendaftaran_id'];
$jenisDokumenList = [
    'KK',
    'SKL',
    'Sertifikat Prestasi',
    'Kartu KIP',
    'Surat Tugas Orang Tua',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? 'upload';

    if ($action === 'delete') {
        $dokumenId = (int)($_POST['dokumen_id'] ?? 0);
        $dok = dokumen_find($pdo, $dokumenId);
        if ($dok && (int)$dok['pendaftaran_id'] === $pendaftaranId && $pendaftaran['status_berkas'] === 'Dalam Verifikasi') {
            $fullPath = BASE_PATH . $dok['file_path'];
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
            dokumen_delete($pdo, $dokumenId);
            set_flash('success', 'Dokumen berhasil dihapus.');
        } else {
            set_flash('danger', 'Dokumen tidak dapat dihapus.');
        }
        redirect('pendaftar/unggah_dokumen.php');
    }

    $jenis = trim($_POST['jenis_dokumen'] ?? '');
    if (!in_array($jenis, $jenisDokumenList, true)) {
        set_flash('danger', 'Jenis dokumen tidak valid.');
        redirect('pendaftar/unggah_dokumen.php');
    }

    if (!isset($_FILES['file_dokumen']) || $_FILES['file_dokumen']['error'] !== UPLOAD_ERR_OK) {
        set_flash('danger', 'Gagal mengunggah file. Pastikan file telah dipilih.');
        redirect('pendaftar/unggah_dokumen.php');
    }

    $file = $_FILES['file_dokumen'];
    if ($file['size'] > 5 * 1024 * 1024) {
        set_flash('danger', 'Ukuran maksimal file adalah 5 MB.');
        redirect('pendaftar/unggah_dokumen.php');
    }

    $allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        set_flash('danger', 'Format file harus PDF, JPG, JPEG, atau PNG.');
        redirect('pendaftar/unggah_dokumen.php');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $slugJenis = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $jenis));
    $filename = $slugJenis . '_' . $user['nik'] . '_' . time() . '.' . $ext;
    $targetPath = UPLOAD_DIR . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $dbPath = '/uploads/' . $filename;
        dokumen_create($pdo, $pendaftaranId, $jenis, $dbPath);
        set_flash('success', 'Dokumen ' . $jenis . ' berhasil diunggah.');
    } else {
        set_flash('danger', 'Terjadi kesalahan saat menyimpan berkas ke server.');
    }
    redirect('pendaftar/unggah_dokumen.php');
}

$dokumenList = dokumen_by_pendaftaran($pdo, $pendaftaranId);
$flash = get_flash();
$namaUser = (string)($pendaftaran['nama_lengkap'] ?? ($user['nama_lengkap'] ?? 'Pendaftar'));
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unggah Dokumen Persyaratan — PPDB Online</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body data-page="pendaftar-dokumen" data-active="dokumen" class="status-page-body">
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
                <a href="daftar_form.php">Formulir</a>
                <a href="unggah_dokumen.php" class="active">Dokumen</a>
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
                <h1>Unggah Dokumen Persyaratan</h1>
                <p>Lampirkan scan KK, SKL, dan dokumen pendukung jalur <strong><?= e((string)$pendaftaran['jalur_pendaftaran']) ?></strong> (PDF/JPG/PNG, maks. 5 MB).</p>
            </div>
            <div class="status-head-actions">
                <a href="dashboard.php" class="btn btn-primary">Lihat Status Seleksi</a>
            </div>
        </div>

        <div class="status-upload-grid">
            <section class="card status-detail-card">
                <h2>Unggah Berkas Baru</h2>
                <p class="status-upload-note">
                    Wajib mengunggah minimal <strong>KK (Kartu Keluarga)</strong> dan <strong>SKL (Surat Keterangan Lulus)</strong>, serta dokumen pendukung jalur <?= e((string)$pendaftaran['jalur_pendaftaran']) ?>.
                </p>

                <?php if ($pendaftaran['status_berkas'] === 'Terverifikasi'): ?>
                    <div class="alert alert-success" style="margin-top:0.75rem;">
                        Berkas Anda telah diverifikasi oleh operator sekolah.
                    </div>
                <?php else: ?>
                    <form method="POST" enctype="multipart/form-data" class="status-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="upload">

                        <div class="status-field">
                            <label for="jenis_dokumen">Jenis Dokumen</label>
                            <select name="jenis_dokumen" id="jenis_dokumen" required>
                                <?php foreach ($jenisDokumenList as $jd): ?>
                                    <option value="<?= e($jd) ?>"><?= e($jd) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="status-field">
                            <label for="file_dokumen">File Dokumen (PDF/JPG/PNG, Maks 5MB)</label>
                            <input type="file" name="file_dokumen" id="file_dokumen" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>

                        <button type="submit" class="btn btn-primary status-submit-btn">Unggah Dokumen</button>
                    </form>
                <?php endif; ?>
            </section>

            <section class="card status-docs-card">
                <div class="status-docs-head">
                    <h2>Daftar Berkas Terunggah (<?= count($dokumenList) ?>)</h2>
                    <a href="dashboard.php" class="status-manage-link">Ke Status &rarr;</a>
                </div>

                <?php if (empty($dokumenList)): ?>
                    <div class="status-docs-empty">
                        <p>Belum ada dokumen yang diunggah. Silakan pilih jenis dokumen dan unggah file Anda di sebelah kiri.</p>
                    </div>
                <?php else: ?>
                    <div class="status-doc-list-table">
                        <?php foreach ($dokumenList as $dok): ?>
                            <div class="status-doc-row">
                                <div class="status-doc-row-info">
                                    <strong><?= e((string)$dok['jenis_dokumen']) ?></strong>
                                    <a href="<?= e(BASE_URL . (string)$dok['file_path']) ?>" target="_blank" rel="noopener">
                                        <?= e(basename((string)$dok['file_path'])) ?>
                                    </a>
                                    <small><?= e((string)$dok['waktu_unggah']) ?></small>
                                </div>
                                <div class="status-doc-row-actions">
                                    <?php if ($pendaftaran['status_berkas'] === 'Dalam Verifikasi'): ?>
                                        <form method="POST" onsubmit="return confirm('Hapus dokumen ini?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="dokumen_id" value="<?= (int)$dok['dokumen_id'] ?>">
                                            <button type="submit" class="btn btn-xs btn-delete-doc">Hapus</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="status-locked-label">Terkunci</span>
                                    <?php endif; ?>
                                </div>
                            </div>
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