<?php
require BASEPATH . '/app/view/layouts/admin_header.php';

$roundMeta = [
    'penyisihan' => ['Penyisihan', 'bg-secondary-subtle text-secondary'],
    'semifinal'  => ['Semifinal', 'bg-warning-subtle text-warning-emphasis'],
    'final'      => ['Final', 'bg-success-subtle text-success'],
];

$schedStatusMeta = [
    'scheduled' => ['Terjadwal', 'bg-primary-subtle text-primary'],
    'ongoing'   => ['Berlangsung', 'bg-success-subtle text-success'],
    'completed' => ['Selesai', 'bg-info-subtle text-info-emphasis'],
    'cancelled' => ['Dibatalkan', 'bg-danger-subtle text-danger'],
];

$toInputDt = static fn(?string $dt): string => $dt ? str_replace(' ', 'T', substr($dt, 0, 16)) : '';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Manajemen Event</h1>
        <p class="text-muted small mb-0">Atur majelis/lokasi lomba, jadwal pelaksanaan, dan penugasan dewan hakim per event.</p>
    </div>
    <?php if ($selectedEventId > 0): ?>
        <div class="d-flex gap-2">
            <a href="<?= BASEURL ?>dashboard/events/<?= $selectedEventId ?>/prepare" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 px-3 py-2">
                Siapkan Event
            </a>
            <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#createVenueModal">
                <?= $icons['plus'] ?><span>Tambah Majelis</span>
            </button>
            <button type="button" class="btn btn-emerald btn-sm d-inline-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#createScheduleModal" <?= (empty($venues) || empty($categories)) ? 'disabled title="Tambahkan majelis dan aktifkan golongan event terlebih dahulu"' : '' ?>>
                <?= $icons['plus'] ?><span>Tambah Jadwal</span>
            </button>
        </div>
    <?php endif; ?>
</div>

<?php require BASEPATH . '/app/view/layouts/event_tabs.php'; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show py-2 px-3 small" role="alert"><?= $escape($success) ?><button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small" role="alert"><?= $escape($error) ?><button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php if (empty($events)): ?>
    <div class="panel-card p-4 text-center text-muted small">
        Belum ada event. Silakan buat event terlebih dahulu di tab <a href="<?= BASEURL ?>dashboard/events">Daftar Event</a>.
    </div>
