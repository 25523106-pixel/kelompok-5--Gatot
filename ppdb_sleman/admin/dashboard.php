<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/sekolah_repo.php';
require_once __DIR__ . '/../repositories/kuota_repo.php';
require_once __DIR__ . '/../repositories/pendaftaran_repo.php';
require_once __DIR__ . '/../repositories/operator_repo.php';

$pageMode = (string)($_GET['page'] ?? '');
if ($pageMode === 'operator') {
$user = require_operator();
$pdo = get_db();
$isAdmin = is_admin_dinas();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (!$isAdmin) {
        set_flash('danger', 'Hanya Admin Dinas Pendidikan yang dapat mengelola akun operator.');
        redirect('admin/dashboard.php?page=operator');
    }

    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'create' || $action === 'update') {
        $operatorId = (int)($_POST['operator_id'] ?? 0);
        $namaOperator = trim((string)($_POST['nama_operator'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $role = trim((string)($_POST['role'] ?? 'operator_sekolah'));
        $sekolahIdRaw = trim((string)($_POST['sekolah_id'] ?? ''));
        $sekolahId = $role === 'admin_dinas' || $sekolahIdRaw === '' ? null : (int)$sekolahIdRaw;

        if ($namaOperator === '' || $email === '') {
            set_flash('danger', 'Nama operator dan email wajib diisi.');
            redirect('admin/dashboard.php?page=operator');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Format email operator tidak valid.');
            redirect('admin/dashboard.php?page=operator');
        }
        if (!in_array($role, ['operator_sekolah', 'admin_dinas'], true)) {
            set_flash('danger', 'Peran operator tidak valid.');
            redirect('admin/dashboard.php?page=operator');
        }
        if ($role === 'operator_sekolah' && ($sekolahId === null || $sekolahId <= 0)) {
            set_flash('danger', 'Operator sekolah wajib dipilih sekolah tugasnya.');
            redirect('admin/dashboard.php?page=operator');
        }

        try {
            $payload = [
                'sekolah_id'    => $sekolahId,
                'nama_operator' => $namaOperator,
                'email'         => $email,
                'role'          => $role,
            ];
            if ($action === 'create') {
                operator_create($pdo, $payload);
                set_flash('success', "Akun operator {$namaOperator} berhasil dibuat.");
            } else {
                if ($operatorId <= 0) {
                    set_flash('danger', 'ID operator tidak valid.');
                    redirect('admin/dashboard.php?page=operator');
                }
                operator_update($pdo, $operatorId, $payload);
                set_flash('success', "Data operator {$namaOperator} berhasil diperbarui.");
            }
        } catch (PDOException $ex) {
            if ((string)$ex->getCode() === '23000') {
                set_flash('danger', "Email {$email} sudah digunakan oleh akun operator lain.");
            } else {
                set_flash('danger', 'Gagal menyimpan data operator: ' . $ex->getMessage());
            }
        }
        redirect('admin/dashboard.php?page=operator');
    }

    if ($action === 'delete') {
        $operatorId = (int)($_POST['operator_id'] ?? 0);
        if ($operatorId <= 0) {
            set_flash('danger', 'ID operator tidak valid.');
            redirect('admin/dashboard.php?page=operator');
        }
        if ($operatorId === (int)($user['operator_id'] ?? 0)) {
            set_flash('warning', 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.');
            redirect('admin/dashboard.php?page=operator');
        }
        try {
            operator_delete($pdo, $operatorId);
            set_flash('success', 'Akun operator berhasil dinonaktifkan.');
        } catch (PDOException $ex) {
            if ((string)$ex->getCode() === '23000') {
                set_flash('warning', 'Operator tidak dapat dihapus karena masih memiliki riwayat verifikasi KK.');
            } else {
                set_flash('danger', 'Gagal menonaktifkan operator: ' . $ex->getMessage());
            }
        }
        redirect('admin/dashboard.php?page=operator');
    }
}

$operatorList = operator_all($pdo);
$sekolahList = sekolah_all($pdo);
$jumlahOperatorSekolah = 0;
foreach ($operatorList as $op) {
    if (($op['role'] ?? '') === 'operator_sekolah') {
        $jumlahOperatorSekolah++;
    }
}

$topActionHtml = $isAdmin
    ? '<button type="button" class="btn btn-sm btn-primary admin-top-cta" id="btn-open-create-op">+ Buat Akun Operator</button>'
    : '';

render_header('Data Operator', [
    'breadcrumb' => 'Data Operator',
    'top_action_html' => $topActionHtml,
]);
?>

<div class="admin-page-head">
    <h1>Data Operator</h1>
    <p>Pengelolaan akun <?= $jumlahOperatorSekolah ?> operator sekolah SMP Negeri dan Admin Dinas Pendidikan Kabupaten Sleman.</p>
</div>

<section class="admin-table-card">
    <div class="admin-filter-box admin-filter-box--single">
        <input type="text" id="admin-op-q" placeholder="Cari nama operator, email, atau sekolah..." aria-label="Cari operator">
    </div>

    <div class="table-wrap">
        <table class="table admin-data-table">
            <thead>
                <tr>
                    <th style="width:60px;">NO</th>
                    <th>NAMA OPERATOR</th>
                    <th>EMAIL</th>
                    <th>SEKOLAH</th>
                    <th style="width:130px;">STATUS</th>
                    <th style="width:205px;">AKSI</th>
                </tr>
            </thead>
            <tbody id="admin-op-tbody">
                <tr><td colspan="6" class="empty-cell">Memuat data operator...</td></tr>
            </tbody>
        </table>
    </div>

    <div class="admin-pagination" id="admin-op-pagination"></div>
</section>

<?php if ($isAdmin): ?>
<!-- Modal Tambah / Edit Operator -->
<div class="modal-backdrop" id="admin-op-modal" role="dialog" aria-modal="true" aria-labelledby="op-modal-title">
    <div class="modal-box">
        <div class="card-head-row" style="margin-bottom:1rem;">
            <h2 id="op-modal-title" style="margin:0;font-size:1.2rem;">Buat Akun Operator</h2>
            <button type="button" class="btn btn-xs btn-ghost" id="op-modal-close" aria-label="Tutup">Tutup &times;</button>
        </div>
        <form method="POST" action="<?= e(BASE_URL . '/admin/dashboard.php?page=operator') ?>" id="op-form" class="admin-modal-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" id="op-action" value="create">
            <input type="hidden" name="operator_id" id="op-id" value="">

            <div class="admin-modal-field">
                <label for="op-nama">Nama Operator</label>
                <input type="text" id="op-nama" name="nama_operator" required placeholder="Contoh: Ahmad Fauzi">
            </div>

            <div class="admin-modal-field">
                <label for="op-email">Email Kedinasan</label>
                <input type="email" id="op-email" name="email" required placeholder="contoh@slemankab.go.id">
            </div>

            <div class="admin-modal-field">
                <label for="op-role">Peran</label>
                <select id="op-role" name="role" required>
                    <option value="operator_sekolah">Operator Sekolah</option>
                    <option value="admin_dinas">Admin Dinas Pendidikan</option>
                </select>
            </div>

            <div class="admin-modal-field" id="op-sekolah-wrap">
                <label for="op-sekolah">Sekolah Tugas</label>
                <select id="op-sekolah" name="sekolah_id">
                    <option value="">-- Pilih Sekolah --</option>
                    <?php foreach ($sekolahList as $s): ?>
                        <option value="<?= (int)$s['sekolah_id'] ?>"><?= e((string)$s['nama_sekolah']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="admin-modal-actions">
                <button type="button" class="btn btn-sm btn-ghost" id="op-modal-cancel">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary" id="op-modal-submit">Simpan Operator</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
(() => {
    const ALL_OPERATORS = <?= json_encode(array_values($operatorList), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
    const CURRENT_OP_ID = <?= (int)($user['operator_id'] ?? 0) ?>;
    const BASE_URL = <?= json_encode(BASE_URL) ?>;
    const CSRF_HTML = <?= json_encode(csrf_field()) ?>;
    const PER_PAGE = 10;

    let currentPage = 1;
    let filtered = ALL_OPERATORS.slice();

    const qInput = document.getElementById('admin-op-q');
    const tbody = document.getElementById('admin-op-tbody');
    const pager = document.getElementById('admin-op-pagination');

    const modal = document.getElementById('admin-op-modal');
    const openCreateBtn = document.getElementById('btn-open-create-op');
    const modalClose = document.getElementById('op-modal-close');
    const modalCancel = document.getElementById('op-modal-cancel');
    const modalTitle = document.getElementById('op-modal-title');
    const modalSubmit = document.getElementById('op-modal-submit');
    const formAction = document.getElementById('op-action');
    const formId = document.getElementById('op-id');
    const formNama = document.getElementById('op-nama');
    const formEmail = document.getElementById('op-email');
    const formRole = document.getElementById('op-role');
    const formSekolah = document.getElementById('op-sekolah');
    const sekolahWrap = document.getElementById('op-sekolah-wrap');

    function esc(v) {
        return String(v ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function syncRoleField() {
        if (!formRole || !sekolahWrap || !formSekolah) return;
        const isDinas = formRole.value === 'admin_dinas';
        sekolahWrap.style.display = isDinas ? 'none' : 'flex';
        formSekolah.required = !isDinas;
        if (isDinas) formSekolah.value = '';
    }

    function openCreateModal() {
        if (!modal) return;
        modalTitle.textContent = 'Buat Akun Operator';
        modalSubmit.textContent = 'Buat Akun';
        formAction.value = 'create';
        formId.value = '';
        formNama.value = '';
        formEmail.value = '';
        formRole.value = 'operator_sekolah';
        formSekolah.value = '';
        syncRoleField();
        modal.classList.add('is-open');
    }

    function openEditModal(op) {
        if (!modal || !op) return;
        modalTitle.textContent = 'Edit Data Operator';
        modalSubmit.textContent = 'Simpan Perubahan';
        formAction.value = 'update';
        formId.value = String(op.operator_id);
        formNama.value = op.nama_operator || '';
        formEmail.value = op.email || '';
        formRole.value = op.role || 'operator_sekolah';
        formSekolah.value = op.sekolah_id ? String(op.sekolah_id) : '';
        syncRoleField();
        modal.classList.add('is-open');
    }

    function applyFilter() {
        const q = (qInput.value || '').trim().toLowerCase();
        filtered = ALL_OPERATORS.filter((op) => {
            const sekolahLabel = op.nama_sekolah || (op.role === 'admin_dinas' ? 'Dinas Pendidikan Kab. Sleman' : '');
            if (!q) return true;
            return String(op.nama_operator || '').toLowerCase().includes(q)
                || String(op.email || '').toLowerCase().includes(q)
                || String(sekolahLabel).toLowerCase().includes(q);
        });
        currentPage = 1;
        render();
    }

    function render() {
        const totalPages = Math.max(1, Math.ceil(filtered.length / PER_PAGE));
        if (currentPage > totalPages) currentPage = totalPages;
        const start = (currentPage - 1) * PER_PAGE;
        const rows = filtered.slice(start, start + PER_PAGE);

        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="empty-cell">Tidak ada data operator yang sesuai pencarian.</td></tr>';
        } else {
            tbody.innerHTML = rows.map((op, idx) => {
                const no = start + idx + 1;
                const sekolahLabel = op.nama_sekolah
                    ? op.nama_sekolah
                    : (op.role === 'admin_dinas' ? 'Dinas Pendidikan Kab. Sleman' : '-');
                const isSelf = Number(op.operator_id) === CURRENT_OP_ID;
                const actions = IS_ADMIN
                    ? `
                        <div class="admin-action-group">
                            <button type="button" class="btn-act btn-act-edit" data-edit="${op.operator_id}">Edit</button>
                            ${isSelf
                                ? '<span class="btn-act btn-act-disabled" title="Akun sedang digunakan">Nonaktif</span>'
                                : `<form method="POST" action="${BASE_URL}/admin/dashboard.php?page=operator" onsubmit="return confirm('Nonaktifkan akun operator ${esc(op.nama_operator)}?');" style="display:inline;">
                                    ${CSRF_HTML}
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="operator_id" value="${Number(op.operator_id)}">
                                    <button type="submit" class="btn-act btn-act-delete">Nonaktif</button>
                                </form>`}
                        </div>`
                    : `<span class="admin-muted-text">Hanya Baca</span>`;

                return `
                    <tr>
                        <td>${no}</td>
                        <td><strong>${esc(op.nama_operator)}</strong></td>
                        <td><span class="admin-email-pill">${esc(op.email)}</span></td>
                        <td>${esc(sekolahLabel)}</td>
                        <td><span class="admin-status-active"><i class="dot-active"></i>Aktif</span></td>
                        <td>${actions}</td>
                    </tr>`;
            }).join('');

            tbody.querySelectorAll('[data-edit]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = Number(btn.getAttribute('data-edit'));
                    const op = ALL_OPERATORS.find((x) => Number(x.operator_id) === id);
                    openEditModal(op);
                });
            });
        }

        let pagerHtml = `<button type="button" class="admin-page-btn" data-pg="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''}>&larr;</button>`;
        for (let p = 1; p <= totalPages; p++) {
            pagerHtml += `<button type="button" class="admin-page-btn ${p === currentPage ? 'is-active' : ''}" data-pg="${p}">${p}</button>`;
        }
        pagerHtml += `<button type="button" class="admin-page-btn" data-pg="${currentPage + 1}" ${currentPage >= totalPages ? 'disabled' : ''}>&rarr;</button>`;
        pager.innerHTML = pagerHtml;

        pager.querySelectorAll('[data-pg]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = Number(btn.getAttribute('data-pg'));
                if (target >= 1 && target <= totalPages) {
                    currentPage = target;
                    render();
                }
            });
        });
    }

    if (qInput) qInput.addEventListener('input', applyFilter);
    if (formRole) formRole.addEventListener('change', syncRoleField);
    if (openCreateBtn) openCreateBtn.addEventListener('click', openCreateModal);
    if (modalClose && modal) modalClose.addEventListener('click', () => modal.classList.remove('is-open'));
    if (modalCancel && modal) modalCancel.addEventListener('click', () => modal.classList.remove('is-open'));
    if (modal) {
        modal.addEventListener('click', (ev) => {
            if (ev.target === modal) modal.classList.remove('is-open');
        });
    }
    document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape' && modal) modal.classList.remove('is-open');
    });

    applyFilter();
})();
</script>

