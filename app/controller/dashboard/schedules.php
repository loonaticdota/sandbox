<?php

require_once __DIR__ . '/EventModuleBase.php';

class Schedules extends EventModuleBase
{
    public function index(): void
    {
        $actor = $this->requireAdmin();

        $events = Database::query('SELECT id, name, year, status FROM events ORDER BY year DESC, id DESC')->fetchAll();
        $selectedEventId = (int) ($_GET['event'] ?? 0);
        if ($selectedEventId <= 0 && !empty($events)) {
            $selectedEventId = (int) $events[0]['id'];
        }

        $selectedEvent = null;
        foreach ($events as $ev) {
            if ((int) $ev['id'] === $selectedEventId) {
                $selectedEvent = $ev;
                break;
            }
        }
        if ($selectedEvent === null && !empty($events)) {
            $selectedEvent = $events[0];
            $selectedEventId = (int) $selectedEvent['id'];
        }

        $venues = [];
        $schedules = [];
        $assignedBySchedule = [];

        if ($selectedEventId > 0) {
            $venues = Database::query(
                'SELECT v.id, v.event_id, v.name, v.location, v.capacity, v.is_active,
                        (SELECT COUNT(*) FROM schedules s WHERE s.venue_id = v.id) AS schedule_count
                 FROM venues v
                 WHERE v.event_id = ?
                 ORDER BY v.is_active DESC, v.name ASC',
                [$selectedEventId]
            )->fetchAll();

            $schedules = Database::query(
                'SELECT s.id, s.event_id, s.category_id, s.venue_id, s.round, s.starts_at, s.ends_at, s.status,
                        v.name AS venue_name,
                        b.name AS branch_name,
                        c.name AS category_name,
                        (SELECT COUNT(*) FROM scores sc WHERE sc.schedule_id = s.id) AS score_count
                 FROM schedules s
                 INNER JOIN venues v ON v.id = s.venue_id
                 INNER JOIN categories c ON c.id = s.category_id
                 INNER JOIN branches b ON b.id = c.branch_id
                 WHERE s.event_id = ?
                 ORDER BY s.starts_at ASC, s.id ASC',
                [$selectedEventId]
            )->fetchAll();

            $sjRows = Database::query(
                'SELECT sj.schedule_id, sj.judge_id, sj.assignment_role, j.full_name
                 FROM schedule_judges sj
                 INNER JOIN schedules s ON s.id = sj.schedule_id
                 INNER JOIN judges j ON j.id = sj.judge_id
                 WHERE s.event_id = ?
                 ORDER BY FIELD(sj.assignment_role, "ketua", "sekretaris", "anggota", "panitera"), j.full_name ASC',
                [$selectedEventId]
            )->fetchAll();

            foreach ($sjRows as $row) {
                $assignedBySchedule[(int) $row['schedule_id']][] = $row;
            }
        }

        $categories = [];
        $judges = [];
        $hasEventCategories = false;
        $hasEventJudges = false;

        if ($selectedEventId > 0) {
            $categories = Database::query(
                'SELECT c.id, c.name, b.name AS branch_name
                 FROM event_categories ec
                 INNER JOIN categories c ON c.id = ec.category_id
                 INNER JOIN branches b ON b.id = c.branch_id
                 WHERE ec.event_id = ? AND ec.is_active = 1 AND c.is_active = 1 AND b.is_active = 1
                 ORDER BY b.sort_order ASC, c.name ASC',
                [$selectedEventId]
            )->fetchAll();
            $hasEventCategories = !empty($categories);

            $judges = Database::query(
                'SELECT j.id, j.full_name, j.expertise, ej.role_title
                 FROM event_judges ej
                 INNER JOIN judges j ON j.id = ej.judge_id
                 WHERE ej.event_id = ? AND ej.is_active = 1 AND j.is_active = 1
                 ORDER BY j.full_name ASC',
                [$selectedEventId]
            )->fetchAll();
            $hasEventJudges = !empty($judges);
        }

        $this->render('dashboard/schedules', [
            'pageTitle'          => 'Jadwal & Majelis | Manajemen Event',
            'appName'            => 'E-Musabaqah',
            'region'             => 'LPTQ Provinsi Sulawesi Tengah',
            'activeMenu'         => 'events',
            'activeEventTab'     => 'schedules',
            'topbarTitle'        => 'Manajemen Event',
            'pendingCount'       => $this->pendingParticipantsCount(),
            'user'               => $actor,
            'events'             => $events,
            'selectedEvent'      => $selectedEvent,
            'selectedEventId'    => $selectedEventId,
            'venues'             => $venues,
            'schedules'          => $schedules,
            'assignedBySchedule' => $assignedBySchedule,
            'categories'         => $categories,
            'judges'             => $judges,
            'hasEventCategories' => $hasEventCategories,
            'hasEventJudges'     => $hasEventJudges,
            'csrfToken'          => $this->csrfToken(),
            'success'            => $this->getFlash('schedules_success'),
            'error'              => $this->getFlash('schedules_error') ?? $this->getFlash('event_mod_error'),
        ]);
    }

