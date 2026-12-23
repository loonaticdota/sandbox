<?php
require BASEPATH . '/app/view/layouts/admin_header.php';

$typeBadge = [
    'kota'      => ['Kota', 'bg-primary-subtle text-primary'],
    'kabupaten' => ['Kabupaten', 'bg-success-subtle text-success'],
    'provinsi'  => ['Provinsi', 'bg-danger-subtle text-danger'],
];
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Manajemen Event</h1>
        <p class="text-muted small mb-0">Kelola daftar kafilah dan kabupaten/kota peserta MTQ.</p>
    </div>
    <div>
        <button type="button" class="btn btn-emerald btn-sm d-inline-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#createRegionModal">
            <?= $icons['plus'] ?>
            <span>Tambah Daerah</span>
        </button>
    </div>
</div>

<?php require BASEPATH . '/app/view/layouts/event_tabs.php'; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show py-2 px-3 small" role="alert">
        <?= $escape($success) ?>
        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small" role="alert">
        <?= $escape($error) ?>
        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="panel-card p-3"><div class="text-muted small">Total Daerah</div><div class="fs-4 fw-bold mt-1"><?= (int) ($summary['total'] ?? 0) ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="panel-card p-3"><div class="text-muted small">Aktif</div><div class="fs-4 fw-bold text-success mt-1"><?= (int) ($summary['active_count'] ?? 0) ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="panel-card p-3"><div class="text-muted small">Kota</div><div class="fs-4 fw-bold text-primary mt-1"><?= (int) ($summary['kota_count'] ?? 0) ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="panel-card p-3"><div class="text-muted small">Kabupaten</div><div class="fs-4 fw-bold text-dark mt-1"><?= (int) ($summary['kabupaten_count'] ?? 0) ?></div></div></div>
</div>

<div class="panel-card overflow-hidden">
    <form method="GET" action="<?= BASEURL ?>dashboard/events/regions" class="p-3 border-bottom d-flex flex-wrap gap-2 align-items-center">
        <div class="position-relative flex-grow-1" style="max-width: 300px;">
            <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted d-flex"><?= $icons['search'] ?></span>
            <input type="text" name="q" class="form-control form-control-sm ps-5" placeholder="Cari nama atau kode daerah..." value="<?= $escape($filters['q']) ?>">
        </div>
        <select name="type" class="form-select form-select-sm" style="max-width: 170px;">
            <option value="">Semua Tipe</option>
            <option value="kota" <?= $filters['type'] === 'kota' ? 'selected' : '' ?>>Kota</option>
            <option value="kabupaten" <?= $filters['type'] === 'kabupaten' ? 'selected' : '' ?>>Kabupaten</option>
            <option value="provinsi" <?= $filters['type'] === 'provinsi' ? 'selected' : '' ?>>Provinsi</option>
        </select>
        <button type="submit" class="btn btn-sm btn-emerald px-3">Filter</button>
        <?php if ($filters['q'] !== '' || $filters['type'] !== ''): ?>
            <a href="<?= BASEURL ?>dashboard/events/regions" class="btn btn-sm btn-outline-secondary px-3">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Daerah / Kafilah</th>
                    <th>Tipe</th>
                    <th>Peserta</th>
                    <th>Operator</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($regions)): ?>
                    <tr><td colspan="7" class="text-center text-muted small py-4">Tidak ada daerah ditemukan.</td></tr>
                <?php else: ?>
                    <?php foreach ($regions as $row): ?>
                        <?php
                        $rowId = (int) $row['id'];
                        [$typeLabel, $typeClass] = $typeBadge[$row['type']] ?? [$row['type'], 'bg-light text-dark'];
                        $isActive = (int) $row['is_active'] === 1;
                        $locked = (int) $row['total_participant_rows'] > 0;
                        ?>
                        <tr>
                            <td class="small"><code><?= $escape($row['code']) ?></code></td>
                            <td class="fw-semibold text-dark"><?= $escape($row['name']) ?></td>
                            <td><span class="badge rounded-pill <?= $typeClass ?>"><?= $escape($typeLabel) ?></span></td>
                            <td class="small">
                                <a href="<?= BASEURL ?>dashboard/participants?event=all&region=<?= $rowId ?>" class="text-decoration-none text-dark fw-medium">
                                    <?= (int) $row['participant_count'] ?> peserta
                                </a>
                            </td>
                            <td class="small text-muted"><?= (int) $row['user_count'] ?> akun</td>
                            <td>
                                <span class="badge rounded-pill <?= $isActive ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                    <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-icon" title="Edit daerah" data-bs-toggle="modal" data-bs-target="#editRegionModal" data-id="<?= $rowId ?>" data-code="<?= $escape($row['code']) ?>" data-name="<?= $escape($row['name']) ?>" data-type="<?= $escape($row['type']) ?>"><?= $icons['edit'] ?></button>
                                    <form method="POST" action="<?= BASEURL ?>dashboard/events/regions/<?= $rowId ?>/toggle" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?> btn-icon" title="<?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>"><?= $icons['power'] ?></button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-icon" title="<?= $locked ? 'Masih memiliki peserta' : 'Hapus daerah' ?>" data-bs-toggle="modal" data-bs-target="#deleteRegionModal" data-id="<?= $rowId ?>" data-name="<?= $escape($row['name']) ?>" <?= $locked ? 'disabled' : '' ?>><?= $icons['trash'] ?></button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Region Modal -->
