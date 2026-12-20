<?php
declare(strict_types=1);

function verifikasi_find_by_pendaftaran(PDO $pdo, int $pendaftaranId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT vk.*, o.nama_operator AS verifikator, o.email AS email_verifikator
         FROM verifikasi_kk vk
         JOIN operator o ON vk.operator_id = o.operator_id
         WHERE vk.pendaftaran_id = :pid"
    );
    $stmt->execute([':pid' => $pendaftaranId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Query 2 (03_query.sql): Hasil pengecekan hierarki KK & operator verifikator
 */
function verifikasi_all(PDO $pdo, ?int $sekolahId = null): array
{
    $sql = "SELECT vk.verifikasi_id, pd.pendaftaran_id, pf.nik, pf.nama_lengkap,
                   s.nama_sekolah, vk.nik_kepala_keluarga, vk.status_hierarki_kk,
                   vk.catatan_verifikasi, vk.waktu_verifikasi,
                   o.nama_operator AS verifikator
            FROM verifikasi_kk vk
            JOIN pendaftaran pd ON vk.pendaftaran_id = pd.pendaftaran_id
            JOIN pendaftar pf ON pd.nik = pf.nik
            JOIN sekolah s ON pd.sekolah_id = s.sekolah_id
            JOIN operator o ON vk.operator_id = o.operator_id
            WHERE 1=1";
    $params = [];

    if ($sekolahId !== null) {
        $sql .= " AND pd.sekolah_id = :sekolah_id";
        $params[':sekolah_id'] = $sekolahId;
    }

    $sql .= " ORDER BY vk.waktu_verifikasi DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function verifikasi_simpan(PDO $pdo, array $data): bool
{
    $pdo->beginTransaction();
    try {
        $stmtVk = $pdo->prepare(
            "INSERT INTO verifikasi_kk (
                pendaftaran_id, operator_id, nik_kepala_keluarga, status_hierarki_kk, catatan_verifikasi, waktu_verifikasi
             ) VALUES (
                :pendaftaran_id, :operator_id, :nik_kk, :status_hierarki, :catatan, NOW()
             )
             ON DUPLICATE KEY UPDATE
                operator_id = VALUES(operator_id),
                nik_kepala_keluarga = VALUES(nik_kepala_keluarga),
                status_hierarki_kk = VALUES(status_hierarki_kk),
                catatan_verifikasi = VALUES(catatan_verifikasi),
                waktu_verifikasi = NOW()"
        );
        $stmtVk->execute([
            ':pendaftaran_id'  => $data['pendaftaran_id'],
            ':operator_id'     => $data['operator_id'],
            ':nik_kk'          => $data['nik_kepala_keluarga'],
            ':status_hierarki' => $data['status_hierarki_kk'],
            ':catatan'         => $data['catatan_verifikasi'] !== '' ? $data['catatan_verifikasi'] : null,
        ]);

        $statusBerkas = $data['status_berkas'];
        if ($statusBerkas === 'Ditolak') {
            $stmtPd = $pdo->prepare(
                "UPDATE pendaftaran
                 SET status_berkas = :status_berkas, status_seleksi = 'Tidak Lolos'
                 WHERE pendaftaran_id = :pid"
            );
        } else {
            $stmtPd = $pdo->prepare(
                "UPDATE pendaftaran
                 SET status_berkas = :status_berkas
                 WHERE pendaftaran_id = :pid"
            );
        }
        $stmtPd->execute([
            ':status_berkas' => $statusBerkas,
            ':pid'           => $data['pendaftaran_id'],
        ]);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}