<?php
    render_footer();
    exit;
}

if ($pageMode === 'jadwal') {
$user = require_operator();
$pdoBeranda = get_db();

function default_beranda_data(): array
{
    return [
        'beranda' => [
            'label_status'          => 'Pendaftaran Tahun Ajaran 2026/2027 Dibuka',
            'judul_utama'           => 'Penerimaan Peserta Didik Baru Kabupaten Sleman',
            'deskripsi_singkat'     => 'Mari wujudkan masa depan pendidikan yang lebih baik melalui PPDB Online untuk seluruh 54 SMP Negeri di 17 Kapanewon.',
            'ringkasan_jadwal'      => '16 – 20 Juni 2026 • Pendaftaran & Verifikasi',
            'ringkasan_pengumuman'  => 'Hasil seleksi sementara telah diumumkan',
        ],
        'tahapan' => [
            [
                'id'         => 1,
                'nama'       => 'Pendaftaran Akun Siswa',
                'tanggal'    => '16 – 18 Juni 2026',
                'status'     => 'Aktif',
                'keterangan' => 'Calon siswa atau operator sekolah membuat akun menggunakan NIK dan Nomor KK.',
            ],
            [
                'id'         => 2,
                'nama'       => 'Pilih Sekolah & Unggah Berkas',
                'tanggal'    => '16 – 19 Juni 2026',
                'status'     => 'Aktif',
                'keterangan' => 'Memilih SMP Negeri tujuan, jalur pendaftaran, titik domisili, serta unggah berkas persyaratan.',
            ],
            [
                'id'         => 3,
                'nama'       => 'Verifikasi KK & Jarak Domisili',
                'tanggal'    => '17 – 20 Juni 2026',
                'status'     => 'Aktif',
                'keterangan' => 'Pengecekan kesesuaian berkas, hierarki KK, dan jarak rumah ke sekolah tujuan.',
            ],
            [
                'id'         => 4,
                'nama'       => 'Pengumuman Hasil Seleksi',
                'tanggal'    => '22 Juni 2026',
                'status'     => 'Aktif',
                'keterangan' => 'Hasil pemeringkatan seluruh jalur diumumkan secara terbuka melalui beranda PPDB.',
            ],
            [
                'id'         => 5,
                'nama'       => 'Daftar Ulang Siswa Diterima',
                'tanggal'    => '23 – 25 Juni 2026',
                'status'     => 'Mendatang',
                'keterangan' => 'Siswa yang lolos seleksi melakukan daftar ulang di SMP Negeri tujuan masing-masing.',
            ],
        ],
    ];
}

function ensure_beranda_table(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS pengaturan_beranda (
            kunci VARCHAR(50) PRIMARY KEY,
            nilai LONGTEXT NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}

function load_beranda_data(PDO $pdo): array
{
    try {
        ensure_beranda_table($pdo);
        $stmt = $pdo->prepare('SELECT nilai FROM pengaturan_beranda WHERE kunci = ? LIMIT 1');
        $stmt->execute(['beranda_jadwal']);
        $raw = $stmt->fetchColumn();
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded) && isset($decoded['beranda'], $decoded['tahapan'])) {
            return $decoded;
        }
    } catch (Throwable $e) {
        // fallback ke default bila tabel belum bisa dibuat
    }
    return default_beranda_data();
}

