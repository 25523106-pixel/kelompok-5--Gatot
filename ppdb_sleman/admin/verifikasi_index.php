<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/sekolah_repo.php';
require_once __DIR__ . '/../repositories/kuota_repo.php';
require_once __DIR__ . '/../repositories/pendaftar_repo.php';
require_once __DIR__ . '/../repositories/pendaftaran_repo.php';
require_once __DIR__ . '/../repositories/dokumen_repo.php';
require_once __DIR__ . '/../repositories/verifikasi_repo.php';

$user = require_operator();
$pdo = get_db();
$isAdmin = is_admin_dinas();
$operatorSekolahId = (int)($user['sekolah_id'] ?? 0);
$namaSekolah = (string)($user['nama_sekolah'] ?? 'SMP Negeri Sleman');

// Tambah & Daftarkan Siswa Baru oleh Operator Sekolah
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_student') {
    verify_csrf();
    $nik = preg_replace('/\D+/', '', (string)($_POST['nik'] ?? ''));
    $kk = preg_replace('/\D+/', '', (string)($_POST['nomor_kk'] ?? ''));
    $nama = trim((string)($_POST['nama_lengkap'] ?? ''));
    $password = (string)($_POST['password'] ?? 'password123');
    $jalur = trim((string)($_POST['jalur_pendaftaran'] ?? 'Zonasi'));
    $lat = (float)($_POST['lat_domisili'] ?? -7.716);
    $lng = (float)($_POST['long_domisili'] ?? 110.355);
    $targetSekolahId = $isAdmin ? (int)($_POST['sekolah_id'] ?? $operatorSekolahId) : $operatorSekolahId;

    if (strlen($nik) !== 16 || strlen($kk) !== 16 || $nama === '') {
        set_flash('danger', 'NIK (16 digit), Nomor KK (16 digit), dan Nama Lengkap wajib diisi dengan benar.');
        redirect('admin/verifikasi_index.php');
    }
    if (!in_array($jalur, JALUR_PENDAFTARAN_LIST, true)) {
        $jalur = 'Zonasi';
    }
    if ($targetSekolahId <= 0) {
        set_flash('danger', 'Sekolah tujuan tidak valid.');
        redirect('admin/verifikasi_index.php');
    }

    try {
        $pdo->beginTransaction();
        if (!pendaftar_find_by_nik($pdo, $nik)) {
            $hash = password_hash($password !== '' ? $password : 'password123', PASSWORD_DEFAULT);
            $stmtPf = $pdo->prepare(
                "INSERT INTO pendaftar (nik, nomor_kk, nama_lengkap, password_hash)
                 VALUES (:nik, :kk, :nama, :hash)"
            );
            $stmtPf->execute([
                ':nik'  => $nik,
                ':kk'   => $kk,
                ':nama' => $nama,
                ':hash' => $hash,
            ]);
        }
        if (pendaftaran_find_by_nik($pdo, $nik)) {
            $pdo->rollBack();
            set_flash('warning', "Siswa dengan NIK {$nik} sudah terdaftar.");
            redirect('admin/verifikasi_index.php');
        }
        pendaftaran_create($pdo, [
            'nik'               => $nik,
            'sekolah_id'        => $targetSekolahId,
            'jalur_pendaftaran' => $jalur,
            'lat_domisili'      => $lat,
            'long_domisili'     => $lng,
        ]);
        $pdo->commit();
        set_flash('success', "Siswa {$nama} berhasil ditambahkan dan didaftarkan!");
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Gagal mendaftarkan siswa: ' . $ex->getMessage());
    }
    redirect('admin/verifikasi_index.php');
}

$filters = [
    'sekolah_id' => $isAdmin ? 0 : $operatorSekolahId,
];
$allPendaftaranList = pendaftaran_all($pdo, $filters);
$riwayatVerifikasi = $isAdmin ? array_slice(verifikasi_all($pdo, null), 0, 20) : [];
$ownSchool = !$isAdmin && $operatorSekolahId > 0 ? sekolah_find($pdo, $operatorSekolahId) : null;

