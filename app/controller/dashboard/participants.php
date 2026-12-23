<?php

class Participants extends Controller
{
    private const PER_PAGE = 20;

    public function index(): void
    {
        $actor = $this->requireActiveUser();
        $isRegionScoped = $actor['role_slug'] === 'operator_daerah';
        $canCreate = in_array($actor['role_slug'], ['super_admin', 'admin', 'operator_daerah'], true);
        $canVerify = in_array($actor['role_slug'], ['super_admin', 'admin', 'verifikator'], true);
        $canDelete = in_array($actor['role_slug'], ['super_admin', 'admin', 'operator_daerah'], true);

        $search = trim((string) ($_GET['q'] ?? ''));
        $rawEvent = trim((string) ($_GET['event'] ?? 'all'));
        $showAllEvents = $rawEvent === '' || $rawEvent === 'all';
        $eventFilter = $showAllEvents ? 0 : (int) $rawEvent;
        if ($eventFilter <= 0) {
            $showAllEvents = true;
            $eventFilter = 0;
        }
        $regionFilter = $isRegionScoped ? (int) ($actor['region_id'] ?? 0) : (int) ($_GET['region'] ?? 0);
        $branchFilter = (int) ($_GET['branch'] ?? 0);
        $statusFilter = trim((string) ($_GET['status'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $eventCountJoin = 'LEFT JOIN participants ep ON ep.event_id = e.id AND ep.deleted_at IS NULL';
        $eventCountParams = [];
        if ($isRegionScoped) {
            if ($regionFilter > 0) {
                $eventCountJoin .= ' AND ep.region_id = ?';
                $eventCountParams[] = $regionFilter;
            } else {
                $eventCountJoin .= ' AND 1 = 0';
            }
        }

        $events = Database::query(
            "SELECT e.id, e.name, e.year, e.status, e.starts_on, e.ends_on,
                    hr.name AS host_region_name,
                    COUNT(ep.id) AS participant_count
             FROM events e
             LEFT JOIN regions hr ON hr.id = e.host_region_id
             {$eventCountJoin}
             GROUP BY e.id, e.name, e.year, e.status, e.starts_on, e.ends_on, hr.name
             ORDER BY e.year DESC, e.id DESC",
            $eventCountParams
        )->fetchAll();

        $selectedEvent = null;
        if (!$showAllEvents) {
            foreach ($events as $ev) {
                if ((int) $ev['id'] === $eventFilter) {
                    $selectedEvent = $ev;
                    break;
                }
            }
            if ($selectedEvent === null) {
                $showAllEvents = true;
                $eventFilter = 0;
            }
        }

        $regions = Database::query(
            'SELECT id, code, name FROM regions WHERE is_active = 1 ORDER BY type DESC, name ASC'
        )->fetchAll();

        $branches = Database::query(
            'SELECT id, code, name FROM branches WHERE is_active = 1 ORDER BY sort_order ASC, name ASC'
        )->fetchAll();

        $categories = Database::query(
            'SELECT c.id, c.branch_id, c.code, c.name, c.gender_scope, b.name AS branch_name
             FROM categories c
             INNER JOIN branches b ON b.id = c.branch_id
             WHERE c.is_active = 1 AND b.is_active = 1
             ORDER BY b.sort_order ASC, c.name ASC'
        )->fetchAll();

        $eventCategoryMap = [];
        $ecRows = Database::query(
            'SELECT event_id, category_id FROM event_categories WHERE is_active = 1'
        )->fetchAll();
        foreach ($ecRows as $ec) {
            $eventCategoryMap[(int) $ec['event_id']][] = (int) $ec['category_id'];
        }

        $where = ['p.deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            $where[] = '(p.full_name LIKE ? OR p.registration_code LIKE ? OR p.nik LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($eventFilter > 0) {
            $where[] = 'p.event_id = ?';
            $params[] = $eventFilter;
        }

        if ($isRegionScoped) {
            if ($regionFilter <= 0) {
                $where[] = '1 = 0';
            } else {
                $where[] = 'p.region_id = ?';
                $params[] = $regionFilter;
            }
        } elseif ($regionFilter > 0) {
            $where[] = 'p.region_id = ?';
            $params[] = $regionFilter;
        }

        if ($branchFilter > 0) {
            $where[] = 'c.branch_id = ?';
            $params[] = $branchFilter;
        }

        if (in_array($statusFilter, ['pending', 'verified', 'revision', 'rejected'], true)) {
            $where[] = 'p.status = ?';
            $params[] = $statusFilter;
        } else {
            $statusFilter = '';
        }

        $whereSql = implode(' AND ', $where);

        $totalFiltered = (int) Database::query(
            "SELECT COUNT(*)
             FROM participants p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE {$whereSql}",
            $params
        )->fetchColumn();

        $totalPages = max(1, (int) ceil($totalFiltered / self::PER_PAGE));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * self::PER_PAGE;

        $listParams = array_merge($params, [self::PER_PAGE, $offset]);
        $participants = Database::query(
            "SELECT p.id, p.registration_code, p.event_id, p.region_id, p.category_id,
                    p.nik, p.full_name, p.gender, p.birth_place, p.birth_date, p.phone,
                    p.status, p.verification_notes, p.verified_at, p.created_at,
                    e.name AS event_name,
                    e.year AS event_year,
                    e.status AS event_status,
                    r.name AS region_name,
                    b.name AS branch_name,
                    c.name AS category_name,
                    vu.full_name AS verified_by_name
             FROM participants p
             INNER JOIN events e ON e.id = p.event_id
             INNER JOIN regions r ON r.id = p.region_id
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN branches b ON b.id = c.branch_id
             LEFT JOIN users vu ON vu.id = p.verified_by
             WHERE {$whereSql}
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT ? OFFSET ?",
            $listParams
        )->fetchAll();

        $summaryWhere = 'deleted_at IS NULL';
        $summaryParams = [];
        if ($isRegionScoped) {
            if ($regionFilter <= 0) {
                $summaryWhere .= ' AND 1 = 0';
            } else {
                $summaryWhere .= ' AND region_id = ?';
                $summaryParams[] = $regionFilter;
            }
        }
        if ($eventFilter > 0) {
            $summaryWhere .= ' AND event_id = ?';
            $summaryParams[] = $eventFilter;
        }

        $summary = Database::query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'verified'), 0) AS verified_count,
                    COALESCE(SUM(status = 'pending'), 0) AS pending_count,
                    COALESCE(SUM(status IN ('revision', 'rejected')), 0) AS issue_count
             FROM participants
             WHERE {$summaryWhere}",
            $summaryParams
        )->fetch();

        $pendingCount = (int) Database::query(
            "SELECT COUNT(*) FROM participants WHERE deleted_at IS NULL AND status = 'pending'"
        )->fetchColumn();

        $defaultEventId = $eventFilter > 0
            ? $eventFilter
            : (int) ($events[0]['id'] ?? 0);

        $this->render('dashboard/participants', [
            'pageTitle'      => 'Data Peserta | E-Musabaqah',
            'appName'        => 'E-Musabaqah',
            'region'         => 'LPTQ Provinsi Sulawesi Tengah',
            'activeMenu'     => 'peserta',
            'topbarTitle'    => 'Data Peserta',
            'pendingCount'   => $pendingCount,
            'user'           => $actor,
            'participants'   => $participants,
            'events'         => $events,
            'selectedEvent'  => $selectedEvent,
            'showAllEvents'  => $showAllEvents,
            'allEventsTotal' => array_sum(array_map(static fn($ev): int => (int) ($ev['participant_count'] ?? 0), $events)),
            'regions'        => $regions,
            'branches'         => $branches,
            'categories'       => $categories,
            'eventCategoryMap' => $eventCategoryMap,
            'summary'          => $summary,
            'defaultEventId' => $defaultEventId,
            'isRegionScoped' => $isRegionScoped,
            'canCreate'      => $canCreate,
            'canVerify'      => $canVerify,
            'canDelete'      => $canDelete,
            'filters'        => [
                'q'      => $search,
                'event'  => $eventFilter,
                'region' => $regionFilter,
                'branch' => $branchFilter,
                'status' => $statusFilter,
            ],
            'pagination'     => [
                'page'       => $page,
                'totalPages' => $totalPages,
                'totalRows'  => $totalFiltered,
                'perPage'    => self::PER_PAGE,
            ],
            'csrfToken'      => $this->csrfToken(),
            'success'        => $this->getFlash('participants_success'),
            'error'          => $this->getFlash('participants_error'),
        ]);
    }

    public function store(): void
    {
        $actor = $this->requireActiveUser();
        $this->assertPostAndCsrf();

        if (!in_array($actor['role_slug'], ['super_admin', 'admin', 'operator_daerah'], true)) {
            $this->fail('Anda tidak memiliki izin untuk menambah peserta.');
        }

        $data = $this->validateParticipantInput($actor);

        try {
            $regCode = $this->generateRegistrationCode();

            Database::query(
                'INSERT INTO participants
                    (registration_code, event_id, region_id, category_id, nik, full_name, gender, birth_place, birth_date, phone, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $regCode,
                    $data['event_id'],
                    $data['region_id'],
                    $data['category_id'],
                    $data['nik'],
                    $data['full_name'],
                    $data['gender'],
                    $data['birth_place'],
                    $data['birth_date'],
                    $data['phone'],
                    'pending',
                    $actor['id'],
                ]
            );
            $newId = (int) Database::connection()->lastInsertId();

            $this->logActivity(
                $actor['id'],
                'participant.create',
                $newId,
                "Menambahkan peserta {$data['full_name']} ({$regCode})",
                'success'
            );

            $this->setFlash('participants_success', "Peserta \"{$data['full_name']}\" ({$regCode}) berhasil ditambahkan.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->fail('Peserta dengan NIK tersebut sudah terdaftar pada event dan golongan yang sama.');
            }
            error_log('Participants store error: ' . $e->getMessage());
            $this->fail('Gagal menyimpan data peserta.');
        }

        $this->redirect('dashboard/participants');
    }

    public function update(string $id): void
    {
        $actor = $this->requireActiveUser();
        $this->assertPostAndCsrf();

        if (!in_array($actor['role_slug'], ['super_admin', 'admin', 'operator_daerah'], true)) {
            $this->fail('Anda tidak memiliki izin untuk mengubah data peserta.');
        }

        $participantId = (int) $id;
        $target = $this->findParticipant($participantId);
        if (!$target) {
            $this->fail('Data peserta tidak ditemukan.');
        }

        if ($actor['role_slug'] === 'operator_daerah' && (int) $target['region_id'] !== (int) $actor['region_id']) {
            $this->fail('Anda hanya dapat mengubah peserta dari daerah Anda.');
        }

        $data = $this->validateParticipantInput($actor);

        // If an operator edits a participant marked for revision, return it to pending review
        $resetToPending = $actor['role_slug'] === 'operator_daerah' && $target['status'] === 'revision';

        try {
            if ($resetToPending) {
                Database::query(
                    'UPDATE participants
                     SET event_id = ?, region_id = ?, category_id = ?, nik = ?, full_name = ?,
                         gender = ?, birth_place = ?, birth_date = ?, phone = ?,
                         status = ?, verification_notes = NULL, verified_by = NULL, verified_at = NULL
                     WHERE id = ?',
                    [
                        $data['event_id'],
                        $data['region_id'],
                        $data['category_id'],
                        $data['nik'],
                        $data['full_name'],
                        $data['gender'],
                        $data['birth_place'],
                        $data['birth_date'],
                        $data['phone'],
                        'pending',
                        $participantId,
                    ]
                );
            } else {
                Database::query(
                    'UPDATE participants
                     SET event_id = ?, region_id = ?, category_id = ?, nik = ?, full_name = ?,
                         gender = ?, birth_place = ?, birth_date = ?, phone = ?
                     WHERE id = ?',
                    [
                        $data['event_id'],
                        $data['region_id'],
                        $data['category_id'],
                        $data['nik'],
                        $data['full_name'],
                        $data['gender'],
                        $data['birth_place'],
                        $data['birth_date'],
                        $data['phone'],
                        $participantId,
                    ]
                );
            }

            $note = $resetToPending
                ? "Memperbarui peserta {$data['full_name']} ({$target['registration_code']}) dan mengajukan verifikasi ulang"
                : "Memperbarui data peserta {$data['full_name']} ({$target['registration_code']})";

            $this->logActivity($actor['id'], 'participant.update', $participantId, $note, 'info');

            $this->setFlash('participants_success', "Data peserta \"{$data['full_name']}\" berhasil diperbarui.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->fail('Peserta dengan NIK tersebut sudah terdaftar pada event dan golongan yang sama.');
            }
            error_log('Participants update error: ' . $e->getMessage());
            $this->fail('Gagal memperbarui data peserta.');
        }

        $this->redirect('dashboard/participants');
    }

    public function verify(string $id): void
    {
        $actor = $this->requireActiveUser();
        $this->assertPostAndCsrf();

        if (!in_array($actor['role_slug'], ['super_admin', 'admin', 'verifikator'], true)) {
            $this->fail('Anda tidak memiliki izin untuk memverifikasi peserta.');
        }

        $participantId = (int) $id;
        $target = $this->findParticipant($participantId);
        if (!$target) {
            $this->fail('Data peserta tidak ditemukan.');
        }

        $status = trim((string) ($_POST['status'] ?? ''));
        $notes = trim((string) ($_POST['verification_notes'] ?? ''));
        $notes = $notes !== '' ? mb_substr($notes, 0, 500) : null;

        if (!in_array($status, ['pending', 'verified', 'revision', 'rejected'], true)) {
            $this->fail('Status verifikasi tidak valid.');
        }

        if (in_array($status, ['revision', 'rejected'], true) && $notes === null) {
            $this->fail('Catatan wajib diisi jika status adalah Perlu Revisi atau Ditolak.');
        }

        if ($status === 'pending') {
            Database::query(
                'UPDATE participants
                 SET status = ?, verification_notes = ?, verified_by = NULL, verified_at = NULL
                 WHERE id = ?',
                [$status, $notes, $participantId]
            );
        } else {
            Database::query(
                'UPDATE participants
                 SET status = ?, verification_notes = ?, verified_by = ?, verified_at = NOW()
                 WHERE id = ?',
                [$status, $notes, $actor['id'], $participantId]
            );
        }

        $labels = [
            'pending'  => ['Menunggu', 'info'],
            'verified' => ['Terverifikasi', 'success'],
            'revision' => ['Perlu Revisi', 'warning'],
            'rejected' => ['Ditolak', 'danger'],
        ];
        [$label, $tone] = $labels[$status];

        $this->logActivity(
            $actor['id'],
            'participant.verify',
            $participantId,
            "Status peserta {$target['full_name']} ({$target['registration_code']}) diubah menjadi {$label}",
            $tone
        );

        $this->setFlash('participants_success', "Status peserta \"{$target['full_name']}\" diperbarui menjadi {$label}.");
        $this->redirect('dashboard/participants');
    }

    public function delete(string $id): void
    {
        $actor = $this->requireActiveUser();
        $this->assertPostAndCsrf();

        if (!in_array($actor['role_slug'], ['super_admin', 'admin', 'operator_daerah'], true)) {
            $this->fail('Anda tidak memiliki izin untuk menghapus peserta.');
        }

        $participantId = (int) $id;
        $target = $this->findParticipant($participantId);
        if (!$target) {
            $this->fail('Data peserta tidak ditemukan.');
        }

        if ($actor['role_slug'] === 'operator_daerah' && (int) $target['region_id'] !== (int) $actor['region_id']) {
            $this->fail('Anda hanya dapat menghapus peserta dari daerah Anda.');
        }

        Database::query('UPDATE participants SET deleted_at = NOW() WHERE id = ?', [$participantId]);

        $this->logActivity(
            $actor['id'],
            'participant.delete',
            $participantId,
            "Menghapus peserta {$target['full_name']} ({$target['registration_code']})",
            'danger'
        );

        $this->setFlash('participants_success', "Peserta \"{$target['full_name']}\" berhasil dihapus.");
        $this->redirect('dashboard/participants');
    }

    private function validateParticipantInput(array $actor): array
    {
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $regionId = $actor['role_slug'] === 'operator_daerah'
            ? (int) ($actor['region_id'] ?? 0)
            : (int) ($_POST['region_id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $gender = strtoupper(trim((string) ($_POST['gender'] ?? '')));
        $nik = trim((string) ($_POST['nik'] ?? ''));
        $nik = $nik !== '' ? $nik : null;
        $birthPlace = trim((string) ($_POST['birth_place'] ?? ''));
        $birthPlace = $birthPlace !== '' ? mb_substr($birthPlace, 0, 100) : null;
        $birthDate = trim((string) ($_POST['birth_date'] ?? ''));
        $birthDate = $birthDate !== '' ? $birthDate : null;
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $phone = $phone !== '' ? mb_substr($phone, 0, 25) : null;

        if ($fullName === '' || $eventId <= 0 || $regionId <= 0 || $categoryId <= 0) {
            $this->fail('Event, daerah/kafilah, golongan, dan nama lengkap wajib diisi.');
        }

        if (!in_array($gender, ['L', 'P'], true)) {
            $this->fail('Jenis kelamin harus dipilih (Laki-laki atau Perempuan).');
        }

        if ($nik !== null && !preg_match('/^\d{16}$/', $nik)) {
            $this->fail('NIK harus terdiri dari tepat 16 digit angka.');
        }

        if ($birthDate !== null) {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $birthDate);
            if (!$dt || $dt->format('Y-m-d') !== $birthDate) {
                $this->fail('Format tanggal lahir tidak valid (gunakan YYYY-MM-DD).');
            }
        }

        if (!Database::query('SELECT 1 FROM events WHERE id = ? LIMIT 1', [$eventId])->fetchColumn()) {
            $this->fail('Event yang dipilih tidak ditemukan.');
        }

        if (!Database::query('SELECT 1 FROM regions WHERE id = ? AND is_active = 1 LIMIT 1', [$regionId])->fetchColumn()) {
            $this->fail('Daerah/kafilah yang dipilih tidak valid.');
        }

        if (!Database::query('SELECT 1 FROM categories WHERE id = ? AND is_active = 1 LIMIT 1', [$categoryId])->fetchColumn()) {
            $this->fail('Golongan lomba yang dipilih tidak valid.');
        }

        if (!Database::query(
            'SELECT 1 FROM event_categories WHERE event_id = ? AND category_id = ? AND is_active = 1 LIMIT 1',
            [$eventId, $categoryId]
        )->fetchColumn()) {
            $this->fail('Golongan lomba tersebut belum diaktifkan untuk event yang dipilih. Atur dulu di halaman Siapkan Event.');
        }

        return [
            'event_id'    => $eventId,
            'region_id'   => $regionId,
            'category_id' => $categoryId,
            'nik'         => $nik,
            'full_name'   => mb_substr($fullName, 0, 150),
            'gender'      => $gender,
            'birth_place' => $birthPlace,
            'birth_date'  => $birthDate,
            'phone'       => $phone,
        ];
    }

    private function generateRegistrationCode(): string
    {
        $maxNum = (int) Database::query(
            "SELECT COALESCE(MAX(CAST(SUBSTRING(registration_code, 5) AS UNSIGNED)), 0)
             FROM participants
             WHERE registration_code REGEXP '^PST-[0-9]+$'"
        )->fetchColumn();

        return sprintf('PST-%04d', $maxNum + 1);
    }

    private function findParticipant(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $row = Database::query(
            'SELECT id, registration_code, region_id, full_name, status
             FROM participants
             WHERE id = ? AND deleted_at IS NULL
             LIMIT 1',
            [$id]
        )->fetch();

        return $row ?: null;
    }

    private function requireActiveUser(): array
    {
        $authUser = $this->requireAuth('auth');
        $userId = (int) ($authUser['sub'] ?? 0);

        $account = Database::query(
            'SELECT u.id, u.region_id, u.username, u.full_name, u.is_active,
                    r.slug AS role_slug, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = ?
             LIMIT 1',
            [$userId]
        )->fetch();

        if (!$account || (int) $account['is_active'] !== 1) {
            $this->clearAuthCookie();
            $this->setFlash('auth_error', 'Sesi Anda sudah tidak aktif. Silakan login kembali.');
            $this->redirect('auth');
        }

        return [
            'id'        => (int) $account['id'],
            'region_id' => $account['region_id'] !== null ? (int) $account['region_id'] : null,
            'username'  => (string) $account['username'],
            'name'      => (string) $account['full_name'],
            'role'      => (string) $account['role_name'],
            'role_slug' => (string) $account['role_slug'],
        ];
    }

    private function assertPostAndCsrf(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('dashboard/participants');
        }

        if (!$this->verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
            $this->fail('Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.');
        }
    }

    private function logActivity(int $actorId, string $action, int $entityId, string $description, string $tone): void
    {
        try {
            Database::query(
                'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, tone, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$actorId, $action, 'participant', $entityId, $description, $tone, $_SERVER['REMOTE_ADDR'] ?? null]
            );
        } catch (\Throwable $e) {
            error_log('Activity log error: ' . $e->getMessage());
        }
    }

    private function fail(string $message): never
    {
        $this->setFlash('participants_error', $message);
        $this->redirect('dashboard/participants');
    }
}

