<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/sekolah_repo.php';
require_once __DIR__ . '/../repositories/kuota_repo.php';
require_once __DIR__ . '/../repositories/pendaftaran_repo.php';

$user = require_operator();
$pdo = get_db();
$isAdmin = is_admin_dinas();

if (!$isAdmin) {
$user = require_operator();
$pdo = get_db();
$isAdmin = is_admin_dinas();
$sekolahId = $isAdmin ? 0 : (int)($user['sekolah_id'] ?? 0);
$namaSekolah = (string)($user['nama_sekolah'] ?? 'SMP Negeri Sleman');

$sqlKK = "SELECT pd.pendaftaran_id, pd.nik, pf.nomor_kk, pf.nama_lengkap,
                 pd.sekolah_id, s.nama_sekolah, s.kapanewon,
                 s.latitude AS sekolah_lat, s.longitude AS sekolah_lng,
                 pd.jalur_pendaftaran, pd.lat_domisili, pd.long_domisili,
                 pd.status_berkas, pd.status_seleksi, pd.waktu_daftar,
                 ROUND(6371 * ACOS(
                     LEAST(1.0, GREATEST(-1.0,
                         COS(RADIANS(s.latitude)) * COS(RADIANS(pd.lat_domisili)) *
                         COS(RADIANS(pd.long_domisili) - RADIANS(s.longitude)) +
                         SIN(RADIANS(s.latitude)) * SIN(RADIANS(pd.lat_domisili))
                     ))
                 ), 3) AS jarak_km,
                 COALESCE(kj.jumlah_kuota, 0) AS kuota,
                 vk.nik_kepala_keluarga, vk.status_hierarki_kk, vk.catatan_verifikasi, vk.waktu_verifikasi
          FROM pendaftaran pd
          JOIN pendaftar pf ON pd.nik = pf.nik
          JOIN sekolah s ON pd.sekolah_id = s.sekolah_id
          LEFT JOIN kuota_jalur kj ON kj.sekolah_id = pd.sekolah_id AND kj.jalur_pendaftaran = pd.jalur_pendaftaran
          LEFT JOIN verifikasi_kk vk ON pd.pendaftaran_id = vk.pendaftaran_id
          WHERE 1=1";
$params = [];
if ($sekolahId > 0) {
    $sqlKK .= " AND pd.sekolah_id = :sid";
    $params[':sid'] = $sekolahId;
}
$sqlKK .= " ORDER BY pd.waktu_daftar ASC";
$stmt = $pdo->prepare($sqlKK);
$stmt->execute($params);
$siswaList = $stmt->fetchAll();

// Hitung KPI
$totalSiswa = count($siswaList);
$countKKVerif = 0;
$countMenunggu = 0;
$countTerseleksi = 0;
foreach ($siswaList as $s) {
    if ($s['status_berkas'] === 'Terverifikasi') {
        $countKKVerif++;
    } elseif ($s['status_berkas'] === 'Dalam Verifikasi') {
        $countMenunggu++;
    }
    if ($s['status_seleksi'] === 'Terseleksi') {
        $countTerseleksi++;
    }
}

// Urutkan untuk tabel pemeringkatan jarak
$rankingList = $siswaList;
usort($rankingList, static function (array $a, array $b): int {
    $order = ['Terverifikasi' => 1, 'Dalam Verifikasi' => 2, 'Ditolak' => 3];
    $oa = $order[$a['status_berkas']] ?? 4;
    $ob = $order[$b['status_berkas']] ?? 4;
    if ($oa !== $ob) {
        return $oa <=> $ob;
    }
    $ja = (float)$a['jarak_km'];
    $jb = (float)$b['jarak_km'];
    if (abs($ja - $jb) > 0.00001) {
        return $ja <=> $jb;
    }
    return strcmp((string)$a['waktu_daftar'], (string)$b['waktu_daftar']);
});

$rankCounters = [];
foreach ($rankingList as &$r) {
    if ($r['status_berkas'] === 'Terverifikasi') {
        $key = $r['sekolah_id'] . '|' . $r['jalur_pendaftaran'];
        $rankCounters[$key] = ($rankCounters[$key] ?? 0) + 1;
        $r['rank_label'] = '#' . $rankCounters[$key];
    } else {
        $r['rank_label'] = '-';
    }
}
unset($r);

function fmt_verif_wib(?string $dt): string
{
    if (!$dt) {
        return '-';
    }
    $ts = strtotime($dt);
    if ($ts === false) {
        return $dt;
    }
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $m = $bulan[(int)date('n', $ts)] ?? date('M', $ts);
    return date('j', $ts) . ' ' . $m . ' ' . date('Y, H.i', $ts) . ' WIB';
}

render_header('Verifikasi', [
    'breadcrumb' => 'Verifikasi',
]);
?>

<div class="admin-page-head">
    <div class="admin-eyebrow">&mdash; <?= e(strtoupper($namaSekolah)) ?></div>
    <h1>Data Verifikasi Siswa</h1>
    <p>Daftar hasil verifikasi KK dan verifikasi jarak domisili siswa di sekolah Anda (hanya lihat).</p>
</div>

<div class="admin-info-banner" role="note">
    Data verifikasi KK dan jarak siswa di bawah ini hanya dapat dilihat (tidak dapat diubah oleh Operator Sekolah).
</div>

<div class="admin-kpi-grid admin-kpi-grid--4">
    <div class="admin-kpi-card is-blue">
        <span class="admin-kpi-label">Total Siswa Terdaftar</span>
        <strong class="admin-kpi-value"><?= number_format($totalSiswa, 0, ',', '.') ?></strong>
    </div>
    <div class="admin-kpi-card is-amber">
        <span class="admin-kpi-label">KK Terverifikasi</span>
        <strong class="admin-kpi-value" style="color:#16a34a;"><?= number_format($countKKVerif, 0, ',', '.') ?></strong>
    </div>
    <div class="admin-kpi-card is-green">
        <span class="admin-kpi-label">Menunggu Verifikasi</span>
        <strong class="admin-kpi-value" style="color:#d97706;"><?= number_format($countMenunggu, 0, ',', '.') ?></strong>
    </div>
    <div class="admin-kpi-card is-red">
        <span class="admin-kpi-label">Terseleksi</span>
        <strong class="admin-kpi-value" style="color:#1d4ed8;"><?= number_format($countTerseleksi, 0, ',', '.') ?></strong>
    </div>
</div>

<!-- Tabel 1: Data Verifikasi KK Siswa -->
<section class="admin-table-card" style="margin-bottom:1.5rem;">
    <div class="admin-card-title-row">
        <h2>Data Verifikasi KK Siswa</h2>
        <span class="admin-count-badge">Hanya Lihat</span>
    </div>

    <div class="table-wrap">
        <table class="table admin-data-table">
            <thead>
                <tr>
                    <th style="width:52px;">NO</th>
                    <th>NAMA SISWA &amp; NIK</th>
                    <th>NOMOR KK</th>
                    <th>NIK KEPALA KELUARGA</th>
                    <th>STATUS HIERARKI KK</th>
                    <th>STATUS BERKAS</th>
                    <th>CATATAN &amp; WAKTU</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($siswaList)): ?>
                    <tr><td colspan="7" class="empty-cell">Belum ada data siswa terdaftar di sekolah ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($siswaList as $idx => $s): ?>
                        <?php
                        $hierarki = (string)($s['status_hierarki_kk'] ?? '');
                        $hkClass = $hierarki === ''
                            ? 'is-warning'
                            : (str_starts_with($hierarki, 'Valid') ? 'is-success' : 'is-danger');
                        $hkLabel = $hierarki !== '' ? $hierarki : 'Menunggu Verifikasi';

                        $sbClass = match ($s['status_berkas']) {
                            'Terverifikasi' => 'is-success',
                            'Ditolak'       => 'is-danger',
                            default         => 'is-warning',
                        };
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <strong class="admin-cell-title"><?= e($s['nama_lengkap']) ?></strong>
                                <div class="admin-cell-sub">NIK:<br><?= e($s['nik']) ?></div>
                            </td>
                            <td><span class="admin-mono-pill"><?= e($s['nomor_kk']) ?></span></td>
                            <td>
                                <?php if (!empty($s['nik_kepala_keluarga'])): ?>
                                    <span class="admin-mono-pill"><?= e($s['nik_kepala_keluarga']) ?></span>
                                <?php else: ?>
                                    <span class="admin-cell-sub">Belum diperiksa</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="admin-status-pill <?= $hkClass ?>"><i></i><?= e($hkLabel) ?></span></td>
                            <td><span class="admin-status-pill <?= $sbClass ?>"><i></i><?= e($s['status_berkas']) ?></span></td>
                            <td>
                                <?php if (!empty($s['waktu_verifikasi'])): ?>
                                    <div style="font-size:0.84rem;margin-bottom:0.2rem;"><?= e((string)($s['catatan_verifikasi'] ?: '-')) ?></div>
                                    <div class="admin-cell-sub"><?= e(fmt_verif_wib((string)$s['waktu_verifikasi'])) ?></div>
                                <?php else: ?>
                                    <span class="admin-cell-sub">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Tabel 2: Data Verifikasi Jarak & Hasil Seleksi -->