// Ambil jumlah berkas per pendaftaran dengan 1 query ringan (GROUP BY)
$docCounts = [];
$cntRows = $pdo->query("SELECT pendaftaran_id, COUNT(*) AS jml FROM dokumen_persyaratan GROUP BY pendaftaran_id")->fetchAll();
foreach ($cntRows as $cr) {
    $docCounts[(int)$cr['pendaftaran_id']] = (int)$cr['jml'];
}

$totalPendaftar = count($allPendaftaranList);
$countMenunggu = 0;
$countTerverifikasi = 0;
$countDitolak = 0;
$countTerseleksi = 0;
foreach ($allPendaftaranList as $pd) {
    if ($pd['status_berkas'] === 'Dalam Verifikasi') {
        $countMenunggu++;
    } elseif ($pd['status_berkas'] === 'Terverifikasi') {
        $countTerverifikasi++;
    } elseif ($pd['status_berkas'] === 'Ditolak') {
        $countDitolak++;
    }
    if ($pd['status_seleksi'] === 'Terseleksi') {
        $countTerseleksi++;
    }
}

// Filter & pagination server-side (hanya kirim 10 baris + 10 modal ke browser agar super cepat)
$filterQ = trim((string)($_GET['q'] ?? ''));
$filterJalur = trim((string)($_GET['jalur'] ?? ''));
$filterStatus = trim((string)($_GET['status'] ?? ''));
$filterDocs = trim((string)($_GET['docs'] ?? ''));

$filteredList = array_values(array_filter($allPendaftaranList, function (array $pd) use ($filterQ, $filterJalur, $filterStatus, $filterDocs, $docCounts): bool {
    if ($filterJalur !== '' && (string)$pd['jalur_pendaftaran'] !== $filterJalur) {
        return false;
    }
    if ($filterStatus !== '' && (string)$pd['status_berkas'] !== $filterStatus) {
        return false;
    }
    $hasDocs = ($docCounts[(int)$pd['pendaftaran_id']] ?? 0) > 0;
    if ($filterDocs === 'lengkap' && !$hasDocs) {
        return false;
    }
    if ($filterDocs === 'kosong' && $hasDocs) {
        return false;
    }
    if ($filterQ !== '') {
        $hay = strtolower($pd['nama_lengkap'] . ' ' . $pd['nik'] . ' ' . $pd['nomor_kk'] . ' ' . $pd['nama_sekolah']);
        if (!str_contains($hay, strtolower($filterQ))) {
            return false;
        }
    }
    return true;
}));

$perPage = 10;
$totalFiltered = count($filteredList);
$totalPages = max(1, (int)ceil($totalFiltered / $perPage));
$currentPage = max(1, min($totalPages, (int)($_GET['p'] ?? 1)));
$offset = ($currentPage - 1) * $perPage;
$pendaftaranList = array_slice($filteredList, $offset, $perPage);

// Ambil detail berkas HANYA untuk 10 siswa di halaman aktif
$docsByPid = [];
if (!empty($pendaftaranList)) {
    $ids = array_map(static fn(array $r): int => (int)$r['pendaftaran_id'], $pendaftaranList);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmtDocs = $pdo->prepare("SELECT * FROM dokumen_persyaratan WHERE pendaftaran_id IN ($placeholders) ORDER BY waktu_unggah ASC");
    $stmtDocs->execute($ids);
    foreach ($stmtDocs->fetchAll() as $d) {
        $docsByPid[(int)$d['pendaftaran_id']][] = $d;
    }
}

$buildPageUrl = static function (int $pg) use ($filterQ, $filterJalur, $filterStatus, $filterDocs): string {
    $params = array_filter([
        'q'      => $filterQ,
        'jalur'  => $filterJalur,
        'status' => $filterStatus,
        'docs'   => $filterDocs,
        'p'      => $pg > 1 ? $pg : null,
    ], static fn($v): bool => $v !== null && $v !== '');
    return BASE_URL . '/admin/verifikasi_index.php' . ($params ? '?' . http_build_query($params) : '');
};

