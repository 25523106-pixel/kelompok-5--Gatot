<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/sekolah_repo.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: sekolah_index.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    exit('Token CSRF tidak valid.');
}

$id = filter_input(INPUT_POST, 'sekolah_id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: sekolah_index.php');
    exit;
}

try {
    delete_sekolah($pdo, $id);
    header('Location: sekolah_index.php?status=dihapus');
} catch (PDOException $e) {
    header('Location: sekolah_index.php?status=gagal_hapus');
}
exit;