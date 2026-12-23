<?php
// Shared preview modal showing a visual mockup of each Maqra display mechanism.
// Requires $maqraDisplayModes and $escape to be in scope.
?>
<div class="modal fade" id="maqraPreviewModal" tabindex="-1" aria-labelledby="maqraPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="maqraPreviewModalLabel">Pratinjau Mekanisme Tampil Maqra</h5>
                    <div class="text-muted small">Simulasi tampilan pada layar peserta saat lomba berlangsung.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap gap-2 mb-3" id="maqraPreviewTabs">
                    <?php foreach ($maqraDisplayModes as $modeKey => $modeMeta): ?>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary rounded-pill px-3 maqra-tab-btn"
                            data-preview-mode="<?= $escape($modeKey) ?>"
                        >
                            <?= $escape($modeMeta['label']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <!-- Stage Screen Frame -->
                <div class="rounded-4 overflow-hidden border" style="background: #0f172a; color: #f8fafc;">
                    <div class="px-3 py-2 d-flex align-items-center justify-content-between" style="background: rgba(255,255,255,0.06); border-bottom: 1px solid rgba(255,255,255,0.1); font-size: 0.74rem;">
                        <span class="d-inline-flex align-items-center gap-2 text-white-50">
                            <span style="width:8px;height:8px;border-radius:50%;background:#ef4444;display:inline-block;"></span>
                            <span style="width:8px;height:8px;border-radius:50%;background:#f59e0b;display:inline-block;"></span>
                            <span style="width:8px;height:8px;border-radius:50%;background:#22c55e;display:inline-block;"></span>
                            <span class="ms-2">Layar Peserta &mdash; Majelis 1</span>
                        </span>
                        <span class="badge bg-success bg-opacity-75 fw-normal" id="maqraPreviewBadge">Halaman Mushaf</span>
                    </div>

                    <div class="p-4 d-flex align-items-center justify-content-center" style="min-height: 290px;">
                        <!-- 1. mushaf_page -->
                        <div class="maqra-scene w-100 d-none" data-scene="mushaf_page">
                            <div class="mx-auto rounded-3 p-3 text-dark shadow" style="max-width: 340px; background: #fdfaf1; border: 2px solid #c9a96e;">
                                <div class="d-flex justify-content-between small pb-2 mb-2" style="border-bottom: 1px solid #e2d3b0; color: #6b5730; font-size: 0.72rem;">
                                    <span>Al-Baqarah</span>
                                    <span>Juz 1 &middot; Hal. 2</span>
                                </div>
                                <div class="text-center mb-2 py-1 rounded" style="background: #f3ead3; color: #5c4923; font-size: 0.78rem; font-weight: 600;">
                                    سورة البقرة
                                </div>
                                <div class="d-flex flex-column gap-2 py-2" dir="rtl">
                                    <div style="height: 10px; border-radius: 99px; background: #3b3120; opacity: 0.82;"></div>
                                    <div style="height: 10px; border-radius: 99px; background: #3b3120; opacity: 0.76; width: 92%;"></div>
                                    <div style="height: 10px; border-radius: 99px; background: #3b3120; opacity: 0.82; width: 96%;"></div>
                                    <div style="height: 10px; border-radius: 99px; background: #3b3120; opacity: 0.72; width: 88%;"></div>
                                    <div style="height: 10px; border-radius: 99px; background: #3b3120; opacity: 0.8; width: 95%;"></div>
                                    <div style="height: 10px; border-radius: 99px; background: #3b3120; opacity: 0.7; width: 64%;"></div>
                                </div>
                                <div class="text-center pt-2 mt-1 text-muted" style="font-size: 0.68rem; border-top: 1px solid #e2d3b0;">2</div>
                            </div>
                        </div>

                        <!-- 2. verse_range -->
                        <div class="maqra-scene w-100 d-none" data-scene="verse_range">
                            <div class="mx-auto rounded-3 p-4 text-center" style="max-width: 520px; background: rgba(255,255,255,0.06); border: 1px solid rgba(110,231,183,0.35);">
                                <span class="badge rounded-pill mb-3" style="background: rgba(16,185,129,0.2); color: #6ee7b7; border: 1px solid rgba(110,231,183,0.4);">
                                    Q.S. Al-Isra&#39; (17) : 78 &ndash; 82
                                </span>
                                <div class="d-flex flex-column gap-3 align-items-center my-2" dir="rtl">
                                    <div style="font-size: 1.5rem; color: #f8fafc; font-weight: 600;">
                                        بِسْمِ اللّٰهِ الرَّحْمٰنِ الرَّحِيْمِ
                                    </div>
                                    <div class="w-100" style="height: 12px; border-radius: 99px; background: rgba(248,250,252,0.85);"></div>
                                    <div style="height: 12px; border-radius: 99px; background: rgba(248,250,252,0.75); width: 78%;"></div>
                                </div>
                                <div class="small text-white-50 mt-3">Hanya rentang ayat maqra yang disorot di layar.</div>
                            </div>
                        </div>

                        <!-- 3. audio_cue -->
                        <div class="maqra-scene w-100 d-none text-center" data-scene="audio_cue">
                            <div class="mx-auto d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 82px; height: 82px; background: rgba(59,130,246,0.18); border: 2px solid rgba(96,165,250,0.5);">
                                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#93c5fd" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>
                            </div>
                            <div class="h5 fw-bold text-white mb-1">Dengarkan Isyarat / Soal Hakim</div>
                            <p class="small text-white-50 mb-3">Teks ayat disembunyikan selama peserta melanjutkan hafalan.</p>
                            <div class="d-inline-flex align-items-end gap-1" style="height: 26px;">
                                <span style="width:5px;height:10px;background:#60a5fa;border-radius:3px;"></span>
                                <span style="width:5px;height:22px;background:#93c5fd;border-radius:3px;"></span>
                                <span style="width:5px;height:14px;background:#60a5fa;border-radius:3px;"></span>
                                <span style="width:5px;height:26px;background:#93c5fd;border-radius:3px;"></span>
                                <span style="width:5px;height:12px;background:#60a5fa;border-radius:3px;"></span>
                                <span style="width:5px;height:20px;background:#93c5fd;border-radius:3px;"></span>
                                <span style="width:5px;height:8px;background:#60a5fa;border-radius:3px;"></span>
                            </div>
                        </div>

                        <!-- 4. question_card -->
                        <div class="maqra-scene w-100 d-none" data-scene="question_card">
                            <div class="mx-auto rounded-3 overflow-hidden shadow" style="max-width: 480px; background: #ffffff; color: #1f2937;">
                                <div class="px-3 py-2 d-flex align-items-center justify-content-between text-white" style="background: #0f5132;">
                                    <span class="small fw-semibold">Paket Soal B &mdash; Soal #03</span>
                                    <span class="badge bg-warning text-dark">90 detik</span>
                                </div>
                                <div class="p-4">
                                    <div class="small text-uppercase text-muted fw-semibold mb-2" style="font-size: 0.7rem; letter-spacing: 0.05em;">Pertanyaan</div>
                                    <p class="mb-3 fw-medium text-dark">
                                        &ldquo;Sebutkan ayat dan surah yang menjelaskan tentang kewajiban bermusyawarah dalam urusan umat.&rdquo;
                                    </p>
                                    <div class="d-flex gap-2">
                                        <span class="badge bg-light text-secondary border">Babak Penyisihan</span>
                                        <span class="badge bg-light text-secondary border">Nilai Maks: 100</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 5. theme_prompt -->
                        <div class="maqra-scene w-100 d-none text-center" data-scene="theme_prompt">
                            <div class="mx-auto rounded-4 p-4" style="max-width: 500px; background: linear-gradient(135deg, rgba(16,185,129,0.22), rgba(15,81,50,0.45)); border: 1px solid rgba(110,231,183,0.4);">
                                <div class="text-uppercase small fw-semibold mb-2" style="color: #6ee7b7; letter-spacing: 0.1em; font-size: 0.72rem;">
                                    Tema / Judul Karya
                                </div>
                                <div class="h4 fw-bold text-white mb-2">
                                    &ldquo;Moderasi Beragama dalam Perspektif Al-Qur&#39;an&rdquo;
                                </div>
                                <div class="small text-white-50">
                                    Peserta mengembangkan karya tulis / pidato sesuai tema yang tampil.
                                </div>
                            </div>
                        </div>

                        <!-- 6. hidden -->
                        <div class="maqra-scene w-100 d-none text-center" data-scene="hidden">
                            <div class="mx-auto d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 82px; height: 82px; background: rgba(148,163,184,0.16); border: 2px dashed rgba(148,163,184,0.5);">
                                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </div>
                            <div class="h5 fw-bold text-white mb-1">Maqra Disembunyikan</div>
                            <p class="small text-white-50 mb-0">
                                Layar peserta tidak menampilkan materi. Maqra hanya tersedia pada perangkat Dewan Hakim & Operator.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-3 p-3 rounded-3 bg-light border small text-muted" id="maqraPreviewDesc"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php
$modesJson = json_encode($maqraDisplayModes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<script>
    (() => {
        const modes = <?= $modesJson ?>;
        const modalEl = document.getElementById('maqraPreviewModal');
        if (!modalEl) return;

        function setPreviewMode(mode) {
            if (!modes[mode]) mode = Object.keys(modes)[0] || 'mushaf_page';
            modalEl.querySelectorAll('.maqra-scene').forEach((el) => {
                el.classList.toggle('d-none', el.dataset.scene !== mode);
            });
            modalEl.querySelectorAll('.maqra-tab-btn').forEach((btn) => {
                const active = btn.dataset.previewMode === mode;
                btn.classList.toggle('btn-emerald', active);
                btn.classList.toggle('btn-outline-secondary', !active);
            });
            const badge = document.getElementById('maqraPreviewBadge');
            const desc = document.getElementById('maqraPreviewDesc');
            if (badge) badge.textContent = modes[mode].label;
            if (desc) desc.innerHTML = '<strong>' + modes[mode].label + ':</strong> ' + modes[mode].desc;
        }

        modalEl.querySelectorAll('.maqra-tab-btn').forEach((btn) => {
            btn.addEventListener('click', () => setPreviewMode(btn.dataset.previewMode));
        });

        modalEl.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) {
                setPreviewMode('mushaf_page');
                return;
            }
            let mode = trigger.dataset.mode || '';
            if (trigger.dataset.modeSource) {
                const sel = document.getElementById(trigger.dataset.modeSource);
                if (sel) {
                    mode = sel.value || trigger.dataset.fallbackMode || 'mushaf_page';
                }
            }
            setPreviewMode(mode || trigger.dataset.fallbackMode || 'mushaf_page');
        });
    })();
</script>