<section class="admin-table-card">
    <div class="admin-card-title-row">
        <h2>Data Verifikasi Jarak &amp; Hasil Seleksi</h2>
        <select id="vs-jalur-filter" class="admin-compact-select" aria-label="Filter Jalur">
            <option value="">Semua Jalur</option>
            <?php foreach (JALUR_PENDAFTARAN_LIST as $j): ?>
                <option value="<?= e($j) ?>"><?= e($j) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="table-wrap">
        <table class="table admin-data-table">
            <thead>
                <tr>
                    <th style="width:65px;">RANK</th>
                    <th>NAMA PENDAFTAR</th>
                    <th>SEKOLAH &amp; KAPANEWON</th>
                    <th style="width:105px;">JALUR</th>
                    <th style="width:95px;">JARAK (KM)</th>
                    <th style="width:75px;">KUOTA</th>
                    <th style="width:150px;">BERKAS</th>
                    <th style="width:135px;">STATUS SELEKSI</th>
                    <th style="width:96px;">PETA</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rankingList)): ?>
                    <tr><td colspan="9" class="empty-cell">Belum ada data pemeringkatan jarak.</td></tr>
                <?php else: ?>
                    <?php foreach ($rankingList as $r): ?>
                        <?php
                        $sbClass = match ($r['status_berkas']) {
                            'Terverifikasi' => 'is-success',
                            'Ditolak'       => 'is-danger',
                            default         => 'is-warning',
                        };
                        $ssClass = match ($r['status_seleksi']) {
                            'Terseleksi'  => 'is-success',
                            'Tidak Lolos' => 'is-danger',
                            default       => 'is-warning',
                        };
                        $mapUrl = 'https://www.google.com/maps/dir/?api=1&origin='
                            . rawurlencode((string)$r['lat_domisili'] . ',' . (string)$r['long_domisili'])
                            . '&destination='
                            . rawurlencode((string)$r['sekolah_lat'] . ',' . (string)$r['sekolah_lng']);
                        ?>
                        <tr class="vs-rank-row" data-jalur="<?= e($r['jalur_pendaftaran']) ?>">
                            <td><strong><?= e($r['rank_label']) ?></strong></td>
                            <td>
                                <strong class="admin-cell-title"><?= e($r['nama_lengkap']) ?></strong>
                                <div class="admin-cell-sub"><?= e($r['nik']) ?></div>
                            </td>
                            <td>
                                <strong class="admin-cell-title"><?= e($r['nama_sekolah']) ?></strong>
                                <div class="admin-cell-sub"><?= e($r['kapanewon']) ?></div>
                            </td>
                            <td><span class="admin-jalur-pill"><?= e($r['jalur_pendaftaran']) ?></span></td>
                            <td><strong><?= number_format((float)$r['jarak_km'], 3) ?> km</strong></td>
                            <td><?= (int)$r['kuota'] ?></td>
                            <td><span class="admin-status-pill <?= $sbClass ?>"><i></i><?= e($r['status_berkas']) ?></span></td>
                            <td><span class="admin-status-pill <?= $ssClass ?>"><i></i><?= e($r['status_seleksi']) ?></span></td>
                            <td>
                                <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener" class="btn-act btn-act-verif" style="display:inline-block;">Lihat Peta</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
