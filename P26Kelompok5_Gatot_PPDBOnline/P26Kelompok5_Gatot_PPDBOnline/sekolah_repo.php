<?php
declare(strict_types=1);

function get_all_sekolah(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT sekolah_id, npsn, nama_sekolah, kapanewon, latitude, longitude
         FROM sekolah
         ORDER BY sekolah_id ASC'
    );
    return $stmt->fetchAll();
}

function find_sekolah_by_id(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT sekolah_id, npsn, nama_sekolah, kapanewon, latitude, longitude
         FROM sekolah
         WHERE sekolah_id = :id'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function is_npsn_exists(PDO $pdo, string $npsn, ?int $excludeId = null): bool
{
    if ($excludeId !== null) {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM sekolah WHERE npsn = :npsn AND sekolah_id != :id LIMIT 1'
        );
        $stmt->execute([':npsn' => $npsn, ':id' => $excludeId]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM sekolah WHERE npsn = :npsn LIMIT 1'
        );
        $stmt->execute([':npsn' => $npsn]);
    }
    return (bool) $stmt->fetchColumn();
}

function insert_sekolah(PDO $pdo, array $data): bool
{
    $stmt = $pdo->prepare(
        'INSERT INTO sekolah (npsn, nama_sekolah, kapanewon, latitude, longitude)
         VALUES (:npsn, :nama_sekolah, :kapanewon, :latitude, :longitude)'
    );
    return $stmt->execute([
        ':npsn'         => $data['npsn'],
        ':nama_sekolah' => $data['nama_sekolah'],
        ':kapanewon'    => $data['kapanewon'],
        ':latitude'     => $data['latitude'],
        ':longitude'    => $data['longitude'],
    ]);
}

function update_sekolah(PDO $pdo, int $id, array $data): bool
{
    $stmt = $pdo->prepare(
        'UPDATE sekolah
         SET npsn = :npsn,
             nama_sekolah = :nama_sekolah,
             kapanewon = :kapanewon,
             latitude = :latitude,
             longitude = :longitude
         WHERE sekolah_id = :id'
    );
    return $stmt->execute([
        ':id'           => $id,
        ':npsn'         => $data['npsn'],
        ':nama_sekolah' => $data['nama_sekolah'],
        ':kapanewon'    => $data['kapanewon'],
        ':latitude'     => $data['latitude'],
        ':longitude'    => $data['longitude'],
    ]);
}

function delete_sekolah(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare(
        'DELETE FROM sekolah
         WHERE sekolah_id = :id'
    );
    return $stmt->execute([':id' => $id]);
}