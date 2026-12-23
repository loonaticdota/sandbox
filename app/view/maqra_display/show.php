<?php
$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$lampCues = $branchRules['lamp_cues'] ?? [];
$bellCues = $branchRules['bell_cues'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= BASEURL ?>vendor/twbs/bootstrap/dist/css/bootstrap.min.css">
    <style>
        body {
            background: #0b1320;
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        .stage-bar {
            background: rgba(15, 23, 42, 0.92);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .stage-footer {
            background: rgba(15, 23, 42, 0.92);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        .mushaf-frame {
            background: #fdfaf1;
            color: #2c2416;
            border: 3px solid #c9a96e;
            border-radius: 16px;
            max-width: 780px;
            width: 100%;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
        }
        .arabic-text {
            font-family: "Traditional Arabic", "Amiri", "Scheherazade New", serif;
            line-height: 2;
        }
    </style>
</head>
<body>
    <!-- Top Control Bar -->
    <header class="stage-bar px-3 px-md-4 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <span class="badge bg-success px-2 py-1"><?= $escape($category['branch_code']) ?></span>
            <div class="lh-sm text-truncate">
                <div class="fw-semibold small text-white text-truncate"><?= $escape($category['branch_name']) ?> &mdash; <?= $escape($category['name']) ?></div>
                <div class="text-white-50" style="font-size: 0.72rem;">Operator: @<?= $escape($userid) ?> &middot; Mode: <?= $escape($modeLabel) ?></div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if (!empty($maqras)): ?>
                <select
                    class="form-select form-select-sm bg-dark text-white border-secondary"
                    style="max-width: 240px;"
                    onchange="window.location.href = '<?= BASEURL ?>maqra-display/show?maqra=' + this.value;"
                    aria-label="Pilih maqra"
                >
                    <?php foreach ($maqras as $m): ?>
                        <option value="<?= (int) $m['id'] ?>" <?= ($activeMaqra && (int) $activeMaqra['id'] === (int) $m['id']) ? 'selected' : '' ?>>
                            <?= $escape($m['code'] . ' — ' . $m['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <button type="button" class="btn btn-sm btn-outline-light" id="fullscreenBtn">Layar Penuh</button>
            <a href="<?= BASEURL ?>maqra-display/logout" class="btn btn-sm btn-outline-danger">Keluar</a>
        </div>
    </header>

    <!-- Main Stage Display -->
    <main class="flex-grow-1 d-flex align-items-center justify-content-center p-3 p-md-5">
        <?php if ($activeMaqra === null): ?>
            <div class="text-center p-4 rounded-4" style="max-width: 520px; background: rgba(255,255,255,0.05); border: 1px dashed rgba(255,255,255,0.2);">
                <h1 class="h5 fw-bold text-white mb-2">Belum Ada Maqra Aktif</h1>
                <p class="small text-white-50 mb-0">
                    Tambahkan maqra untuk golongan <strong><?= $escape($category['name']) ?></strong> atau cabang <strong><?= $escape($category['branch_name']) ?></strong> melalui menu Dashboard &rarr; Maqra.
                </p>
            </div>
        <?php elseif ($effectiveMode === 'hidden'): ?>
            <div class="text-center" style="max-width: 540px;">
                <div class="mx-auto d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 96px; height: 96px; background: rgba(148,163,184,0.14); border: 2px dashed rgba(148,163,184,0.5);">
                    <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </div>
                <h1 class="h3 fw-bold text-white mb-2">Maqra Disembunyikan</h1>
                <p class="text-white-50 mb-0">Materi hanya tersedia pada perangkat Dewan Hakim & Operator.</p>
            </div>
        <?php elseif ($effectiveMode === 'audio_cue'): ?>
            <div class="text-center" style="max-width: 560px;">
                <div class="mx-auto d-inline-flex align-items-center justify-content-center rounded-circle mb-4" style="width: 104px; height: 104px; background: rgba(59,130,246,0.18); border: 2px solid rgba(96,165,250,0.5);">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#93c5fd" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>
                </div>
                <span class="badge rounded-pill bg-primary bg-opacity-25 text-info border border-info border-opacity-25 mb-3 px-3 py-2"><?= $escape($activeMaqra['code']) ?></span>
                <h1 class="h2 fw-bold text-white mb-2"><?= $escape($activeMaqra['title']) ?></h1>
                <p class="text-white-50 fs-5 mb-0">Dengarkan isyarat / pertanyaan dari Dewan Hakim.</p>
            </div>
        <?php elseif ($effectiveMode === 'question_card'): ?>
            <div class="rounded-4 overflow-hidden shadow-lg w-100" style="max-width: 760px; background: #ffffff; color: #1f2937;">
                <div class="px-4 py-3 d-flex align-items-center justify-content-between text-white" style="background: #0f5132;">
                    <span class="fw-semibold"><?= $escape($activeMaqra['code']) ?> &mdash; <?= $escape($activeMaqra['title']) ?></span>
                    <span class="badge bg-warning text-dark">Kartu Soal</span>
                </div>
                <div class="p-4 p-md-5">
                    <div class="fs-4 fw-medium text-dark mb-3">
                        <?= nl2br($escape($activeMaqra['content'] ?: 'Isi soal belum dimasukkan.')) ?>
                    </div>
                    <?php if (!empty($activeMaqra['surah_name']) || !empty($activeMaqra['verse_range'])): ?>
                        <div class="small text-muted">
                            Referensi: <?= $escape(trim(($activeMaqra['surah_name'] ?? '') . ' ' . ($activeMaqra['verse_range'] ?? ''))) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($effectiveMode === 'theme_prompt'): ?>
            <div class="text-center p-4 p-md-5 rounded-4 w-100" style="max-width: 780px; background: linear-gradient(135deg, rgba(16,185,129,0.22), rgba(15,81,50,0.48)); border: 1px solid rgba(110,231,183,0.4);">
                <div class="text-uppercase small fw-semibold mb-3" style="color: #6ee7b7; letter-spacing: 0.1em;">
                    Tema / Judul Karya &middot; <?= $escape($activeMaqra['code']) ?>
                </div>
                <h1 class="display-6 fw-bold text-white mb-3"><?= $escape($activeMaqra['title']) ?></h1>
                <?php if (!empty($activeMaqra['content'])): ?>
                    <p class="fs-5 text-white-50 mb-0"><?= nl2br($escape($activeMaqra['content'])) ?></p>
                <?php endif; ?>
            </div>
        <?php elseif ($effectiveMode === 'verse_range'): ?>
            <div class="text-center p-4 p-md-5 rounded-4 w-100" style="max-width: 820px; background: rgba(255,255,255,0.06); border: 1px solid rgba(110,231,183,0.35);">
                <span class="badge rounded-pill mb-3 px-3 py-2" style="background: rgba(16,185,129,0.2); color: #6ee7b7; border: 1px solid rgba(110,231,183,0.4);">
                    <?= $escape(trim(($activeMaqra['surah_name'] ?? $activeMaqra['title']) . (!empty($activeMaqra['verse_range']) ? ' : Ayat ' . $activeMaqra['verse_range'] : ''))) ?>
                </span>
                <div class="arabic-text fs-2 text-white" dir="rtl">
                    <?= nl2br($escape($activeMaqra['content'] ?: 'Teks ayat belum dimasukkan pada maqra ini.')) ?>
                </div>
            </div>
        <?php else: /* mushaf_page */ ?>
            <div class="mushaf-frame p-4 p-md-5">
                <div class="d-flex justify-content-between align-items-center small pb-2 mb-3" style="border-bottom: 1px solid #e2d3b0; color: #6b5730;">
                    <span class="fw-semibold"><?= $escape($activeMaqra['surah_name'] ?: $activeMaqra['title']) ?></span>
                    <span>
                        <?php if (!empty($activeMaqra['juz_number'])): ?>Juz <?= (int) $activeMaqra['juz_number'] ?><?php endif; ?>
                        <?php if (!empty($activeMaqra['page_number'])): ?> &middot; Hal. <?= (int) $activeMaqra['page_number'] ?><?php endif; ?>
                    </span>
                </div>
                <div class="text-center py-2 px-3 rounded mb-4 fw-semibold" style="background: #f3ead3; color: #5c4923;">
                    <?= $escape($activeMaqra['title']) ?>
                    <?php if (!empty($activeMaqra['verse_range'])): ?> &mdash; Ayat <?= $escape($activeMaqra['verse_range']) ?><?php endif; ?>
                </div>
                <div class="arabic-text fs-3 text-center" dir="rtl">
                    <?= nl2br($escape($activeMaqra['content'] ?: 'Konten halaman mushaf belum dimasukkan.')) ?>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- Bottom Info & Signal Bar -->
    <footer class="stage-footer px-3 px-md-4 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2 small text-white-50">
        <div class="d-flex flex-wrap gap-3">
            <?php if (!empty($category['duration_prelim_label'])): ?>
                <span>Durasi: <strong class="text-white"><?= $escape($category['duration_prelim_label']) ?></strong><?= (!empty($category['duration_final_label']) && $category['duration_final_label'] !== $category['duration_prelim_label']) ? ' / Final ' . $escape($category['duration_final_label']) : '' ?></span>
            <?php endif; ?>
            <?php if (!empty($category['max_age'])): ?>
                <span>Usia maks.: <strong class="text-white">&le;<?= (int) $category['max_age'] ?> th</strong></span>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap gap-3">
            <?php if (!empty($lampCues)): ?>
                <span>
                    <?php if (!empty($lampCues['hijau'])): ?><span class="d-inline-block rounded-circle bg-success me-1" style="width:8px;height:8px;"></span><?= $escape($lampCues['hijau']) ?> &nbsp;<?php endif; ?>
                    <?php if (!empty($lampCues['kuning'])): ?><span class="d-inline-block rounded-circle bg-warning me-1" style="width:8px;height:8px;"></span><?= $escape($lampCues['kuning']) ?> &nbsp;<?php endif; ?>
                    <?php if (!empty($lampCues['merah'])): ?><span class="d-inline-block rounded-circle bg-danger me-1" style="width:8px;height:8px;"></span><?= $escape($lampCues['merah']) ?><?php endif; ?>
                </span>
            <?php endif; ?>
            <?php if (!empty($bellCues)): ?>
                <span>Bel:
                    <?php
                    $bc = [];
                    foreach ($bellCues as $k => $v) {
                        $bc[] = "{$k} {$v}";
                    }
                    echo $escape(implode(', ', $bc));
                    ?>
                </span>
            <?php endif; ?>
        </div>
    </footer>

    <script>
        document.getElementById('fullscreenBtn')?.addEventListener('click', () => {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        });
    </script>
</body>
</html>

