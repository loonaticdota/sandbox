<?php
require BASEPATH . '/app/view/layouts/admin_header.php';

$statusMeta = [
    'verified' => ['Terverifikasi', 'bg-success-subtle text-success'],
    'pending'  => ['Menunggu', 'bg-warning-subtle text-warning-emphasis'],
    'revision' => ['Perlu Revisi', 'bg-danger-subtle text-danger'],
    'rejected' => ['Ditolak', 'bg-secondary-subtle text-secondary'],
];

$buildScopeUrl = static function (string|int $eventScope) use ($filters): string {
    $query = array_filter([
        'event'  => $eventScope === 'all' ? 'all' : (int) $eventScope,
        'q'      => $filters['q'] !== '' ? $filters['q'] : null,
        'region' => $filters['region'] > 0 ? $filters['region'] : null,
        'branch' => $filters['branch'] > 0 ? $filters['branch'] : null,
        'status' => $filters['status'] !== '' ? $filters['status'] : null,
    ], static fn($v) => $v !== null);

    $qs = http_build_query($query);
    return BASEURL . 'dashboard/participants' . ($qs !== '' ? '?' . $qs : '');
};

$buildPageUrl = static function (int $targetPage) use ($filters, $showAllEvents): string {
    $query = array_filter([
        'q'      => $filters['q'] !== '' ? $filters['q'] : null,
        'event'  => $showAllEvents ? 'all' : $filters['event'],
        'region' => $filters['region'] > 0 ? $filters['region'] : null,
        'branch' => $filters['branch'] > 0 ? $filters['branch'] : null,
        'status' => $filters['status'] !== '' ? $filters['status'] : null,
        'page'   => $targetPage > 1 ? $targetPage : null,
    ], static fn($v) => $v !== null);

    $qs = http_build_query($query);
    return BASEURL . 'dashboard/participants' . ($qs !== '' ? '?' . $qs : '');
};

$eventOptionLabel = static function (array $ev): string {
    $location = trim((string) ($ev['host_region_name'] ?? ''));
    $year = (int) ($ev['year'] ?? 0);
    $label = (string) $ev['name'];
    if ($year > 0) {
        $label .= " ({$year})";
    }
    if ($location !== '') {
        $label .= " — {$location}";
    }
    return $label;
};

$hasActiveFilters = $filters['q'] !== ''
    || (!$isRegionScoped && $filters['region'] > 0)
    || $filters['branch'] > 0
    || $filters['status'] !== '';

$colSpan = $showAllEvents ? 7 : 6;
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Data Peserta</h1>
        <p class="text-muted small mb-0">
            <?php if ($showAllEvents): ?>
                Menampilkan <strong>semua peserta terdaftar</strong> di seluruh event platform<?= $isRegionScoped ? ' dari kafilah daerah Anda' : '' ?>.
            <?php else: ?>
                Menampilkan peserta untuk event <strong><?= $escape($selectedEvent['name']) ?></strong> (<?= (int) $selectedEvent['year'] ?>).
            <?php endif; ?>
        </p>
    </div>
    <?php if ($canCreate): ?>
        <div>
            <button type="button" class="btn btn-emerald btn-sm d-inline-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#createParticipantModal">
                <?= $icons['plus'] ?>
                <span>Tambah Peserta</span>
            </button>
        </div>
    <?php endif; ?>
</div>

