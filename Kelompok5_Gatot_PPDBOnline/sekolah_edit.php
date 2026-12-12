<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/sekolah_repo.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: sekolah_index.php');
    exit;
}

$sekolah = find_sekolah_by_id($pdo, $id);
if (!$sekolah) {
    exit('Data sekolah tidak ditemukan.');
}

$errors = [];
$old = $sekolah;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        exit('Token CSRF tidak valid.');
    }

    $old = [
        'npsn'         => trim($_POST['npsn'] ?? ''),
        'nama_sekolah' => trim($_POST['nama_sekolah'] ?? ''),
        'kapanewon'    => trim($_POST['kapanewon'] ?? ''),
        'latitude'     => trim($_POST['latitude'] ?? ''),
        'longitude'    => trim($_POST['longitude'] ?? ''),
    ];

    $errors = validasi_sekolah($old);

    if (empty($errors['npsn']) && is_npsn_exists($pdo, $old['npsn'], $id)) {
        $errors['npsn'] = 'NPSN sudah digunakan sekolah lain.';
    }

    if (empty($errors)) {
        update_sekolah($pdo, $id, [
            'npsn'         => $old['npsn'],
            'nama_sekolah' => $old['nama_sekolah'],
            'kapanewon'    => $old['kapanewon'],
            'latitude'     => (float) $old['latitude'],
            'longitude'    => (float) $old['longitude'],
        ]);
        header('Location: sekolah_index.php?status=diubah');
        exit;
    }
}

$submitLabel = 'Simpan Perubahan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Sekolah</title>
</head>
<body>
    <h1>Edit Data Sekolah</h1>
    <?php require __DIR__ . '/sekolah_form.php'; ?>
</body>
</html>