function save_beranda_data(PDO $pdo, array $data): void
{
    ensure_beranda_table($pdo);
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $stmt = $pdo->prepare(
        'INSERT INTO pengaturan_beranda (kunci, nilai) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
    );
    $stmt->execute(['beranda_jadwal', $json]);
}

$data = load_beranda_data($pdoBeranda);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'reset_default') {
        $data = default_beranda_data();
        save_beranda_data($pdoBeranda, $data);
        set_flash('success', 'Pengaturan jadwal dan tampilan beranda dikembalikan ke default.');
        redirect('admin/dashboard.php?page=jadwal');
    }

    if ($action === 'save_beranda') {
        $data['beranda'] = [
            'label_status'         => trim((string)($_POST['label_status'] ?? '')),
            'judul_utama'          => trim((string)($_POST['judul_utama'] ?? '')),
            'deskripsi_singkat'    => trim((string)($_POST['deskripsi_singkat'] ?? '')),
            'ringkasan_jadwal'     => trim((string)($_POST['ringkasan_jadwal'] ?? '')),
            'ringkasan_pengumuman' => trim((string)($_POST['ringkasan_pengumuman'] ?? '')),
        ];
        save_beranda_data($pdoBeranda, $data);
        set_flash('success', 'Informasi utama beranda berhasil disimpan.');
        redirect('admin/dashboard.php?page=jadwal');
    }

    if ($action === 'save_tahap') {
        $id = (int)($_POST['tahap_id'] ?? 0);
        $nama = trim((string)($_POST['nama_tahapan'] ?? ''));
        $tanggal = trim((string)($_POST['tanggal'] ?? ''));
        $status = trim((string)($_POST['status'] ?? 'Aktif'));
        $keterangan = trim((string)($_POST['keterangan'] ?? ''));

        if ($nama === '' || $tanggal === '') {
            set_flash('danger', 'Nama tahapan dan tanggal pelaksanaan wajib diisi.');
            redirect('admin/dashboard.php?page=jadwal');
        }
        if (!in_array($status, ['Aktif', 'Mendatang', 'Selesai'], true)) {
            $status = 'Aktif';
        }

        if ($id > 0) {
            foreach ($data['tahapan'] as &$t) {
                if ((int)$t['id'] === $id) {
                    $t['nama'] = $nama;
                    $t['tanggal'] = $tanggal;
                    $t['status'] = $status;
                    $t['keterangan'] = $keterangan;
                    break;
                }
            }
            unset($t);
            set_flash('success', "Tahapan \"{$nama}\" berhasil diperbarui.");
        } else {
            $maxId = 0;
            foreach ($data['tahapan'] as $t) {
                $maxId = max($maxId, (int)$t['id']);
            }
            $data['tahapan'][] = [
                'id'         => $maxId + 1,
                'nama'       => $nama,
                'tanggal'    => $tanggal,
                'status'     => $status,
                'keterangan' => $keterangan,
            ];
            set_flash('success', "Tahapan \"{$nama}\" berhasil ditambahkan.");
        }

        save_beranda_data($pdoBeranda, $data);
        redirect('admin/dashboard.php?page=jadwal');
    }

    if ($action === 'delete_tahap') {
        $id = (int)($_POST['tahap_id'] ?? 0);
        $data['tahapan'] = array_values(array_filter(
            $data['tahapan'],
            static fn (array $t): bool => (int)$t['id'] !== $id
        ));
        save_beranda_data($pdoBeranda, $data);
        set_flash('success', 'Tahapan jadwal berhasil dihapus.');
        redirect('admin/dashboard.php?page=jadwal');
    }
}

