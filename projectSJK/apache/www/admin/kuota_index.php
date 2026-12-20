<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/sekolah_repo.php';
require_once __DIR__ . '/../repositories/kuota_repo.php';

$user = require_operator();
$pdo = get_db();
$isAdmin = is_admin_dinas();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $sekolahId = (int)($_POST['sekolah_id'] ?? 0);

    if (!$isAdmin && (int)$user['sekolah_id'] !== $sekolahId) {
        set_flash('danger', 'Anda hanya diizinkan mengubah kuota sekolah Anda sendiri.');
        redirect('admin/kuota_index.php');
    }

    $kuotaInput = $_POST['kuota'] ?? [];
    foreach (JALUR_PENDAFTARAN_LIST as $jalur) {
        $jumlah = max(0, (int)($kuotaInput[$jalur] ?? 0));
        kuota_upsert($pdo, $sekolahId, $jalur, $jumlah);
    }

    set_flash('success', 'Kuota jalur pendaftaran berhasil diperbarui.');
    redirect('admin/kuota_index.php' . (isset($_GET['kapanewon']) ? '?kapanewon=' . urlencode((string)$_GET['kapanewon']) : ''));
}

$kapanewonFilter = trim((string)($_GET['kapanewon'] ?? ''));
$onlySekolahId = $isAdmin ? null : (int)$user['sekolah_id'];
$daftarKapanewon = sekolah_kapanewon_list($pdo);
$allKuota = kuota_all_grouped($pdo, null, null, $onlySekolahId);
$dataKuota = $kapanewonFilter !== '' && $isAdmin
    ? kuota_all_grouped($pdo, $kapanewonFilter, null, null)
    : $allKuota;

$totalSleman = 0;
$totalZonasi = 0;
$totalAfirmasi = 0;
$totalPrestasi = 0;
foreach ($allKuota as $row) {
    $k = $row['kuota'] ?? [];
    $totalZonasi += (int)($k['Zonasi'] ?? 0);
    $totalAfirmasi += (int)($k['Afirmasi'] ?? 0);
    $totalPrestasi += (int)($k['Prestasi'] ?? 0);
    $totalSleman += array_sum($k);
}

// Sekolah belum ada pendaftar
$sqlEmpty = "SELECT s.sekolah_id, s.npsn, s.nama_sekolah, s.kapanewon
             FROM sekolah s
             LEFT JOIN pendaftaran pd ON s.sekolah_id = pd.sekolah_id
             WHERE pd.pendaftaran_id IS NULL";
if ($onlySekolahId !== null) {
    $sqlEmpty .= " AND s.sekolah_id = " . $onlySekolahId;
}
$sqlEmpty .= " ORDER BY s.nama_sekolah ASC";
$sekolahKosong = $pdo->query($sqlEmpty)->fetchAll();

$jalurMeta = [
    ['nama' => 'Zonasi', 'desc' => 'Seleksi berdasarkan jarak rumah pada KK ke SMP Negeri tujuan.', 'periode' => '01 - 30 Juni 2026'],
    ['nama' => 'Afirmasi', 'desc' => 'Diperuntukkan bagi calon peserta didik dari keluarga kurang mampu (KIP/PKH) & disabilitas.', 'periode' => '01 - 30 Juni 2026'],
    ['nama' => 'Prestasi', 'desc' => 'Seleksi berdasarkan capaian nilai akademik & sertifikat prestasi non-akademik.', 'periode' => '01 - 30 Juni 2026'],
    ['nama' => 'Perpindahan Orang Tua', 'desc' => 'Bagi siswa yang mengikuti perpindahan tugas orang tua/wali dan anak guru.', 'periode' => '01 - 30 Juni 2026'],
];

render_header('Jalur dan Kuota', [
    'breadcrumb' => 'Jalur dan Kuota',
]);
?>

