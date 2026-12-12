<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/sekolah_repo.php';

$errors = [];
$old = [
    'npsn'         => '',
    'nama_sekolah' => '',
    'kapanewon'    => '',
    'latitude'     => '',
    'longitude'    => '',
];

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

    if (empty($errors['npsn']) && is_npsn_exists($pdo, $old['npsn'])) {
        $errors['npsn'] = 'NPSN sudah terdaftar.';
    }

    if (empty($errors)) {
        insert_sekolah($pdo, [
            'npsn'         => $old['npsn'],
            'nama_sekolah' => $old['nama_sekolah'],
            'kapanewon'    => $old['kapanewon'],
            'latitude'     => (float) $old['latitude'],
            'longitude'    => (float) $old['longitude'],
        ]);
        header('Location: sekolah_index.php?status=ditambah');
        exit;
    }
}

$submitLabel = 'Tambah Sekolah';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Sekolah</title>
</head>
<body>
    <h1>Tambah Data Sekolah</h1>
    <?php require __DIR__ . '/sekolah_form.php'; ?>
</body>
</html>