$beranda = $data['beranda'];
$tahapan = $data['tahapan'];

$topActionHtml = '<form method="POST" style="display:inline;" onsubmit="return confirm(\'Kembalikan semua pengaturan ke default?\');">'
    . csrf_field()
    . '<input type="hidden" name="action" value="reset_default">'
    . '<button type="submit" class="btn btn-sm admin-top-secondary">Reset Default</button>'
    . '</form>';

render_header('Jadwal & Beranda', [
    'breadcrumb' => 'Jadwal & Beranda',
    'top_action_html' => $topActionHtml,
]);
?>

<div class="admin-page-head">
    <h1>Kelola Jadwal &amp; Tampilan Beranda</h1>
    <p>Atur informasi utama halaman awal serta tahapan jadwal PPDB Kabupaten Sleman yang tampil untuk calon siswa dan orang tua.</p>
</div>

<div class="admin-two-col">
    <section class="admin-panel-card">
        <h2>Informasi Utama Beranda</h2>
        <form method="POST" class="admin-modal-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_beranda">

            <div class="admin-modal-field">
                <label for="b-label">Label Status Beranda</label>
                <input type="text" id="b-label" name="label_status" value="<?= e($beranda['label_status'] ?? '') ?>" required>
            </div>

            <div class="admin-modal-field">
                <label for="b-judul">Judul Utama Beranda</label>
                <input type="text" id="b-judul" name="judul_utama" value="<?= e($beranda['judul_utama'] ?? '') ?>" required>
            </div>

            <div class="admin-modal-field">
                <label for="b-desc">Deskripsi Singkat Beranda</label>
                <textarea id="b-desc" name="deskripsi_singkat" rows="3"><?= e($beranda['deskripsi_singkat'] ?? '') ?></textarea>
            </div>

            <div class="admin-modal-field">
                <label for="b-jadwal">Ringkasan Jadwal Penting (Kartu Beranda)</label>
                <input type="text" id="b-jadwal" name="ringkasan_jadwal" value="<?= e($beranda['ringkasan_jadwal'] ?? '') ?>">
            </div>

            <div class="admin-modal-field">
                <label for="b-pengumuman">Ringkasan Pengumuman Terbaru (Kartu Beranda)</label>
                <input type="text" id="b-pengumuman" name="ringkasan_pengumuman" value="<?= e($beranda['ringkasan_pengumuman'] ?? '') ?>">
            </div>

            <button type="submit" class="btn btn-primary admin-full-btn">Simpan Perubahan Beranda</button>
        </form>
    </section>

    <section class="admin-panel-card">
        <div class="admin-card-title-row" style="margin-bottom:1rem;">
            <h2 id="tahap-form-title" style="margin:0;">Tambah / Edit Tahapan Jadwal</h2>
            <button type="button" class="admin-link-btn" id="btn-form-baru">Form Baru</button>
        </div>
        <form method="POST" class="admin-modal-form" id="tahap-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_tahap">
            <input type="hidden" name="tahap_id" id="t-id" value="">

            <div class="admin-modal-field">
                <label for="t-nama">Nama Tahapan</label>
                <input type="text" id="t-nama" name="nama_tahapan" placeholder="Contoh: Verifikasi KK & Domisili" required>
            </div>

            <div class="admin-two-col-inner">
                <div class="admin-modal-field">
                    <label for="t-tgl">Tanggal Pelaksanaan</label>
                    <input type="text" id="t-tgl" name="tanggal" placeholder="Contoh: 17 – 20 Juni 2026" required>
                </div>
                <div class="admin-modal-field">
                    <label for="t-status">Status</label>
                    <select id="t-status" name="status">
                        <option value="Aktif">Aktif</option>
                        <option value="Mendatang">Mendatang</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </div>
            </div>

            <div class="admin-modal-field">
                <label for="t-ket">Keterangan Singkat</label>
                <textarea id="t-ket" name="keterangan" rows="3" placeholder="Penjelasan singkat kegiatan pada tahap ini..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary admin-full-btn" id="t-submit-btn">Simpan Tahapan Jadwal</button>
        </form>
    </section>
