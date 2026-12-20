<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_DIR', BASE_PATH . '/uploads');
require_once __DIR__ . '/helpers.php';

/**
 * Memuat file .env ke $_ENV
 */
$envFile = BASE_PATH . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $trimmed, 2);
        $key = trim($key);
        $val = trim($val);
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        $_ENV[$key] = $val;
        putenv("$key=$val");
    }
}

function env(string $key, mixed $default = null): mixed
{
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

define('APP_NAME', (string)env('APP_NAME', 'SPMB SMP Negeri Kabupaten Sleman'));
define('BASE_URL', rtrim((string)env('APP_URL', '/' . basename(BASE_PATH)), '/'));

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    if (!str_starts_with($path, 'http://') && !str_starts_with($path, 'https://')) {
        $path = BASE_URL . '/' . ltrim($path, '/');
    }
    header('Location: ' . $path);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'Terverifikasi', 'Terseleksi', 'Valid - Anak Kandung' => 'bg-success',
        'Ditolak', 'Tidak Lolos', 'Tidak Valid - Famili Lain' => 'bg-danger',
        'Dalam Verifikasi', 'Proses' => 'bg-warning text-dark',
        default => 'bg-secondary',
    };
}

function render_header(string $title = APP_NAME, array $options = []): void
{
    $user = $_SESSION['user'] ?? null;
    $flash = get_flash();
    $isOperator = $user && ($user['type'] ?? '') === 'operator';

    if ($isOperator) {
        $script = basename((string)($_SERVER['PHP_SELF'] ?? ''));
        $role = (string)($user['role'] ?? 'Operator');
        $namaOperator = (string)($user['nama_operator'] ?? 'Operator');
        $namaSekolah = (string)($user['nama_sekolah'] ?? 'Dinas Pendidikan Kab. Sleman');
        $isAdminDinas = in_array($role, ['admin_dinas', 'Admin Dinas'], true);
        $roleLabel = $isAdminDinas ? 'Admin Dinas Pendidikan' : 'Operator Sekolah';

        $breadcrumb = (string)($options['breadcrumb'] ?? $title);
        $topActionHtml = (string)($options['top_action_html'] ?? '');

        if ($isAdminDinas) {
            $navItems = [
                [
                    'key' => 'sekolah',
                    'label' => 'Data Sekolah',
                    'href' => BASE_URL . '/admin/sekolah_index.php',
                    'active' => in_array($script, ['sekolah_index.php', 'sekolah_form.php'], true),
                    'icon' => '<path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-4h6v4"/><path d="M9 10h.01M15 10h.01M9 14h.01M15 14h.01"/>',
                ],
                [
                    'key' => 'operator',
                    'label' => 'Data Operator',
                    'href' => BASE_URL . '/admin/dashboard.php?page=operator',
                    'active' => $script === 'dashboard.php' && (string)($_GET['page'] ?? '') === 'operator',
                    'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
                ],
                [
                    'key' => 'pendaftaran',
                    'label' => 'Data Pendaftaran',
                    'href' => BASE_URL . '/admin/verifikasi_index.php',
                    'active' => $script === 'verifikasi_index.php',
                    'icon' => '<path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/>',
                ],
                [
                    'key' => 'kuota',
                    'label' => 'Jalur dan Kuota',
                    'href' => BASE_URL . '/admin/kuota_index.php',
                    'active' => $script === 'kuota_index.php',
                    'icon' => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
                ],
                [
                    'key' => 'seleksi',
                    'label' => 'Verifikasi & Kalkulasi',
                    'href' => BASE_URL . '/admin/seleksi_proses.php',
                    'active' => $script === 'seleksi_proses.php',
                    'icon' => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
                ],
                [
                    'key' => 'beranda',
                    'label' => 'Jadwal & Beranda',
                    'href' => BASE_URL . '/admin/dashboard.php?page=jadwal',
                    'active' => $script === 'dashboard.php' && (string)($_GET['page'] ?? '') === 'jadwal',
                    'icon' => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
                ],
            ];
        } else {
            $navItems = [
                [
                    'key' => 'sekolah',
                    'label' => 'Data Sekolah Saya',
                    'href' => BASE_URL . '/admin/sekolah_index.php',
                    'active' => in_array($script, ['sekolah_index.php', 'sekolah_form.php'], true),
                    'icon' => '<path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-4h6v4"/><path d="M9 10h.01M15 10h.01M9 14h.01M15 14h.01"/>',
                ],
                [
                    'key' => 'pendaftaran',
                    'label' => 'Data Pendaftaran',
                    'href' => BASE_URL . '/admin/verifikasi_index.php',
                    'active' => $script === 'verifikasi_index.php',
                    'icon' => '<path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/>',
                ],
                [
                    'key' => 'verifikasi',
                    'label' => 'Verifikasi',
                    'href' => BASE_URL . '/admin/seleksi_proses.php',
                    'active' => $script === 'seleksi_proses.php',
                    'icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
                ],
            ];
        }
        ?>
        <!DOCTYPE html>
        <html lang="id" data-theme="dark">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?= e($title) ?> — PPDB Online Sleman</title>
            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(BASE_PATH . '/assets/css/style.css') ?>">
        </head>
        <body class="admin-body" data-layout="admin">
        <div class="admin-shell">
            <aside class="admin-sidebar" id="admin-sidebar">
                <a href="<?= BASE_URL ?>/index.html#beranda" class="admin-brand">
                    <img src="<?= BASE_URL ?>/assets/logo-sleman.jpg" alt="Logo Kabupaten Sleman">
                    <span>
                        <strong>PPDB Online</strong>
                        <small>Kabupaten Sleman</small>
                    </span>
                </a>

                <div class="admin-user-card">
                    <span class="admin-user-role"><?= e($roleLabel) ?></span>
                    <strong class="admin-user-name"><?= e($namaOperator) ?></strong>
                    <small class="admin-user-sub"><?= e($namaSekolah) ?></small>
                </div>

                <nav class="admin-nav" aria-label="Menu Operator">
                    <?php foreach ($navItems as $item): ?>
                        <a href="<?= e($item['href']) ?>" class="admin-nav-link <?= $item['active'] ? 'is-active' : '' ?>">
                            <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $item['icon'] ?></svg>
                            <span><?= e($item['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <div class="admin-sidebar-footer">
                    <a href="<?= BASE_URL ?>/auth/logout.php" class="admin-nav-link admin-logout-link">
                        <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Logout</span>
                    </a>
                </div>
            </aside>

            <div class="admin-sidebar-backdrop" id="admin-sidebar-backdrop"></div>

            <div class="admin-main">
                <header class="admin-topbar">
                    <div class="admin-topbar-left">
                        <button type="button" class="admin-menu-toggle" id="admin-menu-toggle" aria-label="Buka menu sidebar">
                            <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                        </button>
                        <div class="admin-breadcrumb">
                            <a href="<?= BASE_URL ?>/index.html#beranda">Beranda</a>
                            <span aria-hidden="true">&rsaquo;</span>
                            <strong><?= e($breadcrumb) ?></strong>
                        </div>
                    </div>
                    <div class="admin-topbar-right">
                        <?= $topActionHtml ?>
                        <button type="button" class="theme-toggle-btn" id="btn-theme-toggle" title="Ganti ke Mode Terang" aria-label="Ganti tema"><svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l1.41 1.41"/></svg><span>Terang</span></button>
                    </div>
                </header>

                <main class="admin-content">
                    <?php if ($flash): ?>
                        <div class="admin-alert admin-alert-<?= e($flash['type']) ?>" role="alert">
                            <span><?= e($flash['message']) ?></span>
                            <button type="button" class="admin-alert-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
                        </div>
                    <?php endif; ?>
        <?php
        return;
    }
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($title) ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(BASE_PATH . '/assets/css/style.css') ?>">
    </head>
    <body class="bg-light d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/index.html">SPMB Sleman</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/index.html">Beranda & Kuota</a>
                    </li>
                    <?php if ($user && $user['type'] === 'pendaftar'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/pendaftar/daftar_form.php">Formulir Pendaftaran</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/pendaftar/unggah_dokumen.php">Unggah Berkas</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/pendaftar/dashboard.php">Status Seleksi</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($user): ?>
                        <span class="navbar-text text-white small me-2">
                            <?= e($user['nama_lengkap'] ?? '') ?>
                            <span class="badge bg-light text-primary ms-1">Pendaftar</span>
                        </span>
                        <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/auth/login_pendaftar.php" class="btn btn-light btn-sm text-primary fw-semibold">Login Siswa</a>
                        <a href="<?= BASE_URL ?>/auth/login_operator.php" class="btn btn-outline-light btn-sm">Login Operator</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    <main class="container my-4 flex-grow-1">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    <?php
}

function render_footer(): void
{
    $user = $_SESSION['user'] ?? null;
    $isOperator = $user && ($user['type'] ?? '') === 'operator';
    if ($isOperator) {
        ?>
                </main>
            </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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

                const menuBtn = document.getElementById('admin-menu-toggle');
                const sidebar = document.getElementById('admin-sidebar');
                const backdrop = document.getElementById('admin-sidebar-backdrop');
                if (menuBtn && sidebar && backdrop) {
                    const toggle = (open) => {
                        sidebar.classList.toggle('is-open', open);
                        backdrop.classList.toggle('is-open', open);
                    };
                    menuBtn.addEventListener('click', () => toggle(!sidebar.classList.contains('is-open')));
                    backdrop.addEventListener('click', () => toggle(false));
                }
            })();
        </script>
        </body>
        </html>
        <?php
        return;
    }
    ?>
    </main>
    <footer class="bg-white border-top py-3 mt-auto">
        <div class="container text-center text-muted small">
            &copy; <?= date('Y') ?> Dinas Pendidikan Kabupaten Sleman — Sistem Penerimaan Murid Baru (SPMB)
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
}