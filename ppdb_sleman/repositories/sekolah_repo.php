<?php
declare(strict_types=1);

function sekolah_all(PDO $pdo, ?string $kapanewon = null, ?string $search = null): array
{
    $sql = "SELECT sekolah_id, npsn, nama_sekolah, kapanewon, latitude, longitude
            FROM sekolah
            WHERE 1=1";
    $params = [];

    if ($kapanewon !== null && $kapanewon !== '') {
        $sql .= " AND kapanewon = :kapanewon";
        $params[':kapanewon'] = $kapanewon;
    }

    if ($search !== null && $search !== '') {
        $sql .= " AND (nama_sekolah LIKE :q OR npsn LIKE :q)";
        $params[':q'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY kapanewon ASC, nama_sekolah ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function sekolah_find(PDO $pdo, int $sekolahId): ?array
{
    $stmt = $pdo->prepare("SELECT sekolah_id, npsn, nama_sekolah, kapanewon, latitude, longitude FROM sekolah WHERE sekolah_id = :id");
    $stmt->execute([':id' => $sekolahId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function sekolah_find_by_npsn(PDO $pdo, string $npsn, ?int $excludeId = null): ?array
{
    $sql = "SELECT * FROM sekolah WHERE npsn = :npsn";
    $params = [':npsn' => $npsn];
    if ($excludeId !== null) {
        $sql .= " AND sekolah_id <> :exclude_id";
        $params[':exclude_id'] = $excludeId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

function sekolah_kapanewon_list(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT DISTINCT kapanewon FROM sekolah ORDER BY kapanewon ASC");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Query 3 (03_query.sql): Sekolah yang belum memiliki satu pun pendaftar
 */
function sekolah_tanpa_pendaftar(PDO $pdo): array
{
    $sql = "SELECT s.sekolah_id, s.npsn, s.nama_sekolah, s.kapanewon
            FROM sekolah s
            LEFT JOIN pendaftaran pd ON s.sekolah_id = pd.sekolah_id
            WHERE pd.pendaftaran_id IS NULL
            ORDER BY s.kapanewon ASC, s.nama_sekolah ASC";
    return $pdo->query($sql)->fetchAll();
}

function sekolah_create(PDO $pdo, array $data): int
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO sekolah (npsn, nama_sekolah, kapanewon, latitude, longitude)
             VALUES (:npsn, :nama_sekolah, :kapanewon, :latitude, :longitude)"
        );
        $stmt->execute([
            ':npsn'         => $data['npsn'],
            ':nama_sekolah' => $data['nama_sekolah'],
            ':kapanewon'    => $data['kapanewon'],
            ':latitude'     => $data['latitude'],
            ':longitude'    => $data['longitude'],
        ]);
        $sekolahId = (int)$pdo->lastInsertId();

        $jalurList = ['Zonasi', 'Afirmasi', 'Prestasi', 'Perpindahan Orang Tua'];
        $stmtKuota = $pdo->prepare(
            "INSERT INTO kuota_jalur (sekolah_id, jalur_pendaftaran, jumlah_kuota)
             VALUES (:sekolah_id, :jalur, 0)"
        );
        foreach ($jalurList as $jalur) {
            $stmtKuota->execute([
                ':sekolah_id' => $sekolahId,
                ':jalur'      => $jalur,
            ]);
        }

        $pdo->commit();
        return $sekolahId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function sekolah_update(PDO $pdo, int $sekolahId, array $data): bool
{
    $stmt = $pdo->prepare(
        "UPDATE sekolah
         SET npsn = :npsn,
             nama_sekolah = :nama_sekolah,
             kapanewon = :kapanewon,
             latitude = :latitude,
             longitude = :longitude
         WHERE sekolah_id = :id"
    );
    return $stmt->execute([
        ':npsn'         => $data['npsn'],
        ':nama_sekolah' => $data['nama_sekolah'],
        ':kapanewon'    => $data['kapanewon'],
        ':latitude'     => $data['latitude'],
        ':longitude'    => $data['longitude'],
        ':id'           => $sekolahId,
    ]);
}

function sekolah_delete(PDO $pdo, int $sekolahId): bool
{
    $pdo->beginTransaction();
    try {
        $stmtK = $pdo->prepare("DELETE FROM kuota_jalur WHERE sekolah_id = :id");
        $stmtK->execute([':id' => $sekolahId]);

        $stmtS = $pdo->prepare("DELETE FROM sekolah WHERE sekolah_id = :id");
        $stmtS->execute([':id' => $sekolahId]);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}