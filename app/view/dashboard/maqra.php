<?php
require BASEPATH . '/app/view/layouts/admin_header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Manajemen Maqra</h1>
        <p class="text-muted small mb-0">Kelola bank maqra / paket soal serta pratinjau mekanisme tampil pada layar peserta.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= BASEURL ?>maqra-display" target="_blank" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-2 px-3 py-2">
            <?= $icons['eye'] ?><span>Buka Layar Show Maqra</span>
        </a>
        <a href="<?= BASEURL ?>dashboard/maqra/create<?= !empty($filters['branch']) ? '?branch=' . (int) $filters['branch'] : '' ?>" class="btn btn-emerald btn-sm d-inline-flex align-items-center gap-2 px-3 py-2">
            <?= $icons['plus'] ?><span>Input Maqra</span>
        </a>
    </div>
</div>

<!-- Tabs -->
<div class="panel-card p-2 mb-4">
    <ul class="nav nav-pills gap-1">
        <li class="nav-item">
            <a
                href="<?= BASEURL ?>dashboard/maqra"
                class="nav-link py-2 px-3 small fw-medium active"
                style="background-color: var(--brand-emerald);"
            >
                Daftar Maqra
            </a>
        </li>
        <li class="nav-item">
            <button
                type="button"
                class="nav-link py-2 px-3 small fw-medium text-secondary d-inline-flex align-items-center gap-2"
                data-bs-toggle="modal"
                data-bs-target="#maqraPreviewModal"
                data-mode="mushaf_page"
            >
                <?= $icons['eye'] ?><span>Pratinjau Mekanisme Tampil</span>
            </button>
        </li>
    </ul>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show py-2 px-3 small" role="alert"><?= $escape($success) ?><button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small" role="alert"><?= $escape($error) ?><button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

    <!-- Summary KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-4"><div class="panel-card p-3"><div class="text-muted small">Total Maqra</div><div class="fs-4 fw-bold mt-1"><?= (int) ($summary['total'] ?? 0) ?></div></div></div>
        <div class="col-4"><div class="panel-card p-3"><div class="text-muted small">Aktif</div><div class="fs-4 fw-bold text-success mt-1"><?= (int) ($summary['active_count'] ?? 0) ?></div></div></div>
        <div class="col-4"><div class="panel-card p-3"><div class="text-muted small">Mode Tampil</div><div class="fs-4 fw-bold text-primary mt-1"><?= count($maqraDisplayModes) ?></div></div></div>
    </div>

    <!-- Filter & Table -->
    <div class="panel-card overflow-hidden">
        <form method="GET" action="<?= BASEURL ?>dashboard/maqra" class="p-3 border-bottom d-flex flex-wrap gap-2 align-items-center">
            <div class="position-relative flex-grow-1" style="min-width: 220px; max-width: 320px;">
                <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted d-flex"><?= $icons['search'] ?></span>
                <input type="text" name="q" class="form-control form-control-sm ps-5" placeholder="Cari kode, judul, surah..." value="<?= $escape($filters['q']) ?>">
            </div>
            <select name="branch" class="form-select form-select-sm" style="max-width: 200px;">
                <option value="">Semua Cabang</option>
                <?php foreach ($branches as $br): ?>
                    <option value="<?= (int) $br['id'] ?>" <?= $filters['branch'] === (int) $br['id'] ? 'selected' : '' ?>><?= $escape($br['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="mode" class="form-select form-select-sm" style="max-width: 200px;">
                <option value="">Semua Mode Tampil</option>
                <?php foreach ($maqraDisplayModes as $modeKey => $modeMeta): ?>
                    <option value="<?= $escape($modeKey) ?>" <?= $filters['mode'] === $modeKey ? 'selected' : '' ?>><?= $escape($modeMeta['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-emerald px-3">Filter</button>
            <?php if ($filters['q'] !== '' || $filters['branch'] > 0 || $filters['mode'] !== ''): ?>
                <a href="<?= BASEURL ?>dashboard/maqra" class="btn btn-sm btn-outline-secondary px-3">Reset</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Maqra</th>
                        <th>Cabang / Golongan</th>
                        <th>Mekanisme Tampil</th>
                        <th>Referensi Mushaf</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($maqras)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted small py-4">
                                Belum ada data maqra. Klik <a href="<?= BASEURL ?>dashboard/maqra/create" class="fw-semibold text-decoration-none">Input Maqra</a> untuk menambahkan bank soal atau buka tab <strong>Pratinjau Mekanisme Tampil</strong>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($maqras as $m): ?>
                            <?php
                            $mid = (int) $m['id'];
                            $mActive = (int) $m['is_active'] === 1;
                            $mMode = $m['display_mode'] ?? 'mushaf_page';
                            $mLabel = $maqraDisplayModes[$mMode]['label'] ?? $mMode;
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark small"><?= $escape($m['title']) ?></div>
                                    <div class="text-muted" style="font-size: 0.74rem;"><code><?= $escape($m['code']) ?></code></div>
                                </td>
                                <td class="small">
                                    <div><?= $escape($m['branch_name'] ?: 'Umum') ?></div>
                                    <?php if (!empty($m['category_name'])): ?>
                                        <div class="text-muted" style="font-size: 0.74rem;"><?= $escape($m['category_name']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge rounded-pill bg-primary-subtle text-primary"><?= $escape($mLabel) ?></span>
                                </td>
                                <td class="small text-muted">
                                    <?php
                                    $refs = [];
                                    if (!empty($m['surah_name'])) $refs[] = $m['surah_name'];
                                    if (!empty($m['verse_range'])) $refs[] = 'Ayat ' . $m['verse_range'];
                                    if (!empty($m['juz_number'])) $refs[] = 'Juz ' . (int) $m['juz_number'];
                                    if (!empty($m['page_number'])) $refs[] = 'Hal. ' . (int) $m['page_number'];
                                    echo !empty($refs) ? $escape(implode(' · ', $refs)) : '—';
                                    ?>
                                </td>
                                <td>
                                    <span class="badge rounded-pill <?= $mActive ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                        <?= $mActive ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary btn-icon"
                                            title="Pratinjau mekanisme tampil"
                                            data-bs-toggle="modal"
                                            data-bs-target="#maqraPreviewModal"
                                            data-mode="<?= $escape($mMode) ?>"
                                        ><?= $icons['eye'] ?></button>
                                        <a
                                            href="<?= BASEURL ?>dashboard/maqra/<?= $mid ?>/edit<?= !empty($filters['branch']) ? '?branch=' . (int) $filters['branch'] : '' ?>"
                                            class="btn btn-sm btn-outline-secondary btn-icon"
                                            title="Edit maqra"
                                        ><?= $icons['edit'] ?></a>
                                        <form method="POST" action="<?= BASEURL ?>dashboard/maqra/<?= $mid ?>/toggle" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                            <?php if (!empty($filters['branch'])): ?><input type="hidden" name="return_branch" value="<?= (int) $filters['branch'] ?>"><?php endif; ?>
                                            <button type="submit" class="btn btn-sm <?= $mActive ? 'btn-outline-warning' : 'btn-outline-success' ?> btn-icon" title="<?= $mActive ? 'Nonaktifkan' : 'Aktifkan' ?>"><?= $icons['power'] ?></button>
                                        </form>
                                        <form method="POST" action="<?= BASEURL ?>dashboard/maqra/<?= $mid ?>/delete" class="d-inline" onsubmit="return confirm('Hapus maqra ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                            <?php if (!empty($filters['branch'])): ?><input type="hidden" name="return_branch" value="<?= (int) $filters['branch'] ?>"><?php endif; ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" title="Hapus maqra"><?= $icons['trash'] ?></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php
require BASEPATH . '/app/view/layouts/maqra_preview_modal.php';
$autoOpenPreview = ($tab === 'preview');
$pageScript = $autoOpenPreview
    ? "<script>document.addEventListener('DOMContentLoaded', () => { const el = document.getElementById('maqraPreviewModal'); if (el && window.bootstrap) { bootstrap.Modal.getOrCreateInstance(el).show(); } });</script>"
    : '';
require BASEPATH . '/app/view/layouts/admin_footer.php';
?>

