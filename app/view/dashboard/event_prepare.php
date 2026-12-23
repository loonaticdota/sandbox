<?php
require BASEPATH . '/app/view/layouts/admin_header.php';

$eventId = (int) $event['id'];
$progressPct = (int) round(($completedSteps / 5) * 100);
$toInputDt = static fn(?string $dt): string => $dt ? str_replace(' ', 'T', substr($dt, 0, 16)) : '';

$steps = [
    ['key' => 'info',       'num' => 1, 'label' => 'Info & Waktu',       'done' => $readiness['info']],
    ['key' => 'categories', 'num' => 2, 'label' => 'Cabang & Golongan',  'done' => $readiness['categories']],
    ['key' => 'judges',     'num' => 3, 'label' => 'Dewan Hakim',        'done' => $readiness['judges']],
    ['key' => 'schedules',  'num' => 4, 'label' => 'Majelis & Jadwal',   'done' => $readiness['schedules']],
    ['key' => 'status',     'num' => 5, 'label' => 'Buka Pendaftaran',   'done' => $readiness['status']],
];

$statusMeta = [
    'draft'        => ['Draft', 'Persiapan internal, belum menerima pendaftaran.'],
    'registration' => ['Pendaftaran Dibuka', 'Peserta dapat didaftarkan pada cabang & golongan yang aktif.'],
    'ongoing'      => ['Sedang Berlangsung', 'Pelaksanaan perlombaan & penjadwalan sedang berjalan.'],
    'completed'    => ['Selesai', 'Seluruh rangkaian event telah selesai.'],
    'archived'     => ['Diarsipkan', 'Event disimpan sebagai arsip historis.'],
];
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
    <div>
        <div class="mb-1">
            <a href="<?= BASEURL ?>dashboard/events" class="text-decoration-none small text-muted">&larr; Kembali ke Daftar Event</a>
        </div>
        <h1 class="h4 fw-bold mb-1"><?= $escape($event['name']) ?></h1>
        <p class="text-muted small mb-0">
            <code><?= $escape($event['slug']) ?></code> &middot; Tahun <?= (int) $event['year'] ?>
            &middot; Tuan Rumah: <strong><?= $escape($event['host_region_name'] ?: 'Belum ditetapkan') ?></strong>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASEURL ?>dashboard/participants?event=<?= $eventId ?>" class="btn btn-outline-secondary btn-sm px-3 py-2">
            Lihat Peserta (<?= $participantsCount ?>)
        </a>
    </div>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show py-2 px-3 small" role="alert"><?= $escape($success) ?><button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small" role="alert"><?= $escape($error) ?><button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Sequential Stepper -->