$topActionHtml = $isAdmin
    ? '<a href="' . e(BASE_URL . '/admin/seleksi_proses.php') . '" class="btn btn-sm btn-primary admin-top-cta">Verifikasi &amp; Kalkulasi &rarr;</a>'
    : '<button type="button" class="btn btn-sm btn-primary admin-top-cta" data-bs-toggle="modal" data-bs-target="#modalTambahSiswa">+ Tambah &amp; Daftarkan Siswa</button>';

render_header('Data Pendaftaran', [
    'breadcrumb' => 'Data Pendaftaran',
    'top_action_html' => $topActionHtml,
]);

function fmt_wib(string $dt): string
{
    $ts = strtotime($dt);
    if ($ts === false) {
        return $dt;
    }
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $m = $bulan[(int)date('n', $ts)] ?? date('M', $ts);
    return date('j', $ts) . ' ' . $m . ' ' . date('Y, H.i', $ts) . ' WIB';
}
?>

<div class="admin-page-head">
    <div class="admin-eyebrow">&mdash; <?= $isAdmin ? 'ADMIN DINAS PENDIDIKAN SLEMAN' : e(strtoupper($namaSekolah)) ?></div>
    <h1><?= $isAdmin ? 'Data Pendaftaran &amp; Verifikasi KK' : 'Data Pendaftaran' ?></h1>
    <p><?= $isAdmin
        ? 'Kelola data pendaftar seluruh SMP Negeri Sleman dan lakukan verifikasi hierarki KK.'
        : 'Tambah data siswa, buat akun baru, dan daftarkan calon siswa ke ' . e($namaSekolah) . '.' ?></p>
</div>

<div class="admin-kpi-grid admin-kpi-grid--5">
    <div class="admin-kpi-card is-blue">
        <span class="admin-kpi-label">Total Pendaftar</span>
        <strong class="admin-kpi-value"><?= number_format($totalPendaftar, 0, ',', '.') ?></strong>
    </div>
    <div class="admin-kpi-card is-amber">
        <span class="admin-kpi-label">Menunggu Verifikasi</span>
        <strong class="admin-kpi-value"><?= number_format($countMenunggu, 0, ',', '.') ?></strong>
    </div>
    <div class="admin-kpi-card is-green">
        <span class="admin-kpi-label">Terverifikasi</span>
        <strong class="admin-kpi-value"><?= number_format($countTerverifikasi, 0, ',', '.') ?></strong>
    </div>
    <div class="admin-kpi-card is-red">
        <span class="admin-kpi-label">Ditolak</span>
        <strong class="admin-kpi-value"><?= number_format($countDitolak, 0, ',', '.') ?></strong>
    </div>
    <div class="admin-kpi-card is-indigo">
        <span class="admin-kpi-label">Terseleksi</span>
        <strong class="admin-kpi-value"><?= number_format($countTerseleksi, 0, ',', '.') ?></strong>
    </div>
</div>

