<?php
require BASEPATH . '/app/view/layouts/admin_header.php';

$statusMeta = [
    'draft'        => ['Draft', 'bg-secondary-subtle text-secondary'],
    'registration' => ['Pendaftaran Dibuka', 'bg-success-subtle text-success'],
    'ongoing'      => ['Sedang Berlangsung', 'bg-primary-subtle text-primary'],
    'completed'    => ['Selesai', 'bg-info-subtle text-info-emphasis'],
    'archived'     => ['Diarsipkan', 'bg-dark-subtle text-dark'],
];

$toInputDateTime = static function (?string $dt): string {
    if (!$dt) {
        return '';
    }
    return str_replace(' ', 'T', substr($dt, 0, 16));
};

$hasActiveFilters = $filters['q'] !== '' || $filters['year'] > 0 || $filters['status'] !== '';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Manajemen Event</h1>
        <p class="text-muted small mb-0">Kelola edisi MTQ, kafilah & daerah, cabang & golongan, dewan hakim, serta jadwal & majelis.</p>
    </div>
    <div>
        <button type="button" class="btn btn-emerald btn-sm d-inline-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#createEventModal">
            <?= $icons['plus'] ?>
            <span>Tambah Event</span>
        </button>
    </div>
</div>

<?php
$activeEventTab = 'events';
require BASEPATH . '/app/view/layouts/event_tabs.php';
?>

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

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="panel-card p-3">
            <div class="text-muted small">Total Event</div>
            <div class="fs-4 fw-bold mt-1"><?= (int) ($summary['total'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="panel-card p-3">
            <div class="text-muted small">Pendaftaran Dibuka</div>
            <div class="fs-4 fw-bold text-success mt-1"><?= (int) ($summary['registration_count'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="panel-card p-3">
            <div class="text-muted small">Sedang Berlangsung</div>
            <div class="fs-4 fw-bold text-primary mt-1"><?= (int) ($summary['ongoing_count'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="panel-card p-3">
            <div class="text-muted small">Selesai / Arsip</div>
            <div class="fs-4 fw-bold text-secondary mt-1"><?= (int) ($summary['closed_count'] ?? 0) ?></div>
        </div>
    </div>
</div>

<!-- Filters & Table -->
<div class="panel-card overflow-hidden">
    <form method="GET" action="<?= BASEURL ?>dashboard/events" class="p-3 border-bottom d-flex flex-wrap gap-2 align-items-center">
        <div class="position-relative flex-grow-1" style="min-width: 220px; max-width: 320px;">
            <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted d-flex">
                <?= $icons['search'] ?>
            </span>
            <input type="text" name="q" class="form-control form-control-sm ps-5" placeholder="Cari nama atau slug event..." value="<?= $escape($filters['q']) ?>">
        </div>

        <select name="year" class="form-select form-select-sm" style="max-width: 140px;">
            <option value="">Semua Tahun</option>
            <?php foreach ($years as $y): ?>
                <option value="<?= (int) $y ?>" <?= $filters['year'] === (int) $y ? 'selected' : '' ?>><?= (int) $y ?></option>
            <?php endforeach; ?>
        </select>

        <select name="status" class="form-select form-select-sm" style="max-width: 190px;">
            <option value="">Semua Status</option>
            <?php foreach ($statusMeta as $key => [$label, $_cls]): ?>
                <option value="<?= $escape($key) ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= $escape($label) ?></option>
            <?php endforeach; ?>
        </select>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-emerald px-3">Filter</button>
            <?php if ($hasActiveFilters): ?>
                <a href="<?= BASEURL ?>dashboard/events" class="btn btn-sm btn-outline-secondary px-3">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Tuan Rumah</th>
                    <th>Pelaksanaan</th>
                    <th>Kesiapan</th>
                    <th>Peserta</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($events)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted small py-4">
                            Tidak ada event yang ditemukan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($events as $row): ?>
                        <?php
                        $rowId = (int) $row['id'];
                        [$statusLabel, $badgeClass] = $statusMeta[$row['status']] ?? [$row['status'], 'bg-light text-dark'];
                        $activeParticipants = (int) $row['active_participants'];
                        $archivedParticipants = (int) ($row['archived_participants'] ?? 0);
                        $verifiedParticipants = (int) $row['verified_participants'];
                        $scheduleCount = (int) ($row['schedule_count'] ?? 0);
                        $scoreCount = (int) ($row['score_count'] ?? 0);
                        $ecCount = (int) ($row['event_categories_count'] ?? 0);
                        $ejCount = (int) ($row['event_judges_count'] ?? 0);
                        ?>
                        <tr>
                            <td>
                                <a href="<?= BASEURL ?>dashboard/events/<?= $rowId ?>/prepare" class="fw-semibold text-dark text-decoration-none">
                                    <?= $escape($row['name']) ?>
                                </a>
                                <div class="text-muted small"><code><?= $escape($row['slug']) ?></code> &middot; <?= (int) $row['year'] ?></div>
                            </td>
                            <td class="small text-nowrap"><?= $escape($row['host_region_name'] ?: 'Belum ditetapkan') ?></td>
                            <td class="small">
                                <div class="text-dark text-nowrap">
                                    <?= $escape(date('d M Y', strtotime($row['starts_on']))) ?> &ndash; <?= $escape(date('d M Y', strtotime($row['ends_on']))) ?>
                                </div>
                                <?php if (!empty($row['registration_opens_at']) || !empty($row['registration_closes_at'])): ?>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        Reg: <?= $row['registration_opens_at'] ? $escape(date('d M H:i', strtotime($row['registration_opens_at']))) : '—' ?>
                                        s/d <?= $row['registration_closes_at'] ? $escape(date('d M H:i', strtotime($row['registration_closes_at']))) : '—' ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="small text-nowrap">
                                <div>
                                    <a href="<?= BASEURL ?>dashboard/events/<?= $rowId ?>/prepare?step=categories" class="badge rounded-pill text-decoration-none <?= $ecCount > 0 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>">
                                        <?= $ecCount ?> golongan
                                    </a>
                                </div>
                                <div class="mt-1">
                                    <a href="<?= BASEURL ?>dashboard/events/<?= $rowId ?>/prepare?step=judges" class="badge rounded-pill text-decoration-none <?= $ejCount > 0 ? 'bg-primary-subtle text-primary' : 'bg-light text-muted border' ?>">
                                        <?= $ejCount ?> hakim
                                    </a>
                                </div>
                            </td>
                            <td class="small text-nowrap">
                                <a href="<?= BASEURL ?>dashboard/participants?event=<?= $rowId ?>" class="text-decoration-none fw-semibold text-dark">
                                    <?= number_format($activeParticipants) ?> peserta
                                </a>
                                <div class="text-muted" style="font-size: 0.74rem;">
                                    <?= number_format($verifiedParticipants) ?> terverifikasi
                                </div>
                            </td>
                            <td>
                                <span class="badge rounded-pill <?= $badgeClass ?>"><?= $escape($statusLabel) ?></span>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1 align-items-center">
                                    <a
                                        href="<?= BASEURL ?>dashboard/events/<?= $rowId ?>/prepare"
                                        class="btn btn-sm btn-emerald py-1 px-2"
                                        style="font-size: 0.78rem;"
                                        title="Siapkan Event (langkah demi langkah)"
                                    >
                                        Siapkan
                                    </a>

                                    <a
                                        href="<?= BASEURL ?>dashboard/events/schedules?event=<?= $rowId ?>"
                                        class="btn btn-sm btn-outline-primary btn-icon"
                                        title="Jadwal & Majelis event ini"
                                    >
                                        <?= $icons['calendar'] ?>
                                    </a>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary btn-icon"
                                        title="Edit event"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editEventModal"
                                        data-id="<?= $rowId ?>"
                                        data-name="<?= $escape($row['name']) ?>"
                                        data-slug="<?= $escape($row['slug']) ?>"
                                        data-host-region-id="<?= $escape($row['host_region_id'] ?? '') ?>"
                                        data-year="<?= (int) $row['year'] ?>"
                                        data-starts-on="<?= $escape($row['starts_on']) ?>"
                                        data-ends-on="<?= $escape($row['ends_on']) ?>"
                                        data-reg-opens="<?= $escape($toInputDateTime($row['registration_opens_at'])) ?>"
                                        data-reg-closes="<?= $escape($toInputDateTime($row['registration_closes_at'])) ?>"
                                        data-status="<?= $escape($row['status']) ?>"
                                    >
                                        <?= $icons['edit'] ?>
                                    </button>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger btn-icon"
                                        title="Hapus event"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteEventModal"
                                        data-id="<?= $rowId ?>"
                                        data-name="<?= $escape($row['name']) ?>"
                                        data-status="<?= $escape($row['status']) ?>"
                                        data-status-label="<?= $escape($statusLabel) ?>"
                                        data-active="<?= $activeParticipants ?>"
                                        data-archived="<?= $archivedParticipants ?>"
                                        data-schedules="<?= $scheduleCount ?>"
                                        data-scores="<?= $scoreCount ?>"
                                    >
                                        <?= $icons['trash'] ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Event Modal -->
<div class="modal fade" id="createEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" action="<?= BASEURL ?>dashboard/events/store" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Event Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-medium">Nama Event</label>
                        <input type="text" name="name" class="form-control" required maxlength="160" placeholder="Contoh: MTQ Provinsi Sulawesi Tengah 2027">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Tahun</label>
                        <input type="number" name="year" class="form-control" required min="2000" max="2100" value="<?= (int) date('Y') ?>">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Slug <span class="text-muted fw-normal">(opsional, otomatis dari nama)</span></label>
                        <input type="text" name="slug" class="form-control" maxlength="120" placeholder="mtq-sulteng-2027">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Tuan Rumah</label>
                        <select name="host_region_id" class="form-select">
                            <option value="">-- Belum ditetapkan --</option>
                            <?php foreach ($regions as $reg): ?>
                                <option value="<?= (int) $reg['id'] ?>"><?= $escape($reg['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Tanggal Mulai</label>
                        <input type="date" name="starts_on" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Tanggal Selesai</label>
                        <input type="date" name="ends_on" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Status</label>
                        <select name="status" class="form-select" required>
                            <?php foreach ($statusMeta as $key => [$label, $_cls]): ?>
                                <option value="<?= $escape($key) ?>"><?= $escape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Buka Pendaftaran (opsional)</label>
                        <input type="datetime-local" name="registration_opens_at" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Tutup Pendaftaran (opsional)</label>
                        <input type="datetime-local" name="registration_closes_at" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-emerald btn-sm px-3">Simpan Event</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Event Modal -->
<div class="modal fade" id="editEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" action="" id="editEventForm" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Event</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-medium">Nama Event</label>
                        <input type="text" name="name" id="editEventName" class="form-control" required maxlength="160">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Tahun</label>
                        <input type="number" name="year" id="editEventYear" class="form-control" required min="2000" max="2100">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Slug</label>
                        <input type="text" name="slug" id="editEventSlug" class="form-control" maxlength="120">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Tuan Rumah</label>
                        <select name="host_region_id" id="editEventHostRegion" class="form-select">
                            <option value="">-- Belum ditetapkan --</option>
                            <?php foreach ($regions as $reg): ?>
                                <option value="<?= (int) $reg['id'] ?>"><?= $escape($reg['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Tanggal Mulai</label>
                        <input type="date" name="starts_on" id="editEventStartsOn" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Tanggal Selesai</label>
                        <input type="date" name="ends_on" id="editEventEndsOn" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Status</label>
                        <select name="status" id="editEventStatus" class="form-select" required>
                            <?php foreach ($statusMeta as $key => [$label, $_cls]): ?>
                                <option value="<?= $escape($key) ?>"><?= $escape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Buka Pendaftaran (opsional)</label>
                        <input type="datetime-local" name="registration_opens_at" id="editEventRegOpens" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Tutup Pendaftaran (opsional)</label>
                        <input type="datetime-local" name="registration_closes_at" id="editEventRegCloses" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-emerald btn-sm px-3">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Event Modal -->
<div class="modal fade" id="deleteEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="deleteEventForm" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-danger">Hapus Event</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="small mb-2">
                    Anda yakin ingin menghapus event <strong id="deleteEventName"></strong>? Tindakan ini tidak dapat dibatalkan.
                </p>
                <div class="alert alert-danger small py-2 px-3 mb-3 d-none" id="deleteEventWarningBox">
                    <div class="fw-semibold mb-1">Perhatian &mdash; Dampak Penghapusan Permanen:</div>
                    <ul class="mb-0 ps-3" id="deleteEventWarningList"></ul>
                </div>
                <div class="form-check d-none" id="deleteEventConfirmWrap">
                    <input class="form-check-input" type="checkbox" name="confirm_force" value="1" id="deleteEventConfirmCheck">
                    <label class="form-check-label small fw-medium text-danger" for="deleteEventConfirmCheck">
                        Saya memahami bahwa event dan seluruh data terkait di atas akan dihapus permanen.
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm px-3" id="deleteEventSubmitBtn">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<?php
$baseEventsUrl = json_encode(BASEURL . 'dashboard/events/', JSON_UNESCAPED_SLASHES);
$pageScript = <<<HTML
<script>
    (() => {
        const baseUrl = {$baseEventsUrl};

        const editModal = document.getElementById('editEventModal');
        if (editModal) {
            editModal.addEventListener('show.bs.modal', (event) => {
                const btn = event.relatedTarget;
                if (!btn) return;
                document.getElementById('editEventForm').action = baseUrl + btn.dataset.id + '/update';
                document.getElementById('editEventName').value = btn.dataset.name || '';
                document.getElementById('editEventSlug').value = btn.dataset.slug || '';
                document.getElementById('editEventHostRegion').value = btn.dataset.hostRegionId || '';
                document.getElementById('editEventYear').value = btn.dataset.year || '';
                document.getElementById('editEventStartsOn').value = btn.dataset.startsOn || '';
                document.getElementById('editEventEndsOn').value = btn.dataset.endsOn || '';
                document.getElementById('editEventRegOpens').value = btn.dataset.regOpens || '';
                document.getElementById('editEventRegCloses').value = btn.dataset.regCloses || '';
                document.getElementById('editEventStatus').value = btn.dataset.status || 'draft';
            });
        }

        const deleteModal = document.getElementById('deleteEventModal');
        const confirmCheck = document.getElementById('deleteEventConfirmCheck');
        const submitBtn = document.getElementById('deleteEventSubmitBtn');
        if (confirmCheck && submitBtn) {
            confirmCheck.addEventListener('change', () => {
                submitBtn.disabled = !confirmCheck.checked;
            });
        }

        if (deleteModal) {
            deleteModal.addEventListener('show.bs.modal', (event) => {
                const btn = event.relatedTarget;
                if (!btn) return;
                document.getElementById('deleteEventForm').action = baseUrl + btn.dataset.id + '/delete';
                document.getElementById('deleteEventName').textContent = btn.dataset.name || '';

                const status = btn.dataset.status || '';
                const statusLabel = btn.dataset.statusLabel || status;
                const activeCount = parseInt(btn.dataset.active || '0', 10);
                const archivedCount = parseInt(btn.dataset.archived || '0', 10);
                const scheduleCount = parseInt(btn.dataset.schedules || '0', 10);
                const scoreCount = parseInt(btn.dataset.scores || '0', 10);

                const warnings = [];
                if (status === 'registration' || status === 'ongoing') {
                    warnings.push('Event saat ini berstatus aktif: ' + statusLabel + '.');
                }
                if (activeCount > 0) {
                    warnings.push(activeCount + ' peserta aktif akan ikut terhapus permanen.');
                }
                if (archivedCount > 0) {
                    warnings.push(archivedCount + ' peserta terarsip (soft delete) akan dihapus permanen.');
                }
                if (scheduleCount > 0) {
                    warnings.push(scheduleCount + ' jadwal & penugasan dewan hakim akan dihapus permanen.');
                }
                if (scoreCount > 0) {
                    warnings.push(scoreCount + ' catatan nilai penilaian akan dihapus permanen.');
                }

                const warnBox = document.getElementById('deleteEventWarningBox');
                const warnList = document.getElementById('deleteEventWarningList');
                const confirmWrap = document.getElementById('deleteEventConfirmWrap');

                if (warnList) {
                    warnList.innerHTML = '';
                    warnings.forEach((msg) => {
                        const li = document.createElement('li');
                        li.textContent = msg;
                        warnList.appendChild(li);
                    });
                }

                const requiresConfirm = warnings.length > 0;
                if (warnBox) warnBox.classList.toggle('d-none', !requiresConfirm);
                if (confirmWrap) confirmWrap.classList.toggle('d-none', !requiresConfirm);
                if (confirmCheck) {
                    confirmCheck.checked = false;
                    confirmCheck.required = requiresConfirm;
                }
                if (submitBtn) {
                    submitBtn.disabled = requiresConfirm;
                }
            });
        }
    })();
</script>
HTML;
require BASEPATH . '/app/view/layouts/admin_footer.php';
?>

