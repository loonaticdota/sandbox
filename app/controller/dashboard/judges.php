<?php

require_once __DIR__ . '/EventModuleBase.php';

class Judges extends EventModuleBase
{
    public function index(): void
    {
        $actor = $this->requireAdmin();

        $search = trim((string) ($_GET['q'] ?? ''));
        $statusFilter = trim((string) ($_GET['status'] ?? ''));

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(j.full_name LIKE ? OR j.expertise LIKE ? OR j.email LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($statusFilter === 'active') {
            $where[] = 'j.is_active = 1';
        } elseif ($statusFilter === 'inactive') {
            $where[] = 'j.is_active = 0';
        } else {
            $statusFilter = '';
        }

        $sql = 'SELECT j.id, j.region_id, j.full_name, j.expertise, j.phone, j.email, j.is_active,
                       r.name AS region_name,
                       (SELECT COUNT(*) FROM schedule_judges sj WHERE sj.judge_id = j.id) AS schedule_count,
                       (SELECT COUNT(*) FROM scores sc WHERE sc.judge_id = j.id) AS score_count
                FROM judges j
                LEFT JOIN regions r ON r.id = j.region_id';

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY j.is_active DESC, j.full_name ASC';

        $judges = Database::query($sql, $params)->fetchAll();
        $regions = Database::query('SELECT id, name FROM regions WHERE is_active = 1 ORDER BY type DESC, name ASC')->fetchAll();
        $summary = Database::query(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(is_active = 1), 0) AS active_count,
                    COALESCE(SUM(is_active = 0), 0) AS inactive_count
             FROM judges'
        )->fetch();

        $this->render('dashboard/judges', [
            'pageTitle'      => 'Dewan Hakim | Manajemen Event',
            'appName'        => 'E-Musabaqah',
            'region'         => 'LPTQ Provinsi Sulawesi Tengah',
            'activeMenu'     => 'events',
            'activeEventTab' => 'judges',
            'topbarTitle'    => 'Manajemen Event',
            'pendingCount'   => $this->pendingParticipantsCount(),
            'user'           => $actor,
            'judges'         => $judges,
            'regions'        => $regions,
            'summary'        => $summary,
            'filters'        => ['q' => $search, 'status' => $statusFilter],
            'csrfToken'      => $this->csrfToken(),
            'success'        => $this->getFlash('judges_success'),
            'error'          => $this->getFlash('judges_error') ?? $this->getFlash('event_mod_error'),
        ]);
    }

    public function store(): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/judges');

        $data = $this->validateInput();

        Database::query(
            'INSERT INTO judges (region_id, full_name, expertise, phone, email, is_active) VALUES (?, ?, ?, ?, ?, ?)',
            [$data['region_id'], $data['full_name'], $data['expertise'], $data['phone'], $data['email'], $data['is_active']]
        );
        $newId = (int) Database::connection()->lastInsertId();