<section class="admin-table-card" style="margin-bottom:1.5rem;">
    <form method="GET" action="<?= e(BASE_URL . '/admin/verifikasi_index.php') ?>" class="admin-filter-box admin-filter-box--4" id="verif-filter-form">
        <input type="text" name="q" id="verif-q" value="<?= e($filterQ) ?>" placeholder="Cari nama calon siswa, NIK, atau sekolah...">
        <select name="jalur" id="verif-jalur" aria-label="Filter Jalur" onchange="this.form.submit()">
            <option value="">Semua Jalur</option>
            <?php foreach (JALUR_PENDAFTARAN_LIST as $j): ?>
                <option value="<?= e($j) ?>" <?= $filterJalur === $j ? 'selected' : '' ?>><?= e($j) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" id="verif-status" aria-label="Filter Status Berkas" onchange="this.form.submit()">
            <option value="">Semua Status Berkas</option>
            <option value="Dalam Verifikasi" <?= $filterStatus === 'Dalam Verifikasi' ? 'selected' : '' ?>>Dalam Verifikasi</option>
            <option value="Terverifikasi" <?= $filterStatus === 'Terverifikasi' ? 'selected' : '' ?>>Terverifikasi</option>
            <option value="Ditolak" <?= $filterStatus === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
        </select>
        <select name="docs" id="verif-docs" aria-label="Filter Kelengkapan Berkas" onchange="this.form.submit()">
            <option value="">Semua Kelengkapan</option>
            <option value="lengkap" <?= $filterDocs === 'lengkap' ? 'selected' : '' ?>>Sudah Unggah Berkas</option>
            <option value="kosong" <?= $filterDocs === 'kosong' ? 'selected' : '' ?>>Belum Ada Berkas</option>
        </select>
    </form>

    <div class="table-wrap">
        <table class="table admin-data-table">
            <thead>
                <tr>
                    <th style="width:52px;">NO</th>
                    <th>NAMA LENGKAP &amp; NIK</th>
                    <th>NOMOR KK</th>
                    <th>SEKOLAH &amp; JALUR</th>
                    <th style="width:92px;">JARAK</th>
                    <th style="width:<?= $isAdmin ? '195px' : '240px' ?>;">BERKAS &amp; SELEKSI</th>
                    <th style="width:<?= $isAdmin ? '140px' : '125px' ?>;">AKSI</th>
                </tr>
            </thead>
            <tbody id="verif-tbody">
                <?php if (empty($pendaftaranList)): ?>
                    <tr><td colspan="7" class="empty-cell">Belum ada data pendaftar.</td></tr>
                <?php else: ?>
                    <?php foreach ($pendaftaranList as $idx => $pd): ?>
                        <?php
                        $pid = (int)$pd['pendaftaran_id'];
                        $berkas = $docsByPid[$pid] ?? [];
                        $sbClass = match ($pd['status_berkas']) {
                            'Terverifikasi' => 'is-success',
                            'Ditolak'       => 'is-danger',
                            default         => 'is-warning',
                        };
                        $ssClass = match ($pd['status_seleksi']) {
                            'Terseleksi'  => 'is-success',
                            'Tidak Lolos' => 'is-danger',
                            default       => 'is-warning',
                        };
                        $searchText = strtolower($pd['nama_lengkap'] . ' ' . $pd['nik'] . ' ' . $pd['nomor_kk'] . ' ' . $pd['nama_sekolah']);
                        ?>
                        <tr class="verif-row"
                            data-search="<?= e($searchText) ?>"
                            data-jalur="<?= e($pd['jalur_pendaftaran']) ?>"
                            data-status="<?= e($pd['status_berkas']) ?>"
                            data-docs="<?= empty($berkas) ? 'kosong' : 'lengkap' ?>">
                            <td><?= $offset + $idx + 1 ?></td>
                            <td>
                                <strong class="admin-cell-title"><?= e($pd['nama_lengkap']) ?></strong>
                                <div class="admin-cell-sub">NIK: <?= e($pd['nik']) ?></div>
                            </td>
                            <td><span class="admin-mono-pill"><?= e($pd['nomor_kk']) ?></span></td>
                            <td>
                                <strong class="admin-cell-title"><?= e($pd['nama_sekolah']) ?></strong>
                                <div style="margin-top:0.3rem;"><span class="admin-jalur-pill"><?= e($pd['jalur_pendaftaran']) ?></span></div>
                            </td>
                            <td><strong><?= number_format((float)$pd['jarak_km'], 2) ?> km</strong></td>
                            <td>
                                <div class="<?= $isAdmin ? 'admin-pill-stack' : 'admin-pill-row' ?>">
                                    <span class="admin-status-pill <?= $sbClass ?>"><i></i><?= e($pd['status_berkas']) ?></span>
                                    <span class="admin-status-pill <?= $ssClass ?>"><i></i><?= e($pd['status_seleksi']) ?></span>
                                </div>
                            </td>
                            <td>
                                <button type="button" class="btn-act btn-act-verif" data-bs-toggle="modal" data-bs-target="#modalVerif<?= $pid ?>">
                                    <?= $isAdmin ? 'Detail &amp; Verifikasi' : 'Lihat Detail' ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalFiltered > 0): ?>
    <div class="admin-pagination" id="admin-verif-pagination">
        <?php if ($currentPage > 1): ?>
            <a class="admin-page-btn" href="<?= e($buildPageUrl($currentPage - 1)) ?>">&larr;</a>
        <?php else: ?>
            <button type="button" class="admin-page-btn" disabled>&larr;</button>
        <?php endif; ?>

        <?php
        $pages = [];
        if ($totalPages <= 7) {
            for ($pg = 1; $pg <= $totalPages; $pg++) $pages[] = $pg;
        } else {
            $pages[] = 1;
            if ($currentPage <= 4) {
                for ($pg = 2; $pg <= 5; $pg++) $pages[] = $pg;
                $pages[] = '...';
            } elseif ($currentPage >= $totalPages - 3) {
                $pages[] = '...';
                for ($pg = $totalPages - 4; $pg <= $totalPages - 1; $pg++) $pages[] = $pg;
            } else {
                $pages[] = '...';
                for ($pg = $currentPage - 1; $pg <= $currentPage + 1; $pg++) $pages[] = $pg;
                $pages[] = '...';
            }
            $pages[] = $totalPages;
        }
        foreach ($pages as $pg):
            if ($pg === '...'): ?>
                <span class="admin-page-btn" style="pointer-events:none;opacity:0.6;">&hellip;</span>
            <?php else: ?>
                <a class="admin-page-btn <?= $pg === $currentPage ? 'is-active' : '' ?>" href="<?= e($buildPageUrl($pg)) ?>"><?= $pg ?></a>
            <?php endif;
        endforeach; ?>

        <?php if ($currentPage < $totalPages): ?>
            <a class="admin-page-btn" href="<?= e($buildPageUrl($currentPage + 1)) ?>">&rarr;</a>
        <?php else: ?>
            <button type="button" class="admin-page-btn" disabled>&rarr;</button>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</section>

