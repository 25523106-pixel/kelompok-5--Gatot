<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/pendaftaran_repo.php';
require_once __DIR__ . '/../repositories/verifikasi_repo.php';

$user = require_operator();
require_csrf();
$pdo = get_db();

$pendaftaranId = (int)($_POST['pendaftaran_id'] ?? 0);
$nikKepalaKeluarga = trim($_POST['nik_kepala_keluarga'] ?? '');
$statusHierarkiKk = trim($_POST['status_hierarki_kk'] ?? '');
$statusBerkas = trim($_POST['status_berkas'] ?? '');
$catatanVerifikasi = trim($_POST['catatan_verifikasi'] ?? '');

$pendaftaran = pendaftaran_find($pdo, $pendaftaranId);
if (!$pendaftaran) {
    set_flash('danger', 'Data pendaftaran tidak ditemukan.');
    redirect('admin/verifikasi_index.php');
}

if (!is_admin_dinas() && (int)$user['sekolah_id'] !== (int)$pendaftaran['sekolah_id']) {
    set_flash('danger', 'Anda tidak berwenang memverifikasi pendaftar dari sekolah lain.');
    redirect('admin/verifikasi_index.php');
}

if (!preg_match('/^\d{16}$/', $nikKepalaKeluarga)) {
    set_flash('danger', 'NIK Kepala Keluarga harus terdiri dari 16 digit angka.');
    redirect('admin/verifikasi_index.php');
}

if ($statusHierarkiKk === '' || !in_array($statusBerkas, ['Dalam Verifikasi', 'Terverifikasi', 'Ditolak'], true)) {
    set_flash('danger', 'Input status verifikasi tidak valid.');
    redirect('admin/verifikasi_index.php');
}

verifikasi_simpan($pdo, [
    'pendaftaran_id'      => $pendaftaranId,
    'operator_id'         => (int)$user['operator_id'],
    'nik_kepala_keluarga' => $nikKepalaKeluarga,
    'status_hierarki_kk'  => $statusHierarkiKk,
    'status_berkas'       => $statusBerkas,
    'catatan_verifikasi'  => $catatanVerifikasi,
]);

set_flash('success', 'Hasil verifikasi KK untuk ' . $pendaftaran['nama_lengkap'] . ' berhasil disimpan.');
redirect('admin/verifikasi_index.php');