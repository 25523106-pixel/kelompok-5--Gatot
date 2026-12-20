<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']);
}

function is_pendaftar(): bool
{
    return is_logged_in() && ($_SESSION['user']['type'] ?? '') === 'pendaftar';
}

function is_operator(): bool
{
    return is_logged_in() && ($_SESSION['user']['type'] ?? '') === 'operator';
}

function is_admin_dinas(): bool
{
    return is_operator() && ($_SESSION['user']['role'] ?? '') === 'admin_dinas';
}

function login_user(array $userData): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = $userData;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function require_pendaftar(): array
{
    if (!is_pendaftar()) {
        set_flash('warning', 'Silakan login sebagai pendaftar terlebih dahulu.');
        redirect('auth/login_pendaftar.php');
    }
    return $_SESSION['user'];
}

function require_operator(): array
{
    if (!is_operator()) {
        set_flash('warning', 'Akses khusus operator sekolah atau admin dinas.');
        redirect('auth/login_operator.php');
    }
    return $_SESSION['user'];
}

function require_admin_dinas(): array
{
    $user = require_operator();
    if (($user['role'] ?? '') !== 'admin_dinas') {
        set_flash('danger', 'Fitur ini hanya dapat diakses oleh Admin Dinas Pendidikan.');
        redirect('admin/sekolah_index.php');
    }
    return $user;
}