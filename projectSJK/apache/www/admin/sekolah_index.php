<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../repositories/sekolah_repo.php';

$user = require_operator();
$pdo = get_db();

$kapanewonFilter = trim($_GET['kapanewon'] ?? '');
$keyword = trim($_GET['q'] ?? '');
$isAdmin = is_admin_dinas();

if ($isAdmin) {
    $daftarKapanewon = sekolah_kapanewon_list($pdo);
    $sekolahList = sekolah_all($pdo, $kapanewonFilter !== '' ? $kapanewonFilter : null, $keyword !== '' ? $keyword : null);
} else {
    $daftarKapanewon = [];
    $own = sekolah_find($pdo, (int)($user['sekolah_id'] ?? 0));
    $sekolahList = $own ? [$own] : [];
}
$totalSekolah = count($sekolahList);

$topActionHtml = $isAdmin
    ? '<a href="' . e(BASE_URL . '/admin/sekolah_form.php') . '" class="btn btn-sm btn-primary admin-top-cta">+ Tambah Sekolah</a>'
    : '';

render_header($isAdmin ? 'Data Sekolah' : 'Data Sekolah Saya', [
    'breadcrumb' => $isAdmin ? 'Data Sekolah' : 'Data Sekolah Saya',
    'top_action_html' => $topActionHtml,
]);
?>

<?php if ($isAdmin): ?>
    <div class="admin-page-head">
        <h1>Data Sekolah (<?= $totalSekolah ?> SMP Negeri)</h1>
        <p>Daftar <?= $totalSekolah ?> SMP Negeri Kabupaten Sleman beserta koordinat resmi dan status aktif.</p>
    </div>

    <div class="admin-alert admin-alert-success" id="admin-welcome-banner" role="status">
        <span>Selamat datang, <?= e((string)($user['nama_operator'] ?? 'Admin Dinas Sleman')) ?>!</span>
        <button type="button" class="admin-alert-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
    </div>
<?php else: ?>
    <div class="admin-page-head">
        <h1>Data Sekolah Saya</h1>
        <p>Informasi profil, koordinat lokasi, dan rincian kuota <?= e((string)($user['nama_sekolah'] ?? 'sekolah Anda')) ?>.</p>
    </div>

    <div class="admin-info-banner" role="note">
        Anda masuk sebagai Operator Sekolah. Perubahan master sekolah dikelola oleh Admin Dinas Pendidikan.
    </div>
<?php endif; ?>

<section class="admin-table-card">
    <?php if ($isAdmin): ?>
        <div class="admin-filter-box">
            <select id="admin-sch-kap" aria-label="Filter Kapanewon">
                <option value="">Semua Kapanewon</option>
                <?php foreach ($daftarKapanewon as $kap): ?>
                    <option value="<?= e($kap) ?>" <?= $kapanewonFilter === $kap ? 'selected' : '' ?>><?= e($kap) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" id="admin-sch-q" value="<?= e($keyword) ?>" placeholder="Cari nama sekolah atau NPSN...">
        </div>
    <?php endif; ?>

    <div class="table-wrap">
        <table class="table admin-data-table">
            <thead>
                <tr>
                    <th style="width:60px;">NO</th>
                    <th style="width:140px;">NPSN</th>
                    <th>NAMA SEKOLAH</th>
                    <th>KAPANEWON</th>
                    <th style="width:130px;">STATUS</th>
                    <th style="width:<?= $isAdmin ? '245px' : '115px' ?>;">AKSI</th>
                </tr>
            </thead>
            <tbody id="admin-sch-tbody">
                <tr><td colspan="6" class="empty-cell">Memuat data sekolah...</td></tr>
            </tbody>
        </table>
    </div>

    <?php if ($isAdmin): ?>
        <div class="admin-pagination" id="admin-sch-pagination"></div>
    <?php endif; ?>
</section>

<!-- Modal Detail Sekolah -->
<div class="modal-backdrop" id="admin-detail-modal" role="dialog" aria-modal="true" aria-labelledby="adm-modal-title">
    <div class="modal-box">
        <div class="card-head-row" style="margin-bottom:0.85rem;">
            <h2 id="adm-modal-title" style="margin:0;font-size:1.2rem;">Detail Sekolah</h2>
            <button type="button" class="btn btn-xs btn-ghost" id="adm-modal-close" aria-label="Tutup">Tutup &times;</button>
        </div>
        <div id="adm-modal-body"></div>
    </div>
</div>

