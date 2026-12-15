<?php
declare(strict_types=1);

require_once __DIR__ . '/../api_helpers.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../sekolah_repo.php';

$peran  = peran_dari_token();
$metode = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function isian_sekolah(array $input): array
{
    return [
        'npsn'         => trim((string) ($input['npsn'] ?? '')),
        'nama_sekolah' => trim((string) ($input['nama_sekolah'] ?? '')),
        'kapanewon'    => trim((string) ($input['kapanewon'] ?? '')),
        'latitude'     => trim((string) ($input['latitude'] ?? '')),
        'longitude'    => trim((string) ($input['longitude'] ?? '')),
    ];
}

switch ($metode) {
    case 'GET':
        if (isset($_GET['id'])) {
            $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0) {
                kirim_json(['error' => 'Parameter id harus berupa bilangan bulat positif'], 400);
            }

            $sekolah = find_sekolah_by_id($pdo, (int) $id);
            if (!$sekolah) {
                kirim_json(['error' => 'Data sekolah tidak ditemukan'], 404);
            }

            kirim_json(['data' => $sekolah], 200);
        }

        kirim_json(['data' => get_all_sekolah($pdo)], 200);
        break;

    case 'POST':
        if ($peran !== 'admin') {
            kirim_json(['error' => 'Peran Anda hanya boleh membaca'], 403);
        }

        $raw    = baca_json();
        $data   = isian_sekolah($raw);
        $errors = validasi_sekolah($data);

        if (empty($errors['npsn']) && is_npsn_exists($pdo, $data['npsn'])) {
            $errors['npsn'] = 'NPSN sudah terdaftar.';
        }

        if (!empty($errors)) {
            kirim_json([
                'error' => 'Validasi gagal',
                'rinci' => array_values($errors),
            ], 422);
        }

        $ok = insert_sekolah($pdo, [
            'npsn'         => $data['npsn'],
            'nama_sekolah' => $data['nama_sekolah'],
            'kapanewon'    => $data['kapanewon'],
            'latitude'     => (float) $data['latitude'],
            'longitude'    => (float) $data['longitude'],
        ]);

        if (!$ok) {
            kirim_json(['error' => 'Gagal menyimpan data sekolah'], 500);
        }

        $idBaru = (int) $pdo->lastInsertId();
        kirim_json(['data' => find_sekolah_by_id($pdo, $idBaru)], 201);
        break;

    case 'PUT':
        if ($peran !== 'admin') {
            kirim_json(['error' => 'Peran Anda hanya boleh membaca'], 403);
        }

        if (!isset($_GET['id'])) {
            kirim_json(['error' => 'Parameter id wajib diisi'], 400);
        }

        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            kirim_json(['error' => 'Parameter id harus berupa bilangan bulat positif'], 400);
        }

        $existing = find_sekolah_by_id($pdo, (int) $id);
        if (!$existing) {
            kirim_json(['error' => 'Data sekolah tidak ditemukan'], 404);
        }

        $raw    = baca_json();
        $data   = isian_sekolah($raw);
        $errors = validasi_sekolah($data);

        if (empty($errors['npsn']) && is_npsn_exists($pdo, $data['npsn'], (int) $id)) {
            $errors['npsn'] = 'NPSN sudah terdaftar.';
        }

        if (!empty($errors)) {
            kirim_json([
                'error' => 'Validasi gagal',
                'rinci' => array_values($errors),
            ], 422);
        }

        $ok = update_sekolah($pdo, (int) $id, [
            'npsn'         => $data['npsn'],
            'nama_sekolah' => $data['nama_sekolah'],
            'kapanewon'    => $data['kapanewon'],
            'latitude'     => (float) $data['latitude'],
            'longitude'    => (float) $data['longitude'],
        ]);

        if (!$ok) {
            kirim_json(['error' => 'Gagal memperbarui data sekolah'], 500);
        }

        kirim_json(['data' => find_sekolah_by_id($pdo, (int) $id)], 200);
        break;

    case 'DELETE':
        if ($peran !== 'admin') {
            kirim_json(['error' => 'Peran Anda hanya boleh membaca'], 403);
        }

        if (!isset($_GET['id'])) {
            kirim_json(['error' => 'Parameter id wajib diisi'], 400);
        }

        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            kirim_json(['error' => 'Parameter id harus berupa bilangan bulat positif'], 400);
        }

        $existing = find_sekolah_by_id($pdo, (int) $id);
        if (!$existing) {
            kirim_json(['error' => 'Data sekolah tidak ditemukan'], 404);
        }

        $ok = delete_sekolah($pdo, (int) $id);
        if (!$ok) {
            kirim_json(['error' => 'Gagal menghapus data sekolah'], 500);
        }

        kirim_json([
            'message' => 'Data sekolah berhasil dihapus',
            'deleted' => $existing,
        ], 200);
        break;

    default:
        kirim_json(['error' => 'Metode tidak diizinkan'], 405);
        break;
}