</div>

<section class="admin-table-card">
    <div class="admin-card-title-row">
        <h2>Daftar Tahapan Jadwal PPDB di Beranda</h2>
        <span class="admin-count-badge"><?= count($tahapan) ?> Tahap</span>
    </div>

    <div class="table-wrap">
        <table class="table admin-data-table">
            <thead>
                <tr>
                    <th style="width:52px;">NO</th>
                    <th style="width:205px;">TAHAPAN KEGIATAN</th>
                    <th style="width:155px;">TANGGAL</th>
                    <th>KETERANGAN</th>
                    <th style="width:135px;">STATUS</th>
                    <th style="width:110px;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tahapan)): ?>
                    <tr><td colspan="6" class="empty-cell">Belum ada tahapan jadwal.</td></tr>
                <?php else: ?>
                    <?php foreach ($tahapan as $idx => $t): ?>
                        <?php
                        $stClass = match ($t['status'] ?? 'Aktif') {
                            'Aktif'   => 'is-success',
                            'Selesai' => 'is-info',
                            default   => 'is-warning',
                        };
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><strong><?= e((string)$t['nama']) ?></strong></td>
                            <td><span class="admin-mono-pill"><?= e((string)$t['tanggal']) ?></span></td>
                            <td><?= e((string)$t['keterangan']) ?></td>
                            <td><span class="admin-status-pill <?= $stClass ?>"><i></i><?= e((string)$t['status']) ?></span></td>
                            <td>
                                <div class="admin-action-stack">
                                    <button type="button" class="btn-act btn-act-edit"
                                            data-edit-tahap="<?= e((string)json_encode($t, JSON_UNESCAPED_UNICODE)) ?>">Edit</button>
                                    <form method="POST" onsubmit="return confirm('Hapus tahapan <?= e((string)$t['nama']) ?>?');" style="display:block;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_tahap">
                                        <input type="hidden" name="tahap_id" value="<?= (int)$t['id'] ?>">
                                        <button type="submit" class="btn-act btn-act-delete">Hapus</button>
                                    </form>
                                </div>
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
    const idEl = document.getElementById('t-id');
    const namaEl = document.getElementById('t-nama');
    const tglEl = document.getElementById('t-tgl');
    const stEl = document.getElementById('t-status');
    const ketEl = document.getElementById('t-ket');
    const titleEl = document.getElementById('tahap-form-title');
    const submitEl = document.getElementById('t-submit-btn');
    const resetBtn = document.getElementById('btn-form-baru');

    function resetForm() {
        idEl.value = '';
        namaEl.value = '';
        tglEl.value = '';
        stEl.value = 'Aktif';
        ketEl.value = '';
        titleEl.textContent = 'Tambah / Edit Tahapan Jadwal';
        submitEl.textContent = 'Simpan Tahapan Jadwal';
    }

    if (resetBtn) resetBtn.addEventListener('click', resetForm);

    document.querySelectorAll('[data-edit-tahap]').forEach((btn) => {
        btn.addEventListener('click', () => {
            try {
                const t = JSON.parse(btn.getAttribute('data-edit-tahap') || '{}');
                idEl.value = String(t.id || '');
                namaEl.value = t.nama || '';
                tglEl.value = t.tanggal || '';
                stEl.value = t.status || 'Aktif';
                ketEl.value = t.keterangan || '';
                titleEl.textContent = 'Edit Tahapan Jadwal';
                submitEl.textContent = 'Perbarui Tahapan';
                namaEl.focus();
                namaEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } catch (_) {}
        });
    });
})();
</script>

