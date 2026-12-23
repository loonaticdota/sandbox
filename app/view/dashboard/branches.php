<?php
require BASEPATH . '/app/view/layouts/admin_header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Manajemen Event</h1>
        <p class="text-muted small mb-0">Kelola struktur cabang dan golongan lomba beserta batas usia & ukuran regu.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
            <?= $icons['plus'] ?><span>Tambah Golongan</span>
        </button>
        <button type="button" class="btn btn-emerald btn-sm d-inline-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#createBranchModal">
            <?= $icons['plus'] ?><span>Tambah Cabang</span>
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
    <div class="col-6 col-md-4"><div class="panel-card p-3"><div class="text-muted small">Total Cabang</div><div class="fs-4 fw-bold mt-1"><?= count($branches) ?></div></div></div>
    <div class="col-6 col-md-4"><div class="panel-card p-3"><div class="text-muted small">Total Golongan</div><div class="fs-4 fw-bold text-primary mt-1"><?= (int) $totalCategories ?></div></div></div>
    <div class="col-12 col-md-4"><div class="panel-card p-3"><div class="text-muted small">Peserta Terdaftar</div><div class="fs-4 fw-bold text-success mt-1"><?= array_sum(array_map(static fn($b) => (int) $b['participant_count'], $branches)) ?></div></div></div>
</div>

