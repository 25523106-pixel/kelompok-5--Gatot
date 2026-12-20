<?php
declare(strict_types=1);

const JALUR_PENDAFTARAN_LIST = [
    'Zonasi',
    'Afirmasi',
    'Prestasi',
    'Perpindahan Orang Tua',
];

function kuota_by_sekolah(PDO $pdo, int $sekolahId): array
{
    $stmt = $pdo->prepare(
        "SELECT kuota_id, sekolah_id, jalur_pendaftaran, jumlah_kuota
         FROM kuota_jalur
         WHERE sekolah_id = :sekolah_id"
    );
    $stmt->execute([':sekolah_id' => $sekolahId]);
    $rows = $stmt->fetchAll();

    $result = [];
    foreach (JALUR_PENDAFTARAN_LIST as $jalur) {
        $result[$jalur] = 0;
    }
    foreach ($rows as $r) {
        $result[$r['jalur_pendaftaran']] = (int)$r['jumlah_kuota'];
    }
    return $result;
}

function kuota_get_jumlah(PDO $pdo, int $sekolahId, string $jalur): int
{
    $stmt = $pdo->prepare(
        "SELECT jumlah_kuota FROM kuota_jalur
         WHERE sekolah_id = :sekolah_id AND jalur_pendaftaran = :jalur"
    );
    $stmt->execute([
        ':sekolah_id' => $sekolahId,
        ':jalur'      => $jalur,
    ]);
    $val = $stmt->fetchColumn();
    return $val !== false ? (int)$val : 0;
}

function kuota_upsert(PDO $pdo, int $sekolahId, string $jalur, int $jumlahKuota): bool
{
    if (!in_array($jalur, JALUR_PENDAFTARAN_LIST, true)) {
        throw new InvalidArgumentException('Jalur pendaftaran tidak valid.');
    }
    if ($jumlahKuota < 0) {
        throw new InvalidArgumentException('Jumlah kuota tidak boleh negatif.');
    }

    $stmt = $pdo->prepare(
        "INSERT INTO kuota_jalur (sekolah_id, jalur_pendaftaran, jumlah_kuota)
         VALUES (:sekolah_id, :jalur, :jumlah)
         ON DUPLICATE KEY UPDATE jumlah_kuota = VALUES(jumlah_kuota)"
    );
    return $stmt->execute([
        ':sekolah_id' => $sekolahId,
        ':jalur'      => $jalur,
        ':jumlah'     => $jumlahKuota,
    ]);
}

function kuota_all_grouped(PDO $pdo, ?string $kapanewon = null, ?string $search = null, ?int $onlySekolahId = null): array
{
    $sql = "SELECT s.sekolah_id, s.npsn, s.nama_sekolah, s.kapanewon, s.latitude, s.longitude,
                   COUNT(DISTINCT pd.pendaftaran_id) AS total_pendaftar
            FROM sekolah s
            LEFT JOIN pendaftaran pd ON s.sekolah_id = pd.sekolah_id
            WHERE 1=1";
    $params = [];

    if ($onlySekolahId !== null) {
        $sql .= " AND s.sekolah_id = :sekolah_id";
        $params[':sekolah_id'] = $onlySekolahId;
    }
    if ($kapanewon !== null && $kapanewon !== '') {
        $sql .= " AND s.kapanewon = :kapanewon";
        $params[':kapanewon'] = $kapanewon;
    }
    if ($search !== null && $search !== '') {
        $sql .= " AND (s.nama_sekolah LIKE :q OR s.npsn LIKE :q)";
        $params[':q'] = '%' . $search . '%';
    }

    $sql .= " GROUP BY s.sekolah_id, s.npsn, s.nama_sekolah, s.kapanewon, s.latitude, s.longitude
              ORDER BY s.kapanewon ASC, s.nama_sekolah ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $schools = $stmt->fetchAll();

    if (empty($schools)) {
        return [];
    }

    $kuotaRows = $pdo->query("SELECT sekolah_id, jalur_pendaftaran, jumlah_kuota FROM kuota_jalur")->fetchAll();
    $kuotaMap = [];
    foreach ($kuotaRows as $kr) {
        $sid = (int)$kr['sekolah_id'];
        $kuotaMap[$sid][$kr['jalur_pendaftaran']] = (int)$kr['jumlah_kuota'];
    }

    foreach ($schools as &$s) {
        $sid = (int)$s['sekolah_id'];
        $s['kuota'] = [];
        foreach (JALUR_PENDAFTARAN_LIST as $jalur) {
            $s['kuota'][$jalur] = $kuotaMap[$sid][$jalur] ?? 0;
        }
    }
    unset($s);

    return $schools;
}