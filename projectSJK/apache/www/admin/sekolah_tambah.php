<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/sekolah_repo.php';

require_admin_dinas();
require_csrf();
$pdo = get_db();

$npsn = trim($_POST['npsn'] ?? '');
$namaSekolah = trim($_POST['nama_sekolah'] ?? '');
$kapanewon = trim($_POST['kapanewon'] ?? '');
$latitude = trim($_POST['latitude'] ?? '');
$longitude = trim($_POST['longitude'] ?? '');

if ($npsn === '' || $namaSekolah === '' || $kapanewon === '') {
    set_flash('danger', 'NPSN, Nama Sekolah, dan Kapanewon wajib diisi.');
    redirect('admin/sekolah_form.php');
}

if (!is_numeric($latitude) || (float)$latitude < -90 || (float)$latitude > 90 ||
    !is_numeric($longitude) || (float)$longitude < -180 || (float)$longitude > 180) {
    set_flash('danger', 'Koordinat latitude/longitude tidak valid.');
    redirect('admin/sekolah_form.php');
}

if (sekolah_find_by_npsn($pdo, $npsn)) {
    set_flash('danger', 'NPSN sudah terdaftar pada sekolah lain.');
    redirect('admin/sekolah_form.php');
}

sekolah_create($pdo, [
    'npsn'         => $npsn,
    'nama_sekolah' => $namaSekolah,
    'kapanewon'    => $kapanewon,
    'latitude'     => (float)$latitude,
    'longitude'    => (float)$longitude,
]);

set_flash('success', 'Sekolah ' . $namaSekolah . ' berhasil ditambahkan.');
redirect('admin/sekolah_index.php');