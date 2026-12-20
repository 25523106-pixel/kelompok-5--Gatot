<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../repositories/sekolah_repo.php';
require_once __DIR__ . '/../repositories/kuota_repo.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = get_db();

    if ($method === 'GET') {
        if (isset($_GET['session']) && $_GET['session'] === '1') {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            $u = $_SESSION['user'] ?? null;
            if (is_array($u) && !empty($u['type'])) {
                $type = (string)$u['type'];
                $nama = $type === 'pendaftar'
                    ? (string)($u['nama_lengkap'] ?? $u['nama'] ?? 'Pendaftar')
                    : (string)($u['nama_operator'] ?? $u['nama'] ?? 'Operator');
                echo json_encode([
                    'logged_in' => true,
                    'type'      => $type,
                    'nama'      => $nama,
                    'role'      => (string)($u['role'] ?? ''),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } else {
                echo json_encode(['logged_in' => false], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            exit;
        }

        if (isset($_GET['jadwal']) && $_GET['jadwal'] === '1') {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            $defaults = [
                'beranda' => [
                    'label_status'          => 'Pendaftaran Tahun Ajaran 2026/2027 Dibuka',
                    'judul_utama'           => 'Penerimaan Peserta Didik Baru Kabupaten Sleman',
                    'deskripsi_singkat'     => 'Mari wujudkan masa depan pendidikan yang lebih baik melalui PPDB Online untuk seluruh 54 SMP Negeri di 17 Kapanewon.',
                    'ringkasan_jadwal'      => '16 – 20 Juni 2026 • Pendaftaran & Verifikasi',
                    'ringkasan_pengumuman'  => 'Hasil seleksi sementara telah diumumkan',
                ],
                'tahapan' => [
                    [
                        'id'         => 1,
                        'nama'       => 'Pendaftaran Akun Siswa',
                        'tanggal'    => '16 – 18 Juni 2026',
                        'status'     => 'Aktif',
                        'keterangan' => 'Calon siswa atau operator sekolah membuat akun menggunakan NIK dan Nomor KK.',
                    ],
                    [
                        'id'         => 2,
                        'nama'       => 'Pilih Sekolah & Unggah Berkas',
                        'tanggal'    => '16 – 19 Juni 2026',
                        'status'     => 'Aktif',
                        'keterangan' => 'Memilih SMP Negeri tujuan, jalur pendaftaran, titik domisili, serta unggah berkas persyaratan.',
                    ],
                    [
                        'id'         => 3,
                        'nama'       => 'Verifikasi KK & Jarak Domisili',
                        'tanggal'    => '17 – 20 Juni 2026',
                        'status'     => 'Aktif',
                        'keterangan' => 'Pengecekan kesesuaian berkas, hierarki KK, dan jarak rumah ke sekolah tujuan.',
                    ],
                    [
                        'id'         => 4,
                        'nama'       => 'Pengumuman Hasil Seleksi',
                        'tanggal'    => '22 Juni 2026',
                        'status'     => 'Aktif',
                        'keterangan' => 'Hasil pemeringkatan seluruh jalur diumumkan secara terbuka melalui beranda PPDB.',
                    ],
                    [
                        'id'         => 5,
                        'nama'       => 'Daftar Ulang Siswa Diterima',
                        'tanggal'    => '23 – 25 Juni 2026',
                        'status'     => 'Mendatang',
                        'keterangan' => 'Siswa yang lolos seleksi melakukan daftar ulang di SMP Negeri tujuan masing-masing.',
                    ],
                ],
            ];

            $payload = $defaults;
            try {
                $stmtJadwal = $pdo->prepare('SELECT nilai FROM pengaturan_beranda WHERE kunci = ? LIMIT 1');
                $stmtJadwal->execute(['beranda_jadwal']);
                $raw = $stmtJadwal->fetchColumn();
                $decoded = is_string($raw) ? json_decode($raw, true) : null;
                if (is_array($decoded) && isset($decoded['beranda'], $decoded['tahapan']) && is_array($decoded['tahapan'])) {
                    $payload = [
                        'beranda' => array_merge($defaults['beranda'], is_array($decoded['beranda']) ? $decoded['beranda'] : []),
                        'tahapan' => array_values($decoded['tahapan']),
                    ];
                }
            } catch (Throwable $e) {
                // gunakan defaults bila tabel pengaturan_beranda belum dibuat
            }

            echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $sekolah = sekolah_find($pdo, $id);
            if (!$sekolah) {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => 'Sekolah tidak ditemukan']);
                exit;
            }
            $sekolah['kuota'] = kuota_by_sekolah($pdo, $id);
            echo json_encode(['status' => 'success', 'data' => $sekolah], JSON_PRETTY_PRINT);
            exit;
        }

        if (isset($_GET['tanpa_pendaftar']) && $_GET['tanpa_pendaftar'] === '1') {
            $data = sekolah_tanpa_pendaftar($pdo);
            echo json_encode([
                'status' => 'success',
                'total'  => count($data),
                'data'   => $data,
            ], JSON_PRETTY_PRINT);
            exit;
        }

        $kapanewon = trim($_GET['kapanewon'] ?? '');
        $q = trim($_GET['q'] ?? '');
        $data = kuota_all_grouped(
            $pdo,
            $kapanewon !== '' ? $kapanewon : null,
            $q !== '' ? $q : null
        );

        echo json_encode([
            'status' => 'success',
            'total'  => count($data),
            'data'   => $data,
        ], JSON_PRETTY_PRINT);
        exit;
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $npsn = trim((string)($input['npsn'] ?? ''));
        $nama = trim((string)($input['nama_sekolah'] ?? ''));
        $kapanewon = trim((string)($input['kapanewon'] ?? ''));
        $lat = $input['latitude'] ?? null;
        $lng = $input['longitude'] ?? null;

        $errors = [];
        if (!preg_match('/^\d{8}$/', $npsn)) {
            $errors[] = 'NPSN harus terdiri dari 8 digit angka.';
        } elseif (sekolah_find_by_npsn($pdo, $npsn)) {
            $errors[] = 'NPSN sudah terdaftar.';
        }
        if ($nama === '') $errors[] = 'nama_sekolah wajib diisi.';
        if ($kapanewon === '') $errors[] = 'kapanewon wajib diisi.';
        if (!is_numeric($lat) || (float)$lat < -90 || (float)$lat > 90) $errors[] = 'latitude tidak valid.';
        if (!is_numeric($lng) || (float)$lng < -180 || (float)$lng > 180) $errors[] = 'longitude tidak valid.';

        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'errors' => $errors], JSON_PRETTY_PRINT);
            exit;
        }

        $newId = sekolah_create($pdo, [
            'npsn'         => $npsn,
            'nama_sekolah' => $nama,
            'kapanewon'    => $kapanewon,
            'latitude'     => (float)$lat,
            'longitude'    => (float)$lng,
        ]);

        http_response_code(201);
        echo json_encode([
            'status'  => 'success',
            'message' => 'Sekolah berhasil ditambahkan',
            'data'    => sekolah_find($pdo, $newId),
        ], JSON_PRETTY_PRINT);
        exit;
    }

    if ($method === 'PUT') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0 || !sekolah_find($pdo, $id)) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Sekolah tidak ditemukan']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $npsn = trim((string)($input['npsn'] ?? ''));
        $nama = trim((string)($input['nama_sekolah'] ?? ''));
        $kapanewon = trim((string)($input['kapanewon'] ?? ''));
        $lat = $input['latitude'] ?? null;
        $lng = $input['longitude'] ?? null;

        if (!preg_match('/^\d{8}$/', $npsn) || $nama === '' || $kapanewon === '' || !is_numeric($lat) || !is_numeric($lng)) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'message' => 'Data sekolah tidak valid']);
            exit;
        }

        if (sekolah_find_by_npsn($pdo, $npsn, $id)) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'message' => 'NPSN sudah digunakan sekolah lain']);
            exit;
        }

        sekolah_update($pdo, $id, [
            'npsn'         => $npsn,
            'nama_sekolah' => $nama,
            'kapanewon'    => $kapanewon,
            'latitude'     => (float)$lat,
            'longitude'    => (float)$lng,
        ]);

        echo json_encode([
            'status'  => 'success',
            'message' => 'Sekolah berhasil diperbarui',
            'data'    => sekolah_find($pdo, $id),
        ], JSON_PRETTY_PRINT);
        exit;
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0 || !sekolah_find($pdo, $id)) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Sekolah tidak ditemukan']);
            exit;
        }

        sekolah_delete($pdo, $id);
        echo json_encode(['status' => 'success', 'message' => 'Sekolah berhasil dihapus']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Internal server error']);
}