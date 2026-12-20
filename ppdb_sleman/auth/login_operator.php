<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/operator_repo.php';

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $pdo = get_db();

    $email = trim($_POST['email'] ?? '');
    $passcode = $_POST['passcode'] ?? '';
    $expectedPasscode = (string)env('OPERATOR_PASSCODE', 'sleman2026');

    $op = operator_find_by_email($pdo, $email);
    if ($op && hash_equals($expectedPasscode, $passcode)) {
        login_user([
            'type'          => 'operator',
            'operator_id'   => (int)$op['operator_id'],
            'sekolah_id'    => $op['sekolah_id'] !== null ? (int)$op['sekolah_id'] : null,
            'nama_operator' => $op['nama_operator'],
            'nama_sekolah'  => $op['nama_sekolah'] ?? 'Dinas Pendidikan Kab. Sleman',
            'email'         => $op['email'],
            'role'          => $op['role'],
        ]);
        set_flash('success', 'Login berhasil sebagai ' . $op['nama_operator'] . '.');
        redirect('admin/dashboard.php');
    } else {
        $error = 'Email operator atau kode akses tidak valid.';
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Operator Sekolah / Admin Dinas — PPDB Online Kabupaten Sleman</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body data-page="login" data-active="login">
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
                <a href="login_operator.php" class="btn btn-sm btn-primary" id="btn-open-login-modal">Login</a>
                <button type="button" class="theme-toggle-btn" id="btn-theme-toggle" title="Ganti ke Mode Terang" aria-label="Ganti tema"><svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l1.41 1.41"/></svg><span>Terang</span></button>
            </nav>
        </div>
    </header>

    <main class="auth-split-wrap">
        <div class="auth-split-card">
            <!-- Panel Visual Kiri -->
            <div class="auth-visual-side">
                <span class="auth-visual-pill">SPMB SMP Negeri &bull; 2026/2027</span>
                <div class="auth-visual-copy">
                    <h1>PPDB Online<br>Kabupaten Sleman</h1>
                    <p>Portal verifikasi berkas KK, pengelolaan kuota jalur, dan pemeringkatan seleksi oleh Operator Sekolah &amp; Admin Dinas.</p>
                </div>
            </div>

            <!-- Panel Form Kanan -->
            <div class="auth-form-side">
                <div class="auth-form-head">
                    <div class="auth-logo-frame">
                        <img src="../assets/logo-sleman.jpg" alt="Logo Kabupaten Sleman">
                    </div>
                    <h2>Login ke Akun Anda</h2>
                    <p>Masuk untuk mengakses panel Operator / Admin</p>
                </div>

                <div class="auth-role-tabs" role="tablist" aria-label="Pilih jenis akun">
                    <a href="login_pendaftar.php" class="auth-role-tab" role="tab" aria-selected="false">Siswa / Orangtua</a>
                    <a href="login_operator.php" class="auth-role-tab is-active" role="tab" aria-selected="true">Operator / Admin</a>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger" style="margin-bottom:1.1rem;"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST" class="auth-form" id="login-operator-form">
                    <?= csrf_field() ?>

                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="op-email">Email Kedinasan</label>
                        </div>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon" aria-hidden="true">
                                <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                            </span>
                            <input
                                type="email"
                                id="op-email"
                                name="email"
                                value="<?= e($email) ?>"
                                placeholder="admin.ppdb@slemankab.go.id"
                                required
                            >
                        </div>
                    </div>

                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="op-passcode">Kode Akses Operator</label>
                        </div>
                        <div class="auth-input-wrap has-toggle">
                            <span class="auth-input-icon" aria-hidden="true">
                                <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <input
                                type="password"
                                id="op-passcode"
                                name="passcode"
                                placeholder="Masukkan kode akses operator"
                                required
                            >
                            <button type="button" class="auth-pw-toggle" data-toggle-pw="op-passcode" aria-label="Tampilkan atau sembunyikan kode akses">
                                <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary auth-submit-btn">Login</button>
                </form>

                <div class="auth-demo-box">
                    <span class="auth-demo-title">Akun Demo Cepat (Operator / Admin):</span>
                    <div class="auth-demo-list">
                        <button type="button" class="auth-demo-chip" data-fill-email="admin.ppdb@slemankab.go.id" data-fill-passcode="sleman2026">Admin Dinas</button>
                        <button type="button" class="auth-demo-chip" data-fill-email="op.smpn1sleman@slemankab.go.id" data-fill-passcode="sleman2026">Operator SMPN 1 Sleman</button>
                    </div>
                </div>

                <p class="auth-switch-note">
                    Calon siswa baru? <a href="login_pendaftar.php">Masuk sebagai Siswa / Orangtua</a>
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
        }

        // Toggle lihat/sembunyikan kode akses
        document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.getAttribute('data-toggle-pw'));
                if (!input) return;
                input.type = input.type === 'password' ? 'text' : 'password';
            });
        });

        // Akun Demo Cepat Operator
        const emailInput = document.getElementById('op-email');
        const passInput = document.getElementById('op-passcode');
        document.querySelectorAll('[data-fill-email]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (emailInput) emailInput.value = btn.getAttribute('data-fill-email') || '';
                if (passInput) passInput.value = btn.getAttribute('data-fill-passcode') || '';
                if (emailInput) emailInput.focus();
            });
        });
    })();
    </script>
</body>
</html>