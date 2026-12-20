<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/sekolah_repo.php';

require_admin_dinas();
require_csrf();
$pdo = get_db();

$sekolahId = (int)($_POST['sekolah_id'] ?? 0);
if ($sekolahId <= 0) {
    set_flash('danger', 'ID sekolah tidak valid.');
    redirect('admin/sekolah_index.php');
}

try {
    sekolah_delete($pdo, $sekolahId);
    set_flash('success', 'Data sekolah berhasil dihapus.');
} catch (Throwable $e) {
    set_flash('danger', 'Sekolah tidak dapat dihapus karena masih memiliki data pendaftaran atau operator terkait.');
}

redirect('admin/sekolah_index.php');