<script>
(() => {
    const ALL_SCHOOLS = <?= json_encode(array_values($sekolahList), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
    const BASE_URL = <?= json_encode(BASE_URL) ?>;
    const CSRF_HTML = <?= json_encode(csrf_field()) ?>;
    const PER_PAGE = 10;

    let currentPage = 1;
    let filtered = ALL_SCHOOLS.slice();

    const kapSelect = document.getElementById('admin-sch-kap');
    const qInput = document.getElementById('admin-sch-q');
    const tbody = document.getElementById('admin-sch-tbody');
    const pager = document.getElementById('admin-sch-pagination');
    const modal = document.getElementById('admin-detail-modal');
    const modalTitle = document.getElementById('adm-modal-title');
    const modalBody = document.getElementById('adm-modal-body');
    const modalClose = document.getElementById('adm-modal-close');

    function esc(v) {
        return String(v ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function openDetail(s) {
        if (!modal || !s) return;
        modalTitle.textContent = s.nama_sekolah;
        modalBody.innerHTML = `
            <dl class="detail-list" style="margin-bottom:1.15rem;">
                <dt>NPSN</dt><dd><code>${esc(s.npsn)}</code></dd>
                <dt>Kapanewon</dt><dd>${esc(s.kapanewon)}, Kabupaten Sleman</dd>
                <dt>Latitude</dt><dd><code>${esc(s.latitude)}</code></dd>
                <dt>Longitude</dt><dd><code>${esc(s.longitude)}</code></dd>
                <dt>Status</dt><dd><span class="admin-status-pill is-success"><i></i>Aktif</span></dd>
            </dl>
            <div style="display:flex;justify-content:flex-end;gap:0.6rem;">
                ${IS_ADMIN ? `<a href="${BASE_URL}/admin/sekolah_form.php?id=${Number(s.sekolah_id)}" class="btn btn-sm btn-primary">Edit Data Sekolah</a>` : ''}
            </div>
        `;
        modal.classList.add('is-open');
    }

    function applyFilter() {
        const kap = kapSelect ? (kapSelect.value || '').trim() : '';
        const q = qInput ? (qInput.value || '').trim().toLowerCase() : '';
        filtered = ALL_SCHOOLS.filter((s) => {
            const matchKap = !kap || s.kapanewon === kap;
            const matchQ = !q
                || String(s.nama_sekolah || '').toLowerCase().includes(q)
                || String(s.npsn || '').toLowerCase().includes(q)
                || String(s.kapanewon || '').toLowerCase().includes(q);
            return matchKap && matchQ;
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
            tbody.innerHTML = '<tr><td colspan="6" class="empty-cell">Tidak ada data sekolah yang sesuai filter.</td></tr>';
        } else {
            tbody.innerHTML = rows.map((s, idx) => {
                const no = start + idx + 1;
                const actions = IS_ADMIN
                    ? `
                        <div class="admin-action-group">
                            <button type="button" class="btn-act btn-act-detail" data-detail="${s.sekolah_id}">Detail</button>
                            <a href="${BASE_URL}/admin/sekolah_form.php?id=${Number(s.sekolah_id)}" class="btn-act btn-act-edit">Edit</a>
                            <form method="POST" action="${BASE_URL}/admin/sekolah_hapus.php" onsubmit="return confirm('Hapus / nonaktifkan sekolah ${esc(s.nama_sekolah)}?');" style="display:inline;">
                                ${CSRF_HTML}
                                <input type="hidden" name="sekolah_id" value="${Number(s.sekolah_id)}">
                                <button type="submit" class="btn-act btn-act-delete">Nonaktifkan</button>
                            </form>
                        </div>`
                    : `<button type="button" class="btn-act btn-act-verif" data-detail="${s.sekolah_id}">Detail</button>`;

                return `
                    <tr>
                        <td>${no}</td>
                        <td><span class="admin-npsn-pill">${esc(s.npsn)}</span></td>
                        <td><strong>${esc(s.nama_sekolah)}</strong></td>
                        <td>${esc(s.kapanewon)}</td>
                        <td><span class="admin-status-pill is-success"><i></i>Aktif</span></td>
                        <td>${actions}</td>
                    </tr>`;
            }).join('');

            tbody.querySelectorAll('[data-detail]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = Number(btn.getAttribute('data-detail'));
                    const sch = ALL_SCHOOLS.find((x) => Number(x.sekolah_id) === id);
                    openDetail(sch);
                });
            });
        }

        if (pager) {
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
    }

    if (kapSelect) kapSelect.addEventListener('change', applyFilter);
    if (qInput) qInput.addEventListener('input', applyFilter);
    if (modalClose && modal) {
        modalClose.addEventListener('click', () => modal.classList.remove('is-open'));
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

<?php render_footer(); ?>