<?php
    render_footer();
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/sekolah_repo.php';
require_once __DIR__ . '/../repositories/kuota_repo.php';
require_once __DIR__ . '/../repositories/pendaftaran_repo.php';

require_operator();
$user = current_user();
$pdo = get_db();

$isAdminDinas = is_admin_dinas();
$onlySekolahId = !$isAdminDinas && $user['sekolah_id'] !== null ? (int)$user['sekolah_id'] : null;

$schools = kuota_all_grouped($pdo, null, null, $onlySekolahId);
$filters = [];
if ($onlySekolahId !== null) {
    $filters['sekolah_id'] = $onlySekolahId;
}
$pendaftar = pendaftaran_all($pdo, $filters);

$totalKuota = 0;
foreach ($schools as $s) {
    $totalKuota += array_sum($s['kuota'] ?? []);
}

$totalPendaftar = count($pendaftar);
$countMenunggu = 0;
$countTerverifikasi = 0;
$countDitolak = 0;
$countTerseleksi = 0;

$statsPerSekolah = [];
foreach ($pendaftar as $pd) {
    $sid = (int)$pd['sekolah_id'];
    if (!isset($statsPerSekolah[$sid])) {
        $statsPerSekolah[$sid] = [
            'pendaftar' => 0,
            'menunggu' => 0,
            'terverifikasi' => 0,
            'terseleksi' => 0,
        ];
    }
    $statsPerSekolah[$sid]['pendaftar']++;

    if ($pd['status_berkas'] === 'Dalam Verifikasi') {
        $countMenunggu++;
        $statsPerSekolah[$sid]['menunggu']++;
    } elseif ($pd['status_berkas'] === 'Terverifikasi') {
        $countTerverifikasi++;
        $statsPerSekolah[$sid]['terverifikasi']++;
    } elseif ($pd['status_berkas'] === 'Ditolak') {
        $countDitolak++;
    }

    if ($pd['status_seleksi'] === 'Terseleksi') {
        $countTerseleksi++;
        $statsPerSekolah[$sid]['terseleksi']++;
    }
}