(() => {
    const sel = document.getElementById('vs-jalur-filter');
    const rows = Array.from(document.querySelectorAll('.vs-rank-row'));
    if (!sel) return;
    sel.addEventListener('change', () => {
        const j = sel.value || '';
        rows.forEach((tr) => {
            tr.style.display = (!j || tr.dataset.jalur === j) ? '' : 'none';
        });
    });
})();
</script>

<?php
    render_footer();
    exit;
}



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $targetSekolahId = $isAdmin ? (int)($_POST['sekolah_id'] ?? 0) : (int)$user['sekolah_id'];

    if ($targetSekolahId === 0 && $isAdmin) {
        $allSch = sekolah_all($pdo);
        $total = ['terseleksi' => 0, 'tidak_lolos' => 0, 'proses' => 0];
        foreach ($allSch as $s) {
            $h = pendaftaran_jalankan_seleksi($pdo, (int)$s['sekolah_id']);
            $total['terseleksi'] += $h['terseleksi'];
            $total['tidak_lolos'] += $h['tidak_lolos'];
            $total['proses'] += $h['proses'];
        }
        set_flash(
            'success',
            "Seleksi seluruh sekolah selesai! Terseleksi: {$total['terseleksi']}, Tidak Lolos: {$total['tidak_lolos']}, Masih Proses: {$total['proses']}."
        );
        redirect('admin/seleksi_proses.php');
    }

    if ($targetSekolahId <= 0 || !sekolah_find($pdo, $targetSekolahId)) {
        set_flash('danger', 'Sekolah tujuan tidak valid.');
        redirect('admin/seleksi_proses.php');
    }

    $hasil = pendaftaran_jalankan_seleksi($pdo, $targetSekolahId);
    set_flash(
        'success',
        "Proses seleksi selesai! Terseleksi: {$hasil['terseleksi']}, Tidak Lolos: {$hasil['tidak_lolos']}, Masih Proses: {$hasil['proses']}."
    );
    redirect('admin/seleksi_proses.php?sekolah_id=' . $targetSekolahId);
}

