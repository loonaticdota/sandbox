<?php

require_once __DIR__ . '/EventModuleBase.php';

class EventPrepare extends EventModuleBase
{
    private const ALLOWED_STEPS = ['info', 'categories', 'judges', 'schedules', 'status'];
    private const ALLOWED_STATUSES = ['draft', 'registration', 'ongoing', 'completed', 'archived'];

    public function index(string $id): void
    {
        $actor = $this->requireAdmin();
        $eventId = (int) $id;
        $event = $this->findEvent($eventId);

        if (!$event) {
            $this->failTo('events_error', 'dashboard/events', 'Event tidak ditemukan.');
        }

        $step = trim((string) ($_GET['step'] ?? 'info'));
        if (!in_array($step, self::ALLOWED_STEPS, true)) {
            $step = 'info';
        }

        $regions = Database::query(
            'SELECT id, code, name FROM regions WHERE is_active = 1 ORDER BY type DESC, name ASC'
        )->fetchAll();

        $branches = Database::query(
            'SELECT id, code, name, maqra_display_mode FROM branches WHERE is_active = 1 ORDER BY sort_order ASC, name ASC'
        )->fetchAll();

        $allCategories = Database::query(
            'SELECT c.id, c.branch_id, c.code, c.name, c.gender_scope, c.min_age, c.max_age, c.team_size,
                    c.duration_prelim_label, c.duration_final_label
             FROM categories c
             INNER JOIN branches b ON b.id = c.branch_id
             WHERE c.is_active = 1 AND b.is_active = 1
             ORDER BY b.sort_order ASC, c.id ASC'
        )->fetchAll();

        $categoriesByBranch = [];
        foreach ($allCategories as $cat) {
            $categoriesByBranch[(int) $cat['branch_id']][] = $cat;
        }

        $ecRows = Database::query(
            'SELECT category_id, quota_per_region, min_age_override, max_age_override, maqra_display_mode, is_active
             FROM event_categories
             WHERE event_id = ?',
            [$eventId]
        )->fetchAll();
        $selectedCategories = [];
        foreach ($ecRows as $row) {
            if ((int) $row['is_active'] === 1) {
                $selectedCategories[(int) $row['category_id']] = $row;
            }
        }

        $lockedCategoryIds = [];
        $usedCats = Database::query(
            'SELECT DISTINCT category_id FROM participants WHERE event_id = ?
             UNION
             SELECT DISTINCT category_id FROM schedules WHERE event_id = ?',
            [$eventId, $eventId]
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($usedCats as $cid) {
            $lockedCategoryIds[(int) $cid] = true;
        }

        $allJudges = Database::query(
            'SELECT j.id, j.full_name, j.expertise, r.name AS region_name
             FROM judges j
             LEFT JOIN regions r ON r.id = j.region_id
             WHERE j.is_active = 1
             ORDER BY j.full_name ASC'
        )->fetchAll();

        $ejRows = Database::query(
            'SELECT judge_id, branch_id, role_title, decree_number, is_active
             FROM event_judges
             WHERE event_id = ?',
            [$eventId]
        )->fetchAll();
        $selectedJudges = [];
        foreach ($ejRows as $row) {
            if ((int) $row['is_active'] === 1) {
                $selectedJudges[(int) $row['judge_id']] = $row;
            }
        }

        $lockedJudgeIds = [];
        $usedJudges = Database::query(
            'SELECT DISTINCT sj.judge_id
             FROM schedule_judges sj
             INNER JOIN schedules s ON s.id = sj.schedule_id
             WHERE s.event_id = ?',
            [$eventId]
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($usedJudges as $jid) {
            $lockedJudgeIds[(int) $jid] = true;
        }

        $venuesCount = (int) Database::query(
            'SELECT COUNT(*) FROM venues WHERE event_id = ? AND is_active = 1',
            [$eventId]
        )->fetchColumn();

        $schedulesCount = (int) Database::query(
            'SELECT COUNT(*) FROM schedules WHERE event_id = ?',
            [$eventId]
        )->fetchColumn();

        $participantsCount = (int) Database::query(
            'SELECT COUNT(*) FROM participants WHERE event_id = ? AND deleted_at IS NULL',
            [$eventId]
        )->fetchColumn();

        $readiness = [
            'info'       => $event['name'] !== '' && $event['starts_on'] !== '' && $event['ends_on'] !== '' && $event['host_region_id'] !== null,
            'categories' => count($selectedCategories) > 0,
            'judges'     => count($selectedJudges) > 0,
            'schedules'  => $venuesCount > 0 && $schedulesCount > 0,
            'status'     => in_array($event['status'], ['registration', 'ongoing', 'completed'], true),
        ];
        $completedSteps = count(array_filter($readiness));

        $this->render('dashboard/event_prepare', [
            'pageTitle'          => 'Siapkan Event | ' . $event['name'],
            'appName'            => 'E-Musabaqah',
            'region'             => 'LPTQ Provinsi Sulawesi Tengah',
            'activeMenu'         => 'events',
            'activeEventTab'     => 'events',
            'topbarTitle'        => 'Persiapan Event',
            'pendingCount'       => $this->pendingParticipantsCount(),
            'user'               => $actor,
            'event'              => $event,
            'step'               => $step,
            'regions'            => $regions,
            'branches'           => $branches,
            'categoriesByBranch' => $categoriesByBranch,
            'selectedCategories' => $selectedCategories,
            'lockedCategoryIds'  => $lockedCategoryIds,
            'maqraDisplayModes'  => self::MAQRA_DISPLAY_MODES,
            'allJudges'          => $allJudges,
            'selectedJudges'     => $selectedJudges,
            'lockedJudgeIds'     => $lockedJudgeIds,
            'venuesCount'        => $venuesCount,
            'schedulesCount'     => $schedulesCount,
            'participantsCount'  => $participantsCount,
            'readiness'          => $readiness,
            'completedSteps'     => $completedSteps,
            'csrfToken'          => $this->csrfToken(),
            'success'            => $this->getFlash('prepare_success'),
            'error'              => $this->getFlash('prepare_error') ?? $this->getFlash('event_mod_error'),
        ]);
    }

    public function saveInfo(string $id): void
    {
        $actor = $this->requireAdmin();
        $eventId = (int) $id;
        $backUrl = "dashboard/events/{$eventId}/prepare?step=info";
        $this->assertPostAndCsrf($backUrl);

        $event = $this->findEvent($eventId);
        if (!$event) {
            $this->failTo('events_error', 'dashboard/events', 'Event tidak ditemukan.');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $slug = $this->slugify($rawSlug !== '' ? $rawSlug : $name);
        $hostRegionId = trim((string) ($_POST['host_region_id'] ?? '')) !== '' ? (int) $_POST['host_region_id'] : null;
        $year = (int) ($_POST['year'] ?? 0);
        $startsOn = trim((string) ($_POST['starts_on'] ?? ''));
        $endsOn = trim((string) ($_POST['ends_on'] ?? ''));
        $regOpens = $this->normalizeDateTime((string) ($_POST['registration_opens_at'] ?? ''));
        $regCloses = $this->normalizeDateTime((string) ($_POST['registration_closes_at'] ?? ''));

        if ($name === '' || $slug === '') {
            $this->failTo('prepare_error', $backUrl, 'Nama event wajib diisi.');
        }
        if ($year < 2000 || $year > 2100) {
            $this->failTo('prepare_error', $backUrl, 'Tahun event harus antara 2000 hingga 2100.');
        }
        if (!$this->isValidDate($startsOn) || !$this->isValidDate($endsOn) || $endsOn < $startsOn) {
            $this->failTo('prepare_error', $backUrl, 'Rentang tanggal pelaksanaan event tidak valid.');
        }
        if ($regOpens === false || $regCloses === false || ($regOpens !== null && $regCloses !== null && $regCloses < $regOpens)) {
            $this->failTo('prepare_error', $backUrl, 'Rentang waktu pendaftaran tidak valid.');
        }
        if ($hostRegionId !== null && !Database::query('SELECT 1 FROM regions WHERE id = ? AND is_active = 1 LIMIT 1', [$hostRegionId])->fetchColumn()) {
            $this->failTo('prepare_error', $backUrl, 'Daerah tuan rumah tidak valid.');
        }

        try {
            Database::query(
                'UPDATE events
                 SET slug = ?, name = ?, host_region_id = ?, year = ?, starts_on = ?, ends_on = ?,
                     registration_opens_at = ?, registration_closes_at = ?
                 WHERE id = ?',
                [mb_substr($slug, 0, 120), mb_substr($name, 0, 160), $hostRegionId, $year, $startsOn, $endsOn, $regOpens, $regCloses, $eventId]
            );
            $this->logActivity($actor['id'], 'event.prepare_info', 'event', $eventId, "Memperbarui informasi persiapan event: {$name}", 'info');
            $this->setFlash('prepare_success', 'Informasi event disimpan. Lanjutkan ke Langkah 2: Cabang & Golongan.');
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('prepare_error', $backUrl, 'Slug event sudah digunakan oleh event lain.');
            }
            error_log('EventPrepare saveInfo error: ' . $e->getMessage());
            $this->failTo('prepare_error', $backUrl, 'Gagal menyimpan informasi event.');
        }

        $this->redirect("dashboard/events/{$eventId}/prepare?step=categories");
    }

    public function saveCategories(string $id): void
    {
        $actor = $this->requireAdmin();
        $eventId = (int) $id;
        $backUrl = "dashboard/events/{$eventId}/prepare?step=categories";
        $this->assertPostAndCsrf($backUrl);

        $event = $this->findEvent($eventId);
        if (!$event) {
            $this->failTo('events_error', 'dashboard/events', 'Event tidak ditemukan.');
        }

        $rawSelected = $_POST['categories'] ?? [];
        $quotas = $_POST['quotas'] ?? [];
        $maqraModes = $_POST['maqra_modes'] ?? [];
        $selectedIds = [];
        if (is_array($rawSelected)) {
            foreach ($rawSelected as $cid) {
                $cidInt = (int) $cid;
                if ($cidInt > 0) {
                    $selectedIds[$cidInt] = true;
                }
            }
        }

        // Preserve any categories already referenced by participants or schedules
        $usedCats = Database::query(
            'SELECT DISTINCT category_id FROM participants WHERE event_id = ?
             UNION
             SELECT DISTINCT category_id FROM schedules WHERE event_id = ?',
            [$eventId, $eventId]
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($usedCats as $cid) {
            $selectedIds[(int) $cid] = true;
        }

        $allowedModes = self::MAQRA_DISPLAY_MODES;
        Database::transaction(static function (PDO $pdo) use ($eventId, $selectedIds, $quotas, $maqraModes, $allowedModes): void {
            $pdo->prepare('UPDATE event_categories SET is_active = 0 WHERE event_id = ?')->execute([$eventId]);

            if (empty($selectedIds)) {
                return;
            }

            $check = $pdo->prepare('SELECT 1 FROM categories WHERE id = ? LIMIT 1');
            $upsert = $pdo->prepare(
                'INSERT INTO event_categories (event_id, category_id, quota_per_region, maqra_display_mode, is_active)
                 VALUES (?, ?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE
                    quota_per_region = VALUES(quota_per_region),
                    maqra_display_mode = VALUES(maqra_display_mode),
                    is_active = 1'
            );

            foreach (array_keys($selectedIds) as $cid) {
                $check->execute([$cid]);
                if (!$check->fetchColumn()) {
                    continue;
                }
                $rawQuota = trim((string) ($quotas[$cid] ?? ''));
                $quota = ($rawQuota !== '' && is_numeric($rawQuota) && (int) $rawQuota > 0) ? (int) $rawQuota : null;
                $rawMode = trim((string) ($maqraModes[$cid] ?? ''));
                $mode = ($rawMode !== '' && isset($allowedModes[$rawMode])) ? $rawMode : null;
                $upsert->execute([$eventId, $cid, $quota, $mode]);
            }
        });

        $count = count($selectedIds);
        $this->logActivity($actor['id'], 'event.prepare_categories', 'event', $eventId, "Menetapkan {$count} golongan aktif untuk event {$event['name']}", 'success');
        $this->setFlash('prepare_success', "Cabang & golongan event berhasil disimpan ({$count} golongan aktif).");
        $this->redirect("dashboard/events/{$eventId}/prepare?step=judges");
    }

    public function saveJudges(string $id): void
    {
        $actor = $this->requireAdmin();
        $eventId = (int) $id;
        $backUrl = "dashboard/events/{$eventId}/prepare?step=judges";
        $this->assertPostAndCsrf($backUrl);

        $event = $this->findEvent($eventId);
        if (!$event) {
            $this->failTo('events_error', 'dashboard/events', 'Event tidak ditemukan.');
        }

        $rawSelected = $_POST['judges'] ?? [];
        $branchIds = $_POST['judge_branches'] ?? [];
        $roleTitles = $_POST['judge_titles'] ?? [];
        $decrees = $_POST['judge_decrees'] ?? [];

        $selectedIds = [];
        if (is_array($rawSelected)) {
            foreach ($rawSelected as $jid) {
                $jidInt = (int) $jid;
                if ($jidInt > 0) {
                    $selectedIds[$jidInt] = true;
                }
            }
        }

        // Preserve judges already assigned to schedules in this event
        $usedJudges = Database::query(
            'SELECT DISTINCT sj.judge_id
             FROM schedule_judges sj
             INNER JOIN schedules s ON s.id = sj.schedule_id
             WHERE s.event_id = ?',
            [$eventId]
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($usedJudges as $jid) {
            $selectedIds[(int) $jid] = true;
        }

        Database::transaction(static function (PDO $pdo) use ($eventId, $selectedIds, $branchIds, $roleTitles, $decrees): void {
            $pdo->prepare('UPDATE event_judges SET is_active = 0 WHERE event_id = ?')->execute([$eventId]);

            if (empty($selectedIds)) {
                return;
            }

            $checkJudge = $pdo->prepare('SELECT 1 FROM judges WHERE id = ? LIMIT 1');
            $checkBranch = $pdo->prepare('SELECT 1 FROM branches WHERE id = ? LIMIT 1');
            $upsert = $pdo->prepare(
                'INSERT INTO event_judges (event_id, judge_id, branch_id, role_title, decree_number, is_active)
                 VALUES (?, ?, ?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE
                    branch_id = VALUES(branch_id),
                    role_title = VALUES(role_title),
                    decree_number = VALUES(decree_number),
                    is_active = 1'
            );

            foreach (array_keys($selectedIds) as $jid) {
                $checkJudge->execute([$jid]);
                if (!$checkJudge->fetchColumn()) {
                    continue;
                }

                $bidRaw = trim((string) ($branchIds[$jid] ?? ''));
                $bid = $bidRaw !== '' ? (int) $bidRaw : null;
                if ($bid !== null) {
                    $checkBranch->execute([$bid]);
                    if (!$checkBranch->fetchColumn()) {
                        $bid = null;
                    }
                }

                $title = trim((string) ($roleTitles[$jid] ?? ''));
                $title = $title !== '' ? mb_substr($title, 0, 80) : null;
                $decree = trim((string) ($decrees[$jid] ?? ''));
                $decree = $decree !== '' ? mb_substr($decree, 0, 120) : null;

                $upsert->execute([$eventId, $jid, $bid, $title, $decree]);
            }
        });

        $count = count($selectedIds);
        $this->logActivity($actor['id'], 'event.prepare_judges', 'event', $eventId, "Menetapkan {$count} dewan hakim untuk event {$event['name']}", 'success');
        $this->setFlash('prepare_success', "Dewan hakim event berhasil disimpan ({$count} hakim aktif).");
        $this->redirect("dashboard/events/{$eventId}/prepare?step=schedules");
    }

    public function saveStatus(string $id): void
    {
        $actor = $this->requireAdmin();
        $eventId = (int) $id;
        $backUrl = "dashboard/events/{$eventId}/prepare?step=status";
        $this->assertPostAndCsrf($backUrl);

        $event = $this->findEvent($eventId);
        if (!$event) {
            $this->failTo('events_error', 'dashboard/events', 'Event tidak ditemukan.');
        }

        $status = trim((string) ($_POST['status'] ?? ''));
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            $this->failTo('prepare_error', $backUrl, 'Status event tidak valid.');
        }

        if ($status === 'registration') {
            $catCount = (int) Database::query('SELECT COUNT(*) FROM event_categories WHERE event_id = ? AND is_active = 1', [$eventId])->fetchColumn();
            if ($catCount === 0) {
                $this->failTo('prepare_error', $backUrl, 'Pilih minimal 1 cabang & golongan aktif sebelum membuka pendaftaran.');
            }
        }

        Database::query('UPDATE events SET status = ? WHERE id = ?', [$status, $eventId]);
        $this->logActivity($actor['id'], 'event.status', 'event', $eventId, "Status event {$event['name']} diubah menjadi {$status}", 'info');
        $this->setFlash('prepare_success', "Status event berhasil diperbarui menjadi \"{$status}\".");
        $this->redirect($backUrl);
    }

    private function findEvent(int $eventId): ?array
    {
        if ($eventId <= 0) {
            return null;
        }

        $row = Database::query(
            'SELECT e.*, r.name AS host_region_name
             FROM events e
             LEFT JOIN regions r ON r.id = e.host_region_id
             WHERE e.id = ?
             LIMIT 1',
            [$eventId]
        )->fetch();

        return $row ?: null;
    }

    private function slugify(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        return trim($slug, '-');
    }

    private function isValidDate(string $date): bool
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    private function normalizeDateTime(string $value): string|null|false
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }
        $normalized = str_replace('T', ' ', $trimmed);
        if (strlen($normalized) === 16) {
            $normalized .= ':00';
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $normalized);
        return ($dt && $dt->format('Y-m-d H:i:s') === $normalized) ? $normalized : false;
    }
}

