<?php

require_once __DIR__ . '/EventModuleBase.php';

class Events extends EventModuleBase
{
    private const ALLOWED_STATUSES = ['draft', 'registration', 'ongoing', 'completed', 'archived'];

    public function index(): void
    {
        $actor = $this->requireAdmin();

        $search = trim((string) ($_GET['q'] ?? ''));
        $yearFilter = (int) ($_GET['year'] ?? 0);
        $statusFilter = trim((string) ($_GET['status'] ?? ''));

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(e.name LIKE ? OR e.slug LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }

        if ($yearFilter > 0) {
            $where[] = 'e.year = ?';
            $params[] = $yearFilter;
        }

        if (in_array($statusFilter, self::ALLOWED_STATUSES, true)) {
            $where[] = 'e.status = ?';
            $params[] = $statusFilter;
        } else {
            $statusFilter = '';
        }

        $sql = "SELECT e.id, e.slug, e.name, e.host_region_id, e.year,
                       e.starts_on, e.ends_on, e.registration_opens_at, e.registration_closes_at,
                       e.status, e.created_at,
                       r.name AS host_region_name,
                       (SELECT COUNT(*) FROM event_categories ec WHERE ec.event_id = e.id AND ec.is_active = 1) AS event_categories_count,
                       (SELECT COUNT(*) FROM event_judges ej WHERE ej.event_id = e.id AND ej.is_active = 1) AS event_judges_count,
                       (SELECT COUNT(*) FROM participants p WHERE p.event_id = e.id AND p.deleted_at IS NULL) AS active_participants,
                       (SELECT COUNT(*) FROM participants p WHERE p.event_id = e.id AND p.deleted_at IS NOT NULL) AS archived_participants,
                       (SELECT COUNT(*) FROM participants p WHERE p.event_id = e.id AND p.deleted_at IS NULL AND p.status = 'verified') AS verified_participants,
                       (SELECT COUNT(*) FROM scores sc INNER JOIN participants p2 ON p2.id = sc.participant_id WHERE p2.event_id = e.id) AS score_count,
                       (SELECT COUNT(*) FROM schedules s WHERE s.event_id = e.id) AS schedule_count,
                       (SELECT COUNT(*) FROM venues v WHERE v.event_id = e.id) AS venue_count
                FROM events e
                LEFT JOIN regions r ON r.id = e.host_region_id";

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY e.year DESC, e.starts_on DESC, e.id DESC';

        $events = Database::query($sql, $params)->fetchAll();
        $regions = Database::query('SELECT id, code, name FROM regions WHERE is_active = 1 ORDER BY type DESC, name ASC')->fetchAll();
        $years = Database::query('SELECT DISTINCT year FROM events ORDER BY year DESC')->fetchAll(PDO::FETCH_COLUMN);

        $summary = Database::query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'registration'), 0) AS registration_count,
                    COALESCE(SUM(status = 'ongoing'), 0) AS ongoing_count,
                    COALESCE(SUM(status IN ('completed', 'archived')), 0) AS closed_count
             FROM events"
        )->fetch();

        $this->render('dashboard/events', [
            'pageTitle'    => 'Manajemen Event | E-Musabaqah',
            'appName'      => 'E-Musabaqah',
            'region'       => 'LPTQ Provinsi Sulawesi Tengah',
            'activeMenu'   => 'events',
            'topbarTitle'  => 'Manajemen Event',
            'pendingCount' => $this->pendingParticipantsCount(),
            'user'         => $actor,
            'events'       => $events,
            'regions'      => $regions,
            'years'        => $years,
            'summary'      => $summary,
            'filters'      => [
                'q'      => $search,
                'year'   => $yearFilter,
                'status' => $statusFilter,
            ],
            'csrfToken'    => $this->csrfToken(),
            'success'      => $this->getFlash('events_success'),
            'error'        => $this->getFlash('events_error') ?? $this->getFlash('event_mod_error'),
        ]);
    }

    public function store(): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events');

        $data = $this->validateEventInput('dashboard/events');

        try {
            Database::query(
                'INSERT INTO events
                    (slug, name, host_region_id, year, starts_on, ends_on, registration_opens_at, registration_closes_at, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $data['slug'],
                    $data['name'],
                    $data['host_region_id'],
                    $data['year'],
                    $data['starts_on'],
                    $data['ends_on'],
                    $data['registration_opens_at'],
                    $data['registration_closes_at'],
                    $data['status'],
                ]
            );
            $newId = (int) Database::connection()->lastInsertId();

            $this->logActivity($actor['id'], 'event.create', 'event', $newId, "Menambahkan event baru: {$data['name']}", 'success');
            $this->setFlash('prepare_success', "Event \"{$data['name']}\" berhasil dibuat. Lanjutkan dengan memilih Cabang & Golongan.");
            $this->redirect("dashboard/events/{$newId}/prepare?step=categories");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('events_error', 'dashboard/events', 'Slug event sudah digunakan. Silakan gunakan slug lain.');
            }
            error_log('Events store error: ' . $e->getMessage());
            $this->failTo('events_error', 'dashboard/events', 'Gagal menyimpan event baru.');
        }
    }

    public function update(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events');

        $eventId = (int) $id;
        $target = Database::query('SELECT id, name FROM events WHERE id = ? LIMIT 1', [$eventId])->fetch();
        if (!$target) {
            $this->failTo('events_error', 'dashboard/events', 'Event tidak ditemukan.');
        }

        $data = $this->validateEventInput('dashboard/events');

        try {
            Database::query(
                'UPDATE events
                 SET slug = ?, name = ?, host_region_id = ?, year = ?, starts_on = ?, ends_on = ?,
                     registration_opens_at = ?, registration_closes_at = ?, status = ?
                 WHERE id = ?',
                [
                    $data['slug'],
                    $data['name'],
                    $data['host_region_id'],
                    $data['year'],
                    $data['starts_on'],
                    $data['ends_on'],
                    $data['registration_opens_at'],
                    $data['registration_closes_at'],
                    $data['status'],
                    $eventId,
                ]
            );

            $this->logActivity($actor['id'], 'event.update', 'event', $eventId, "Memperbarui event: {$data['name']}", 'info');
            $this->setFlash('events_success', "Event \"{$data['name']}\" berhasil diperbarui.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('events_error', 'dashboard/events', 'Slug event sudah digunakan oleh event lain.');
            }
            error_log('Events update error: ' . $e->getMessage());
            $this->failTo('events_error', 'dashboard/events', 'Gagal memperbarui event.');
        }

        $this->redirect('dashboard/events');
    }

    public function delete(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events');

        $eventId = (int) $id;
        $target = Database::query('SELECT id, name, status FROM events WHERE id = ? LIMIT 1', [$eventId])->fetch();
        if (!$target) {
            $this->failTo('events_error', 'dashboard/events', 'Event tidak ditemukan.');
        }

        $activeParticipants = (int) Database::query(
            'SELECT COUNT(*) FROM participants WHERE event_id = ? AND deleted_at IS NULL',
            [$eventId]
        )->fetchColumn();
        $archivedParticipants = (int) Database::query(
            'SELECT COUNT(*) FROM participants WHERE event_id = ? AND deleted_at IS NOT NULL',
            [$eventId]
        )->fetchColumn();
        $scheduleRows = (int) Database::query(
            'SELECT COUNT(*) FROM schedules WHERE event_id = ?',
            [$eventId]
        )->fetchColumn();
        $scoreRows = (int) Database::query(
            'SELECT COUNT(*) FROM scores sc
             LEFT JOIN participants p ON p.id = sc.participant_id
             LEFT JOIN schedules s ON s.id = sc.schedule_id
             WHERE p.event_id = ? OR s.event_id = ?',
            [$eventId, $eventId]
        )->fetchColumn();

        $isActiveStatus = in_array($target['status'], ['registration', 'ongoing'], true);
        $hasRelatedData = $activeParticipants > 0 || $archivedParticipants > 0 || $scheduleRows > 0 || $scoreRows > 0;
        $needsForceConfirm = $isActiveStatus || $hasRelatedData;

        if ($needsForceConfirm && empty($_POST['confirm_force'])) {
            $this->failTo(
                'events_error',
                'dashboard/events',
                "Konfirmasi penghapusan diperlukan untuk menghapus event \"{$target['name']}\" yang masih aktif atau memiliki data terkait."
            );
        }

        $deletedCounts = Database::transaction(static function (PDO $pdo) use ($eventId): array {
            $delScoresP = $pdo->prepare('DELETE sc FROM scores sc INNER JOIN participants p ON p.id = sc.participant_id WHERE p.event_id = ?');
            $delScoresP->execute([$eventId]);
            $scoresDeleted = $delScoresP->rowCount();

            $delScoresS = $pdo->prepare('DELETE sc FROM scores sc INNER JOIN schedules s ON s.id = sc.schedule_id WHERE s.event_id = ?');
            $delScoresS->execute([$eventId]);
            $scoresDeleted += $delScoresS->rowCount();

            $delSchedules = $pdo->prepare('DELETE FROM schedules WHERE event_id = ?');
            $delSchedules->execute([$eventId]);
            $schedulesDeleted = $delSchedules->rowCount();

            $delParticipants = $pdo->prepare('DELETE FROM participants WHERE event_id = ?');
            $delParticipants->execute([$eventId]);
            $participantsDeleted = $delParticipants->rowCount();

            $delEvent = $pdo->prepare('DELETE FROM events WHERE id = ?');
            $delEvent->execute([$eventId]);

            return [
                'participants' => $participantsDeleted,
                'schedules'    => $schedulesDeleted,
                'scores'       => $scoresDeleted,
            ];
        });

        $parts = [];
        if ($deletedCounts['participants'] > 0) {
            $parts[] = "{$deletedCounts['participants']} peserta";
        }
        if ($deletedCounts['schedules'] > 0) {
            $parts[] = "{$deletedCounts['schedules']} jadwal";
        }
        if ($deletedCounts['scores'] > 0) {
            $parts[] = "{$deletedCounts['scores']} nilai";
        }

        $summarySuffix = !empty($parts) ? ' (beserta ' . implode(', ', $parts) . ')' : '';
        $this->logActivity($actor['id'], 'event.delete', 'event', $eventId, "Menghapus event: {$target['name']}{$summarySuffix}", 'danger');
        $this->setFlash('events_success', "Event \"{$target['name']}\"{$summarySuffix} berhasil dihapus permanen.");
        $this->redirect('dashboard/events');
    }

    private function validateEventInput(string $redirectPath): array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $slug = $this->slugify($rawSlug !== '' ? $rawSlug : $name);
        $hostRegionId = trim((string) ($_POST['host_region_id'] ?? '')) !== '' ? (int) $_POST['host_region_id'] : null;
        $year = (int) ($_POST['year'] ?? 0);
        $startsOn = trim((string) ($_POST['starts_on'] ?? ''));
        $endsOn = trim((string) ($_POST['ends_on'] ?? ''));
        $regOpens = $this->normalizeDateTime((string) ($_POST['registration_opens_at'] ?? ''));
        $regCloses = $this->normalizeDateTime((string) ($_POST['registration_closes_at'] ?? ''));
        $status = trim((string) ($_POST['status'] ?? 'draft'));

        if ($name === '' || $slug === '') {
            $this->failTo('events_error', $redirectPath, 'Nama event wajib diisi.');
        }

        if ($year < 2000 || $year > 2100) {
            $this->failTo('events_error', $redirectPath, 'Tahun event harus antara 2000 hingga 2100.');
        }

        if (!$this->isValidDate($startsOn) || !$this->isValidDate($endsOn)) {
            $this->failTo('events_error', $redirectPath, 'Tanggal mulai dan selesai event wajib valid (YYYY-MM-DD).');
        }

        if ($endsOn < $startsOn) {
            $this->failTo('events_error', $redirectPath, 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        }

        if ($regOpens === false || $regCloses === false) {
            $this->failTo('events_error', $redirectPath, 'Format waktu pendaftaran tidak valid.');
        }

        if ($regOpens !== null && $regCloses !== null && $regCloses < $regOpens) {
            $this->failTo('events_error', $redirectPath, 'Waktu penutupan pendaftaran tidak boleh lebih awal dari waktu pembukaan.');
        }

        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            $this->failTo('events_error', $redirectPath, 'Status event tidak valid.');
        }

        if ($hostRegionId !== null && !Database::query('SELECT 1 FROM regions WHERE id = ? AND is_active = 1 LIMIT 1', [$hostRegionId])->fetchColumn()) {
            $this->failTo('events_error', $redirectPath, 'Daerah tuan rumah tidak valid.');
        }

        return [
            'name'                   => mb_substr($name, 0, 160),
            'slug'                   => mb_substr($slug, 0, 120),
            'host_region_id'         => $hostRegionId,
            'year'                   => $year,
            'starts_on'              => $startsOn,
            'ends_on'                => $endsOn,
            'registration_opens_at'  => $regOpens,
            'registration_closes_at' => $regCloses,
            'status'                 => $status,
        ];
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
        if (!$dt || $dt->format('Y-m-d H:i:s') !== $normalized) {
            return false;
        }

        return $normalized;
    }
}