<div class="admin-page-head">
    <h1>Jalur dan Kuota</h1>
    <p>Kelola informasi 4 jalur pendaftaran resmi serta alokasi kuota daya tampung <?= count($allKuota) ?> SMP Negeri Sleman.</p>
</div>

<div class="admin-kpi-grid admin-kpi-grid--4">
    <div class="admin-kpi-card is-blue">
        <span class="admin-kpi-label">Total Kuota Sleman</span>
        <strong class="admin-kpi-value"><?= number_format($totalSleman, 0, ',', '.') ?></strong>
    </div>
    <div class="admin-kpi-card is-amber">
        <span class="admin-kpi-label">Kuota Zonasi</span>
        <strong class="admin-kpi-value is-white"><?= number_format($totalZonasi, 0, ',', '.') ?></strong>
    </div>
    <div class="admin-kpi-card is-green">
        <span class="admin-kpi-label">Kuota Afirmasi</span>
        <strong class="admin-kpi-value"><?= number_format($totalAfirmasi, 0, ',', '.') ?></strong>
    </div>
    <div class="admin-kpi-card is-red">
        <span class="admin-kpi-label">Kuota Prestasi</span>
        <strong class="admin-kpi-value is-amber-txt"><?= number_format($totalPrestasi, 0, ',', '.') ?></strong>
    </div>
</div>

<section class="admin-table-card">
    <div class="admin-tabs" role="tablist">
        <button type="button" class="admin-tab is-active" data-tab="tab-jalur">Informasi Jalur</button>
        <button type="button" class="admin-tab" data-tab="tab-kuota">Kuota Sekolah</button>
        <button type="button" class="admin-tab" data-tab="tab-kosong">Sekolah Belum Ada Pendaftar</button>
    </div>

    <!-- Tab 1: Informasi Jalur -->
    <div class="admin-tab-panel is-active" id="tab-jalur">
        <div class="table-wrap">
            <table class="table admin-data-table">
                <thead>
                    <tr>
                        <th style="width:55px;">NO</th>
                        <th style="width:185px;">NAMA JALUR</th>
                        <th>DESKRIPSI</th>
                        <th style="width:170px;">PERIODE</th>
                        <th style="width:125px;">STATUS</th>
                        <th style="width:140px;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jalurMeta as $i => $jm): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><strong><?= e($jm['nama']) ?></strong></td>
                            <td><?= e($jm['desc']) ?></td>
                            <td><span class="admin-mono-pill"><?= e($jm['periode']) ?></span></td>
                            <td><span class="admin-status-pill is-success" data-jalur-status="<?= $i ?>"><i></i>Aktif</span></td>
                            <td>
                                <button type="button" class="btn-act btn-act-edit" data-toggle-jalur="<?= $i ?>">Nonaktifkan</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tab 2: Kuota Sekolah -->
    <div class="admin-tab-panel" id="tab-kuota">
        <div class="admin-filter-box" style="margin-bottom:1rem;">
            <?php if ($isAdmin): ?>
                <form method="GET" style="margin:0;">
                    <select name="kapanewon" onchange="this.form.submit()" aria-label="Filter Kapanewon">
                        <option value="">Semua Kapanewon</option>
                        <?php foreach ($daftarKapanewon as $kap): ?>
                            <option value="<?= e($kap) ?>" <?= $kapanewonFilter === $kap ? 'selected' : '' ?>><?= e($kap) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
            <input type="text" id="kuota-search" placeholder="Cari nama sekolah atau NPSN...">
        </div>
        <div class="table-wrap">
            <table class="table admin-data-table">
                <thead>
                    <tr>
                        <th>SEKOLAH</th>
                        <th>KAPANEWON</th>
                        <th style="width:105px;">ZONASI</th>
                        <th style="width:105px;">AFIRMASI</th>
                        <th style="width:105px;">PRESTASI</th>
                        <th style="width:115px;">PERPINDAHAN</th>
                        <th style="width:85px;text-align:center;">TOTAL</th>
                        <th style="width:100px;text-align:right;">SIMPAN</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dataKuota as $row): ?>
                        <?php
                        $sid = (int)$row['sekolah_id'];
                        $tot = array_sum($row['kuota']);
                        ?>
                        <tr class="kuota-row" data-search="<?= e(strtolower($row['nama_sekolah'] . ' ' . $row['npsn'] . ' ' . $row['kapanewon'])) ?>">
                            <form method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="sekolah_id" value="<?= $sid ?>">
                                <td>
                                    <strong class="admin-cell-title"><?= e($row['nama_sekolah']) ?></strong>
                                    <div class="admin-cell-sub">NPSN: <?= e($row['npsn']) ?></div>
                                </td>
                                <td><?= e($row['kapanewon']) ?></td>
                                <?php foreach (JALUR_PENDAFTARAN_LIST as $jalur): ?>
                                    <td>
                                        <input type="number" min="0" name="kuota[<?= e($jalur) ?>]"
                                               value="<?= (int)$row['kuota'][$jalur] ?>"
                                               class="admin-num-input">
                                    </td>
                                <?php endforeach; ?>
                                <td style="text-align:center;"><strong><?= $tot ?></strong></td>
                                <td style="text-align:right;">
                                    <button type="submit" class="btn-act btn-act-detail">Simpan</button>
                                </td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tab 3: Sekolah Belum Ada Pendaftar -->
    <div class="admin-tab-panel" id="tab-kosong">
        <div class="table-wrap">
            <table class="table admin-data-table">
                <thead>
                    <tr>
                        <th style="width:55px;">NO</th>
                        <th style="width:130px;">NPSN</th>
                        <th>NAMA SEKOLAH</th>
                        <th>KAPANEWON</th>
                        <th style="width:160px;">STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sekolahKosong)): ?>
                        <tr><td colspan="5" class="empty-cell">Semua sekolah sudah memiliki pendaftar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($sekolahKosong as $idx => $sk): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td><span class="admin-npsn-pill"><?= e($sk['npsn']) ?></span></td>
                                <td><strong><?= e($sk['nama_sekolah']) ?></strong></td>
                                <td><?= e($sk['kapanewon']) ?></td>
                                <td><span class="admin-status-pill is-warning"><i></i>Belum Ada Pendaftar</span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<script>
