<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/sekolah_repo.php';

$daftarSekolah = get_all_sekolah($pdo);
$status = $_GET['status'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Sekolah - PPDB Sleman</title>
</head>
<body>
    <h1>Daftar Sekolah Tujuan (PPDB Sleman)</h1>

    <?php if ($status === 'ditambah'): ?>
        <p style="color: green;">Data sekolah berhasil ditambahkan.</p>
    <?php elseif ($status === 'diubah'): ?>
        <p style="color: green;">Data sekolah berhasil diperbarui.</p>
    <?php elseif ($status === 'dihapus'): ?>
        <p style="color: green;">Data sekolah berhasil dihapus.</p>
    <?php elseif ($status === 'gagal_hapus'): ?>
        <p style="color: red;">Data sekolah gagal dihapus (pastikan tidak terhubung dengan data lain).</p>
    <?php endif; ?>

    <p><a href="sekolah_tambah.php">+ Tambah Sekolah</a></p>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>NPSN</th>
                <th>Nama Sekolah</th>
                <th>Kapanewon</th>
                <th>Latitude</th>
                <th>Longitude</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($daftarSekolah)): ?>
                <tr><td colspan="7">Belum ada data sekolah.</td></tr>
            <?php else: ?>
                <?php foreach ($daftarSekolah as $s): ?>
                    <tr>
                        <td><?= e((string)$s['sekolah_id']) ?></td>
                        <td><?= e($s['npsn']) ?></td>
                        <td><?= e($s['nama_sekolah']) ?></td>
                        <td><?= e($s['kapanewon']) ?></td>
                        <td><?= e((string)$s['latitude']) ?></td>
                        <td><?= e((string)$s['longitude']) ?></td>
                        <td>
                            <a href="sekolah_edit.php?id=<?= e((string)$s['sekolah_id']) ?>">Edit</a>
                            <form action="sekolah_hapus.php" method="post" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus sekolah ini?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="sekolah_id" value="<?= e((string)$s['sekolah_id']) ?>">
                                <button type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>