$daftarSekolah = $isAdmin ? sekolah_all($pdo) : [];
$selectedSekolahId = $isAdmin
    ? (int)($_GET['sekolah_id'] ?? 0)
    : (int)$user['sekolah_id'];
$selectedJalur = trim((string)($_GET['jalur'] ?? ''));
if ($selectedJalur !== '' && !in_array($selectedJalur, JALUR_PENDAFTARAN_LIST, true)) {
    $selectedJalur = '';
}

$sqlRank = "SELECT pd.pendaftaran_id, pd.sekolah_id, pf.nik, pf.nama_lengkap,
                   s.nama_sekolah, s.kapanewon, pd.jalur_pendaftaran,
                   ROUND(6371 * ACOS(
                       LEAST(1.0, GREATEST(-1.0,
                           COS(RADIANS(s.latitude)) * COS(RADIANS(pd.lat_domisili)) *
                           COS(RADIANS(pd.long_domisili) - RADIANS(s.longitude)) +
                           SIN(RADIANS(s.latitude)) * SIN(RADIANS(pd.lat_domisili))
                       ))
                   ), 3) AS jarak_km,
                   COALESCE(kj.jumlah_kuota, 0) AS kuota,
                   pd.status_berkas, pd.status_seleksi, pd.waktu_daftar
            FROM pendaftaran pd
            JOIN pendaftar pf ON pd.nik = pf.nik
            JOIN sekolah s ON pd.sekolah_id = s.sekolah_id
            LEFT JOIN kuota_jalur kj ON kj.sekolah_id = pd.sekolah_id AND kj.jalur_pendaftaran = pd.jalur_pendaftaran
            WHERE 1=1";