<div class="modal fade" id="createRegionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= BASEURL ?>dashboard/events/regions/store" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold">Tambah Daerah / Kafilah</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-5"><label class="form-label small fw-medium">Kode</label><input type="text" name="code" class="form-control" required maxlength="16" placeholder="7213"></div>
                    <div class="col-md-7"><label class="form-label small fw-medium">Tipe</label><select name="type" class="form-select"><option value="kabupaten">Kabupaten</option><option value="kota">Kota</option><option value="provinsi">Provinsi</option></select></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-medium">Nama Daerah</label><input type="text" name="name" class="form-control" required maxlength="120" placeholder="Kab. Contoh"></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="createRegionActive" checked><label class="form-check-label small" for="createRegionActive">Aktif</label></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3">Simpan</button></div>
        </form>
    </div>
</div>

<!-- Edit Region Modal -->
<div class="modal fade" id="editRegionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="editRegionForm" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold">Edit Daerah / Kafilah</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-5"><label class="form-label small fw-medium">Kode</label><input type="text" name="code" id="editRegionCode" class="form-control" required maxlength="16"></div>
                    <div class="col-md-7"><label class="form-label small fw-medium">Tipe</label><select name="type" id="editRegionType" class="form-select"><option value="kabupaten">Kabupaten</option><option value="kota">Kota</option><option value="provinsi">Provinsi</option></select></div>
                </div>
                <div><label class="form-label small fw-medium">Nama Daerah</label><input type="text" name="name" id="editRegionName" class="form-control" required maxlength="120"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3">Simpan Perubahan</button></div>
        </form>
    </div>
</div>

<!-- Delete Region Modal -->
<div class="modal fade" id="deleteRegionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="deleteRegionForm" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold text-danger">Hapus Daerah</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><p class="small mb-0">Hapus daerah <strong id="deleteRegionName"></strong>?</p></div>
            <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger btn-sm px-3">Ya, Hapus</button></div>
        </form>
    </div>
</div>

<?php
$baseUrl = json_encode(BASEURL . 'dashboard/events/regions/', JSON_UNESCAPED_SLASHES);
$pageScript = <<<HTML
<script>
    (() => {
        const baseUrl = {$baseUrl};
        const em = document.getElementById('editRegionModal');
        if (em) em.addEventListener('show.bs.modal', (e) => {
            const b = e.relatedTarget; if (!b) return;
            document.getElementById('editRegionForm').action = baseUrl + b.dataset.id + '/update';
            document.getElementById('editRegionCode').value = b.dataset.code || '';
            document.getElementById('editRegionName').value = b.dataset.name || '';
            document.getElementById('editRegionType').value = b.dataset.type || 'kabupaten';
        });
        const dm = document.getElementById('deleteRegionModal');
        if (dm) dm.addEventListener('show.bs.modal', (e) => {
            const b = e.relatedTarget; if (!b) return;
            document.getElementById('deleteRegionForm').action = baseUrl + b.dataset.id + '/delete';
            document.getElementById('deleteRegionName').textContent = b.dataset.name || '';
        });
    })();
</script>
HTML;
require BASEPATH . '/app/view/layouts/admin_footer.php';
?>

