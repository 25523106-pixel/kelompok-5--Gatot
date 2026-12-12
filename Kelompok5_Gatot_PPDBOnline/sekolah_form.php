<form method="post">
    <?= csrf_field() ?>

    <div style="margin-bottom: 12px;">
        <label for="npsn">NPSN (8 digit)</label><br>
        <input type="text" id="npsn" name="npsn" maxlength="20" value="<?= e($old['npsn'] ?? '') ?>">
        <?php if (!empty($errors['npsn'])): ?>
            <div style="color: red;"><?= e($errors['npsn']) ?></div>
        <?php endif; ?>
    </div>

    <div style="margin-bottom: 12px;">
        <label for="nama_sekolah">Nama Sekolah</label><br>
        <input type="text" id="nama_sekolah" name="nama_sekolah" maxlength="150" value="<?= e($old['nama_sekolah'] ?? '') ?>">
        <?php if (!empty($errors['nama_sekolah'])): ?>
            <div style="color: red;"><?= e($errors['nama_sekolah']) ?></div>
        <?php endif; ?>
    </div>

    <div style="margin-bottom: 12px;">
        <label for="kapanewon">Kapanewon</label><br>
        <input type="text" id="kapanewon" name="kapanewon" maxlength="100" value="<?= e($old['kapanewon'] ?? '') ?>">
        <?php if (!empty($errors['kapanewon'])): ?>
            <div style="color: red;"><?= e($errors['kapanewon']) ?></div>
        <?php endif; ?>
    </div>

    <div style="margin-bottom: 12px;">
        <label for="latitude">Latitude (-90 s.d. 90)</label><br>
        <input type="text" id="latitude" name="latitude" placeholder="-7.7161230" value="<?= e((string)($old['latitude'] ?? '')) ?>">
        <?php if (!empty($errors['latitude'])): ?>
            <div style="color: red;"><?= e($errors['latitude']) ?></div>
        <?php endif; ?>
    </div>

    <div style="margin-bottom: 12px;">
        <label for="longitude">Longitude (-180 s.d. 180)</label><br>
        <input type="text" id="longitude" name="longitude" placeholder="110.3554320" value="<?= e((string)($old['longitude'] ?? '')) ?>">
        <?php if (!empty($errors['longitude'])): ?>
            <div style="color: red;"><?= e($errors['longitude']) ?></div>
        <?php endif; ?>
    </div>

    <button type="submit"><?= e($submitLabel ?? 'Simpan') ?></button>
    <a href="sekolah_index.php">Batal</a>
</form>