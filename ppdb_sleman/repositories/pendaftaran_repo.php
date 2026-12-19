<?php
declare(strict_types=1);

require_once __DIR__ . '/kuota_repo.php';

function pendaftaran_find(PDO $pdo, int $pendaftaranId): ?array
{
    $sql = "SELECT pd.*, pf.nomor_kk, pf.nama_lengkap,
                   s.npsn, s.nama_sekolah, s.kapanewon, s.latitude AS sekolah_lat, s.longitude AS sekolah_lng,
                   ROUND(6371 * ACOS(
                       LEAST(1.0, GREATEST(-1.0,
                           COS(RADIANS(s.latitude)) * COS(RADIANS(pd.lat_domisili)) *
                           COS(RADIANS(pd.long_domisili) - RADIANS(s.longitude)) +
                           SIN(RADIANS(s.latitude)) * SIN(RADIANS(pd.lat_domisili))
                       ))
                   ), 2) AS jarak_km
            FROM pendaftaran pd
            JOIN pendaftar pf ON pd.nik = pf.nik
            JOIN sekolah s ON pd.sekolah_id = s.sekolah_id
            WHERE pd.pendaftaran_id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $pendaftaranId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function pendaftaran_find_by_nik(PDO $pdo, string $nik): ?array
{
    $sql = "SELECT pd.*, pf.nomor_kk, pf.nama_lengkap,
                   s.npsn, s.nama_sekolah, s.kapanewon, s.latitude AS sekolah_lat, s.longitude AS sekolah_lng,
                   ROUND(6371 * ACOS(
                       LEAST(1.0, GREATEST(-1.0,
                           COS(RADIANS(s.latitude)) * COS(RADIANS(pd.lat_domisili)) *
                           COS(RADIANS(pd.long_domisili) - RADIANS(s.longitude)) +
                           SIN(RADIANS(s.latitude)) * SIN(RADIANS(pd.lat_domisili))
                       ))
                   ), 2) AS jarak_km
            FROM pendaftaran pd
            JOIN pendaftar pf ON pd.nik = pf.nik
            JOIN sekolah s ON pd.sekolah_id = s.sekolah_id
            WHERE pd.nik = :nik";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':nik' => $nik]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Mendukung Query 1 & Query 5 (03_query.sql)
 */
function pendaftaran_all(PDO $pdo, array $filters = []): array
{
    $sql = "SELECT pd.pendaftaran_id, pd.nik, pf.nomor_kk, pf.nama_lengkap,
                   pd.sekolah_id, s.npsn, s.nama_sekolah, s.kapanewon,
                   pd.jalur_pendaftaran, pd.lat_domisili, pd.long_domisili,
                   pd.status_berkas, pd.status_seleksi, pd.waktu_daftar,
                   ROUND(6371 * ACOS(
                       LEAST(1.0, GREATEST(-1.0,
                           COS(RADIANS(s.latitude)) * COS(RADIANS(pd.lat_domisili)) *
                           COS(RADIANS(pd.long_domisili) - RADIANS(s.longitude)) +
                           SIN(RADIANS(s.latitude)) * SIN(RADIANS(pd.lat_domisili))
                       ))
                   ), 2) AS jarak_km,
                   COUNT(DISTINCT dp.dokumen_id) AS jumlah_dokumen,
                   vk.nik_kepala_keluarga, vk.status_hierarki_kk, vk.catatan_verifikasi
            FROM pendaftaran pd
            JOIN pendaftar pf ON pd.nik = pf.nik
            JOIN sekolah s ON pd.sekolah_id = s.sekolah_id
            LEFT JOIN dokumen_persyaratan dp ON pd.pendaftaran_id = dp.pendaftaran_id
            LEFT JOIN verifikasi_kk vk ON pd.pendaftaran_id = vk.pendaftaran_id
            WHERE 1=1";
    $params = [];

    if (!empty($filters['sekolah_id'])) {
        $sql .= " AND pd.sekolah_id = :sekolah_id";
        $params[':sekolah_id'] = (int)$filters['sekolah_id'];
    }
    if (!empty($filters['kapanewon'])) {
        $sql .= " AND pd.sekolah_id IN (SELECT sekolah_id FROM sekolah WHERE kapanewon = :kapanewon)";
        $params[':kapanewon'] = $filters['kapanewon'];
    }
    if (!empty($filters['jalur_pendaftaran'])) {
        $sql .= " AND pd.jalur_pendaftaran = :jalur";
        $params[':jalur'] = $filters['jalur_pendaftaran'];
    }
    if (!empty($filters['status_berkas'])) {
        $sql .= " AND pd.status_berkas = :status_berkas";
        $params[':status_berkas'] = $filters['status_berkas'];
    }

    $sql .= " GROUP BY pd.pendaftaran_id, pd.nik, pf.nomor_kk, pf.nama_lengkap,
                       pd.sekolah_id, s.npsn, s.nama_sekolah, s.kapanewon,
                       pd.jalur_pendaftaran, pd.lat_domisili, pd.long_domisili,
                       pd.status_berkas, pd.status_seleksi, pd.waktu_daftar,
                       s.latitude, s.longitude,
                       vk.nik_kepala_keluarga, vk.status_hierarki_kk, vk.catatan_verifikasi
              ORDER BY pd.waktu_daftar ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function pendaftaran_create(PDO $pdo, array $data): int
{
    $stmt = $pdo->prepare(
        "INSERT INTO pendaftaran (nik, sekolah_id, jalur_pendaftaran, lat_domisili, long_domisili)
         VALUES (:nik, :sekolah_id, :jalur, :lat, :lng)"
    );
    $stmt->execute([
        ':nik'        => $data['nik'],
        ':sekolah_id' => $data['sekolah_id'],
        ':jalur'      => $data['jalur_pendaftaran'],
        ':lat'        => $data['lat_domisili'],
        ':lng'        => $data['long_domisili'],
    ]);
    return (int)$pdo->lastInsertId();
}

/**
 * Query 6 (03_query.sql): Kalkulasi Jarak Zonasi Haversine & Pemeringkatan Seleksi
 */
function pendaftaran_ranking_by_sekolah_jalur(PDO $pdo, int $sekolahId, string $jalur = 'Zonasi'): array
{
    $orderBy = $jalur === 'Zonasi'
        ? "jarak_km ASC, pd.waktu_daftar ASC"
        : "pd.waktu_daftar ASC";

    $sql = "SELECT pd.pendaftaran_id, pf.nik, pf.nama_lengkap,
                   s.nama_sekolah, pd.jalur_pendaftaran,
                   ROUND(6371 * ACOS(
                       LEAST(1.0, GREATEST(-1.0,
                           COS(RADIANS(s.latitude)) * COS(RADIANS(pd.lat_domisili)) *
                           COS(RADIANS(pd.long_domisili) - RADIANS(s.longitude)) +
                           SIN(RADIANS(s.latitude)) * SIN(RADIANS(pd.lat_domisili))
                       ))
                   ), 2) AS jarak_km,
                   pd.status_berkas, pd.status_seleksi, pd.waktu_daftar
            FROM pendaftaran pd
            JOIN pendaftar pf ON pd.nik = pf.nik
            JOIN sekolah s ON pd.sekolah_id = s.sekolah_id
            WHERE pd.sekolah_id = :sekolah_id
              AND pd.jalur_pendaftaran = :jalur
            ORDER BY {$orderBy}";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':sekolah_id' => $sekolahId,
        ':jalur'      => $jalur,
    ]);
    return $stmt->fetchAll();
}

function pendaftaran_jalankan_seleksi(PDO $pdo, int $sekolahId): array
{
    $pdo->beginTransaction();
    try {
        $summary = ['terseleksi' => 0, 'tidak_lolos' => 0, 'proses' => 0];
        $stmtUpdate = $pdo->prepare(
            "UPDATE pendaftaran SET status_seleksi = :status WHERE pendaftaran_id = :id"
        );

        foreach (JALUR_PENDAFTARAN_LIST as $jalur) {
            $kuota = kuota_get_jumlah($pdo, $sekolahId, $jalur);
            $kandidat = pendaftaran_ranking_by_sekolah_jalur($pdo, $sekolahId, $jalur);

            $diterima = 0;
            foreach ($kandidat as $row) {
                $pid = (int)$row['pendaftaran_id'];
                if ($row['status_berkas'] === 'Ditolak') {
                    $statusBaru = 'Tidak Lolos';
                    $summary['tidak_lolos']++;
                } elseif ($row['status_berkas'] !== 'Terverifikasi') {
                    $statusBaru = 'Proses';
                    $summary['proses']++;
                } else {
                    if ($diterima < $kuota) {
                        $statusBaru = 'Terseleksi';
                        $diterima++;
                        $summary['terseleksi']++;
                    } else {
                        $statusBaru = 'Tidak Lolos';
                        $summary['tidak_lolos']++;
                    }
                }
                $stmtUpdate->execute([
                    ':status' => $statusBaru,
                    ':id'     => $pid,
                ]);
            }
        }

        $pdo->commit();
        return $summary;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}