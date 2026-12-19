<?php
declare(strict_types=1);

function dokumen_by_pendaftaran(PDO $pdo, int $pendaftaranId): array
{
    $stmt = $pdo->prepare(
        "SELECT dokumen_id, pendaftaran_id, jenis_dokumen, file_path, waktu_unggah
         FROM dokumen_persyaratan
         WHERE pendaftaran_id = :pid
         ORDER BY waktu_unggah ASC"
    );
    $stmt->execute([':pid' => $pendaftaranId]);
    return $stmt->fetchAll();
}

function dokumen_find(PDO $pdo, int $dokumenId): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM dokumen_persyaratan WHERE dokumen_id = :id");
    $stmt->execute([':id' => $dokumenId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function dokumen_create(PDO $pdo, int $pendaftaranId, string $jenisDokumen, string $filePath): int
{
    $stmt = $pdo->prepare(
        "INSERT INTO dokumen_persyaratan (pendaftaran_id, jenis_dokumen, file_path)
         VALUES (:pid, :jenis, :path)"
    );
    $stmt->execute([
        ':pid'   => $pendaftaranId,
        ':jenis' => $jenisDokumen,
        ':path'  => $filePath,
    ]);
    return (int)$pdo->lastInsertId();
}

function dokumen_delete(PDO $pdo, int $dokumenId): bool
{
    $stmt = $pdo->prepare("DELETE FROM dokumen_persyaratan WHERE dokumen_id = :id");
    return $stmt->execute([':id' => $dokumenId]);
}

/**
 * Query 4 (03_query.sql): Pendaftaran yang melampirkan > 1 dokumen
 */
function dokumen_rekap_lebih_dari_satu(PDO $pdo): array
{
    $sql = "SELECT pd.pendaftaran_id, pf.nama_lengkap, s.nama_sekolah, COUNT(dp.dokumen_id) AS jumlah_dokumen
            FROM pendaftaran pd
            JOIN pendaftar pf ON pd.nik = pf.nik
            JOIN sekolah s ON pd.sekolah_id = s.sekolah_id
            JOIN dokumen_persyaratan dp ON pd.pendaftaran_id = dp.pendaftaran_id
            GROUP BY pd.pendaftaran_id, pf.nama_lengkap, s.nama_sekolah
            HAVING COUNT(dp.dokumen_id) > 1
            ORDER BY jumlah_dokumen DESC, pd.pendaftaran_id ASC";
    return $pdo->query($sql)->fetchAll();
}