<?php if (!$isAdmin): ?>
<!-- Modal Tambah & Daftarkan Siswa -->
<div class="modal fade" id="modalTambahSiswa" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content admin-modal-content">
            <form method="POST" action="<?= e(BASE_URL . '/admin/verifikasi_index.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_student">
                <div class="modal-header admin-modal-header">
                    <h5 class="modal-title fw-bold">Tambah &amp; Daftarkan Siswa Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="admin-modal-field mb-3">
                        <label>Nama Lengkap Siswa</label>
                        <input type="text" name="nama_lengkap" required placeholder="Contoh: Raka Pratama">
                    </div>
                    <div class="admin-two-col-inner mb-3">
                        <div class="admin-modal-field">
                            <label>NIK (16 Digit)</label>
                            <input type="text" name="nik" maxlength="16" pattern="\d{16}" required placeholder="340401xxxxxxxxxx">
                        </div>
                        <div class="admin-modal-field">
                            <label>Nomor KK (16 Digit)</label>
                            <input type="text" name="nomor_kk" maxlength="16" pattern="\d{16}" required placeholder="34040199xxxxxxxx">
                        </div>
                    </div>
                    <div class="admin-two-col-inner mb-3">
                        <div class="admin-modal-field">
                            <label>Jalur Pendaftaran</label>
                            <select name="jalur_pendaftaran" required>
                                <?php foreach (JALUR_PENDAFTARAN_LIST as $j): ?>
                                    <option value="<?= e($j) ?>"><?= e($j) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="admin-modal-field">
                            <label>Password Awal Akun</label>
                            <input type="text" name="password" value="password123" required>
                        </div>
                    </div>
                    <div class="admin-two-col-inner mb-0">
                        <div class="admin-modal-field">
                            <label>Latitude Domisili</label>
                            <input type="number" step="0.0000001" name="lat_domisili" value="<?= e((string)($ownSchool['latitude'] ?? '-7.7160000')) ?>" required>
                        </div>
                        <div class="admin-modal-field">
                            <label>Longitude Domisili</label>
                            <input type="number" step="0.0000001" name="long_domisili" value="<?= e((string)($ownSchool['longitude'] ?? '110.3550000')) ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer admin-modal-footer">
                    <button type="button" class="btn btn-sm admin-top-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan &amp; Daftarkan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php foreach ($pendaftaranList as $pd): ?>
    <?php
    $pid = (int)$pd['pendaftaran_id'];
    $berkas = $docsByPid[$pid] ?? [];
    ?>
    <div class="modal fade" id="modalVerif<?= $pid ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content admin-modal-content">
                <?php if ($isAdmin): ?>
                    <form method="POST" action="<?= e(BASE_URL . '/admin/verifikasi_proses.php') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="pendaftaran_id" value="<?= $pid ?>">
                        <div class="modal-header admin-modal-header">
                            <h5 class="modal-title fw-bold">Verifikasi KK &mdash; <?= e($pd['nama_lengkap']) ?></h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="admin-modal-docs mb-3">
                                <div class="admin-modal-docs-label">Dokumen Terlampir (<?= count($berkas) ?>)</div>
                                <?php if (empty($berkas)): ?>
                                    <div class="small text-danger">Siswa belum mengunggah dokumen persyaratan.</div>
                                <?php else: ?>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach ($berkas as $b): ?>
                                            <a href="<?= e(BASE_URL . $b['file_path']) ?>" target="_blank" class="admin-doc-link">
                                                <?= e($b['jenis_dokumen']) ?> &nearr;
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="admin-modal-field mb-3">
                                <label>NIK Kepala Keluarga (16 Digit)</label>
                                <input type="text" name="nik_kepala_keluarga" maxlength="16" pattern="\d{16}"
                                       value="<?= e($pd['nik_kepala_keluarga'] ?? '') ?>"
                                       placeholder="34040111xxxxxxxx" required>
                            </div>
                            <div class="admin-modal-field mb-3">
                                <label>Status Hierarki KK</label>
                                <select name="status_hierarki_kk" required>
                                    <?php
                                    $hierarkiOps = [
                                        'Valid - Anak Kandung',
                                        'Valid - Famili Lain (> 1 Tahun)',
                                        'Tidak Valid - Famili Lain',
                                        'Tidak Valid - Dokumen Tidak Sesuai',
                                    ];
                                    foreach ($hierarkiOps as $ho):
                                    ?>
                                        <option value="<?= e($ho) ?>" <?= ($pd['status_hierarki_kk'] ?? '') === $ho ? 'selected' : '' ?>>
                                            <?= e($ho) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="admin-modal-field mb-3">
                                <label>Keputusan Status Berkas</label>
                                <select name="status_berkas" required>
                                    <option value="Terverifikasi" <?= $pd['status_berkas'] === 'Terverifikasi' ? 'selected' : '' ?>>Terverifikasi (Memenuhi Syarat)</option>
                                    <option value="Ditolak" <?= $pd['status_berkas'] === 'Ditolak' ? 'selected' : '' ?>>Ditolak (Tidak Memenuhi Syarat)</option>
                                    <option value="Dalam Verifikasi" <?= $pd['status_berkas'] === 'Dalam Verifikasi' ? 'selected' : '' ?>>Dalam Verifikasi</option>
                                </select>
                            </div>
                            <div class="admin-modal-field mb-0">
                                <label>Catatan Verifikasi (Opsional)</label>
                                <textarea name="catatan_verifikasi" rows="2" placeholder="Contoh: Data KK sesuai Dukcapil"><?= e($pd['catatan_verifikasi'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <div class="modal-footer admin-modal-footer">
                            <button type="button" class="btn btn-sm admin-top-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-sm btn-primary">Simpan Hasil Verifikasi</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="modal-header admin-modal-header">
                        <h5 class="modal-title fw-bold">Detail Pendaftar &mdash; <?= e($pd['nama_lengkap']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <dl class="detail-list" style="margin-bottom:1rem;">
                            <dt>NIK</dt><dd><span class="admin-mono-pill"><?= e($pd['nik']) ?></span></dd>
                            <dt>Nomor KK</dt><dd><span class="admin-mono-pill"><?= e($pd['nomor_kk']) ?></span></dd>
                            <dt>Sekolah Tujuan</dt><dd><?= e($pd['nama_sekolah']) ?></dd>
                            <dt>Jalur</dt><dd><span class="admin-jalur-pill"><?= e($pd['jalur_pendaftaran']) ?></span></dd>
                            <dt>Jarak Domisili</dt><dd><strong><?= number_format((float)$pd['jarak_km'], 3) ?> km</strong></dd>
                            <dt>Status Berkas</dt><dd><?= e($pd['status_berkas']) ?></dd>
                            <dt>Status Seleksi</dt><dd><?= e($pd['status_seleksi']) ?></dd>
                        </dl>
                        <div class="admin-modal-docs mb-0">
                            <div class="admin-modal-docs-label">Dokumen Terlampir (<?= count($berkas) ?>)</div>
                            <?php if (empty($berkas)): ?>
                                <div class="small text-danger">Siswa belum mengunggah dokumen persyaratan.</div>
                            <?php else: ?>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php foreach ($berkas as $b): ?>
                                        <a href="<?= e(BASE_URL . $b['file_path']) ?>" target="_blank" class="admin-doc-link">
                                            <?= e($b['jenis_dokumen']) ?> &nearr;
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer admin-modal-footer">
                        <button type="button" class="btn btn-sm admin-top-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php if ($isAdmin): ?>
<section class="admin-table-card">
    <div class="admin-card-title-row">
        <h2>Riwayat Verifikasi Hierarki KK</h2>
    </div>
    <div class="table-wrap">
        <table class="table admin-data-table">
            <thead>
                <tr>
                    <th>SISWA</th>
                    <th>SEKOLAH</th>
                    <th>NIK KEPALA KELUARGA</th>
                    <th>STATUS HIERARKI KK</th>
                    <th>VERIFIKATOR</th>
                    <th>WAKTU</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatVerifikasi)): ?>
                    <tr><td colspan="6" class="empty-cell">Belum ada riwayat verifikasi KK.</td></tr>
                <?php else: ?>
                    <?php foreach ($riwayatVerifikasi as $rv): ?>
                        <?php $isValid = str_starts_with((string)$rv['status_hierarki_kk'], 'Valid'); ?>
                        <tr>
                            <td><strong><?= e($rv['nama_lengkap']) ?></strong></td>
                            <td><?= e($rv['nama_sekolah']) ?></td>
                            <td><span class="admin-mono-pill"><?= e($rv['nik_kepala_keluarga']) ?></span></td>
                            <td>
                                <span class="admin-status-pill <?= $isValid ? 'is-success' : 'is-danger' ?>">
                                    <i></i><?= e($rv['status_hierarki_kk']) ?>
                                </span>
                            </td>
                            <td><?= e($rv['verifikator']) ?></td>
                            <td class="admin-cell-sub" style="font-size:0.84rem;"><?= e(fmt_wib((string)$rv['waktu_verifikasi'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<script>
(() => {
    const SCROLL_KEY = 'verif_pagination_scroll_y';
    const savedY = sessionStorage.getItem(SCROLL_KEY);
    if (savedY !== null) {
        sessionStorage.removeItem(SCROLL_KEY);
        const y = Number(savedY);
        if (!Number.isNaN(y) && y > 0) {
            requestAnimationFrame(() => window.scrollTo({ top: y, behavior: 'instant' }));
        }
    }

    document.querySelectorAll('#admin-verif-pagination a.admin-page-btn').forEach((link) => {
        link.addEventListener('click', () => {
            sessionStorage.setItem(SCROLL_KEY, String(window.scrollY));
        });
    });

    const form = document.getElementById('verif-filter-form');
    const qInput = document.getElementById('verif-q');
    if (!form || !qInput) return;
    let t = null;
    qInput.addEventListener('input', () => {
        clearTimeout(t);
        t = setTimeout(() => form.submit(), 450);
    });
})();
</script>

<?php render_footer(); ?>