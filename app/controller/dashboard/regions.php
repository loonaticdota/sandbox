<?php

require_once __DIR__ . '/EventModuleBase.php';

class Regions extends EventModuleBase
{
    public function index(): void
    {
        $actor = $this->requireAdmin();

        $search = trim((string) ($_GET['q'] ?? ''));
        $typeFilter = trim((string) ($_GET['type'] ?? ''));

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(r.name LIKE ? OR r.code LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }

        if (in_array($typeFilter, ['kota', 'kabupaten', 'provinsi'], true)) {
            $where[] = 'r.type = ?';
            $params[] = $typeFilter;
        } else {
            $typeFilter = '';
        }

        $sql = 'SELECT r.id, r.code, r.name, r.type, r.is_active,
                       (SELECT COUNT(*) FROM participants p WHERE p.region_id = r.id AND p.deleted_at IS NULL) AS participant_count,
                       (SELECT COUNT(*) FROM participants p WHERE p.region_id = r.id) AS total_participant_rows,
                       (SELECT COUNT(*) FROM users u WHERE u.region_id = r.id) AS user_count,
                       (SELECT COUNT(*) FROM events e WHERE e.host_region_id = r.id) AS hosted_events
                FROM regions r';

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY r.type DESC, r.name ASC';

        $regions = Database::query($sql, $params)->fetchAll();
        $summary = Database::query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(is_active = 1), 0) AS active_count,
                    COALESCE(SUM(type = 'kota'), 0) AS kota_count,
                    COALESCE(SUM(type = 'kabupaten'), 0) AS kabupaten_count
             FROM regions"
        )->fetch();

        $this->render('dashboard/regions', [
            'pageTitle'      => 'Kafilah & Daerah | Manajemen Event',
            'appName'        => 'E-Musabaqah',
            'region'         => 'LPTQ Provinsi Sulawesi Tengah',
            'activeMenu'     => 'events',
            'activeEventTab' => 'regions',
            'topbarTitle'    => 'Manajemen Event',
            'pendingCount'   => $this->pendingParticipantsCount(),
            'user'           => $actor,
            'regions'        => $regions,
            'summary'        => $summary,
            'filters'        => ['q' => $search, 'type' => $typeFilter],
            'csrfToken'      => $this->csrfToken(),
            'success'        => $this->getFlash('regions_success'),
            'error'          => $this->getFlash('regions_error') ?? $this->getFlash('event_mod_error'),
        ]);
    }

    public function store(): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/regions');

        $data = $this->validateInput();

        try {
            Database::query(
                'INSERT INTO regions (code, name, type, is_active) VALUES (?, ?, ?, ?)',
                [$data['code'], $data['name'], $data['type'], $data['is_active']]
            );
            $newId = (int) Database::connection()->lastInsertId();
            $this->logActivity($actor['id'], 'region.create', 'region', $newId, "Menambahkan daerah/kafilah: {$data['name']} ({$data['code']})", 'success');
            $this->setFlash('regions_success', "Daerah \"{$data['name']}\" berhasil ditambahkan.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('regions_error', 'dashboard/events/regions', 'Kode daerah sudah digunakan.');
            }
            error_log('Regions store error: ' . $e->getMessage());
            $this->failTo('regions_error', 'dashboard/events/regions', 'Gagal menyimpan daerah baru.');
        }

        $this->redirect('dashboard/events/regions');
    }

    public function update(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/regions');

        $regionId = (int) $id;
        $target = Database::query('SELECT id, name FROM regions WHERE id = ? LIMIT 1', [$regionId])->fetch();
        if (!$target) {
            $this->failTo('regions_error', 'dashboard/events/regions', 'Daerah tidak ditemukan.');
        }

        $data = $this->validateInput();

        try {
            Database::query(
                'UPDATE regions SET code = ?, name = ?, type = ? WHERE id = ?',
                [$data['code'], $data['name'], $data['type'], $regionId]
            );
            $this->logActivity($actor['id'], 'region.update', 'region', $regionId, "Memperbarui daerah/kafilah: {$data['name']} ({$data['code']})", 'info');
            $this->setFlash('regions_success', "Daerah \"{$data['name']}\" berhasil diperbarui.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('regions_error', 'dashboard/events/regions', 'Kode daerah sudah digunakan oleh daerah lain.');
            }
            error_log('Regions update error: ' . $e->getMessage());
            $this->failTo('regions_error', 'dashboard/events/regions', 'Gagal memperbarui daerah.');
        }

        $this->redirect('dashboard/events/regions');
    }

    public function toggle(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/regions');

        $regionId = (int) $id;
        $target = Database::query('SELECT id, name, is_active FROM regions WHERE id = ? LIMIT 1', [$regionId])->fetch();
        if (!$target) {
            $this->failTo('regions_error', 'dashboard/events/regions', 'Daerah tidak ditemukan.');
        }

        $next = (int) $target['is_active'] === 1 ? 0 : 1;
        Database::query('UPDATE regions SET is_active = ? WHERE id = ?', [$next, $regionId]);

        $label = $next === 1 ? 'diaktifkan' : 'dinonaktifkan';
        $this->logActivity($actor['id'], 'region.toggle', 'region', $regionId, "Daerah {$target['name']} {$label}", $next === 1 ? 'success' : 'warning');
        $this->setFlash('regions_success', "Daerah \"{$target['name']}\" berhasil {$label}.");
        $this->redirect('dashboard/events/regions');
    }

    public function delete(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/regions');

        $regionId = (int) $id;
        $target = Database::query('SELECT id, name FROM regions WHERE id = ? LIMIT 1', [$regionId])->fetch();
        if (!$target) {
            $this->failTo('regions_error', 'dashboard/events/regions', 'Daerah tidak ditemukan.');
        }

        $participantCount = (int) Database::query('SELECT COUNT(*) FROM participants WHERE region_id = ?', [$regionId])->fetchColumn();
        if ($participantCount > 0) {
            $this->failTo('regions_error', 'dashboard/events/regions', "Daerah \"{$target['name']}\" tidak dapat dihapus karena masih memiliki data peserta. Nonaktifkan saja bila diperlukan.");
        }

        Database::query('DELETE FROM regions WHERE id = ?', [$regionId]);
        $this->logActivity($actor['id'], 'region.delete', 'region', $regionId, "Menghapus daerah: {$target['name']}", 'danger');
        $this->setFlash('regions_success', "Daerah \"{$target['name']}\" berhasil dihapus.");
        $this->redirect('dashboard/events/regions');
    }

    private function validateInput(): array
    {
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $type = trim((string) ($_POST['type'] ?? 'kabupaten'));
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($code === '' || $name === '') {
            $this->failTo('regions_error', 'dashboard/events/regions', 'Kode dan nama daerah wajib diisi.');
        }

        if (!preg_match('/^[A-Z0-9._-]{2,16}$/', $code)) {
            $this->failTo('regions_error', 'dashboard/events/regions', 'Kode daerah harus 2–16 karakter alfanumerik.');
        }

        if (!in_array($type, ['kabupaten', 'kota', 'provinsi'], true)) {
            $this->failTo('regions_error', 'dashboard/events/regions', 'Tipe daerah tidak valid.');
        }

        return [
            'code'      => $code,
            'name'      => mb_substr($name, 0, 120),
            'type'      => $type,
            'is_active' => $isActive,
        ];
    }
}