$params = [];
if ($selectedSekolahId > 0) {
    $sqlRank .= " AND pd.sekolah_id = :sid";
    $params[':sid'] = $selectedSekolahId;
}
if ($selectedJalur !== '') {
    $sqlRank .= " AND pd.jalur_pendaftaran = :jalur";
    $params[':jalur'] = $selectedJalur;
}
$sqlRank .= " ORDER BY
                CASE pd.status_berkas WHEN 'Terverifikasi' THEN 1 WHEN 'Dalam Verifikasi' THEN 2 ELSE 3 END ASC,
                jarak_km ASC, pd.waktu_daftar ASC";

$stmtRank = $pdo->prepare($sqlRank);
$stmtRank->execute($params);
$rankingList = $stmtRank->fetchAll();

$rankCounters = [];
foreach ($rankingList as &$r) {
    if ($r['status_berkas'] === 'Terverifikasi') {
        $key = $r['sekolah_id'] . '|' . $r['jalur_pendaftaran'];
        $rankCounters[$key] = ($rankCounters[$key] ?? 0) + 1;
        $r['rank_label'] = '#' . $rankCounters[$key];
    } else {
        $r['rank_label'] = '-';
    }
}
unset($r);

render_header('Verifikasi & Kalkulasi Jarak', [
    'breadcrumb' => 'Verifikasi & Kalkulasi Jarak',
]);
?>

<div class="admin-page-head">
    <h1>Hasil Kalkulasi Jarak &amp; Pemeringkatan Seleksi</h1>
    <p>Pemeringkatan otomatis berdasarkan status berkas terverifikasi, jarak domisili terdekat, dan kuota jalur.</p>
</div>

