<?php
declare(strict_types=1);

function pendaftar_find_by_nik(PDO $pdo, string $nik): ?array
{
    $stmt = $pdo->prepare(
        "SELECT nik, nomor_kk, nama_lengkap, password_hash, tanggal_daftar
         FROM pendaftar
         WHERE nik = :nik"
    );
    $stmt->execute([':nik' => $nik]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function pendaftar_exists(PDO $pdo, string $nik): bool
{
    return pendaftar_find_by_nik($pdo, $nik) !== null;
}

function pendaftar_create(PDO $pdo, array $data): bool
{
    $stmt = $pdo->prepare(
        "INSERT INTO pendaftar (nik, nomor_kk, nama_lengkap, password_hash)
         VALUES (:nik, :nomor_kk, :nama_lengkap, :password_hash)"
    );
    return $stmt->execute([
        ':nik'           => $data['nik'],
        ':nomor_kk'      => $data['nomor_kk'],
        ':nama_lengkap'  => $data['nama_lengkap'],
        ':password_hash' => $data['password_hash'],
    ]);
}