<div class="d-flex flex-column gap-3">
    <?php if (empty($branches)): ?>
        <div class="panel-card p-4 text-center text-muted small">Belum ada cabang lomba.</div>
    <?php else: ?>
        <?php foreach ($branches as $branch): ?>
            <?php
            $bid = (int) $branch['id'];
            $cats = $categoriesByBranch[$bid] ?? [];
            $bActive = (int) $branch['is_active'] === 1;
            $bLocked = (int) $branch['category_count'] > 0;
            ?>
            <div class="panel-card overflow-hidden">
                <div class="p-3 bg-light bg-opacity-50 border-bottom d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge bg-dark-subtle text-dark fw-semibold"><?= $escape($branch['code']) ?></span>
                            <h2 class="h6 fw-bold mb-0"><?= $escape($branch['name']) ?></h2>
                            <?php
                            $mMode = $branch['maqra_display_mode'] ?? 'mushaf_page';
                            $mMeta = $maqraDisplayModes[$mMode] ?? ['label' => $mMode, 'desc' => ''];
                            ?>
                            <span class="badge rounded-pill bg-primary-subtle text-primary" title="<?= $escape($mMeta['desc']) ?>">
                                Maqra: <?= $escape($mMeta['label']) ?>
                            </span>
                            <span class="badge rounded-pill bg-light text-dark border fw-normal">
                                <?= (int) ($branch['rounds_count'] ?? 2) ?> babak
                            </span>
                            <span class="badge rounded-pill bg-light text-dark border fw-normal">
                                <?= $escape($signalTypes[$branch['signal_type'] ?? 'lamp'] ?? 'Lampu') ?>
                            </span>
                            <span class="badge rounded-pill <?= $bActive ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= $bActive ? 'Aktif' : 'Nonaktif' ?></span>
                        </div>
                        <?php
                        $bRules = !empty($branch['rules_json']) ? json_decode($branch['rules_json'], true) : [];
                        if (is_array($bRules) && !empty($bRules)):
                        ?>
                            <div class="text-muted mt-1 d-flex flex-wrap gap-2" style="font-size: 0.74rem;">
                                <span>Acak nomor tampil: <?= (int) ($branch['draw_order_minutes'] ?? 30) ?> mnt sebelum lomba</span>
                                <?php if (!empty($bRules['maqra_draw'])): ?><span>&middot; Maqra: <?= $escape($bRules['maqra_draw']) ?></span><?php endif; ?>
                                <?php if (!empty($bRules['bell_cues'])): ?>
                                    <span>&middot; Bel:
                                        <?php
                                        $cues = [];
                                        foreach ($bRules['bell_cues'] as $k => $v) {
                                            $cues[] = "{$k} {$v}";
                                        }
                                        echo $escape(implode(', ', $cues));
                                        ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($bRules['lamp_cues'])): ?>
                                    <span>&middot; Lampu:
                                        <?php
                                        $cues = [];
                                        foreach ($bRules['lamp_cues'] as $k => $v) {
                                            $cues[] = ucfirst($k) . " ({$v})";
                                        }
                                        echo $escape(implode(', ', $cues));
                                        ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($bRules['notes'])): ?><span>&middot; <?= $escape($bRules['notes']) ?></span><?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($branch['description'])): ?>
                            <div class="text-muted small mt-1"><?= $escape($branch['description']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="d-inline-flex gap-1 align-items-center">
                        <span class="small text-muted me-2"><?= (int) $branch['category_count'] ?> golongan &middot; <?= (int) $branch['participant_count'] ?> peserta</span>
                        <button type="button" class="btn btn-sm btn-outline-success py-1 px-2" style="font-size: 0.78rem;" data-bs-toggle="modal" data-bs-target="#createCategoryModal" data-branch-id="<?= $bid ?>">+ Golongan</button>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary btn-icon"
                            title="Edit cabang"
                            data-bs-toggle="modal"
                            data-bs-target="#editBranchModal"
                            data-id="<?= $bid ?>"
                            data-code="<?= $escape($branch['code']) ?>"
                            data-name="<?= $escape($branch['name']) ?>"
                            data-description="<?= $escape($branch['description'] ?? '') ?>"
                            data-maqra-mode="<?= $escape($mMode) ?>"
                            data-rounds-count="<?= (int) ($branch['rounds_count'] ?? 2) ?>"
                            data-draw-order="<?= (int) ($branch['draw_order_minutes'] ?? 30) ?>"
                            data-signal-type="<?= $escape($branch['signal_type'] ?? 'lamp') ?>"
                            data-rules-json="<?= $escape($branch['rules_json'] ?? '') ?>"
                            data-sort-order="<?= (int) $branch['sort_order'] ?>"
                            data-active="<?= $bActive ? '1' : '0' ?>"
                        ><?= $icons['edit'] ?></button>
                        <form method="POST" action="<?= BASEURL ?>dashboard/events/branches/<?= $bid ?>/delete" class="d-inline" onsubmit="return confirm('Hapus cabang ini?');">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" title="<?= $bLocked ? 'Masih memiliki golongan' : 'Hapus cabang' ?>" <?= $bLocked ? 'disabled' : '' ?>><?= $icons['trash'] ?></button>
                        </form>
                    </div>
                </div>

                <?php if (empty($cats)): ?>
                    <div class="p-3 text-muted small">Belum ada golongan pada cabang ini.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead><tr><th>Kode</th><th>Golongan</th><th>Usia</th><th>Regu</th><th>Durasi (Penyisihan / Final)</th><th>Peserta</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                            <tbody>
                                <?php foreach ($cats as $cat): ?>
                                    <?php
                                    $cid = (int) $cat['id'];
                                    $cActive = (int) $cat['is_active'] === 1;
                                    $cLocked = ((int) $cat['total_participant_rows'] > 0) || ((int) $cat['schedule_count'] > 0);
                                    $ageText = ($cat['min_age'] !== null || $cat['max_age'] !== null)
                                        ? ($cat['min_age'] !== null ? $cat['min_age'] . '–' . ($cat['max_age'] ?? '∞') : '≤' . $cat['max_age']) . ' th'
                                        : 'Bebas';
                                    $durPrelim = $cat['duration_prelim_label'] ?? '';
                                    $durFinal = $cat['duration_final_label'] ?? '';
                                    $durText = ($durPrelim === '' && $durFinal === '')
                                        ? '—'
                                        : ($durPrelim === $durFinal ? $durPrelim : "{$durPrelim} / {$durFinal}");
                                    $cRules = !empty($cat['rules_json']) ? json_decode($cat['rules_json'], true) : [];
                                    ?>
                                    <tr>
                                        <td class="small"><code><?= $escape($cat['code']) ?></code></td>
                                        <td class="small">
                                            <div class="fw-medium text-dark"><?= $escape($cat['name']) ?></div>
                                            <?php if (!empty($cRules['questions'])): ?><div class="text-muted" style="font-size: 0.72rem;"><?= $escape($cRules['questions']) ?></div><?php endif; ?>
                                            <?php if (!empty($cRules['spec'])): ?><div class="text-muted" style="font-size: 0.72rem;"><?= $escape($cRules['spec']) ?></div><?php endif; ?>
                                            <?php if (!empty($cRules['roles'])): ?><div class="text-muted" style="font-size: 0.72rem;">Peran: <?= $escape($cRules['roles']) ?></div><?php endif; ?>
                                            <?php if (!empty($cRules['timers'])): ?><div class="text-muted" style="font-size: 0.72rem;"><?= $escape($cRules['timers']) ?></div><?php endif; ?>
                                            <?php if (!empty($cat['display_userid']) && !empty($cat['has_display_password'])): ?>
                                                <div class="mt-1">
                                                    <a href="<?= BASEURL ?>maqra-display" target="_blank" class="badge bg-info-subtle text-info-emphasis text-decoration-none fw-normal" title="Buka halaman login layar maqra">
                                                        Layar: @<?= $escape($cat['display_userid']) ?>
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted text-nowrap"><?= $escape($ageText) ?></td>
                                        <td class="small text-muted text-nowrap"><?= (int) $cat['team_size'] ?> org</td>
                                        <td class="small text-muted">
                                            <?= $escape($durText) ?>
                                            <?php if (($cat['maqra_draw_lead_minutes'] ?? 30) > 30): ?>
                                                <div style="font-size: 0.7rem;">
                                                    Acak maqra: <?= (int) round($cat['maqra_draw_lead_minutes'] / 60) ?>j / <?= (int) round(($cat['maqra_draw_final_lead_minutes'] ?? $cat['maqra_draw_lead_minutes']) / 60) ?>j
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small"><?= (int) $cat['participant_count'] ?></td>
                                        <td><span class="badge rounded-pill <?= $cActive ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= $cActive ? 'Aktif' : 'Nonaktif' ?></span></td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex gap-1">
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-secondary btn-icon"
                                                    title="Edit golongan"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editCategoryModal"
                                                    data-id="<?= $cid ?>"
                                                    data-branch-id="<?= (int) $cat['branch_id'] ?>"
                                                    data-code="<?= $escape($cat['code']) ?>"
                                                    data-name="<?= $escape($cat['name']) ?>"
                                                    data-gender="<?= $escape($cat['gender_scope']) ?>"
                                                    data-min-age="<?= $escape($cat['min_age'] ?? '') ?>"
                                                    data-max-age="<?= $escape($cat['max_age'] ?? '') ?>"
                                                    data-team-size="<?= (int) $cat['team_size'] ?>"
                                                    data-dur-prelim="<?= $escape($cat['duration_prelim_label'] ?? '') ?>"
                                                    data-dur-final="<?= $escape($cat['duration_final_label'] ?? '') ?>"
                                                    data-draw-prelim="<?= $escape($cat['maqra_draw_lead_minutes'] ?? '') ?>"
                                                    data-draw-final="<?= $escape($cat['maqra_draw_final_lead_minutes'] ?? '') ?>"
                                                    data-rules-json="<?= $escape($cat['rules_json'] ?? '') ?>"
                                                    data-display-userid="<?= $escape($cat['display_userid'] ?? '') ?>"
                                                    data-active="<?= $cActive ? '1' : '0' ?>"
                                                ><?= $icons['edit'] ?></button>
                                                <form method="POST" action="<?= BASEURL ?>dashboard/events/categories/<?= $cid ?>/delete" class="d-inline" onsubmit="return confirm('Hapus golongan ini?');">
                                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" title="<?= $cLocked ? 'Masih dipakai peserta/jadwal' : 'Hapus golongan' ?>" <?= $cLocked ? 'disabled' : '' ?>><?= $icons['trash'] ?></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Create Branch Modal -->
<div class="modal fade" id="createBranchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="<?= BASEURL ?>dashboard/events/branches/store" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold">Tambah Cabang Lomba</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-6 col-sm-4"><label class="form-label small fw-medium">Kode</label><input type="text" name="code" class="form-control" required maxlength="24" placeholder="TIL"></div>
                    <div class="col-6 col-sm-4"><label class="form-label small fw-medium">Urutan Tampil</label><input type="number" name="sort_order" class="form-control" min="0" value="0"></div>
                    <div class="col-12 col-sm-4"><label class="form-label small fw-medium">Jumlah Babak</label><input type="number" name="rounds_count" class="form-control" min="1" max="10" value="2"></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-medium">Nama Cabang</label><input type="text" name="name" class="form-control" required maxlength="120"></div>
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6">
                        <label class="form-label small fw-medium">Mekanisme Tampil Maqra</label>
                        <select name="maqra_display_mode" class="form-select" required>
                            <?php foreach ($maqraDisplayModes as $modeKey => $modeMeta): ?>
                                <option value="<?= $escape($modeKey) ?>"><?= $escape($modeMeta['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-sm-3">
                        <label class="form-label small fw-medium">Isyarat</label>
                        <select name="signal_type" class="form-select">
                            <?php foreach ($signalTypes as $sk => $sl): ?><option value="<?= $escape($sk) ?>"><?= $escape($sl) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-sm-3"><label class="form-label small fw-medium">Acak No. (mnt)</label><input type="number" name="draw_order_minutes" class="form-control" min="0" max="10080" value="30"></div>
                </div>

                <div class="border rounded-3 p-3 bg-light bg-opacity-50 mb-3">
                    <div class="small fw-semibold text-dark mb-2">Isyarat Lampu (opsional)</div>
                    <div class="row g-2">
                        <div class="col-12 col-sm-4"><label class="form-label small text-muted mb-1"><span class="d-inline-block rounded-circle bg-success me-1" style="width:8px;height:8px;"></span>Hijau</label><input type="text" name="lamp_hijau" class="form-control form-control-sm" placeholder="Mulai membaca"></div>
                        <div class="col-12 col-sm-4"><label class="form-label small text-muted mb-1"><span class="d-inline-block rounded-circle bg-warning me-1" style="width:8px;height:8px;"></span>Kuning</label><input type="text" name="lamp_kuning" class="form-control form-control-sm" placeholder="Siap / persiapan"></div>
                        <div class="col-12 col-sm-4"><label class="form-label small text-muted mb-1"><span class="d-inline-block rounded-circle bg-danger me-1" style="width:8px;height:8px;"></span>Merah</label><input type="text" name="lamp_merah" class="form-control form-control-sm" placeholder="Berhenti"></div>
                    </div>
                </div>

                <div class="border rounded-3 p-3 bg-light bg-opacity-50 mb-3">
                    <div class="small fw-semibold text-dark mb-2">Isyarat Bel (opsional)</div>
                    <div class="row g-2">
                        <div class="col-6 col-sm-3"><label class="form-label small text-muted mb-1">1x</label><input type="text" name="bell_1x" class="form-control form-control-sm" placeholder="Salah"></div>
                        <div class="col-6 col-sm-3"><label class="form-label small text-muted mb-1">2x</label><input type="text" name="bell_2x" class="form-control form-control-sm" placeholder="Mulai"></div>
                        <div class="col-6 col-sm-3"><label class="form-label small text-muted mb-1">3x</label><input type="text" name="bell_3x" class="form-control form-control-sm" placeholder="Ganti soal"></div>
                        <div class="col-6 col-sm-3"><label class="form-label small text-muted mb-1">4x</label><input type="text" name="bell_4x" class="form-control form-control-sm" placeholder="Selesai"></div>
                    </div>
                </div>

                <div class="mb-3"><label class="form-label small fw-medium">Info Acak Maqra (opsional)</label><input type="text" name="maqra_draw_note" class="form-control form-control-sm" placeholder="Contoh: 16 jam sebelum (Penyisihan) & 12 jam sebelum (Final)"></div>
                <div class="mb-3"><label class="form-label small fw-medium">Catatan Aturan Cabang (opsional)</label><textarea name="rules_notes" class="form-control form-control-sm" rows="2" placeholder="Ketentuan khusus cabang..."></textarea></div>
                <div class="mb-3"><label class="form-label small fw-medium">Deskripsi (opsional)</label><textarea name="description" class="form-control form-control-sm" rows="2"></textarea></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="cbActive" checked><label class="form-check-label small" for="cbActive">Aktif</label></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3">Simpan</button></div>
        </form>
    </div>
</div>

<!-- Edit Branch Modal -->
<div class="modal fade" id="editBranchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="" id="editBranchForm" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold">Edit Cabang Lomba</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-6 col-sm-4"><label class="form-label small fw-medium">Kode</label><input type="text" name="code" id="ebCode" class="form-control" required maxlength="24"></div>
                    <div class="col-6 col-sm-4"><label class="form-label small fw-medium">Urutan Tampil</label><input type="number" name="sort_order" id="ebOrder" class="form-control" min="0"></div>
                    <div class="col-12 col-sm-4"><label class="form-label small fw-medium">Jumlah Babak</label><input type="number" name="rounds_count" id="ebRounds" class="form-control" min="1" max="10"></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-medium">Nama Cabang</label><input type="text" name="name" id="ebName" class="form-control" required maxlength="120"></div>
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6">
                        <label class="form-label small fw-medium">Mekanisme Tampil Maqra</label>
                        <select name="maqra_display_mode" id="ebMaqraMode" class="form-select" required>
                            <?php foreach ($maqraDisplayModes as $modeKey => $modeMeta): ?>
                                <option value="<?= $escape($modeKey) ?>"><?= $escape($modeMeta['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-sm-3">
                        <label class="form-label small fw-medium">Isyarat</label>
                        <select name="signal_type" id="ebSignal" class="form-select">
                            <?php foreach ($signalTypes as $sk => $sl): ?><option value="<?= $escape($sk) ?>"><?= $escape($sl) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-sm-3"><label class="form-label small fw-medium">Acak No. (mnt)</label><input type="number" name="draw_order_minutes" id="ebDrawOrder" class="form-control" min="0" max="10080"></div>
                </div>

                <div class="border rounded-3 p-3 bg-light bg-opacity-50 mb-3">
                    <div class="small fw-semibold text-dark mb-2">Isyarat Lampu (opsional)</div>
                    <div class="row g-2">
                        <div class="col-12 col-sm-4"><label class="form-label small text-muted mb-1"><span class="d-inline-block rounded-circle bg-success me-1" style="width:8px;height:8px;"></span>Hijau</label><input type="text" name="lamp_hijau" id="ebLampHijau" class="form-control form-control-sm"></div>
                        <div class="col-12 col-sm-4"><label class="form-label small text-muted mb-1"><span class="d-inline-block rounded-circle bg-warning me-1" style="width:8px;height:8px;"></span>Kuning</label><input type="text" name="lamp_kuning" id="ebLampKuning" class="form-control form-control-sm"></div>
                        <div class="col-12 col-sm-4"><label class="form-label small text-muted mb-1"><span class="d-inline-block rounded-circle bg-danger me-1" style="width:8px;height:8px;"></span>Merah</label><input type="text" name="lamp_merah" id="ebLampMerah" class="form-control form-control-sm"></div>
                    </div>
                </div>

                <div class="border rounded-3 p-3 bg-light bg-opacity-50 mb-3">
                    <div class="small fw-semibold text-dark mb-2">Isyarat Bel (opsional)</div>
                    <div class="row g-2">
                        <div class="col-6 col-sm-3"><label class="form-label small text-muted mb-1">1x</label><input type="text" name="bell_1x" id="ebBell1x" class="form-control form-control-sm"></div>
                        <div class="col-6 col-sm-3"><label class="form-label small text-muted mb-1">2x</label><input type="text" name="bell_2x" id="ebBell2x" class="form-control form-control-sm"></div>
                        <div class="col-6 col-sm-3"><label class="form-label small text-muted mb-1">3x</label><input type="text" name="bell_3x" id="ebBell3x" class="form-control form-control-sm"></div>
                        <div class="col-6 col-sm-3"><label class="form-label small text-muted mb-1">4x</label><input type="text" name="bell_4x" id="ebBell4x" class="form-control form-control-sm"></div>
                    </div>
                </div>

                <div class="mb-3"><label class="form-label small fw-medium">Info Acak Maqra (opsional)</label><input type="text" name="maqra_draw_note" id="ebMaqraDraw" class="form-control form-control-sm"></div>
                <div class="mb-3"><label class="form-label small fw-medium">Catatan Aturan Cabang (opsional)</label><textarea name="rules_notes" id="ebRulesNotes" class="form-control form-control-sm" rows="2"></textarea></div>
                <div class="mb-3"><label class="form-label small fw-medium">Deskripsi (opsional)</label><textarea name="description" id="ebDesc" class="form-control form-control-sm" rows="2"></textarea></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ebActive"><label class="form-check-label small" for="ebActive">Aktif</label></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3">Simpan Perubahan</button></div>
        </form>
    </div>
</div>

<!-- Create Category Modal -->
<div class="modal fade" id="createCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="<?= BASEURL ?>dashboard/events/categories/store" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold">Tambah Golongan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-medium">Cabang Lomba</label>
                    <select name="branch_id" id="ccBranchId" class="form-select" required>
                        <?php foreach ($branches as $br): ?><option value="<?= (int) $br['id'] ?>"><?= $escape($br['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-5 col-sm-4"><label class="form-label small fw-medium">Kode</label><input type="text" name="code" class="form-control" required maxlength="32" placeholder="TIL-QIR"></div>
                    <div class="col-7 col-sm-8"><label class="form-label small fw-medium">Nama Golongan</label><input type="text" name="name" class="form-control" required maxlength="140"></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-4"><label class="form-label small fw-medium">Gender</label><select name="gender_scope" class="form-select"><option value="campuran">Campuran</option><option value="putra">Putra</option><option value="putri">Putri</option></select></div>
                    <div class="col-6 col-sm-4"><label class="form-label small fw-medium">Usia Min.</label><input type="number" name="min_age" class="form-control" min="0" max="100"></div>
                    <div class="col-6 col-sm-4"><label class="form-label small fw-medium">Usia Maks.</label><input type="number" name="max_age" class="form-control" min="0" max="100"></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6"><label class="form-label small fw-medium">Durasi Penyisihan</label><input type="text" name="duration_prelim_label" class="form-control" maxlength="40" placeholder="9–10 mnt"></div>
                    <div class="col-12 col-sm-6"><label class="form-label small fw-medium">Durasi Final</label><input type="text" name="duration_final_label" class="form-control" maxlength="40" placeholder="10–12 mnt"></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6"><label class="form-label small fw-medium">Acak Maqra Penyisihan (mnt)</label><input type="number" name="maqra_draw_lead_minutes" class="form-control" min="0" max="10080" placeholder="30"></div>
                    <div class="col-6"><label class="form-label small fw-medium">Acak Maqra Final (mnt)</label><input type="number" name="maqra_draw_final_lead_minutes" class="form-control" min="0" max="10080" placeholder="30"></div>
                </div>

                <div class="border rounded-3 p-3 bg-light bg-opacity-50 mb-3">
                    <div class="small fw-semibold text-dark mb-2">Aturan Teknis (opsional)</div>
                    <div class="row g-2">
                        <div class="col-12 col-sm-6"><label class="form-label small text-muted mb-1">Jumlah Soal / Ketentuan</label><input type="text" name="rule_questions" class="form-control form-control-sm" placeholder="3 soal, 5–8 baris"></div>
                        <div class="col-12 col-sm-6"><label class="form-label small text-muted mb-1">Peran Regu</label><input type="text" name="rule_roles" class="form-control form-control-sm" placeholder="Qari, Penerjemah, Pensyarah"></div>
                        <div class="col-12 col-sm-6"><label class="form-label small text-muted mb-1">Waktu Jawab / Timer</label><input type="text" name="rule_timers" class="form-control form-control-sm" placeholder="25 dtk ayat, 10 dtk regu"></div>
                        <div class="col-12 col-sm-6"><label class="form-label small text-muted mb-1">Spesifikasi Teknis</label><input type="text" name="rule_spec" class="form-control form-control-sm" placeholder="A2, 300 dpi, RGB"></div>
                        <div class="col-12"><label class="form-label small text-muted mb-1">Catatan Tambahan</label><input type="text" name="rule_notes" class="form-control form-control-sm"></div>
                    </div>
                </div>

                <div class="border rounded-3 p-3 bg-light bg-opacity-50 mb-3">
                    <div class="small fw-semibold text-dark mb-1">Akses Layar Show Maqra (opsional)</div>
                    <div class="text-muted mb-2" style="font-size: 0.74rem;">User ID & password khusus operator golongan untuk membuka <code>/maqra-display</code>.</div>
                    <div class="row g-2">
                        <div class="col-12 col-sm-6"><label class="form-label small text-muted mb-1">User ID</label><input type="text" name="display_userid" class="form-control form-control-sm" maxlength="60" pattern="[a-zA-Z0-9._-]{3,60}" placeholder="mis. tilawah_dewasa" autocomplete="off"></div>
                        <div class="col-12 col-sm-6"><label class="form-label small text-muted mb-1">Password</label><input type="password" name="display_password" class="form-control form-control-sm" minlength="4" placeholder="Min. 4 karakter" autocomplete="new-password"></div>
                    </div>
                </div>

                <div class="row g-3 align-items-center">
                    <div class="col-6 col-sm-4"><label class="form-label small fw-medium">Ukuran Regu</label><input type="number" name="team_size" class="form-control" min="1" value="1"></div>
                    <div class="col-6 col-sm-8 pt-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ccActive" checked><label class="form-check-label small" for="ccActive">Aktif</label></div></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3">Simpan</button></div>
        </form>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="" id="editCategoryForm" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold">Edit Golongan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-medium">Cabang Lomba</label>
                    <select name="branch_id" id="ecBranchId" class="form-select" required>
                        <?php foreach ($branches as $br): ?><option value="<?= (int) $br['id'] ?>"><?= $escape($br['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-5 col-sm-4"><label class="form-label small fw-medium">Kode</label><input type="text" name="code" id="ecCode" class="form-control" required maxlength="32"></div>
                    <div class="col-7 col-sm-8"><label class="form-label small fw-medium">Nama Golongan</label><input type="text" name="name" id="ecName" class="form-control" required maxlength="140"></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-4"><label class="form-label small fw-medium">Gender</label><select name="gender_scope" id="ecGender" class="form-select"><option value="campuran">Campuran</option><option value="putra">Putra</option><option value="putri">Putri</option></select></div>
                    <div class="col-6 col-sm-4"><label class="form-label small fw-medium">Usia Min.</label><input type="number" name="min_age" id="ecMinAge" class="form-control" min="0" max="100"></div>
                    <div class="col-6 col-sm-4"><label class="form-label small fw-medium">Usia Maks.</label><input type="number" name="max_age" id="ecMaxAge" class="form-control" min="0" max="100"></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6"><label class="form-label small fw-medium">Durasi Penyisihan</label><input type="text" name="duration_prelim_label" id="ecDurPrelim" class="form-control" maxlength="40"></div>
                    <div class="col-12 col-sm-6"><label class="form-label small fw-medium">Durasi Final</label><input type="text" name="duration_final_label" id="ecDurFinal" class="form-control" maxlength="40"></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6"><label class="form-label small fw-medium">Acak Maqra Penyisihan (mnt)</label><input type="number" name="maqra_draw_lead_minutes" id="ecDrawPrelim" class="form-control" min="0" max="10080"></div>
                    <div class="col-6"><label class="form-label small fw-medium">Acak Maqra Final (mnt)</label><input type="number" name="maqra_draw_final_lead_minutes" id="ecDrawFinal" class="form-control" min="0" max="10080"></div>
                </div>

                <div class="border rounded-3 p-3 bg-light bg-opacity-50 mb-3">
                    <div class="small fw-semibold text-dark mb-2">Aturan Teknis (opsional)</div>
                    <div class="row g-2">
                        <div class="col-12 col-sm-6"><label class="form-label small text-muted mb-1">Jumlah Soal / Ketentuan</label><input type="text" name="rule_questions" id="ecRuleQuestions" class="form-control form-control-sm"></div>
                        <div class="col-12 col-sm-6"><label class="form-label small text-muted mb-1">Peran Regu</label><input type="text" name="rule_roles" id="ecRuleRoles" class="form-control form-control-sm"></div>
                        <div class="col-12 col-sm-6"><label class="form-label small text-muted mb-1">Waktu Jawab / Timer</label><input type="text" name="rule_timers" id="ecRuleTimers" class="form-control form-control-sm"></div>
                        <div class="col-12 col-sm-6"><label class="form-label small text-muted mb-1">Spesifikasi Teknis</label><input type="text" name="rule_spec" id="ecRuleSpec" class="form-control form-control-sm"></div>
                        <div class="col-12"><label class="form-label small text-muted mb-1">Catatan Tambahan</label><input type="text" name="rule_notes" id="ecRuleNotes" class="form-control form-control-sm"></div>
                    </div>
                </div>

                <div class="border rounded-3 p-3 bg-light bg-opacity-50 mb-3">
                    <div class="small fw-semibold text-dark mb-1">Akses Layar Show Maqra (opsional)</div>
                    <div class="text-muted mb-2" style="font-size: 0.74rem;">Kosongkan password jika tidak ingin mengubah password saat ini. Kosongkan User ID untuk menonaktifkan login layar.</div>
                    <div class="row g-2">
                        <div class="col-12 col-sm-6"><label class="form-label small text-muted mb-1">User ID</label><input type="text" name="display_userid" id="ecDisplayUserId" class="form-control form-control-sm" maxlength="60" pattern="[a-zA-Z0-9._-]{3,60}" placeholder="mis. tilawah_dewasa" autocomplete="off"></div>
                        <div class="col-12 col-sm-6"><label class="form-label small text-muted mb-1">Password Baru</label><input type="password" name="display_password" id="ecDisplayPassword" class="form-control form-control-sm" minlength="4" placeholder="Kosongkan jika tetap" autocomplete="new-password"></div>
                    </div>
                </div>

                <div class="row g-3 align-items-center">
                    <div class="col-6 col-sm-4"><label class="form-label small fw-medium">Ukuran Regu</label><input type="number" name="team_size" id="ecTeamSize" class="form-control" min="1"></div>
                    <div class="col-6 col-sm-8 pt-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ecActive"><label class="form-check-label small" for="ecActive">Aktif</label></div></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-emerald btn-sm px-3">Simpan Perubahan</button></div>
        </form>
    </div>
</div>

<?php
$bBase = json_encode(BASEURL . 'dashboard/events/branches/', JSON_UNESCAPED_SLASHES);
$cBase = json_encode(BASEURL . 'dashboard/events/categories/', JSON_UNESCAPED_SLASHES);
$pageScript = <<<HTML
<script>
    (() => {
        const bBase = {$bBase}, cBase = {$cBase};
        function parseJson(raw) {
            if (!raw) return {};
            try { const v = JSON.parse(raw); return (v && typeof v === 'object') ? v : {}; } catch (_) { return {}; }
        }
        document.getElementById('editBranchModal')?.addEventListener('show.bs.modal', (e) => {
            const b = e.relatedTarget; if (!b) return;
            const rules = parseJson(b.dataset.rulesJson || '');
            const lamp = rules.lamp_cues || {};
            const bell = rules.bell_cues || {};
            document.getElementById('editBranchForm').action = bBase + b.dataset.id + '/update';
            document.getElementById('ebCode').value = b.dataset.code || '';
            document.getElementById('ebName').value = b.dataset.name || '';
            document.getElementById('ebDesc').value = b.dataset.description || '';
            document.getElementById('ebMaqraMode').value = b.dataset.maqraMode || 'mushaf_page';
            document.getElementById('ebRounds').value = b.dataset.roundsCount || 2;
            document.getElementById('ebDrawOrder').value = b.dataset.drawOrder || 30;
            document.getElementById('ebSignal').value = b.dataset.signalType || 'lamp';
            document.getElementById('ebLampHijau').value = lamp.hijau || '';
            document.getElementById('ebLampKuning').value = lamp.kuning || '';
            document.getElementById('ebLampMerah').value = lamp.merah || '';
            document.getElementById('ebBell1x').value = bell['1x'] || '';
            document.getElementById('ebBell2x').value = bell['2x'] || '';
            document.getElementById('ebBell3x').value = bell['3x'] || '';
            document.getElementById('ebBell4x').value = bell['4x'] || '';
            document.getElementById('ebMaqraDraw').value = rules.maqra_draw || '';
            document.getElementById('ebRulesNotes').value = rules.notes || '';
            document.getElementById('ebOrder').value = b.dataset.sortOrder || 0;
            document.getElementById('ebActive').checked = b.dataset.active === '1';
        });
        document.getElementById('createCategoryModal')?.addEventListener('show.bs.modal', (e) => {
            const b = e.relatedTarget; if (b && b.dataset.branchId) {
                document.getElementById('ccBranchId').value = b.dataset.branchId;
            }
        });
        document.getElementById('editCategoryModal')?.addEventListener('show.bs.modal', (e) => {
            const b = e.relatedTarget; if (!b) return;
            const rules = parseJson(b.dataset.rulesJson || '');
            document.getElementById('editCategoryForm').action = cBase + b.dataset.id + '/update';
            document.getElementById('ecBranchId').value = b.dataset.branchId || '';
            document.getElementById('ecCode').value = b.dataset.code || '';
            document.getElementById('ecName').value = b.dataset.name || '';
            document.getElementById('ecGender').value = b.dataset.gender || 'campuran';
            document.getElementById('ecMinAge').value = b.dataset.minAge || '';
            document.getElementById('ecMaxAge').value = b.dataset.maxAge || '';
            document.getElementById('ecDurPrelim').value = b.dataset.durPrelim || '';
            document.getElementById('ecDurFinal').value = b.dataset.durFinal || '';
            document.getElementById('ecDrawPrelim').value = b.dataset.drawPrelim || '';
            document.getElementById('ecDrawFinal').value = b.dataset.drawFinal || '';
            document.getElementById('ecRuleQuestions').value = rules.questions || '';
            document.getElementById('ecRuleRoles').value = rules.roles || '';
            document.getElementById('ecRuleTimers').value = rules.timers || '';
            document.getElementById('ecRuleSpec').value = rules.spec || '';
            document.getElementById('ecRuleNotes').value = rules.notes || '';
            document.getElementById('ecDisplayUserId').value = b.dataset.displayUserid || '';
            document.getElementById('ecDisplayPassword').value = '';
            document.getElementById('ecTeamSize').value = b.dataset.teamSize || 1;
            document.getElementById('ecActive').checked = b.dataset.active === '1';
        });
    })();
</script>
HTML;
require BASEPATH . '/app/view/layouts/admin_footer.php';
?>

