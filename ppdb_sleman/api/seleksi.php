<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../repositories/sekolah_repo.php';
require_once __DIR__ . '/../repositories/kuota_repo.php';
require_once __DIR__ . '/../repositories/pendaftaran_repo.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

try {
    $pdo = get_db();

    if (isset($_GET['sekolah_id'])) {
        $sekolahId = (int)$_GET['sekolah_id'];
        $jalur = trim($_GET['jalur'] ?? 'Zonasi');
        if (!in_array($jalur, JALUR_PENDAFTARAN_LIST, true)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Parameter jalur tidak valid']);
            exit;
        }

        $sekolah = sekolah_find($pdo, $sekolahId);
        if (!$sekolah) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Sekolah tidak ditemukan']);
            exit;
        }

        $kuota = kuota_get_jumlah($pdo, $sekolahId, $jalur);
        $ranking = pendaftaran_ranking_by_sekolah_jalur($pdo, $sekolahId, $jalur);

        echo json_encode([
            'status'  => 'success',
            'sekolah' => $sekolah,
            'jalur'   => $jalur,
            'kuota'   => $kuota,
            'total'   => count($ranking),
            'data'    => $ranking,
        ], JSON_PRETTY_PRINT);
        exit;
    }

    $filters = [
        'kapanewon'         => trim($_GET['kapanewon'] ?? ''),
        'jalur_pendaftaran' => trim($_GET['jalur'] ?? ''),
        'status_berkas'     => trim($_GET['status_berkas'] ?? ''),
    ];
    $data = pendaftaran_all($pdo, $filters);

    echo json_encode([
        'status' => 'success',
        'total'  => count($data),
        'data'   => $data,
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Internal server error']);
}