<!-- Event Scope Switcher -->
<div class="panel-card p-2 px-3 mb-4 d-flex flex-wrap align-items-center gap-2">
    <span class="small fw-semibold text-muted me-1">Cakupan Event:</span>
    <a
        href="<?= $escape($buildScopeUrl('all')) ?>"
        class="btn btn-sm rounded-pill px-3 filter-pill <?= $showAllEvents ? 'active' : 'btn-outline-secondary' ?>"
    >
        Semua Peserta
        <span class="badge rounded-pill ms-1 <?= $showAllEvents ? 'bg-white text-dark' : 'bg-light text-dark border' ?>">
            <?= number_format((int) $allEventsTotal) ?>
        </span>
    </a>

    <?php foreach (array_slice($events, 0, 5) as $ev): ?>
        <?php $isSelected = !$showAllEvents && $filters['event'] === (int) $ev['id']; ?>
        <a
            href="<?= $escape($buildScopeUrl((int) $ev['id'])) ?>"
            class="btn btn-sm rounded-pill px-3 filter-pill <?= $isSelected ? 'active' : 'btn-outline-secondary' ?>"
        >
            <?= $escape($ev['name']) ?>
            <span class="badge rounded-pill ms-1 <?= $isSelected ? 'bg-white text-dark' : 'bg-light text-dark border' ?>">
                <?= number_format((int) $ev['participant_count']) ?>
            </span>
        </a>
    <?php endforeach; ?>

    <?php if (count($events) > 5): ?>
        <select
            class="form-select form-select-sm ms-auto"
            style="max-width: 240px;"
            aria-label="Pilih event lain"
            onchange="if (this.value) window.location.href = this.value;"
        >
            <option value="">Pilih event lainnya...</option>
            <?php foreach (array_slice($events, 5) as $ev): ?>
                <option value="<?= $escape($buildScopeUrl((int) $ev['id'])) ?>" <?= (!$showAllEvents && $filters['event'] === (int) $ev['id']) ? 'selected' : '' ?>>
                    <?= $escape($ev['name']) ?> (<?= (int) $ev['participant_count'] ?>)
                </option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>
</div>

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

