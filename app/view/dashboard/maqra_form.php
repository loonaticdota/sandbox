<?php
require BASEPATH . '/app/view/layouts/admin_header.php';

$formAction = $isEdit
    ? BASEURL . 'dashboard/maqra/' . (int) $record['id'] . '/update'
    : BASEURL . 'dashboard/maqra/store';

$val = static function (string $key, mixed $default = '') use ($record): mixed {
    return $record[$key] ?? $default;
};

$selectedBranchId = (int) $val('branch_id', 0);
$selectedCategoryId = (int) $val('category_id', 0);
$selectedMode = (string) $val('display_mode', 'mushaf_page');
$isActive = $isEdit ? ((int) $val('is_active', 1) === 1) : true;
$backUrl = BASEURL . 'dashboard/maqra' . (!empty($returnBranchId) ? '?branch=' . (int) $returnBranchId : '');
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
    <div>
        <div class="mb-1">
            <a href="<?= $escape($backUrl) ?>" class="text-decoration-none small text-muted">
                &larr; Kembali ke <?= !empty($lockedBranch) ? 'Maqra ' . $escape($lockedBranch['name']) : 'Daftar Maqra' ?>
            </a>
        </div>
        <h1 class="h4 fw-bold mb-1">
            <?= $isEdit ? 'Edit Maqra' : 'Input Maqra Baru' ?>
            <?php if (!empty($lockedBranch)): ?>
                <span class="badge bg-success-subtle text-success fs-6 fw-medium align-middle ms-1"><?= $escape($lockedBranch['name']) ?></span>
            <?php endif; ?>
        </h1>
        <p class="text-muted small mb-0">
            <?php if (!empty($lockedBranch)): ?>
                Maqra akan langsung disimpan ke cabang <strong><?= $escape($lockedBranch['name']) ?></strong> yang sedang dibuka.
            <?php else: ?>
                <?= $isEdit ? 'Perbarui detail maqra, referensi mushaf, dan konten yang tampil pada layar peserta.' : 'Tambahkan bank maqra / soal baru untuk cabang dan golongan lomba.' ?>
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASEURL ?>maqra-display" target="_blank" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-2 px-3 py-2">
            <?= $icons['eye'] ?><span>Buka Layar Show Maqra</span>
        </a>
    </div>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show py-2 px-3 small" role="alert"><?= $escape($success) ?><button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small" role="alert"><?= $escape($error) ?><button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<form method="POST" action="<?= $escape($formAction) ?>">
    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
    <?php if (!empty($returnBranchId)): ?>
        <input type="hidden" name="return_branch" value="<?= (int) $returnBranchId ?>">
    <?php endif; ?>

    <div class="row g-3 g-lg-4">
        <!-- Left Column: Form Inputs -->
        <div class="col-12 col-xl-8">
            <div class="panel-card p-3 p-md-4 mb-3 mb-lg-4">
                <h2 class="h6 fw-bold mb-3">1. Identitas &amp; Kategori Maqra</h2>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-4">
                        <label for="mqCode" class="form-label small fw-medium">Kode Maqra</label>
                        <input
                            type="text"
                            id="mqCode"
                            name="code"
                            class="form-control"
                            maxlength="32"
                            placeholder="<?= $escape($suggestedCode) ?>"
                            value="<?= $escape($isEdit ? $val('code') : '') ?>"
                        >
                        <div class="form-text small">Kosongkan untuk otomatis: <code><?= $escape($suggestedCode) ?></code></div>
                    </div>
                    <div class="col-12 col-sm-8">
                        <label for="mqTitle" class="form-label small fw-medium">Judul Maqra / Paket Soal <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="mqTitle"
                            name="title"
                            class="form-control"
                            required
                            maxlength="160"
                            placeholder="Contoh: Tilawah Dewasa Paket A"
                            value="<?= $escape($val('title')) ?>"
                        >
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label for="mqBranch" class="form-label small fw-medium">Cabang Lomba</label>
                        <?php if (!empty($lockedBranch)): ?>
                            <input type="hidden" id="mqBranch" name="branch_id" value="<?= (int) $lockedBranch['id'] ?>">
                            <input type="text" class="form-control bg-light fw-medium" value="<?= $escape($lockedBranch['name']) ?>" readonly>
                        <?php else: ?>
                            <select id="mqBranch" name="branch_id" class="form-select">
                                <option value="">Umum / Semua Cabang</option>
                                <?php foreach ($branches as $br): ?>
                                    <option
                                        value="<?= (int) $br['id'] ?>"
                                        data-default-mode="<?= $escape($br['maqra_display_mode'] ?? 'mushaf_page') ?>"
                                        <?= $selectedBranchId === (int) $br['id'] ? 'selected' : '' ?>
                                    >
                                        <?= $escape($br['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="mqCategory" class="form-label small fw-medium">Golongan</label>
                        <select id="mqCategory" name="category_id" class="form-select">
                            <option value="">Semua Golongan di Cabang</option>
                            <?php foreach ($categories as $cat): ?>
                                <option
                                    value="<?= (int) $cat['id'] ?>"
                                    data-branch-id="<?= (int) $cat['branch_id'] ?>"
                                    <?= $selectedCategoryId === (int) $cat['id'] ? 'selected' : '' ?>
                                >
                                    <?= $escape($cat['branch_name'] . ' — ' . $cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="mqMode" class="form-label small fw-medium">Mekanisme Tampil <span class="text-danger">*</span></label>
                        <select id="mqMode" name="display_mode" class="form-select" required>
                            <?php foreach ($maqraDisplayModes as $modeKey => $modeMeta): ?>
                                <option value="<?= $escape($modeKey) ?>" <?= $selectedMode === $modeKey ? 'selected' : '' ?>>
                                    <?= $escape($modeMeta['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="panel-card p-3 p-md-4 mb-3 mb-lg-4">
                <h2 class="h6 fw-bold mb-3">2. Referensi Mushaf (Opsional)</h2>
                <div class="row g-3">
                    <div class="col-12 col-sm-5">
                        <label for="mqSurah" class="form-label small fw-medium">Nama Surah</label>
                        <input
                            type="text"
                            id="mqSurah"
                            name="surah_name"
                            class="form-control"
                            maxlength="100"
                            placeholder="Contoh: Al-Baqarah"
                            value="<?= $escape($val('surah_name')) ?>"
                        >
                    </div>
                    <div class="col-12 col-sm-3">
                        <label for="mqVerse" class="form-label small fw-medium">Rentang Ayat</label>
                        <input
                            type="text"
                            id="mqVerse"
                            name="verse_range"
                            class="form-control"
                            maxlength="40"
                            placeholder="Contoh: 1-10"
                            value="<?= $escape($val('verse_range')) ?>"
                        >
                    </div>
                    <div class="col-6 col-sm-2">
                        <label for="mqJuz" class="form-label small fw-medium">Juz</label>
                        <input
                            type="number"
                            id="mqJuz"
                            name="juz_number"
                            class="form-control"
                            min="1"
                            max="30"
                            placeholder="1–30"
                            value="<?= $escape($val('juz_number')) ?>"
                        >
                    </div>
                    <div class="col-6 col-sm-2">
                        <label for="mqPage" class="form-label small fw-medium">Halaman</label>
                        <input
                            type="number"
                            id="mqPage"
                            name="page_number"
                            class="form-control"
                            min="1"
                            max="604"
                            placeholder="1–604"
                            value="<?= $escape($val('page_number')) ?>"
                        >
                    </div>
                </div>
            </div>

            <div class="panel-card p-3 p-md-4">
                <h2 class="h6 fw-bold mb-3">3. Isi Maqra / Soal / Tema</h2>
                <div class="mb-3">
                    <label for="mqContent" class="form-label small fw-medium">Konten Utama</label>
                    <textarea
                        id="mqContent"
                        name="content"
                        class="form-control"
                        rows="6"
                        placeholder="Masukkan teks ayat Arab, pertanyaan Fahmil/Tafsir, atau deskripsi tema karya..."
                    ><?= $escape($val('content')) ?></textarea>
                    <div class="form-text small">Untuk mode <em>Isyarat Audio</em> atau <em>Disembunyikan</em>, teks ini tidak ditampilkan di layar peserta.</div>
                </div>

                <div class="mb-3">
                    <label for="mqNotes" class="form-label small fw-medium">Catatan Panitia (Internal)</label>
                    <input
                        type="text"
                        id="mqNotes"
                        name="notes"
                        class="form-control"
                        maxlength="255"
                        placeholder="Hanya terlihat oleh admin / operator"
                        value="<?= $escape($val('notes')) ?>"
                    >
                </div>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="mqActive" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-medium" for="mqActive">Aktifkan maqra ini untuk ditampilkan di layar</label>
                </div>
            </div>
        </div>

        <!-- Right Column: Live Stage Preview & Actions -->
        <div class="col-12 col-xl-4">
            <div class="position-xl-sticky" style="top: 84px;">
                <div class="panel-card overflow-hidden mb-3">
                    <div class="px-3 py-2 border-bottom bg-light d-flex align-items-center justify-content-between">
                        <span class="small fw-semibold text-dark">Pratinjau Layar Langsung</span>
                        <span class="badge rounded-pill bg-primary-subtle text-primary" id="liveModeBadge"></span>
                    </div>
                    <div class="p-3" style="background: #0b1320; color: #f8fafc; min-height: 220px;">
                        <div class="d-flex flex-column justify-content-center align-items-center text-center h-100 py-3" id="livePreviewBody">
                            <span class="badge rounded-pill bg-success bg-opacity-75 mb-2" id="liveCode"></span>
                            <div class="fw-bold fs-6 mb-1" id="liveTitle"></div>
                            <div class="small text-white-50 mb-3" id="liveRef"></div>
                            <div class="small text-white-75 px-2" id="liveContent" style="max-height: 110px; overflow: hidden; white-space: pre-line;"></div>
                        </div>
                    </div>
                    <div class="p-3 border-top bg-white small text-muted" id="liveModeDesc"></div>
                </div>

                <div class="panel-card p-3 d-grid gap-2">
                    <button type="submit" class="btn btn-emerald fw-semibold py-2">
                        <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Maqra' ?>
                    </button>
                    <?php if (!$isEdit): ?>
                        <button type="submit" name="save_and_new" value="1" class="btn btn-outline-primary py-2">
                            Simpan &amp; Input Maqra Lagi
                        </button>
                    <?php endif; ?>
                    <a href="<?= $escape($backUrl) ?>" class="btn btn-light border py-2">Batal</a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php
$modesJson = json_encode($maqraDisplayModes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$suggestedCodeJson = json_encode($suggestedCode, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$isEditJson = $isEdit ? 'true' : 'false';
$pageScript = <<<HTML
<script>
    (() => {
        const modes = {$modesJson};
        const suggestedCode = {$suggestedCodeJson};
        const isEdit = {$isEditJson};

        const codeEl = document.getElementById('mqCode');
        const titleEl = document.getElementById('mqTitle');
        const branchEl = document.getElementById('mqBranch');
        const catEl = document.getElementById('mqCategory');
        const modeEl = document.getElementById('mqMode');
        const surahEl = document.getElementById('mqSurah');
        const verseEl = document.getElementById('mqVerse');
        const juzEl = document.getElementById('mqJuz');
        const pageEl = document.getElementById('mqPage');
        const contentEl = document.getElementById('mqContent');

        function filterCategories() {
            const bid = branchEl.value;
            let keepCurrent = false;
            Array.from(catEl.options).forEach((opt) => {
                if (!opt.value) return;
                const match = !bid || opt.dataset.branchId === bid;
                opt.hidden = !match;
                opt.disabled = !match;
                if (match && opt.value === catEl.value) keepCurrent = true;
            });
            if (catEl.value && !keepCurrent) {
                catEl.value = '';
            }
        }

        function updatePreview() {
            const modeKey = modeEl.value || 'mushaf_page';
            const modeInfo = modes[modeKey] || { label: modeKey, desc: '' };
            const code = (codeEl.value || '').trim() || suggestedCode || 'MQR-001';
            const title = (titleEl.value || '').trim() || 'Judul Maqra...';

            const refs = [];
            if (surahEl.value.trim()) refs.push(surahEl.value.trim());
            if (verseEl.value.trim()) refs.push('Ayat ' + verseEl.value.trim());
            if (juzEl.value.trim()) refs.push('Juz ' + juzEl.value.trim());
            if (pageEl.value.trim()) refs.push('Hal. ' + pageEl.value.trim());

            document.getElementById('liveModeBadge').textContent = modeInfo.label;
            document.getElementById('liveModeDesc').textContent = modeInfo.desc;
            document.getElementById('liveCode').textContent = code;
            document.getElementById('liveTitle').textContent = title;
            document.getElementById('liveRef').textContent = refs.join(' · ') || 'Tanpa referensi mushaf';

            const liveContent = document.getElementById('liveContent');
            if (modeKey === 'hidden') {
                liveContent.textContent = '[Maqra disembunyikan dari layar peserta]';
            } else if (modeKey === 'audio_cue') {
                liveContent.textContent = '[Peserta mendengarkan isyarat / soal lisan dari hakim]';
            } else {
                const raw = (contentEl.value || '').trim();
                liveContent.textContent = raw ? (raw.length > 180 ? raw.slice(0, 180) + '…' : raw) : 'Isi maqra akan tampil di sini...';
            }
        }

        if (branchEl && branchEl.tagName === 'SELECT') {
            branchEl.addEventListener('change', () => {
                filterCategories();
                const opt = branchEl.options[branchEl.selectedIndex];
                if (!isEdit && opt && opt.dataset.defaultMode && modes[opt.dataset.defaultMode]) {
                    modeEl.value = opt.dataset.defaultMode;
                }
                updatePreview();
            });
        }

        [codeEl, titleEl, modeEl, surahEl, verseEl, juzEl, pageEl, contentEl].forEach((el) => {
            el.addEventListener('input', updatePreview);
            el.addEventListener('change', updatePreview);
        });

        filterCategories();
        updatePreview();
    })();
</script>
HTML;
require BASEPATH . '/app/view/layouts/admin_footer.php';
?>