<div class="admin-two-col">
    <section class="admin-panel-card">
        <h2>Jalankan Kalkulasi &amp; Seleksi</h2>
        <form method="POST" onsubmit="return confirm('Jalankan pemeringkatan otomatis dan perbarui status seleksi?');" class="admin-modal-form">
            <?= csrf_field() ?>
            <div class="admin-modal-field">
                <label for="sel-sekolah">Cakupan Sekolah</label>
                <?php if ($isAdmin): ?>
                    <select id="sel-sekolah" name="sekolah_id">
                        <option value="0" <?= $selectedSekolahId === 0 ? 'selected' : '' ?>>Seluruh <?= count($daftarSekolah) ?> SMP Negeri Kabupaten Sleman</option>
                        <?php foreach ($daftarSekolah as $s): ?>
                            <option value="<?= (int)$s['sekolah_id'] ?>" <?= $selectedSekolahId === (int)$s['sekolah_id'] ? 'selected' : '' ?>>
                                <?= e($s['nama_sekolah']) ?> (<?= e($s['kapanewon']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input type="text" value="<?= e((string)($user['nama_sekolah'] ?? 'Sekolah Anda')) ?>" disabled>
                    <input type="hidden" name="sekolah_id" value="<?= (int)$user['sekolah_id'] ?>">
                <?php endif; ?>
            </div>

            <div class="admin-modal-field">
                <label for="sel-jalur">Cakupan Jalur</label>
                <select id="sel-jalur" name="jalur_filter">
                    <option value="">Semua Jalur</option>
                    <?php foreach (JALUR_PENDAFTARAN_LIST as $j): ?>
                        <option value="<?= e($j) ?>" <?= $selectedJalur === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary admin-full-btn">Jalankan Seleksi &amp; Perbarui Status</button>
        </form>
    </section>

    <section class="admin-panel-card">
        <h2>Ketentuan Pemeringkatan Seleksi</h2>
        <ol class="admin-rules-list">
            <li><strong>Verifikasi Berkas:</strong> Berkas <span class="admin-inline-code">Ditolak</span> otomatis <span class="admin-inline-code">Tidak Lolos</span>; berkas <span class="admin-inline-code">Dalam Verifikasi</span> tetap <span class="admin-inline-code">Proses</span>.</li>
            <li><strong>Kalkulasi Jarak Domisili:</strong> Menghitung jarak koordinat rumah siswa ke 54 SMP Negeri resmi dalam kilometer.</li>
            <li><strong>Urutan Peringkat:</strong> Diurutkan dari jarak terdekat, kemudian waktu pendaftaran paling awal.</li>
            <li><strong>Pemotongan Kuota Jalur:</strong> Peringkat 1 hingga batas daya tampung ditetapkan <span class="admin-inline-code">Terseleksi</span>.</li>
        </ol>
    </section>
</div>

<section class="admin-table-card">
    <div class="admin-card-title-row">
        <h2>Papan Pemeringkatan &amp; Hasil Seleksi</h2>
    </div>
    <div class="table-wrap">
        <table class="table admin-data-table" id="rank-table">
            <thead>
                <tr>
                    <th style="width:70px;">RANK</th>
                    <th>NAMA PENDAFTAR</th>
                    <th>SEKOLAH &amp; KAPANEWON</th>
                    <th style="width:120px;">JALUR</th>
                    <th style="width:115px;">JARAK (KM)</th>
                    <th style="width:85px;">KUOTA</th>
                    <th style="width:155px;">BERKAS</th>
                    <th style="width:145px;">STATUS SELEKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rankingList)): ?>
                    <tr><td colspan="8" class="empty-cell">Belum ada data pendaftar untuk ditampilkan.</td></tr>
                <?php else: ?>
                    <?php foreach ($rankingList as $r): ?>
                        <?php
                        $sbClass = match ($r['status_berkas']) {
                            'Terverifikasi' => 'is-success',
                            'Ditolak'       => 'is-danger',
                            default         => 'is-warning',
                        };
                        $ssClass = match ($r['status_seleksi']) {
                            'Terseleksi'  => 'is-success',
                            'Tidak Lolos' => 'is-danger',
                            default       => 'is-warning',
                        };
                        ?>
                        <tr class="rank-row"
                            data-sekolah="<?= (int)$r['sekolah_id'] ?>"
                            data-jalur="<?= e($r['jalur_pendaftaran']) ?>">
                            <td><strong><?= e($r['rank_label']) ?></strong></td>
                            <td>
                                <strong class="admin-cell-title"><?= e($r['nama_lengkap']) ?></strong>
                                <div class="admin-cell-sub"><?= e($r['nik']) ?></div>
                            </td>
                            <td>
                                <strong class="admin-cell-title"><?= e($r['nama_sekolah']) ?></strong>
                                <div class="admin-cell-sub"><?= e($r['kapanewon']) ?></div>
                            </td>
                            <td><span class="admin-jalur-pill"><?= e($r['jalur_pendaftaran']) ?></span></td>
                            <td><strong><?= number_format((float)$r['jarak_km'], 3) ?> km</strong></td>
                            <td><?= (int)$r['kuota'] ?></td>
                            <td><span class="admin-status-pill <?= $sbClass ?>"><i></i><?= e($r['status_berkas']) ?></span></td>
                            <td><span class="admin-status-pill <?= $ssClass ?>"><i></i><?= e($r['status_seleksi']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
(() => {
    const schSel = document.getElementById('sel-sekolah');
    const jalSel = document.getElementById('sel-jalur');
    const rows = Array.from(document.querySelectorAll('.rank-row'));

    function filterTable() {
        const sid = schSel ? String(schSel.value || '0') : '0';
        const jal = jalSel ? String(jalSel.value || '') : '';
        rows.forEach((tr) => {
            const okS = sid === '0' || tr.dataset.sekolah === sid;
            const okJ = !jal || tr.dataset.jalur === jal;
            tr.style.display = (okS && okJ) ? '' : 'none';
        });
    }

    if (schSel) schSel.addEventListener('change', filterTable);
    if (jalSel) jalSel.addEventListener('change', filterTable);
})();
</script>

<?php render_footer(); ?>