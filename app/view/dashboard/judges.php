<?php
require BASEPATH . '/app/view/layouts/admin_header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Manajemen Event</h1>
        <p class="text-muted small mb-0">Kelola data dewan hakim untuk ditugaskan pada jadwal & majelis lomba.</p>
    </div>
    <div>
        <button type="button" class="btn btn-emerald btn-sm d-inline-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#createJudgeModal">
            <?= $icons['plus'] ?><span>Tambah Dewan Hakim</span>
        </button>
    </div>
</div>

<?php require BASEPATH . '/app/view/layouts/event_tabs.php'; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show py-2 px-3 small" role="alert"><?= $escape($success) ?><button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small" role="alert"><?= $escape($error) ?><button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-4"><div class="panel-card p-3"><div class="text-muted small">Total Hakim</div><div class="fs-4 fw-bold mt-1"><?= (int) ($summary['total'] ?? 0) ?></div></div></div>
    <div class="col-4"><div class="panel-card p-3"><div class="text-muted small">Aktif</div><div class="fs-4 fw-bold text-success mt-1"><?= (int) ($summary['active_count'] ?? 0) ?></div></div></div>
    <div class="col-4"><div class="panel-card p-3"><div class="text-muted small">Nonaktif</div><div class="fs-4 fw-bold text-secondary mt-1"><?= (int) ($summary['inactive_count'] ?? 0) ?></div></div></div>
</div>

<div class="panel-card overflow-hidden">
    <form method="GET" action="<?= BASEURL ?>dashboard/events/judges" class="p-3 border-bottom d-flex flex-wrap gap-2 align-items-center">
        <div class="position-relative flex-grow-1" style="max-width: 320px;">
            <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted d-flex"><?= $icons['search'] ?></span>
            <input type="text" name="q" class="form-control form-control-sm ps-5" placeholder="Cari nama, keahlian, email..." value="<?= $escape($filters['q']) ?>">
        </div>
        <select name="status" class="form-select form-select-sm" style="max-width: 160px;">
            <option value="">Semua Status</option>
            <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
            <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button type="submit" class="btn btn-sm btn-emerald px-3">Filter</button>
        <?php if ($filters['q'] !== '' || $filters['status'] !== ''): ?>
            <a href="<?= BASEURL ?>dashboard/events/judges" class="btn btn-sm btn-outline-secondary px-3">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nama Hakim</th><th>Bidang Keahlian</th><th>Asal Daerah</th><th>Kontak</th><th>Penugasan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                <?php if (empty($judges)): ?>
                    <tr><td colspan="7" class="text-center text-muted small py-4">Belum ada data dewan hakim.</td></tr>
                <?php else: ?>
                    <?php foreach ($judges as $j): ?>
                        <?php
                        $jid = (int) $j['id'];
                        $jActive = (int) $j['is_active'] === 1;
                        $locked = ((int) $j['schedule_count'] > 0) || ((int) $j['score_count'] > 0);
                        ?>
                        <tr>
                            <td class="fw-semibold text-dark"><?= $escape($j['full_name']) ?></td>
                            <td class="small"><?= $escape($j['expertise'] ?: '—') ?></td>
                            <td class="small text-muted"><?= $escape($j['region_name'] ?: 'Provinsi / Umum') ?></td>
                            <td class="small text-muted">
                                <div><?= $escape($j['phone'] ?: '—') ?></div>
                                <?php if (!empty($j['email'])): ?><div style="font-size: 0.74rem;"><?= $escape($j['email']) ?></div><?php endif; ?>
                            </td>
                            <td class="small"><?= (int) $j['schedule_count'] ?> jadwal</td>
                            <td><span class="badge rounded-pill <?= $jActive ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= $jActive ? 'Aktif' : 'Nonaktif' ?></span></td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-icon" title="Edit hakim" data-bs-toggle="modal" data-bs-target="#editJudgeModal" data-id="<?= $jid ?>" data-name="<?= $escape($j['full_name']) ?>" data-region-id="<?= $escape($j['region_id'] ?? '') ?>" data-expertise="<?= $escape($j['expertise'] ?? '') ?>" data-phone="<?= $escape($j['phone'] ?? '') ?>" data-email="<?= $escape($j['email'] ?? '') ?>"><?= $icons['edit'] ?></button>
                                    <form method="POST" action="<?= BASEURL ?>dashboard/events/judges/<?= $jid ?>/toggle" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <button type="submit" class="btn btn-sm <?= $jActive ? 'btn-outline-warning' : 'btn-outline-success' ?> btn-icon" title="<?= $jActive ? 'Nonaktifkan' : 'Aktifkan' ?>"><?= $icons['power'] ?></button>
                                    </form>
                                    <form method="POST" action="<?= BASEURL ?>dashboard/events/judges/<?= $jid ?>/delete" class="d-inline" onsubmit="return confirm('Hapus dewan hakim ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" title="<?= $locked ? 'Sudah ditugaskan' : 'Hapus hakim' ?>" <?= $locked ? 'disabled' : '' ?>><?= $icons['trash'] ?></button>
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

