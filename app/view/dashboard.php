<?php require BASEPATH . '/app/view/layouts/admin_header.php'; ?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Selamat datang, <?= $escape($user['name']) ?></h1>
        <p class="text-muted small mb-0">Ringkasan langsung dari database <code>emtqnew_dev</code>.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASEURL ?>dashboard/users" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-2 px-3 py-2">
            <?= $icons['shield'] ?>
            <span>Kelola Pengguna</span>
        </a>
        <a href="<?= BASEURL ?>dashboard/participants" class="btn btn-emerald btn-sm d-inline-flex align-items-center gap-2 px-3 py-2">
            <?= $icons['plus'] ?>
            <span>Tambah Peserta</span>
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($stats as $stat): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="panel-card p-3 h-100 d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="text-muted small fw-medium mb-1"><?= $escape($stat['label']) ?></div>
                    <div class="fs-3 fw-bold lh-1 mb-2"><?= $escape($stat['value']) ?></div>
                    <span class="badge rounded-pill <?= $toneClasses[$stat['tone']] ?? 'bg-light text-dark' ?> fw-medium">
                        <?= $escape($stat['meta']) ?>
                    </span>
                </div>
                <div class="stat-icon d-flex align-items-center justify-content-center <?= $toneClasses[$stat['tone']] ?? 'bg-light text-dark' ?>">
                    <?= $icons[$stat['icon']] ?? '' ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 g-lg-4">
    <div class="col-12 col-xl-8" id="peserta">
        <div class="panel-card overflow-hidden h-100">
            <div class="p-3 border-bottom d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Pendaftaran Peserta Terbaru</h2>
                    <div class="text-muted small">Menampilkan <?= count($recentParticipants) ?> pendaftar terakhir.</div>
                </div>
                <div class="position-relative" style="min-width: 220px;">
                    <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted d-flex">
                        <?= $icons['search'] ?>
                    </span>
                    <input type="text" id="participantSearch" class="form-control form-control-sm ps-5" placeholder="Cari nama, kode, daerah...">
                </div>
            </div>

            <div class="px-3 py-2 border-bottom bg-light bg-opacity-50 d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 filter-pill active" data-filter="all">Semua</button>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 filter-pill" data-filter="Terverifikasi">Terverifikasi</button>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 filter-pill" data-filter="Menunggu">Menunggu</button>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 filter-pill" data-filter="Perlu Revisi">Perlu Revisi</button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="participantsTable">
                    <thead>
                        <tr>
                            <th>Peserta</th>
                            <th>Asal Daerah</th>
                            <th>Cabang / Golongan</th>
                            <th>Status</th>
                            <th class="text-end">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentParticipants)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted small py-4">
                                    Belum ada data peserta.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentParticipants as $row): ?>
                                <tr data-status="<?= $escape($row['status']) ?>">
                                    <td>
                                        <div class="fw-semibold text-dark"><?= $escape($row['name']) ?></div>
                                        <div class="text-muted small"><?= $escape($row['code']) ?></div>
                                    </td>
                                    <td class="text-nowrap"><?= $escape($row['region']) ?></td>
                                    <td><?= $escape($row['branch']) ?></td>
                                    <td>
                                        <span class="badge rounded-pill <?= $toneClasses[$row['badge']] ?? 'bg-light text-dark' ?>">
                                            <?= $escape($row['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-muted small text-nowrap"><?= $escape($row['date']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div id="noResults" class="text-center text-muted small py-4 d-none">
                Tidak ada peserta yang cocok dengan filter saat ini.
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4 d-flex flex-column gap-3 gap-lg-4">
        <div class="panel-card p-3" id="cabang">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 class="h6 fw-bold mb-0">Progres Verifikasi Cabang</h2>
                <span class="text-muted small"><?= count($branchProgress) ?> cabang</span>
            </div>
            <div class="d-flex flex-column gap-3">
                <?php if (empty($branchProgress)): ?>
                    <div class="text-muted small">Belum ada data cabang.</div>
                <?php else: ?>
                    <?php foreach ($branchProgress as $branch): ?>
                        <?php
                        $pct = $branch['total'] > 0
                            ? (int) round(($branch['verified'] / $branch['total']) * 100)
                            : 0;
                        ?>
                        <div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-medium text-dark"><?= $escape($branch['name']) ?></span>
                                <span class="text-muted"><?= $escape($branch['verified']) ?>/<?= $escape($branch['total']) ?> (<?= $pct ?>%)</span>
                            </div>
                            <div class="progress progress-slim" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: <?= $pct ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel-card p-3 flex-grow-1">
            <h2 class="h6 fw-bold mb-3">Aktivitas Terbaru</h2>
            <ul class="list-unstyled mb-0 d-flex flex-column gap-3">
                <?php if (empty($activities)): ?>
                    <li class="text-muted small">Belum ada aktivitas tercatat.</li>
                <?php else: ?>
                    <?php foreach ($activities as $activity): ?>
                        <li class="d-flex gap-2 align-items-start">
                            <span class="activity-dot rounded-circle bg-<?= $escape($activity['dot']) ?>"></span>
                            <div class="lh-sm">
                                <div class="small text-dark"><?= $escape($activity['text']) ?></div>
                                <div class="text-muted" style="font-size: 0.74rem;"><?= $escape($activity['time']) ?></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<?php
$pageScript = <<<'HTML'
<script>
    (() => {
        const searchInput = document.getElementById('participantSearch');
        const filterButtons = document.querySelectorAll('.filter-pill');
        const rows = document.querySelectorAll('#participantsTable tbody tr[data-status]');
        const noResults = document.getElementById('noResults');
        let activeFilter = 'all';

        function applyFilters() {
            if (!rows.length) return;
            const query = (searchInput.value || '').trim().toLowerCase();
            let visibleCount = 0;

            rows.forEach((row) => {
                const status = row.getAttribute('data-status') || '';
                const text = row.textContent.toLowerCase();
                const matchesStatus = activeFilter === 'all' || status === activeFilter;
                const matchesQuery = query === '' || text.includes(query);
                const visible = matchesStatus && matchesQuery;

                row.classList.toggle('d-none', !visible);
                if (visible) visibleCount++;
            });

            noResults.classList.toggle('d-none', visibleCount > 0);
        }

        if (searchInput) searchInput.addEventListener('input', applyFilters);

        filterButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                filterButtons.forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                activeFilter = btn.getAttribute('data-filter') || 'all';
                applyFilters();
            });
        });
    })();
</script>
HTML;
require BASEPATH . '/app/view/layouts/admin_footer.php';
?>