<div class="panel-card p-3 mb-4">
    <div class="d-flex align-items-center justify-content-between small mb-2">
        <span class="fw-semibold text-dark">Progres Persiapan Event</span>
        <span class="text-muted"><?= $completedSteps ?>/5 langkah selesai (<?= $progressPct ?>%)</span>
    </div>
    <div class="progress progress-slim mb-3">
        <div class="progress-bar" style="width: <?= $progressPct ?>%;"></div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($steps as $s): ?>
            <?php
            $isActive = $step === $s['key'];
            $btnClass = $isActive
                ? 'btn-emerald'
                : ($s['done'] ? 'btn-outline-success' : 'btn-outline-secondary');
            ?>
            <a
                href="<?= BASEURL ?>dashboard/events/<?= $eventId ?>/prepare?step=<?= $escape($s['key']) ?>"
                class="btn btn-sm <?= $btnClass ?> d-inline-flex align-items-center gap-2 rounded-pill px-3"
            >
                <span class="badge rounded-pill <?= $isActive ? 'bg-white text-dark' : ($s['done'] ? 'bg-success text-white' : 'bg-light text-dark border') ?>">
                    <?= $s['done'] && !$isActive ? '✓' : $s['num'] ?>
                </span>
                <span><?= $escape($s['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Step Content -->
<?php if ($step === 'info'): ?>
    <div class="panel-card p-4">
        <h2 class="h6 fw-bold mb-1">Langkah 1 &mdash; Nama, Waktu & Tuan Rumah Event</h2>
        <p class="text-muted small mb-4">Lengkapi identitas dasar dan jadwal pendaftaran event sebelum menentukan cabang lomba.</p>

        <form method="POST" action="<?= BASEURL ?>dashboard/events/<?= $eventId ?>/prepare/info">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label class="form-label small fw-medium">Nama Event</label>
                    <input type="text" name="name" class="form-control" required maxlength="160" value="<?= $escape($event['name']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Tahun</label>
                    <input type="number" name="year" class="form-control" required min="2000" max="2100" value="<?= (int) $event['year'] ?>">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label small fw-medium">Slug</label>
                    <input type="text" name="slug" class="form-control" maxlength="120" value="<?= $escape($event['slug']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">Tuan Rumah</label>
                    <select name="host_region_id" class="form-select">
                        <option value="">-- Belum ditetapkan --</option>
                        <?php foreach ($regions as $reg): ?>
                            <option value="<?= (int) $reg['id'] ?>" <?= (int) ($event['host_region_id'] ?? 0) === (int) $reg['id'] ? 'selected' : '' ?>>
                                <?= $escape($reg['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label small fw-medium">Tanggal Mulai</label>
                    <input type="date" name="starts_on" class="form-control" required value="<?= $escape($event['starts_on']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">Tanggal Selesai</label>
                    <input type="date" name="ends_on" class="form-control" required value="<?= $escape($event['ends_on']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">Buka Pendaftaran</label>
                    <input type="datetime-local" name="registration_opens_at" class="form-control" value="<?= $escape($toInputDt($event['registration_opens_at'])) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">Tutup Pendaftaran</label>
                    <input type="datetime-local" name="registration_closes_at" class="form-control" value="<?= $escape($toInputDt($event['registration_closes_at'])) ?>">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-emerald px-4">Simpan & Lanjut ke Cabang &rarr;</button>
            </div>
        </form>
    </div>

<?php elseif ($step === 'categories'): ?>
    <div class="panel-card p-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-4">
            <div>
                <h2 class="h6 fw-bold mb-1">Langkah 2 &mdash; Cabang & Golongan Event</h2>
                <p class="text-muted small mb-0">Pilih golongan lomba yang dipertandingkan pada event ini beserta kuota opsional per daerah.</p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#maqraPreviewModal" data-mode="mushaf_page">Pratinjau Maqra</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="selectAllCats">Pilih Semua</button>
                <a href="<?= BASEURL ?>dashboard/events/branches" class="btn btn-sm btn-outline-secondary">Kelola Master Cabang</a>
            </div>
        </div>

        <form method="POST" action="<?= BASEURL ?>dashboard/events/<?= $eventId ?>/prepare/categories">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

            <?php if (empty($branches)): ?>
                <div class="alert alert-warning small">Belum ada master cabang lomba. Tambahkan dulu di <a href="<?= BASEURL ?>dashboard/events/branches">Master Cabang</a>.</div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3 mb-4">
                    <?php foreach ($branches as $branch): ?>
                        <?php
                        $cats = $categoriesByBranch[(int) $branch['id']] ?? [];
                        if (empty($cats)) {
                            continue;
                        }
                        $branchMaqraKey = $branch['maqra_display_mode'] ?? 'mushaf_page';
                        $branchMaqraLabel = $maqraDisplayModes[$branchMaqraKey]['label'] ?? $branchMaqraKey;
                        ?>
                        <div class="border rounded-3 overflow-hidden">
                            <div class="px-3 py-2 bg-light border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="fw-semibold small text-dark d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-dark-subtle text-dark"><?= $escape($branch['code']) ?></span>
                                    <span><?= $escape($branch['name']) ?></span>
                                    <button
                                        type="button"
                                        class="badge rounded-pill border-0 bg-primary-subtle text-primary fw-normal"
                                        style="cursor: pointer;"
                                        title="Klik untuk pratinjau"
                                        data-bs-toggle="modal"
                                        data-bs-target="#maqraPreviewModal"
                                        data-mode="<?= $escape($branchMaqraKey) ?>"
                                    >
                                        Default Maqra: <?= $escape($branchMaqraLabel) ?>
                                    </button>
                                </div>
                                <span class="text-muted" style="font-size: 0.74rem;"><?= count($cats) ?> golongan</span>
                            </div>
                            <div class="p-3">
                                <div class="row g-2">
                                    <?php foreach ($cats as $cat): ?>
                                        <?php
                                        $cid = (int) $cat['id'];
                                        $isChecked = isset($selectedCategories[$cid]);
                                        $isLocked = isset($lockedCategoryIds[$cid]);
                                        $quota = $selectedCategories[$cid]['quota_per_region'] ?? '';
                                        $selectedMode = (string) ($selectedCategories[$cid]['maqra_display_mode'] ?? '');
                                        ?>
                                        <div class="col-12">
                                            <div class="border rounded-2 p-2 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                                                <div class="form-check mb-0">
                                                    <input
                                                        class="form-check-input cat-check"
                                                        type="checkbox"
                                                        name="categories[]"
                                                        value="<?= $cid ?>"
                                                        id="ec<?= $cid ?>"
                                                        <?= ($isChecked || $isLocked) ? 'checked' : '' ?>
                                                        <?= $isLocked ? 'disabled' : '' ?>
                                                    >
                                                    <?php if ($isLocked): ?>
                                                        <input type="hidden" name="categories[]" value="<?= $cid ?>">
                                                    <?php endif; ?>
                                                    <label class="form-check-label small" for="ec<?= $cid ?>">
                                                        <span class="fw-medium text-dark"><?= $escape($cat['name']) ?></span>
                                                        <span class="text-muted d-block" style="font-size: 0.72rem;">
                                                            <?= $escape($cat['code']) ?>
                                                            <?php if ($cat['max_age'] !== null): ?> &middot; &le;<?= (int) $cat['max_age'] ?> th<?php endif; ?>
                                                            <?php if ((int) ($cat['team_size'] ?? 1) > 1): ?> &middot; Regu <?= (int) $cat['team_size'] ?> org<?php endif; ?>
                                                            <?php if (!empty($cat['duration_prelim_label'])): ?> &middot; <?= $escape($cat['duration_prelim_label']) ?><?php endif; ?>
                                                            <?php if ($isLocked): ?>
                                                                &middot; <span class="text-success">Dipakai peserta/jadwal</span>
                                                            <?php endif; ?>
                                                        </span>
                                                    </label>
                                                </div>
                                                <div class="d-flex align-items-center gap-2 flex-wrap flex-md-nowrap">
                                                    <select
                                                        name="maqra_modes[<?= $cid ?>]"
                                                        id="maqraModeSelect<?= $cid ?>"
                                                        class="form-select form-select-sm"
                                                        style="min-width: 195px;"
                                                        aria-label="Mekanisme tampil Maqra"
                                                    >
                                                        <option value="" <?= $selectedMode === '' ? 'selected' : '' ?>>
                                                            Ikuti cabang (<?= $escape($branchMaqraLabel) ?>)
                                                        </option>
                                                        <?php foreach ($maqraDisplayModes as $modeKey => $modeMeta): ?>
                                                            <option value="<?= $escape($modeKey) ?>" <?= $selectedMode === $modeKey ? 'selected' : '' ?>>
                                                                <?= $escape($modeMeta['label']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-primary btn-icon flex-shrink-0"
                                                        title="Pratinjau tampilan Maqra"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#maqraPreviewModal"
                                                        data-mode-source="maqraModeSelect<?= $cid ?>"
                                                        data-fallback-mode="<?= $escape($branchMaqraKey) ?>"
                                                    >
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                    </button>
                                                    <input
                                                        type="number"
                                                        name="quotas[<?= $cid ?>]"
                                                        class="form-control form-control-sm"
                                                        style="max-width: 110px;"
                                                        min="1"
                                                        placeholder="Kuota/kab"
                                                        value="<?= $escape($quota) ?>"
                                                    >
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between">
                <a href="<?= BASEURL ?>dashboard/events/<?= $eventId ?>/prepare?step=info" class="btn btn-light border px-3">&larr; Kembali</a>
                <button type="submit" class="btn btn-emerald px-4">Simpan & Lanjut ke Dewan Hakim &rarr;</button>
            </div>
        </form>
    </div>

<?php elseif ($step === 'judges'): ?>
    <div class="panel-card p-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-4">
            <div>
                <h2 class="h6 fw-bold mb-1">Langkah 3 &mdash; Dewan Hakim (Adjudicator) Event</h2>
                <p class="text-muted small mb-0">Tetapkan dewan hakim dari daftar master yang bertugas pada event ini, lengkap dengan jabatan & nomor SK.</p>
            </div>
            <a href="<?= BASEURL ?>dashboard/events/judges" class="btn btn-sm btn-outline-primary">Kelola Master Dewan Hakim</a>
        </div>

        <form method="POST" action="<?= BASEURL ?>dashboard/events/<?= $eventId ?>/prepare/judges">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

            <?php if (empty($allJudges)): ?>
                <div class="alert alert-warning small">Belum ada data master dewan hakim. Tambahkan dulu di <a href="<?= BASEURL ?>dashboard/events/judges">Master Dewan Hakim</a>.</div>
            <?php else: ?>
                <div class="table-responsive border rounded-3 mb-4">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 44px;">Pilih</th>
                                <th>Nama Hakim</th>
                                <th>Bidang Cabang</th>
                                <th>Jabatan SK</th>
                                <th>Nomor SK</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allJudges as $j): ?>
                                <?php
                                $jid = (int) $j['id'];
                                $assigned = $selectedJudges[$jid] ?? null;
                                $isChecked = $assigned !== null;
                                $isLocked = isset($lockedJudgeIds[$jid]);
                                ?>
                                <tr>
                                    <td>
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="judges[]"
                                            value="<?= $jid ?>"
                                            id="ej<?= $jid ?>"
                                            <?= ($isChecked || $isLocked) ? 'checked' : '' ?>
                                            <?= $isLocked ? 'disabled' : '' ?>
                                        >
                                        <?php if ($isLocked): ?>
                                            <input type="hidden" name="judges[]" value="<?= $jid ?>">
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <label for="ej<?= $jid ?>" class="fw-medium text-dark small mb-0 d-block">
                                            <?= $escape($j['full_name']) ?>
                                            <?php if ($isLocked): ?><span class="badge bg-success-subtle text-success ms-1">Terjadwal</span><?php endif; ?>
                                        </label>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            <?= $escape($j['expertise'] ?: 'Umum') ?> &middot; <?= $escape($j['region_name'] ?: 'Provinsi') ?>
                                        </div>
                                    </td>
                                    <td style="min-width: 170px;">
                                        <select name="judge_branches[<?= $jid ?>]" class="form-select form-select-sm">
                                            <option value="">Umum / Lintas Cabang</option>
                                            <?php foreach ($branches as $br): ?>
                                                <option value="<?= (int) $br['id'] ?>" <?= (int) ($assigned['branch_id'] ?? 0) === (int) $br['id'] ? 'selected' : '' ?>>
                                                    <?= $escape($br['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td style="min-width: 150px;">
                                        <input type="text" name="judge_titles[<?= $jid ?>]" class="form-control form-control-sm" maxlength="80" placeholder="Ketua / Anggota" value="<?= $escape($assigned['role_title'] ?? '') ?>">
                                    </td>
                                    <td style="min-width: 170px;">
                                        <input type="text" name="judge_decrees[<?= $jid ?>]" class="form-control form-control-sm" maxlength="120" placeholder="SK-LPTQ/..." value="<?= $escape($assigned['decree_number'] ?? '') ?>">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between">
                <a href="<?= BASEURL ?>dashboard/events/<?= $eventId ?>/prepare?step=categories" class="btn btn-light border px-3">&larr; Kembali</a>
                <button type="submit" class="btn btn-emerald px-4">Simpan & Lanjut ke Majelis & Jadwal &rarr;</button>
            </div>
        </form>
    </div>

<?php elseif ($step === 'schedules'): ?>
    <div class="panel-card p-4">
        <h2 class="h6 fw-bold mb-1">Langkah 4 &mdash; Majelis & Jadwal Perlombaan</h2>
        <p class="text-muted small mb-4">Siapkan lokasi majelis dan jadwal sesi berdasarkan cabang & dewan hakim yang telah ditetapkan pada event ini.</p>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="border rounded-3 p-3">
                    <div class="text-muted small">Golongan Aktif Event</div>
                    <div class="fs-4 fw-bold text-dark mt-1"><?= count($selectedCategories) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded-3 p-3">
                    <div class="text-muted small">Dewan Hakim Event</div>
                    <div class="fs-4 fw-bold text-primary mt-1"><?= count($selectedJudges) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded-3 p-3">
                    <div class="text-muted small">Majelis / Jadwal Dibuat</div>
                    <div class="fs-4 fw-bold text-success mt-1"><?= $venuesCount ?> / <?= $schedulesCount ?></div>
                </div>
            </div>
        </div>

        <div class="p-3 bg-light rounded-3 border mb-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
            <div class="small text-dark">
                Buka halaman <strong>Jadwal & Majelis</strong> untuk menambah arena lomba dan menugaskan dewan hakim per sesi.
            </div>
            <a href="<?= BASEURL ?>dashboard/events/schedules?event=<?= $eventId ?>" class="btn btn-primary btn-sm px-3 flex-shrink-0">
                Kelola Jadwal & Majelis
            </a>
        </div>

        <div class="d-flex justify-content-between">
            <a href="<?= BASEURL ?>dashboard/events/<?= $eventId ?>/prepare?step=judges" class="btn btn-light border px-3">&larr; Kembali</a>
            <a href="<?= BASEURL ?>dashboard/events/<?= $eventId ?>/prepare?step=status" class="btn btn-emerald px-4">Lanjut ke Buka Pendaftaran &rarr;</a>
        </div>
    </div>

<?php else: ?>
    <div class="panel-card p-4">
        <h2 class="h6 fw-bold mb-1">Langkah 5 &mdash; Tinjauan Kesiapan & Status Event</h2>
        <p class="text-muted small mb-4">Pastikan checklist kesiapan terpenuhi sebelum membuka pendaftaran peserta.</p>

        <ul class="list-group mb-4">
            <li class="list-group-item d-flex align-items-center justify-content-between">
                <span class="small">1. Informasi dasar, waktu & tuan rumah lengkap</span>
                <span class="badge rounded-pill <?= $readiness['info'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>"><?= $readiness['info'] ? 'Siap' : 'Belum lengkap' ?></span>
            </li>
            <li class="list-group-item d-flex align-items-center justify-content-between">
                <span class="small">2. Cabang & golongan event dipilih (<?= count($selectedCategories) ?> aktif)</span>
                <span class="badge rounded-pill <?= $readiness['categories'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>"><?= $readiness['categories'] ? 'Siap' : 'Wajib dipilih' ?></span>
            </li>
            <li class="list-group-item d-flex align-items-center justify-content-between">
                <span class="small">3. Dewan hakim event ditetapkan (<?= count($selectedJudges) ?> aktif)</span>
                <span class="badge rounded-pill <?= $readiness['judges'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>"><?= $readiness['judges'] ? 'Siap' : 'Belum ada' ?></span>
            </li>
            <li class="list-group-item d-flex align-items-center justify-content-between">
                <span class="small">4. Majelis & jadwal perlombaan (<?= $venuesCount ?> majelis, <?= $schedulesCount ?> jadwal)</span>
                <span class="badge rounded-pill <?= $readiness['schedules'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>"><?= $readiness['schedules'] ? 'Siap' : 'Opsional sebelum buka' ?></span>
            </li>
        </ul>

        <form method="POST" action="<?= BASEURL ?>dashboard/events/<?= $eventId ?>/prepare/status">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="row g-2 mb-4">
                <?php foreach ($statusMeta as $key => [$label, $desc]): ?>
                    <div class="col-12 col-md-6">
                        <label class="border rounded-3 p-3 d-flex gap-2 align-items-start w-100" style="cursor: pointer;">
                            <input class="form-check-input mt-1" type="radio" name="status" value="<?= $escape($key) ?>" <?= $event['status'] === $key ? 'checked' : '' ?>>
                            <span>
                                <span class="d-block small fw-semibold text-dark"><?= $escape($label) ?></span>
                                <span class="d-block text-muted" style="font-size: 0.74rem;"><?= $escape($desc) ?></span>
                            </span>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex justify-content-between">
                <a href="<?= BASEURL ?>dashboard/events/<?= $eventId ?>/prepare?step=schedules" class="btn btn-light border px-3">&larr; Kembali</a>
                <button type="submit" class="btn btn-emerald px-4">Simpan Status Event</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php
if ($step === 'categories') {
    require BASEPATH . '/app/view/layouts/maqra_preview_modal.php';
}
$pageScript = <<<'HTML'
<script>
    (() => {
        const selectAllBtn = document.getElementById('selectAllCats');
        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', () => {
                const boxes = Array.from(document.querySelectorAll('.cat-check:not(:disabled)'));
                const allChecked = boxes.every((b) => b.checked);
                boxes.forEach((b) => { b.checked = !allChecked; });
                selectAllBtn.textContent = allChecked ? 'Pilih Semua' : 'Hapus Pilihan';
            });
        }
    })();
</script>
HTML;
require BASEPATH . '/app/view/layouts/admin_footer.php';
?>