        $this->logActivity($actor['id'], 'judge.create', 'judge', $newId, "Menambahkan dewan hakim: {$data['full_name']}", 'success');
        $this->setFlash('judges_success', "Dewan hakim \"{$data['full_name']}\" berhasil ditambahkan.");
        $this->redirect('dashboard/events/judges');
    }

    public function update(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/judges');

        $judgeId = (int) $id;
        $target = Database::query('SELECT id, full_name FROM judges WHERE id = ? LIMIT 1', [$judgeId])->fetch();
        if (!$target) {
            $this->failTo('judges_error', 'dashboard/events/judges', 'Data dewan hakim tidak ditemukan.');
        }

        $data = $this->validateInput();

        Database::query(
            'UPDATE judges SET region_id = ?, full_name = ?, expertise = ?, phone = ?, email = ? WHERE id = ?',
            [$data['region_id'], $data['full_name'], $data['expertise'], $data['phone'], $data['email'], $judgeId]
        );

        $this->logActivity($actor['id'], 'judge.update', 'judge', $judgeId, "Memperbarui data dewan hakim: {$data['full_name']}", 'info');
        $this->setFlash('judges_success', "Data dewan hakim \"{$data['full_name']}\" berhasil diperbarui.");
        $this->redirect('dashboard/events/judges');
    }

    public function toggle(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/judges');

        $judgeId = (int) $id;
        $target = Database::query('SELECT id, full_name, is_active FROM judges WHERE id = ? LIMIT 1', [$judgeId])->fetch();
        if (!$target) {
            $this->failTo('judges_error', 'dashboard/events/judges', 'Data dewan hakim tidak ditemukan.');
        }

        $next = (int) $target['is_active'] === 1 ? 0 : 1;
        Database::query('UPDATE judges SET is_active = ? WHERE id = ?', [$next, $judgeId]);

        $label = $next === 1 ? 'diaktifkan' : 'dinonaktifkan';
        $this->logActivity($actor['id'], 'judge.toggle', 'judge', $judgeId, "Dewan hakim {$target['full_name']} {$label}", $next === 1 ? 'success' : 'warning');
        $this->setFlash('judges_success', "Dewan hakim \"{$target['full_name']}\" berhasil {$label}.");
        $this->redirect('dashboard/events/judges');
    }

    public function delete(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/judges');

        $judgeId = (int) $id;
        $target = Database::query('SELECT id, full_name FROM judges WHERE id = ? LIMIT 1', [$judgeId])->fetch();
        if (!$target) {
            $this->failTo('judges_error', 'dashboard/events/judges', 'Data dewan hakim tidak ditemukan.');
        }

        $assigned = (int) Database::query('SELECT COUNT(*) FROM schedule_judges WHERE judge_id = ?', [$judgeId])->fetchColumn();
        $scored = (int) Database::query('SELECT COUNT(*) FROM scores WHERE judge_id = ?', [$judgeId])->fetchColumn();
        if ($assigned > 0 || $scored > 0) {
            $this->failTo('judges_error', 'dashboard/events/judges', "Dewan hakim \"{$target['full_name']}\" tidak dapat dihapus karena sudah ditugaskan pada jadwal atau penilaian.");
        }

        Database::query('DELETE FROM judges WHERE id = ?', [$judgeId]);
        $this->logActivity($actor['id'], 'judge.delete', 'judge', $judgeId, "Menghapus dewan hakim: {$target['full_name']}", 'danger');
        $this->setFlash('judges_success', "Dewan hakim \"{$target['full_name']}\" berhasil dihapus.");
        $this->redirect('dashboard/events/judges');
    }

    private function validateInput(): array
    {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $regionId = trim((string) ($_POST['region_id'] ?? '')) !== '' ? (int) $_POST['region_id'] : null;
        $expertise = trim((string) ($_POST['expertise'] ?? ''));
        $expertise = $expertise !== '' ? mb_substr($expertise, 0, 160) : null;
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $phone = $phone !== '' ? mb_substr($phone, 0, 25) : null;
        $email = trim((string) ($_POST['email'] ?? ''));
        $email = $email !== '' ? strtolower(mb_substr($email, 0, 160)) : null;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($fullName === '') {
            $this->failTo('judges_error', 'dashboard/events/judges', 'Nama lengkap dewan hakim wajib diisi.');
        }

        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->failTo('judges_error', 'dashboard/events/judges', 'Format email tidak valid.');
        }

        if ($regionId !== null && !Database::query('SELECT 1 FROM regions WHERE id = ? LIMIT 1', [$regionId])->fetchColumn()) {
            $this->failTo('judges_error', 'dashboard/events/judges', 'Daerah asal tidak valid.');
        }

        return [
            'region_id' => $regionId,
            'full_name' => mb_substr($fullName, 0, 150),
            'expertise' => $expertise,
            'phone'     => $phone,
            'email'     => $email,
            'is_active' => $isActive,
        ];
    }
}