render_header('Dashboard Operator & Admin Dinas', [
    'breadcrumb' => 'Dashboard Operator & Admin Dinas',
]);
?>

<div class="admin-page-head">
    <h1>Dashboard <?= $isAdminDinas ? 'Admin Dinas Pendidikan' : 'Operator Sekolah' ?></h1>
    <p>
        Selamat datang, <strong><?= e($user['nama_operator']) ?></strong> &mdash; <?= e($user['nama_sekolah']) ?>
    </p>
    <div style="display:flex;gap:0.6rem;flex-wrap:wrap;margin-top:0.9rem;">
        <a href="<?= BASE_URL ?>/admin/verifikasi_index.php" class="btn btn-primary btn-sm">Verifikasi Berkas &amp; KK</a>
        <a href="<?= BASE_URL ?>/admin/seleksi_proses.php" class="btn btn-sm admin-top-secondary">Pemeringkatan &amp; Seleksi</a>
        <a href="<?= BASE_URL ?>/admin/kuota_index.php" class="btn btn-sm admin-top-secondary">Kelola Kuota</a>
        <a href="<?= BASE_URL ?>/admin/sekolah_index.php" class="btn btn-sm admin-top-secondary">Data Sekolah</a>
    </div>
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

<section class="admin-table-card">
    <div class="admin-card-title-row">
        <h2>Ringkasan Pendaftar per Sekolah &amp; Kapanewon</h2>
        <span class="admin-count-badge"><?= count($schools) ?> Sekolah</span>
    </div>
    <div class="table-wrap">
        <table class="table admin-data-table">
            <thead>
                <tr>
                    <th style="width:120px;">NPSN</th>
                    <th>NAMA SEKOLAH</th>
                    <th>KAPANEWON</th>
                    <th style="width:90px;text-align:center;">KUOTA</th>
                    <th style="width:110px;text-align:center;">PENDAFTAR</th>
                    <th style="width:110px;text-align:center;">MENUNGGU</th>
                    <th style="width:125px;text-align:center;">TERVERIFIKASI</th>
                    <th style="width:110px;text-align:center;">TERSELEKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($schools)): ?>
                    <tr>
                        <td colspan="8" class="empty-cell">Belum ada data sekolah.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($schools as $s): ?>
                        <?php
                        $sid = (int)$s['sekolah_id'];
                        $kuotaSum = array_sum($s['kuota'] ?? []);
                        $st = $statsPerSekolah[$sid] ?? ['pendaftar' => 0, 'menunggu' => 0, 'terverifikasi' => 0, 'terseleksi' => 0];
                        ?>
                        <tr>
                            <td><span class="admin-npsn-pill"><?= e($s['npsn']) ?></span></td>
                            <td><strong><?= e($s['nama_sekolah']) ?></strong></td>
                            <td><?= e($s['kapanewon']) ?></td>
                            <td style="text-align:center;"><?= number_format($kuotaSum, 0, ',', '.') ?></td>
                            <td style="text-align:center;"><strong><?= $st['pendaftar'] ?></strong></td>
                            <td style="text-align:center;"><span class="admin-status-pill is-warning"><?= $st['menunggu'] ?></span></td>
                            <td style="text-align:center;"><span class="admin-status-pill is-info"><?= $st['terverifikasi'] ?></span></td>
                            <td style="text-align:center;"><span class="admin-status-pill is-success"><?= $st['terseleksi'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_footer(); ?>