<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/sekolah_repo.php';

require_admin_dinas();
$pdo = get_db();

$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $editId > 0;
$sekolah = [
    'sekolah_id'   => 0,
    'npsn'         => '',
    'nama_sekolah' => '',
    'kapanewon'    => '',
    'latitude'     => '-7.7160000',
    'longitude'    => '110.3550000',
];

if ($isEdit) {
    $found = sekolah_find($pdo, $editId);
    if (!$found) {
        set_flash('danger', 'Data sekolah tidak ditemukan.');
        redirect('admin/sekolah_index.php');
    }
    $sekolah = $found;
}

$actionUrl = $isEdit ? BASE_URL . '/admin/sekolah_edit.php' : BASE_URL . '/admin/sekolah_tambah.php';
render_header($isEdit ? 'Edit Data Sekolah' : 'Tambah Sekolah Baru');
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold"><?= $isEdit ? 'Edit Data Sekolah' : 'Tambah Sekolah Baru' ?></h5>
                <a href="<?= BASE_URL ?>/admin/sekolah_index.php" class="btn btn-outline-secondary btn-sm">Kembali</a>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= e($actionUrl) ?>">
                    <?= csrf_field() ?>
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="sekolah_id" value="<?= (int)$sekolah['sekolah_id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">NPSN</label>
                        <input type="text" name="npsn" maxlength="20" class="form-control" value="<?= e($sekolah['npsn']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Sekolah</label>
                        <input type="text" name="nama_sekolah" maxlength="150" class="form-control" value="<?= e($sekolah['nama_sekolah']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kapanewon</label>
                        <input type="text" name="kapanewon" maxlength="100" class="form-control" value="<?= e($sekolah['kapanewon']) ?>" required>
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Latitude</label>
                            <input type="text" name="latitude" class="form-control" value="<?= e((string)$sekolah['latitude']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Longitude</label>
                            <input type="text" name="longitude" class="form-control" value="<?= e((string)$sekolah['longitude']) ?>" required>
                        </div>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Sekolah' ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php render_footer(); ?>