    public function storeVenue(): void
    {
        $actor = $this->requireAdmin();
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $backUrl = $this->backUrl($eventId);
        $this->assertPostAndCsrf($backUrl);

        $name = trim((string) ($_POST['name'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $location = $location !== '' ? mb_substr($location, 0, 255) : null;
        $capacity = trim((string) ($_POST['capacity'] ?? '')) !== '' ? max(1, (int) $_POST['capacity']) : null;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($eventId <= 0 || $name === '') {
            $this->failTo('schedules_error', $backUrl, 'Event dan nama majelis/lokasi wajib diisi.');
        }

        if (!Database::query('SELECT 1 FROM events WHERE id = ? LIMIT 1', [$eventId])->fetchColumn()) {
            $this->failTo('schedules_error', $backUrl, 'Event tidak ditemukan.');
        }

        try {
            Database::query(
                'INSERT INTO venues (event_id, name, location, capacity, is_active) VALUES (?, ?, ?, ?, ?)',
                [$eventId, mb_substr($name, 0, 140), $location, $capacity, $isActive]
            );
            $newId = (int) Database::connection()->lastInsertId();
            $this->logActivity($actor['id'], 'venue.create', 'venue', $newId, "Menambahkan majelis: {$name}", 'success');
            $this->setFlash('schedules_success', "Majelis \"{$name}\" berhasil ditambahkan.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('schedules_error', $backUrl, 'Nama majelis sudah ada pada event ini.');
            }
            error_log('Venue store error: ' . $e->getMessage());
            $this->failTo('schedules_error', $backUrl, 'Gagal menambahkan majelis.');
        }

        $this->redirect($backUrl);
    }

    public function updateVenue(string $id): void
    {
        $actor = $this->requireAdmin();
        $venueId = (int) $id;
        $target = Database::query('SELECT id, event_id, name FROM venues WHERE id = ? LIMIT 1', [$venueId])->fetch();
        $backUrl = $this->backUrl((int) ($target['event_id'] ?? 0));
        $this->assertPostAndCsrf($backUrl);

        if (!$target) {
            $this->failTo('schedules_error', $backUrl, 'Majelis tidak ditemukan.');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $location = $location !== '' ? mb_substr($location, 0, 255) : null;
        $capacity = trim((string) ($_POST['capacity'] ?? '')) !== '' ? max(1, (int) $_POST['capacity']) : null;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($name === '') {
            $this->failTo('schedules_error', $backUrl, 'Nama majelis wajib diisi.');
        }

        try {
            Database::query(
                'UPDATE venues SET name = ?, location = ?, capacity = ?, is_active = ? WHERE id = ?',
                [mb_substr($name, 0, 140), $location, $capacity, $isActive, $venueId]
            );
            $this->logActivity($actor['id'], 'venue.update', 'venue', $venueId, "Memperbarui majelis: {$name}", 'info');
            $this->setFlash('schedules_success', "Majelis \"{$name}\" berhasil diperbarui.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('schedules_error', $backUrl, 'Nama majelis sudah digunakan pada event ini.');
            }
            error_log('Venue update error: ' . $e->getMessage());
            $this->failTo('schedules_error', $backUrl, 'Gagal memperbarui majelis.');
        }

        $this->redirect($backUrl);
    }

    public function deleteVenue(string $id): void
    {
        $actor = $this->requireAdmin();
        $venueId = (int) $id;
        $target = Database::query('SELECT id, event_id, name FROM venues WHERE id = ? LIMIT 1', [$venueId])->fetch();
        $backUrl = $this->backUrl((int) ($target['event_id'] ?? 0));
        $this->assertPostAndCsrf($backUrl);

        if (!$target) {
            $this->failTo('schedules_error', $backUrl, 'Majelis tidak ditemukan.');
        }

        $schedCount = (int) Database::query('SELECT COUNT(*) FROM schedules WHERE venue_id = ?', [$venueId])->fetchColumn();
        if ($schedCount > 0) {
            $this->failTo('schedules_error', $backUrl, "Majelis \"{$target['name']}\" tidak dapat dihapus karena masih digunakan pada {$schedCount} jadwal.");
        }

        Database::query('DELETE FROM venues WHERE id = ?', [$venueId]);
        $this->logActivity($actor['id'], 'venue.delete', 'venue', $venueId, "Menghapus majelis: {$target['name']}", 'danger');
        $this->setFlash('schedules_success', "Majelis \"{$target['name']}\" berhasil dihapus.");
        $this->redirect($backUrl);
    }

    public function storeSchedule(): void
    {
        $actor = $this->requireAdmin();
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $backUrl = $this->backUrl($eventId);
        $this->assertPostAndCsrf($backUrl);

        $data = $this->validateScheduleInput($eventId, $backUrl);

        Database::query(
            'INSERT INTO schedules (event_id, category_id, venue_id, round, starts_at, ends_at, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$eventId, $data['category_id'], $data['venue_id'], $data['round'], $data['starts_at'], $data['ends_at'], $data['status']]
        );
        $newId = (int) Database::connection()->lastInsertId();

        $this->logActivity($actor['id'], 'schedule.create', 'schedule', $newId, 'Menambahkan jadwal lomba baru', 'success');
        $this->setFlash('schedules_success', 'Jadwal lomba berhasil ditambahkan.');
        $this->redirect($backUrl);
    }

    public function updateSchedule(string $id): void
    {
        $actor = $this->requireAdmin();
        $scheduleId = (int) $id;
        $target = Database::query('SELECT id, event_id FROM schedules WHERE id = ? LIMIT 1', [$scheduleId])->fetch();
        $eventId = (int) ($target['event_id'] ?? 0);
        $backUrl = $this->backUrl($eventId);
        $this->assertPostAndCsrf($backUrl);

        if (!$target) {
            $this->failTo('schedules_error', $backUrl, 'Jadwal tidak ditemukan.');
        }

        $data = $this->validateScheduleInput($eventId, $backUrl);

        Database::query(
            'UPDATE schedules SET category_id = ?, venue_id = ?, round = ?, starts_at = ?, ends_at = ?, status = ? WHERE id = ?',
            [$data['category_id'], $data['venue_id'], $data['round'], $data['starts_at'], $data['ends_at'], $data['status'], $scheduleId]
        );

        $this->logActivity($actor['id'], 'schedule.update', 'schedule', $scheduleId, 'Memperbarui jadwal lomba', 'info');
        $this->setFlash('schedules_success', 'Jadwal lomba berhasil diperbarui.');
        $this->redirect($backUrl);
    }

    public function deleteSchedule(string $id): void
    {
        $actor = $this->requireAdmin();
        $scheduleId = (int) $id;
        $target = Database::query('SELECT id, event_id FROM schedules WHERE id = ? LIMIT 1', [$scheduleId])->fetch();
        $backUrl = $this->backUrl((int) ($target['event_id'] ?? 0));
        $this->assertPostAndCsrf($backUrl);

        if (!$target) {
            $this->failTo('schedules_error', $backUrl, 'Jadwal tidak ditemukan.');
        }

        $scoreCount = (int) Database::query('SELECT COUNT(*) FROM scores WHERE schedule_id = ?', [$scheduleId])->fetchColumn();
        if ($scoreCount > 0) {
            $this->failTo('schedules_error', $backUrl, 'Jadwal tidak dapat dihapus karena sudah memiliki data penilaian.');
        }

        Database::query('DELETE FROM schedules WHERE id = ?', [$scheduleId]);
        $this->logActivity($actor['id'], 'schedule.delete', 'schedule', $scheduleId, 'Menghapus jadwal lomba', 'danger');
        $this->setFlash('schedules_success', 'Jadwal lomba berhasil dihapus.');
        $this->redirect($backUrl);
    }

    public function assignJudges(string $id): void
    {
        $actor = $this->requireAdmin();
        $scheduleId = (int) $id;
        $target = Database::query('SELECT id, event_id FROM schedules WHERE id = ? LIMIT 1', [$scheduleId])->fetch();
        $backUrl = $this->backUrl((int) ($target['event_id'] ?? 0));
        $this->assertPostAndCsrf($backUrl);

        if (!$target) {
            $this->failTo('schedules_error', $backUrl, 'Jadwal tidak ditemukan.');
        }

        $selectedJudges = $_POST['judges'] ?? [];
        $roles = $_POST['judge_roles'] ?? [];
        $allowedRoles = ['ketua', 'sekretaris', 'anggota', 'panitera'];

        Database::transaction(static function (PDO $pdo) use ($scheduleId, $target, $selectedJudges, $roles, $allowedRoles): void {
            $del = $pdo->prepare('DELETE FROM schedule_judges WHERE schedule_id = ?');
            $del->execute([$scheduleId]);

            if (!is_array($selectedJudges) || empty($selectedJudges)) {
                return;
            }

            $ins = $pdo->prepare('INSERT INTO schedule_judges (schedule_id, judge_id, assignment_role) VALUES (?, ?, ?)');
            $check = $pdo->prepare(
                'SELECT 1
                 FROM event_judges ej
                 INNER JOIN judges j ON j.id = ej.judge_id
                 WHERE ej.event_id = ? AND ej.judge_id = ? AND ej.is_active = 1 AND j.is_active = 1
                 LIMIT 1'
            );

            $seen = [];
            foreach ($selectedJudges as $jidRaw) {
                $jid = (int) $jidRaw;
                if ($jid <= 0 || isset($seen[$jid])) {
                    continue;
                }
                $check->execute([(int) $target['event_id'], $jid]);
                if (!$check->fetchColumn()) {
                    continue;
                }
                $seen[$jid] = true;
                $role = (string) ($roles[$jid] ?? 'anggota');
                if (!in_array($role, $allowedRoles, true)) {
                    $role = 'anggota';
                }
                $ins->execute([$scheduleId, $jid, $role]);
            }
        });

        $this->logActivity($actor['id'], 'schedule.judges', 'schedule', $scheduleId, 'Memperbarui penugasan dewan hakim pada jadwal', 'info');
        $this->setFlash('schedules_success', 'Penugasan dewan hakim berhasil disimpan.');
        $this->redirect($backUrl);
    }

    private function validateScheduleInput(int $eventId, string $backUrl): array
    {
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $venueId = (int) ($_POST['venue_id'] ?? 0);
        $round = trim((string) ($_POST['round'] ?? 'penyisihan'));
        $startsAt = $this->normalizeDateTime((string) ($_POST['starts_at'] ?? ''));
        $endsAt = $this->normalizeDateTime((string) ($_POST['ends_at'] ?? ''));
        $status = trim((string) ($_POST['status'] ?? 'scheduled'));

        if ($eventId <= 0 || $categoryId <= 0 || $venueId <= 0) {
            $this->failTo('schedules_error', $backUrl, 'Event, golongan, dan majelis wajib dipilih.');
        }

        if (!in_array($round, ['penyisihan', 'semifinal', 'final'], true)) {
            $this->failTo('schedules_error', $backUrl, 'Babak lomba tidak valid.');
        }

        if (!in_array($status, ['scheduled', 'ongoing', 'completed', 'cancelled'], true)) {
            $this->failTo('schedules_error', $backUrl, 'Status jadwal tidak valid.');
        }

        if (!$startsAt || $endsAt === false) {
            $this->failTo('schedules_error', $backUrl, 'Format waktu jadwal tidak valid.');
        }

        if ($endsAt !== null && $endsAt < $startsAt) {
            $this->failTo('schedules_error', $backUrl, 'Waktu selesai tidak boleh lebih awal dari waktu mulai.');
        }

        if (!Database::query('SELECT 1 FROM venues WHERE id = ? AND event_id = ? LIMIT 1', [$venueId, $eventId])->fetchColumn()) {
            $this->failTo('schedules_error', $backUrl, 'Majelis tidak valid untuk event ini.');
        }

        if (!Database::query(
            'SELECT 1 FROM event_categories WHERE event_id = ? AND category_id = ? AND is_active = 1 LIMIT 1',
            [$eventId, $categoryId]
        )->fetchColumn()) {
            $this->failTo('schedules_error', $backUrl, 'Golongan lomba belum diaktifkan untuk event ini. Atur dulu di halaman Siapkan Event.');
        }

        return [
            'category_id' => $categoryId,
            'venue_id'    => $venueId,
            'round'       => $round,
            'starts_at'   => $startsAt,
            'ends_at'     => $endsAt,
            'status'      => $status,
        ];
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

    private function backUrl(int $eventId): string
    {
        return 'dashboard/events/schedules' . ($eventId > 0 ? '?event=' . $eventId : '');
    }
}

