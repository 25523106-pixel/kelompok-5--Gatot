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
$npsn = trim($_POST['npsn'] ?? '');
$namaSekolah = trim($_POST['nama_sekolah'] ?? '');
$kapanewon = trim($_POST['kapanewon'] ?? '');
$latitude = trim($_POST['latitude'] ?? '');
$longitude = trim($_POST['longitude'] ?? '');

if ($sekolahId <= 0 || !sekolah_find($pdo, $sekolahId)) {
    set_flash('danger', 'Data sekolah tidak ditemukan.');
    redirect('admin/sekolah_index.php');
}

if ($npsn === '' || $namaSekolah === '' || $kapanewon === '') {
    set_flash('danger', 'Semua kolom wajib diisi.');
    redirect('admin/sekolah_form.php?id=' . $sekolahId);
}

if (!is_numeric($latitude) || (float)$latitude < -90 || (float)$latitude > 90 ||
    !is_numeric($longitude) || (float)$longitude < -180 || (float)$longitude > 180) {
    set_flash('danger', 'Koordinat latitude/longitude tidak valid.');
    redirect('admin/sekolah_form.php?id=' . $sekolahId);
}

if (sekolah_find_by_npsn($pdo, $npsn, $sekolahId)) {
    set_flash('danger', 'NPSN sudah digunakan oleh sekolah lain.');
    redirect('admin/sekolah_form.php?id=' . $sekolahId);
}

sekolah_update($pdo, $sekolahId, [
    'npsn'         => $npsn,
    'nama_sekolah' => $namaSekolah,
    'kapanewon'    => $kapanewon,
    'latitude'     => (float)$latitude,
    'longitude'    => (float)$longitude,
]);

set_flash('success', 'Data sekolah berhasil diperbarui.');
redirect('admin/sekolah_index.php');