<?php
declare(strict_types=1);

function operator_find(PDO $pdo, int $operatorId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT o.operator_id, o.sekolah_id, o.nama_operator, o.email, o.role, s.nama_sekolah
         FROM operator o
         LEFT JOIN sekolah s ON o.sekolah_id = s.sekolah_id
         WHERE o.operator_id = :id"
    );
    $stmt->execute([':id' => $operatorId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function operator_find_by_email(PDO $pdo, string $email): ?array
{
    $stmt = $pdo->prepare(
        "SELECT o.operator_id, o.sekolah_id, o.nama_operator, o.email, o.role, s.nama_sekolah
         FROM operator o
         LEFT JOIN sekolah s ON o.sekolah_id = s.sekolah_id
         WHERE o.email = :email"
    );
    $stmt->execute([':email' => $email]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function operator_all(PDO $pdo): array
{
    $sql = "SELECT o.operator_id, o.sekolah_id, o.nama_operator, o.email, o.role, s.nama_sekolah
            FROM operator o
            LEFT JOIN sekolah s ON o.sekolah_id = s.sekolah_id
            ORDER BY o.operator_id ASC";
    return $pdo->query($sql)->fetchAll();
}

function operator_create(PDO $pdo, array $data): int
{
    $stmt = $pdo->prepare(
        "INSERT INTO operator (sekolah_id, nama_operator, email, role)
         VALUES (:sekolah_id, :nama_operator, :email, :role)"
    );
    $stmt->execute([
        ':sekolah_id'    => $data['sekolah_id'],
        ':nama_operator' => $data['nama_operator'],
        ':email'         => $data['email'],
        ':role'          => $data['role'],
    ]);
    return (int)$pdo->lastInsertId();
}

function operator_update(PDO $pdo, int $operatorId, array $data): bool
{
    $stmt = $pdo->prepare(
        "UPDATE operator
         SET sekolah_id = :sekolah_id,
             nama_operator = :nama_operator,
             email = :email,
             role = :role
         WHERE operator_id = :id"
    );
    return $stmt->execute([
        ':sekolah_id'    => $data['sekolah_id'],
        ':nama_operator' => $data['nama_operator'],
        ':email'         => $data['email'],
        ':role'          => $data['role'],
        ':id'            => $operatorId,
    ]);
}

function operator_delete(PDO $pdo, int $operatorId): bool
{
    $stmt = $pdo->prepare("DELETE FROM operator WHERE operator_id = :id");
    return $stmt->execute([':id' => $operatorId]);
}