<?php else: ?>
    <!-- Event Switcher -->
    <div class="panel-card p-3 mb-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
        <div class="small text-muted">Menampilkan majelis & jadwal untuk event:</div>
        <select class="form-select form-select-sm" style="max-width: 340px;" onchange="window.location.href = '<?= BASEURL ?>dashboard/events/schedules?event=' + this.value;">
            <?php foreach ($events as $ev): ?>
                <option value="<?= (int) $ev['id'] ?>" <?= (int) $ev['id'] === $selectedEventId ? 'selected' : '' ?>>
                    <?= $escape($ev['name']) ?> (<?= (int) $ev['year'] ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <?php if (!$hasEventCategories || !$hasEventJudges): ?>
        <div class="alert alert-warning small mb-4">
            <?php if (!$hasEventCategories): ?>
                <div>Event ini belum memiliki cabang/golongan aktif. <a href="<?= BASEURL ?>dashboard/events/<?= $selectedEventId ?>/prepare?step=categories" class="alert-link">Pilih Cabang & Golongan di Siapkan Event</a>.</div>
            <?php endif; ?>
            <?php if (!$hasEventJudges): ?>
                <div>Event ini belum memiliki dewan hakim yang ditetapkan. <a href="<?= BASEURL ?>dashboard/events/<?= $selectedEventId ?>/prepare?step=judges" class="alert-link">Tetapkan Dewan Hakim di Siapkan Event</a>.</div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="row g-3 g-lg-4">
        <!-- Majelis / Venues -->
        <div class="col-12 col-xl-4">
            <div class="panel-card overflow-hidden h-100">
                <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                    <h2 class="h6 fw-bold mb-0">Majelis / Lokasi</h2>
                    <span class="badge bg-light text-dark border"><?= count($venues) ?></span>
                </div>
                <?php if (empty($venues)): ?>
                    <div class="p-4 text-center text-muted small">
                        Belum ada majelis. Tambahkan majelis terlebih dahulu sebelum membuat jadwal.
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($venues as $v): ?>
                            <?php
                            $vid = (int) $v['id'];
                            $vActive = (int) $v['is_active'] === 1;
                            $vLocked = (int) $v['schedule_count'] > 0;
                            ?>
                            <li class="list-group-item d-flex align-items-start justify-content-between gap-2 py-3">
                                <div class="lh-sm">
                                    <div class="fw-semibold text-dark small">
                                        <?= $escape($v['name']) ?>
                                        <?php if (!$vActive): ?><span class="badge bg-secondary-subtle text-secondary ms-1">Nonaktif</span><?php endif; ?>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                        <?= $escape($v['location'] ?: 'Lokasi belum diisi') ?>
                                        <?php if (!empty($v['capacity'])): ?> &middot; Kapasitas <?= (int) $v['capacity'] ?><?php endif; ?>
                                        &middot; <?= (int) $v['schedule_count'] ?> jadwal
                                    </div>
                                </div>
                                <div class="d-inline-flex gap-1 flex-shrink-0">
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-icon" title="Edit majelis" data-bs-toggle="modal" data-bs-target="#editVenueModal" data-id="<?= $vid ?>" data-name="<?= $escape($v['name']) ?>" data-location="<?= $escape($v['location'] ?? '') ?>" data-capacity="<?= $escape($v['capacity'] ?? '') ?>" data-active="<?= $vActive ? '1' : '0' ?>"><?= $icons['edit'] ?></button>
                                    <form method="POST" action="<?= BASEURL ?>dashboard/events/venues/<?= $vid ?>/delete" class="d-inline" onsubmit="return confirm('Hapus majelis ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" title="<?= $vLocked ? 'Masih dipakai jadwal' : 'Hapus majelis' ?>" <?= $vLocked ? 'disabled' : '' ?>><?= $icons['trash'] ?></button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Jadwal Lomba -->
        <div class="col-12 col-xl-8">
            <div class="panel-card overflow-hidden h-100">
                <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                    <h2 class="h6 fw-bold mb-0">Jadwal Perlombaan</h2>
                    <span class="badge bg-light text-dark border"><?= count($schedules) ?> jadwal</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Waktu</th><th>Cabang / Golongan</th><th>Majelis</th><th>Babak & Status</th><th>Dewan Hakim</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                            <?php if (empty($schedules)): ?>
                                <tr><td colspan="6" class="text-center text-muted small py-4">Belum ada jadwal lomba untuk event ini.</td></tr>
                            <?php else: ?>
                                <?php foreach ($schedules as $s): ?>
                                    <?php
                                    $sid = (int) $s['id'];
                                    [$rLabel, $rClass] = $roundMeta[$s['round']] ?? [$s['round'], 'bg-light text-dark'];
                                    [$stLabel, $stClass] = $schedStatusMeta[$s['status']] ?? [$s['status'], 'bg-light text-dark'];
                                    $assigned = $assignedBySchedule[$sid] ?? [];
                                    $sLocked = (int) $s['score_count'] > 0;
                                    ?>
                                    <tr>
                                        <td class="small text-nowrap">
                                            <div class="fw-medium text-dark"><?= $escape(date('d M Y', strtotime($s['starts_at']))) ?></div>
                                            <div class="text-muted" style="font-size: 0.74rem;">
                                                <?= $escape(date('H:i', strtotime($s['starts_at']))) ?>
                                                <?= $s['ends_at'] ? ' – ' . $escape(date('H:i', strtotime($s['ends_at']))) : '' ?>
                                            </div>
                                        </td>
                                        <td class="small">
                                            <div class="fw-medium text-dark"><?= $escape($s['branch_name']) ?></div>
                                            <div class="text-muted" style="font-size: 0.74rem;"><?= $escape($s['category_name']) ?></div>
                                        </td>
                                        <td class="small text-nowrap"><?= $escape($s['venue_name']) ?></td>
                                        <td>
                                            <div class="d-flex flex-column gap-1 align-items-start">
                                                <span class="badge rounded-pill <?= $rClass ?>"><?= $escape($rLabel) ?></span>
                                                <span class="badge rounded-pill <?= $stClass ?>"><?= $escape($stLabel) ?></span>
                                            </div>
                                        </td>
                                        <td class="small">
                                            <?php if (empty($assigned)): ?>
                                                <span class="text-muted">Belum ditugaskan</span>
                                            <?php else: ?>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <?php foreach ($assigned as $aj): ?>
                                                        <span class="badge bg-light text-dark border fw-normal" title="<?= $escape(ucfirst($aj['assignment_role'])) ?>">
                                                            <?= $escape($aj['full_name']) ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex gap-1">
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary btn-icon"
                                                    title="Atur Dewan Hakim"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#assignJudgesModal"
                                                    data-id="<?= $sid ?>"
                                                    data-assigned="<?= $escape(json_encode(array_map(static fn($x) => ['id' => (int) $x['judge_id'], 'role' => $x['assignment_role']], $assigned))) ?>"
                                                ><?= $icons['award'] ?></button>
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-secondary btn-icon"
                                                    title="Edit jadwal"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editScheduleModal"
                                                    data-id="<?= $sid ?>"
                                                    data-category-id="<?= (int) $s['category_id'] ?>"
                                                    data-venue-id="<?= (int) $s['venue_id'] ?>"
                                                    data-round="<?= $escape($s['round']) ?>"
                                                    data-starts-at="<?= $escape($toInputDt($s['starts_at'])) ?>"
                                                    data-ends-at="<?= $escape($toInputDt($s['ends_at'])) ?>"
                                                    data-status="<?= $escape($s['status']) ?>"
                                                ><?= $icons['edit'] ?></button>
                                                <form method="POST" action="<?= BASEURL ?>dashboard/events/schedules/<?= $sid ?>/delete" class="d-inline" onsubmit="return confirm('Hapus jadwal ini?');">
                                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" title="<?= $sLocked ? 'Sudah memiliki nilai' : 'Hapus jadwal' ?>" <?= $sLocked ? 'disabled' : '' ?>><?= $icons['trash'] ?></button>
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
        </div>
    </div>

    <!-- Create Venue Modal -->
    <div class="modal fade" id="createVenueModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="<?= BASEURL ?>dashboard/events/venues/store" class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <input type="hidden" name="event_id" value="<?= $selectedEventId ?>">
                <div class="modal-header"><h5 class="modal-title fw-bold">Tambah Majelis / Lokasi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label small fw-medium">Nama Majelis</label><input type="text" name="name" class="form-control" required maxlength="140" placeholder="Contoh: Majelis 1 - Arena Utama"></div>
                    <div class="mb-3"><label class="form-label small fw-medium">Lokasi / Gedung</label><input type="text" name="location" class="form-control" maxlength="255"></div>
                    <div class="row g-3 align-items-center">
                        <div class="col-md-5"><label class="form-label small fw-medium">Kapasitas</label><input type="number" name="capacity" class="form-control" min="1"></div>
                        <div class="col-md-7 pt-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="cvActive" checked><label class="form-check-label small" for="cvActive">Aktif</label></div></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3">Simpan</button></div>
            </form>
        </div>
    </div>

    <!-- Edit Venue Modal -->
    <div class="modal fade" id="editVenueModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="" id="editVenueForm" class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="modal-header"><h5 class="modal-title fw-bold">Edit Majelis / Lokasi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label small fw-medium">Nama Majelis</label><input type="text" name="name" id="evName" class="form-control" required maxlength="140"></div>
                    <div class="mb-3"><label class="form-label small fw-medium">Lokasi / Gedung</label><input type="text" name="location" id="evLocation" class="form-control" maxlength="255"></div>
                    <div class="row g-3 align-items-center">
                        <div class="col-md-5"><label class="form-label small fw-medium">Kapasitas</label><input type="number" name="capacity" id="evCapacity" class="form-control" min="1"></div>
                        <div class="col-md-7 pt-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="evActive"><label class="form-check-label small" for="evActive">Aktif</label></div></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3">Simpan Perubahan</button></div>
            </form>
        </div>
    </div>

    <!-- Create Schedule Modal -->
    <div class="modal fade" id="createScheduleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="<?= BASEURL ?>dashboard/events/schedules/store" class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <input type="hidden" name="event_id" value="<?= $selectedEventId ?>">
                <div class="modal-header"><h5 class="modal-title fw-bold">Tambah Jadwal Lomba</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label small fw-medium">Cabang & Golongan</label><select name="category_id" class="form-select" required><?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>"><?= $escape($cat['branch_name'] . ' — ' . $cat['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label small fw-medium">Majelis / Lokasi</label><select name="venue_id" class="form-select" required><?php foreach ($venues as $v): ?><option value="<?= (int) $v['id'] ?>"><?= $escape($v['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6"><label class="form-label small fw-medium">Babak</label><select name="round" class="form-select"><option value="penyisihan">Penyisihan</option><option value="semifinal">Semifinal</option><option value="final">Final</option></select></div>
                        <div class="col-md-6"><label class="form-label small fw-medium">Status</label><select name="status" class="form-select"><option value="scheduled">Terjadwal</option><option value="ongoing">Berlangsung</option><option value="completed">Selesai</option><option value="cancelled">Dibatalkan</option></select></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-medium">Mulai</label><input type="datetime-local" name="starts_at" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label small fw-medium">Selesai (opsional)</label><input type="datetime-local" name="ends_at" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3">Simpan</button></div>
            </form>
        </div>
    </div>

    <!-- Edit Schedule Modal -->
    <div class="modal fade" id="editScheduleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="" id="editScheduleForm" class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="modal-header"><h5 class="modal-title fw-bold">Edit Jadwal Lomba</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label small fw-medium">Cabang & Golongan</label><select name="category_id" id="esCat" class="form-select" required><?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>"><?= $escape($cat['branch_name'] . ' — ' . $cat['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label small fw-medium">Majelis / Lokasi</label><select name="venue_id" id="esVenue" class="form-select" required><?php foreach ($venues as $v): ?><option value="<?= (int) $v['id'] ?>"><?= $escape($v['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6"><label class="form-label small fw-medium">Babak</label><select name="round" id="esRound" class="form-select"><option value="penyisihan">Penyisihan</option><option value="semifinal">Semifinal</option><option value="final">Final</option></select></div>
                        <div class="col-md-6"><label class="form-label small fw-medium">Status</label><select name="status" id="esStatus" class="form-select"><option value="scheduled">Terjadwal</option><option value="ongoing">Berlangsung</option><option value="completed">Selesai</option><option value="cancelled">Dibatalkan</option></select></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-medium">Mulai</label><input type="datetime-local" name="starts_at" id="esStart" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label small fw-medium">Selesai (opsional)</label><input type="datetime-local" name="ends_at" id="esEnd" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3">Simpan Perubahan</button></div>
            </form>
        </div>
    </div>

    <!-- Assign Judges Modal -->
    <div class="modal fade" id="assignJudgesModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" action="" id="assignJudgesForm" class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="modal-header"><h5 class="modal-title fw-bold">Atur Dewan Hakim</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <?php if (empty($judges)): ?>
                        <div class="text-muted small">Belum ada dewan hakim yang ditetapkan untuk event ini. Atur dulu di <a href="<?= BASEURL ?>dashboard/events/<?= $selectedEventId ?>/prepare?step=judges">Siapkan Event &rarr; Dewan Hakim</a>.</div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($judges as $j): ?>
                                <?php $jid = (int) $j['id']; ?>
                                <div class="d-flex align-items-center justify-content-between gap-2 p-2 border rounded-2">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input judge-check" type="checkbox" name="judges[]" value="<?= $jid ?>" id="aj<?= $jid ?>">
                                        <label class="form-check-label small fw-medium" for="aj<?= $jid ?>">
                                            <?= $escape($j['full_name']) ?>
                                            <?php if (!empty($j['expertise'])): ?><span class="text-muted fw-normal d-block" style="font-size: 0.72rem;"><?= $escape($j['expertise']) ?></span><?php endif; ?>
                                        </label>
                                    </div>
                                    <select name="judge_roles[<?= $jid ?>]" id="ajRole<?= $jid ?>" class="form-select form-select-sm" style="max-width: 130px;">
                                        <option value="anggota">Anggota</option>
                                        <option value="ketua">Ketua</option>
                                        <option value="sekretaris">Sekretaris</option>
                                        <option value="panitera">Panitera</option>
                                    </select>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3" <?= empty($judges) ? 'disabled' : '' ?>>Simpan Penugasan</button></div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php
$vBase = json_encode(BASEURL . 'dashboard/events/venues/', JSON_UNESCAPED_SLASHES);
$sBase = json_encode(BASEURL . 'dashboard/events/schedules/', JSON_UNESCAPED_SLASHES);
$pageScript = <<<HTML
<script>
    (() => {
        const vBase = {$vBase}, sBase = {$sBase};
        document.getElementById('editVenueModal')?.addEventListener('show.bs.modal', (e) => {
            const b = e.relatedTarget; if (!b) return;
            document.getElementById('editVenueForm').action = vBase + b.dataset.id + '/update';
            document.getElementById('evName').value = b.dataset.name || '';
            document.getElementById('evLocation').value = b.dataset.location || '';
            document.getElementById('evCapacity').value = b.dataset.capacity || '';
            document.getElementById('evActive').checked = b.dataset.active === '1';
        });
        document.getElementById('editScheduleModal')?.addEventListener('show.bs.modal', (e) => {
            const b = e.relatedTarget; if (!b) return;
            document.getElementById('editScheduleForm').action = sBase + b.dataset.id + '/update';
            document.getElementById('esCat').value = b.dataset.categoryId || '';
            document.getElementById('esVenue').value = b.dataset.venueId || '';
            document.getElementById('esRound').value = b.dataset.round || 'penyisihan';
            document.getElementById('esStart').value = b.dataset.startsAt || '';
            document.getElementById('esEnd').value = b.dataset.endsAt || '';
            document.getElementById('esStatus').value = b.dataset.status || 'scheduled';
        });
        document.getElementById('assignJudgesModal')?.addEventListener('show.bs.modal', (e) => {
            const b = e.relatedTarget; if (!b) return;
            document.getElementById('assignJudgesForm').action = sBase + b.dataset.id + '/judges';
            document.querySelectorAll('.judge-check').forEach((cb) => { cb.checked = false; });
            let list = [];
            try { list = JSON.parse(b.dataset.assigned || '[]'); } catch (_) {}
            list.forEach((item) => {
                const cb = document.getElementById('aj' + item.id);
                const roleSel = document.getElementById('ajRole' + item.id);
                if (cb) cb.checked = true;
                if (roleSel && item.role) roleSel.value = item.role;
            });
        });
    })();
</script>
HTML;
require BASEPATH . '/app/view/layouts/admin_footer.php';
?>