<!-- Summary KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="panel-card p-3">
            <div class="text-muted small">Total Peserta</div>
            <div class="fs-4 fw-bold mt-1"><?= number_format((int) ($summary['total'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="panel-card p-3">
            <div class="text-muted small">Terverifikasi</div>
            <div class="fs-4 fw-bold text-success mt-1"><?= number_format((int) ($summary['verified_count'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="panel-card p-3">
            <div class="text-muted small">Menunggu Verifikasi</div>
            <div class="fs-4 fw-bold text-warning-emphasis mt-1"><?= number_format((int) ($summary['pending_count'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="panel-card p-3">
            <div class="text-muted small">Revisi / Ditolak</div>
            <div class="fs-4 fw-bold text-danger mt-1"><?= number_format((int) ($summary['issue_count'] ?? 0)) ?></div>
        </div>
    </div>
</div>

<!-- Filters & Table -->
<div class="panel-card overflow-hidden">
    <form method="GET" action="<?= BASEURL ?>dashboard/participants" class="p-3 border-bottom d-flex flex-wrap gap-2 align-items-center">
        <div class="position-relative flex-grow-1" style="min-width: 220px; max-width: 300px;">
            <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted d-flex">
                <?= $icons['search'] ?>
            </span>
            <input type="text" name="q" class="form-control form-control-sm ps-5" placeholder="Cari nama, kode, NIK..." value="<?= $escape($filters['q']) ?>">
        </div>

        <select name="event" class="form-select form-select-sm" style="max-width: 220px;">
            <option value="all" <?= $showAllEvents ? 'selected' : '' ?>>Semua Event (Lintas Event)</option>
            <?php foreach ($events as $ev): ?>
                <option value="<?= (int) $ev['id'] ?>" <?= (!$showAllEvents && $filters['event'] === (int) $ev['id']) ? 'selected' : '' ?>>
                    <?= $escape($ev['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <?php if (!$isRegionScoped): ?>
            <select name="region" class="form-select form-select-sm" style="max-width: 190px;">
                <option value="">Semua Daerah</option>
                <?php foreach ($regions as $reg): ?>
                    <option value="<?= (int) $reg['id'] ?>" <?= $filters['region'] === (int) $reg['id'] ? 'selected' : '' ?>>
                        <?= $escape($reg['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>

        <select name="branch" class="form-select form-select-sm" style="max-width: 190px;">
            <option value="">Semua Cabang</option>
            <?php foreach ($branches as $br): ?>
                <option value="<?= (int) $br['id'] ?>" <?= $filters['branch'] === (int) $br['id'] ? 'selected' : '' ?>>
                    <?= $escape($br['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="status" class="form-select form-select-sm" style="max-width: 160px;">
            <option value="">Semua Status</option>
            <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>>Menunggu</option>
            <option value="verified" <?= $filters['status'] === 'verified' ? 'selected' : '' ?>>Terverifikasi</option>
            <option value="revision" <?= $filters['status'] === 'revision' ? 'selected' : '' ?>>Perlu Revisi</option>
            <option value="rejected" <?= $filters['status'] === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
        </select>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-emerald px-3">Filter</button>
            <?php if ($hasActiveFilters): ?>
                <a href="<?= $escape($buildScopeUrl($showAllEvents ? 'all' : $filters['event'])) ?>" class="btn btn-sm btn-outline-secondary px-3">Reset Filter</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Peserta</th>
                    <?php if ($showAllEvents): ?>
                        <th>Event Terdaftar</th>
                    <?php endif; ?>
                    <th>Asal Daerah</th>
                    <th>Cabang / Golongan</th>
                    <th>Status</th>
                    <th>Tgl Daftar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($participants)): ?>
                    <tr>
                        <td colspan="<?= $colSpan ?>" class="text-center text-muted small py-4">
                            Tidak ada data peserta yang ditemukan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($participants as $row): ?>
                        <?php
                        $rowId = (int) $row['id'];
                        [$label, $badgeClass] = $statusMeta[$row['status']] ?? [$row['status'], 'bg-light text-dark'];
                        $genderText = $row['gender'] === 'P' ? 'Putri' : 'Putra';
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar-circle d-inline-flex align-items-center justify-content-center">
                                        <?= $escape(strtoupper(substr($row['full_name'], 0, 1))) ?>
                                    </span>
                                    <div class="lh-sm">
                                        <div class="fw-semibold text-dark"><?= $escape($row['full_name']) ?></div>
                                        <div class="text-muted small">
                                            <?= $escape($row['registration_code']) ?> &middot; <?= $genderText ?>
                                            <?php if (!empty($row['nik'])): ?>
                                                &middot; NIK <?= $escape($row['nik']) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <?php if ($showAllEvents): ?>
                                <td class="small">
                                    <a
                                        href="<?= $escape($buildScopeUrl((int) $row['event_id'])) ?>"
                                        class="text-decoration-none fw-medium text-dark d-inline-block"
                                        title="Filter ke event ini"
                                    >
                                        <?= $escape($row['event_name']) ?>
                                    </a>
                                    <div class="text-muted" style="font-size: 0.74rem;"><?= (int) $row['event_year'] ?></div>
                                </td>
                            <?php endif; ?>
                            <td class="small text-nowrap"><?= $escape($row['region_name']) ?></td>
                            <td>
                                <div class="small fw-medium text-dark"><?= $escape($row['branch_name']) ?></div>
                                <div class="text-muted" style="font-size: 0.76rem;"><?= $escape($row['category_name']) ?></div>
                            </td>
                            <td>
                                <span class="badge rounded-pill <?= $badgeClass ?>"><?= $escape($label) ?></span>
                                <?php if (!empty($row['verification_notes'])): ?>
                                    <div class="text-muted mt-1" style="font-size: 0.74rem; max-width: 220px;">
                                        <?= $escape($row['verification_notes']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted text-nowrap">
                                <?= $escape(date('d M Y', strtotime($row['created_at']))) ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <?php if ($canVerify): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-success btn-icon"
                                            title="Verifikasi status"
                                            data-bs-toggle="modal"
                                            data-bs-target="#verifyParticipantModal"
                                            data-id="<?= $rowId ?>"
                                            data-name="<?= $escape($row['full_name']) ?>"
                                            data-code="<?= $escape($row['registration_code']) ?>"
                                            data-status="<?= $escape($row['status']) ?>"
                                            data-notes="<?= $escape($row['verification_notes'] ?? '') ?>"
                                        >
                                            <?= $icons['check'] ?>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($canCreate): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-secondary btn-icon"
                                            title="Edit peserta"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editParticipantModal"
                                            data-id="<?= $rowId ?>"
                                            data-event-id="<?= (int) $row['event_id'] ?>"
                                            data-region-id="<?= (int) $row['region_id'] ?>"
                                            data-category-id="<?= (int) $row['category_id'] ?>"
                                            data-full-name="<?= $escape($row['full_name']) ?>"
                                            data-nik="<?= $escape($row['nik'] ?? '') ?>"
                                            data-gender="<?= $escape($row['gender']) ?>"
                                            data-birth-place="<?= $escape($row['birth_place'] ?? '') ?>"
                                            data-birth-date="<?= $escape($row['birth_date'] ?? '') ?>"
                                            data-phone="<?= $escape($row['phone'] ?? '') ?>"
                                        >
                                            <?= $icons['edit'] ?>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($canDelete): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger btn-icon"
                                            title="Hapus peserta"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteParticipantModal"
                                            data-id="<?= $rowId ?>"
                                            data-name="<?= $escape($row['full_name']) ?>"
                                            data-code="<?= $escape($row['registration_code']) ?>"
                                        >
                                            <?= $icons['trash'] ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pagination['totalPages'] > 1): ?>
        <div class="p-3 border-top d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
            <div class="small text-muted">
                Halaman <?= $pagination['page'] ?> dari <?= $pagination['totalPages'] ?> (<?= number_format($pagination['totalRows']) ?> peserta)
            </div>
            <nav aria-label="Paginasi peserta">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= $pagination['page'] <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $escape($buildPageUrl($pagination['page'] - 1)) ?>">&laquo;</a>
                    </li>
                    <?php for ($p = max(1, $pagination['page'] - 2); $p <= min($pagination['totalPages'], $pagination['page'] + 2); $p++): ?>
                        <li class="page-item <?= $p === $pagination['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="<?= $escape($buildPageUrl($p)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $pagination['page'] >= $pagination['totalPages'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $escape($buildPageUrl($pagination['page'] + 1)) ?>">&raquo;</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php if ($canCreate): ?>
    <!-- Create Participant Modal -->
    <div class="modal fade" id="createParticipantModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form method="POST" action="<?= BASEURL ?>dashboard/participants/store" class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Peserta Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-medium">Event</label>
                            <select name="event_id" id="createEventId" class="form-select" required>
                                <?php foreach ($events as $ev): ?>
                                    <option value="<?= (int) $ev['id'] ?>" <?= $defaultEventId === (int) $ev['id'] ? 'selected' : '' ?>>
                                        <?= $escape($eventOptionLabel($ev)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-medium">Daerah / Kafilah</label>
                            <?php if ($isRegionScoped): ?>
                                <input type="hidden" name="region_id" value="<?= (int) ($user['region_id'] ?? 0) ?>">
                                <?php
                                $myRegionName = 'Belum ditetapkan';
                                foreach ($regions as $reg) {
                                    if ((int) $reg['id'] === (int) ($user['region_id'] ?? 0)) {
                                        $myRegionName = $reg['name'];
                                        break;
                                    }
                                }
                                ?>
                                <input type="text" class="form-control bg-light" value="<?= $escape($myRegionName) ?>" disabled>
                            <?php else: ?>
                                <select name="region_id" class="form-select" required>
                                    <option value="">-- Pilih Daerah --</option>
                                    <?php foreach ($regions as $reg): ?>
                                        <option value="<?= (int) $reg['id'] ?>"><?= $escape($reg['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-medium">Cabang & Golongan Lomba</label>
                        <select name="category_id" id="createCategoryId" class="form-select" required>
                            <option value="">-- Pilih Golongan --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>">
                                    <?= $escape($cat['branch_name'] . ' — ' . $cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text small" id="createCategoryHint"></div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-medium">Nama Lengkap</label>
                            <input type="text" name="full_name" class="form-control" required maxlength="150">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-medium">NIK (16 digit, opsional)</label>
                            <input type="text" name="nik" class="form-control" pattern="\d{16}" maxlength="16" placeholder="7271xxxxxxxxxxxx">
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Jenis Kelamin</label>
                            <select name="gender" class="form-select" required>
                                <option value="L">Laki-laki (Putra)</option>
                                <option value="P">Perempuan (Putri)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Tempat Lahir</label>
                            <input type="text" name="birth_place" class="form-control" maxlength="100">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Tanggal Lahir</label>
                            <input type="date" name="birth_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">No. HP / WhatsApp (opsional)</label>
                            <input type="text" name="phone" class="form-control" maxlength="25" placeholder="08xxxxxxxxxx">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-emerald btn-sm px-3">Simpan Peserta</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Participant Modal -->
    <div class="modal fade" id="editParticipantModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form method="POST" action="" id="editParticipantForm" class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Data Peserta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-medium">Event</label>
                            <select name="event_id" id="editEventId" class="form-select" required>
                                <?php foreach ($events as $ev): ?>
                                    <option value="<?= (int) $ev['id'] ?>">
                                        <?= $escape($eventOptionLabel($ev)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-medium">Daerah / Kafilah</label>
                            <?php if ($isRegionScoped): ?>
                                <input type="hidden" name="region_id" id="editRegionId" value="<?= (int) ($user['region_id'] ?? 0) ?>">
                                <input type="text" class="form-control bg-light" value="<?= $escape($myRegionName ?? '') ?>" disabled>
                            <?php else: ?>
                                <select name="region_id" id="editRegionId" class="form-select" required>
                                    <?php foreach ($regions as $reg): ?>
                                        <option value="<?= (int) $reg['id'] ?>"><?= $escape($reg['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-medium">Cabang & Golongan Lomba</label>
                        <select name="category_id" id="editCategoryId" class="form-select" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>">
                                    <?= $escape($cat['branch_name'] . ' — ' . $cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-medium">Nama Lengkap</label>
                            <input type="text" name="full_name" id="editFullName" class="form-control" required maxlength="150">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-medium">NIK (16 digit, opsional)</label>
                            <input type="text" name="nik" id="editNik" class="form-control" pattern="\d{16}" maxlength="16">
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Jenis Kelamin</label>
                            <select name="gender" id="editGender" class="form-select" required>
                                <option value="L">Laki-laki (Putra)</option>
                                <option value="P">Perempuan (Putri)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Tempat Lahir</label>
                            <input type="text" name="birth_place" id="editBirthPlace" class="form-control" maxlength="100">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Tanggal Lahir</label>
                            <input type="date" name="birth_date" id="editBirthDate" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">No. HP / WhatsApp (opsional)</label>
                            <input type="text" name="phone" id="editPhone" class="form-control" maxlength="25">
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
<?php endif; ?>

<?php if ($canVerify): ?>
    <!-- Verify Participant Modal -->
    <div class="modal fade" id="verifyParticipantModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="" id="verifyParticipantForm" class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Verifikasi Peserta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Tentukan status verifikasi untuk <strong id="verifyTargetName"></strong> (<code id="verifyTargetCode"></code>).
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-medium">Status</label>
                        <select name="status" id="verifyStatus" class="form-select" required>
                            <option value="verified">Terverifikasi</option>
                            <option value="pending">Menunggu</option>
                            <option value="revision">Perlu Revisi</option>
                            <option value="rejected">Ditolak</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label small fw-medium">Catatan Verifikasi <span class="text-muted fw-normal">(wajib untuk Revisi/Ditolak)</span></label>
                        <textarea name="verification_notes" id="verifyNotes" rows="3" class="form-control" maxlength="500" placeholder="Contoh: Scan KTP kurang jelas, mohon unggah ulang."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-emerald btn-sm px-3">Simpan Status</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ($canDelete): ?>
    <!-- Delete Participant Modal -->
    <div class="modal fade" id="deleteParticipantModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="" id="deleteParticipantForm" class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-danger">Hapus Peserta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small mb-0">
                        Hapus peserta <strong id="deleteTargetName"></strong> (<code id="deleteTargetCode"></code>)? Data akan diarsipkan (soft delete) agar riwayat penilaian tetap aman.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php
$baseUrl = json_encode(BASEURL . 'dashboard/participants/', JSON_UNESCAPED_SLASHES);
$eventCatMapJson = json_encode($eventCategoryMap ?? [], JSON_UNESCAPED_SLASHES);
$pageScript = <<<HTML
<script>
    (() => {
        const baseUrl = {$baseUrl};
        const eventCatMap = {$eventCatMapJson};

        function filterCategoriesForEvent(eventSelect, categorySelect, hintEl) {
            if (!eventSelect || !categorySelect) return;
            const eventId = String(eventSelect.value || '');
            const allowed = Array.isArray(eventCatMap[eventId]) ? eventCatMap[eventId].map(String) : [];
            let visibleCount = 0;

            Array.from(categorySelect.options).forEach((opt) => {
                if (!opt.value) return;
                const ok = allowed.includes(String(opt.value));
                opt.hidden = !ok;
                opt.disabled = !ok;
                if (ok) visibleCount++;
            });

            if (categorySelect.value && !allowed.includes(String(categorySelect.value))) {
                categorySelect.value = '';
            }

            if (hintEl) {
                hintEl.textContent = visibleCount === 0
                    ? 'Belum ada golongan aktif pada event ini. Atur dulu di halaman Siapkan Event.'
                    : visibleCount + ' golongan aktif untuk event ini.';
            }
        }

        const createEventSel = document.getElementById('createEventId');
        const createCatSel = document.getElementById('createCategoryId');
        const createCatHint = document.getElementById('createCategoryHint');
        if (createEventSel && createCatSel) {
            filterCategoriesForEvent(createEventSel, createCatSel, createCatHint);
            createEventSel.addEventListener('change', () => {
                filterCategoriesForEvent(createEventSel, createCatSel, createCatHint);
            });
        }

        const editEventSel = document.getElementById('editEventId');
        const editCatSel = document.getElementById('editCategoryId');
        if (editEventSel && editCatSel) {
            editEventSel.addEventListener('change', () => {
                filterCategoriesForEvent(editEventSel, editCatSel, null);
            });
        }

        const editModal = document.getElementById('editParticipantModal');
        if (editModal) {
            editModal.addEventListener('show.bs.modal', (event) => {
                const btn = event.relatedTarget;
                if (!btn) return;
                document.getElementById('editParticipantForm').action = baseUrl + btn.dataset.id + '/update';
                document.getElementById('editEventId').value = btn.dataset.eventId || '';
                filterCategoriesForEvent(editEventSel, editCatSel, null);
                document.getElementById('editRegionId').value = btn.dataset.regionId || '';
                document.getElementById('editCategoryId').value = btn.dataset.categoryId || '';
                document.getElementById('editFullName').value = btn.dataset.fullName || '';
                document.getElementById('editNik').value = btn.dataset.nik || '';
                document.getElementById('editGender').value = btn.dataset.gender || 'L';
                document.getElementById('editBirthPlace').value = btn.dataset.birthPlace || '';
                document.getElementById('editBirthDate').value = btn.dataset.birthDate || '';
                document.getElementById('editPhone').value = btn.dataset.phone || '';
            });
        }

        const verifyModal = document.getElementById('verifyParticipantModal');
        if (verifyModal) {
            verifyModal.addEventListener('show.bs.modal', (event) => {
                const btn = event.relatedTarget;
                if (!btn) return;
                document.getElementById('verifyParticipantForm').action = baseUrl + btn.dataset.id + '/verify';
                document.getElementById('verifyTargetName').textContent = btn.dataset.name || '';
                document.getElementById('verifyTargetCode').textContent = btn.dataset.code || '';
                document.getElementById('verifyStatus').value = btn.dataset.status || 'pending';
                document.getElementById('verifyNotes').value = btn.dataset.notes || '';
            });
        }

        const deleteModal = document.getElementById('deleteParticipantModal');
        if (deleteModal) {
            deleteModal.addEventListener('show.bs.modal', (event) => {
                const btn = event.relatedTarget;
                if (!btn) return;
                document.getElementById('deleteParticipantForm').action = baseUrl + btn.dataset.id + '/delete';
                document.getElementById('deleteTargetName').textContent = btn.dataset.name || '';
                document.getElementById('deleteTargetCode').textContent = btn.dataset.code || '';
            });
        }
    })();
</script>
HTML;
require BASEPATH . '/app/view/layouts/admin_footer.php';
?>

