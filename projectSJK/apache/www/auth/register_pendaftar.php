<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/pendaftar_repo.php';

$sekolahId = isset($_GET['sekolah_id']) ? (int)$_GET['sekolah_id'] : (int)($_POST['sekolah_id'] ?? 0);

if (is_pendaftar()) {
    redirect($sekolahId > 0 ? 'pendaftar/daftar_form.php?sekolah_id=' . $sekolahId : 'pendaftar/dashboard.php');
}

$errors = [];
$old = ['nik' => '', 'nomor_kk' => '', 'nama_lengkap' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $pdo = get_db();

    $old['nik'] = trim($_POST['nik'] ?? '');
    $old['nomor_kk'] = trim($_POST['nomor_kk'] ?? '');
    $old['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if (!preg_match('/^\d{16}$/', $old['nik'])) {
        $errors[] = 'NIK harus terdiri dari tepat 16 digit angka.';
    }
    if (!preg_match('/^\d{16}$/', $old['nomor_kk'])) {
        $errors[] = 'Nomor KK harus terdiri dari tepat 16 digit angka.';
    }
    if ($old['nama_lengkap'] === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (empty($errors) && pendaftar_exists($pdo, $old['nik'])) {
        $errors[] = 'NIK tersebut sudah terdaftar. Silakan login menggunakan akun Anda.';
    }

    if (empty($errors)) {
        pendaftar_create($pdo, [
            'nik'           => $old['nik'],
            'nomor_kk'      => $old['nomor_kk'],
            'nama_lengkap'  => $old['nama_lengkap'],
            'password_hash' => password_hash($password, PASSWORD_BCRYPT),
        ]);

        set_flash('success', 'Registrasi berhasil! Silakan login dengan NIK dan password Anda.');
        redirect($sekolahId > 0 ? 'auth/login_pendaftar.php?sekolah_id=' . $sekolahId : 'auth/login_pendaftar.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Calon Siswa — PPDB Online Kabupaten Sleman</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body data-page="register" data-active="register">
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
                <a href="../index.html#jalur">Jalur Pendaftaran</a>
                <a href="../index.html#jadwal-ppdb">Jadwal</a>
                <a href="../index.html#hasil-seleksi">Hasil Seleksi</a>
                <a href="login_pendaftar.php<?= $sekolahId > 0 ? '?sekolah_id=' . $sekolahId : '' ?>" class="btn btn-sm btn-primary" id="btn-open-login-modal">Login</a>
                <button type="button" class="theme-toggle-btn" id="btn-theme-toggle" title="Ganti ke Mode Terang" aria-label="Ganti tema"><svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg><span>Terang</span></button>
            </nav>
        </div>
    </header>

    <main class="auth-split-wrap">
        <div class="auth-split-card">
            <!-- Panel Visual Kiri -->
            <div class="auth-visual-side">
                <span class="auth-visual-pill">Registrasi Calon Peserta Didik</span>
                <div class="auth-visual-copy">
                    <h1>Buat Akun<br>PPDB Online Sleman</h1>
                    <p>Siapkan NIK 16 digit dan Nomor Kartu Keluarga (KK) resmi Dukcapil untuk mulai mendaftar ke SMP Negeri tujuan.</p>
                </div>
            </div>

            <!-- Panel Form Kanan -->
            <div class="auth-form-side">
                <div class="auth-form-head">
                    <div class="auth-logo-frame">
                        <img src="../assets/logo-sleman.jpg" alt="Logo Kabupaten Sleman">
                    </div>
                    <h2>Registrasi Calon Siswa</h2>
                    <p>Lengkapi identitas dasar sesuai Kartu Keluarga</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" style="margin-bottom:1.1rem;">
                        <ul style="margin:0;padding-left:1.2rem;">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" class="auth-form" novalidate>
                    <?= csrf_field() ?>
                    <?php if ($sekolahId > 0): ?><input type="hidden" name="sekolah_id" value="<?= $sekolahId ?>"><?php endif; ?>

                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="reg-nik">NIK (16 Digit)</label>
                            <span class="digit-counter-pill" id="nik-counter"><?= strlen($old['nik']) ?>/16 digit</span>
                        </div>
                        <input
                            type="text"
                            id="reg-nik"
                            name="nik"
                            maxlength="16"
                            inputmode="numeric"
                            pattern="\d{16}"
                            value="<?= e($old['nik']) ?>"
                            placeholder="3404010000000099"
                            required
                        >
                    </div>

                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="reg-kk">Nomor Kartu Keluarga (16 Digit)</label>
                            <span class="digit-counter-pill" id="kk-counter"><?= strlen($old['nomor_kk']) ?>/16 digit</span>
                        </div>
                        <input
                            type="text"
                            id="reg-kk"
                            name="nomor_kk"
                            maxlength="16"
                            inputmode="numeric"
                            pattern="\d{16}"
                            value="<?= e($old['nomor_kk']) ?>"
                            placeholder="3404019900000099"
                            required
                        >
                    </div>

                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="reg-nama">Nama Lengkap Siswa</label>
                        </div>
                        <input
                            type="text"
                            id="reg-nama"
                            name="nama_lengkap"
                            value="<?= e($old['nama_lengkap']) ?>"
                            placeholder="Sesuai KK / Akta Kelahiran"
                            required
                        >
                    </div>

                    <div class="auth-field-row">
                        <div class="auth-field">
                            <div class="auth-label-row">
                                <label for="reg-password">Password</label>
                            </div>
                            <input
                                type="password"
                                id="reg-password"
                                name="password"
                                minlength="6"
                                placeholder="Min. 6 karakter"
                                required
                            >
                        </div>
                        <div class="auth-field">
                            <div class="auth-label-row">
                                <label for="reg-password-confirm">Konfirmasi Password</label>
                            </div>
                            <input
                                type="password"
                                id="reg-password-confirm"
                                name="password_confirm"
                                minlength="6"
                                placeholder="Ulangi password"
                                required
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary auth-submit-btn">Daftar &amp; Lanjut Pilih Sekolah</button>
                </form>

                <p class="auth-switch-note">
                    Sudah punya akun? <a href="login_pendaftar.php<?= $sekolahId > 0 ? '?sekolah_id=' . $sekolahId : '' ?>">Login di sini</a>
                </p>
            </div>
        </div>
    </main>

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
            navToggle.addEventListener('click', () => navLinks.classList.toggle('is-open'));
        }

        // Counter otomatis NIK & KK (hanya angka, maksimal 16 digit)
        function bindDigitCounter(inputId, counterId) {
            const input = document.getElementById(inputId);
            const counter = document.getElementById(counterId);
            if (!input || !counter) return;
            const update = () => {
                const digits = input.value.replace(/\D/g, '').slice(0, 16);
                if (input.value !== digits) input.value = digits;
                counter.textContent = `${digits.length}/16 digit`;
                counter.classList.toggle('is-complete', digits.length === 16);
            };
            input.addEventListener('input', update);
            update();
        }
        bindDigitCounter('reg-nik', 'nik-counter');
        bindDigitCounter('reg-kk', 'kk-counter');
    })();
    </script>
</body>
</html>