<!-- Create Judge Modal -->
<div class="modal fade" id="createJudgeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= BASEURL ?>dashboard/events/judges/store" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold">Tambah Dewan Hakim</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-medium">Nama Lengkap & Gelar</label><input type="text" name="full_name" class="form-control" required maxlength="150"></div>
                <div class="mb-3"><label class="form-label small fw-medium">Bidang Keahlian</label><input type="text" name="expertise" class="form-control" maxlength="160" placeholder="Mis. Tajwid, Fashahah, Tahfizh"></div>
                <div class="mb-3">
                    <label class="form-label small fw-medium">Asal Daerah</label>
                    <select name="region_id" class="form-select"><option value="">Provinsi / Umum</option><?php foreach ($regions as $reg): ?><option value="<?= (int) $reg['id'] ?>"><?= $escape($reg['name']) ?></option><?php endforeach; ?></select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><label class="form-label small fw-medium">No. HP / WA</label><input type="text" name="phone" class="form-control" maxlength="25"></div>
                    <div class="col-md-6"><label class="form-label small fw-medium">Email</label><input type="email" name="email" class="form-control" maxlength="160"></div>
                </div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="cjActive" checked><label class="form-check-label small" for="cjActive">Aktif</label></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3">Simpan</button></div>
        </form>
    </div>
</div>

<!-- Edit Judge Modal -->
<div class="modal fade" id="editJudgeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="editJudgeForm" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold">Edit Dewan Hakim</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-medium">Nama Lengkap & Gelar</label><input type="text" name="full_name" id="ejName" class="form-control" required maxlength="150"></div>
                <div class="mb-3"><label class="form-label small fw-medium">Bidang Keahlian</label><input type="text" name="expertise" id="ejExp" class="form-control" maxlength="160"></div>
                <div class="mb-3">
                    <label class="form-label small fw-medium">Asal Daerah</label>
                    <select name="region_id" id="ejRegion" class="form-select"><option value="">Provinsi / Umum</option><?php foreach ($regions as $reg): ?><option value="<?= (int) $reg['id'] ?>"><?= $escape($reg['name']) ?></option><?php endforeach; ?></select>
                </div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label small fw-medium">No. HP / WA</label><input type="text" name="phone" id="ejPhone" class="form-control" maxlength="25"></div>
                    <div class="col-md-6"><label class="form-label small fw-medium">Email</label><input type="email" name="email" id="ejEmail" class="form-control" maxlength="160"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3">Simpan Perubahan</button></div>
        </form>
    </div>
</div>

<?php
$jBase = json_encode(BASEURL . 'dashboard/events/judges/', JSON_UNESCAPED_SLASHES);
$pageScript = <<<HTML
<script>
    (() => {
        const jBase = {$jBase};
        document.getElementById('editJudgeModal')?.addEventListener('show.bs.modal', (e) => {
            const b = e.relatedTarget; if (!b) return;
            document.getElementById('editJudgeForm').action = jBase + b.dataset.id + '/update';
            document.getElementById('ejName').value = b.dataset.name || '';
            document.getElementById('ejRegion').value = b.dataset.regionId || '';
            document.getElementById('ejExp').value = b.dataset.expertise || '';
            document.getElementById('ejPhone').value = b.dataset.phone || '';
            document.getElementById('ejEmail').value = b.dataset.email || '';
        });
    })();
</script>
HTML;
require BASEPATH . '/app/view/layouts/admin_footer.php';
?>