(() => {
    const tabs = document.querySelectorAll('.admin-tab');
    const panels = document.querySelectorAll('.admin-tab-panel');
    tabs.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-tab');
            tabs.forEach((t) => t.classList.toggle('is-active', t === btn));
            panels.forEach((p) => p.classList.toggle('is-active', p.id === target));
        });
    });

    const kuotaSearch = document.getElementById('kuota-search');
    const kuotaRows = Array.from(document.querySelectorAll('.kuota-row'));
    if (kuotaSearch) {
        kuotaSearch.addEventListener('input', () => {
            const q = (kuotaSearch.value || '').trim().toLowerCase();
            kuotaRows.forEach((tr) => {
                tr.style.display = (!q || (tr.dataset.search || '').includes(q)) ? '' : 'none';
            });
        });
    }

    document.querySelectorAll('[data-toggle-jalur]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-toggle-jalur');
            const badge = document.querySelector(`[data-jalur-status="${id}"]`);
            if (!badge) return;
            const isActive = badge.classList.contains('is-success');
            if (isActive) {
                badge.classList.remove('is-success');
                badge.classList.add('is-danger');
                badge.innerHTML = '<i></i>Nonaktif';
                btn.textContent = 'Aktifkan';
            } else {
                badge.classList.remove('is-danger');
                badge.classList.add('is-success');
                badge.innerHTML = '<i></i>Aktif';
                btn.textContent = 'Nonaktifkan';
            }
        });
    });
})();
</script>

<?php render_footer(); ?>