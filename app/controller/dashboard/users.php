<?php

class Users extends Controller
{
    public function index(): void
    {
        $currentUser = $this->requireAdmin();

        $search = trim((string) ($_GET['q'] ?? ''));
        $roleFilter = trim((string) ($_GET['role'] ?? ''));
        $statusFilter = trim((string) ($_GET['status'] ?? ''));

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($roleFilter !== '') {
            $where[] = 'r.slug = ?';
            $params[] = $roleFilter;
        }

        if ($statusFilter === 'active') {
            $where[] = 'u.is_active = 1';
        } elseif ($statusFilter === 'inactive') {
            $where[] = 'u.is_active = 0';
        }

        $sql = 'SELECT u.id, u.role_id, u.region_id, u.username, u.email, u.full_name,
                       u.is_active, u.last_login_at, u.created_at,
                       r.slug AS role_slug, r.name AS role_name,
                       reg.name AS region_name
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                LEFT JOIN regions reg ON reg.id = u.region_id';

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY u.is_active DESC, u.created_at DESC, u.id DESC';

        $users = Database::query($sql, $params)->fetchAll();
        $roles = Database::query('SELECT id, slug, name, description FROM roles ORDER BY id ASC')->fetchAll();
        $regions = Database::query('SELECT id, code, name FROM regions WHERE is_active = 1 ORDER BY type DESC, name ASC')->fetchAll();

        $summary = Database::query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(u.is_active = 1), 0) AS active_count,
                    COALESCE(SUM(u.is_active = 0), 0) AS inactive_count,
                    COALESCE(SUM(r.slug IN ('super_admin', 'admin')), 0) AS admin_count
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id"
        )->fetch();

        $pendingCount = (int) Database::query(
            "SELECT COUNT(*) FROM participants WHERE deleted_at IS NULL AND status = 'pending'"
        )->fetchColumn();

        $this->render('dashboard/users', [
            'pageTitle'    => 'Manajemen Pengguna | E-Musabaqah',
            'appName'      => 'E-Musabaqah',
            'region'       => 'LPTQ Provinsi Sulawesi Tengah',
            'activeMenu'   => 'users',
            'topbarTitle'  => 'Manajemen Pengguna',
            'pendingCount' => $pendingCount,
            'user'         => $currentUser,
            'users'        => $users,
            'roles'        => $roles,
            'regions'      => $regions,
            'summary'      => $summary,
            'filters'      => [
                'q'      => $search,
                'role'   => $roleFilter,
                'status' => $statusFilter,
            ],
            'csrfToken'    => $this->csrfToken(),
            'success'      => $this->getFlash('users_success'),
            'error'        => $this->getFlash('users_error'),
        ]);
    }

    public function store(): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf();

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $email = trim((string) ($_POST['email'] ?? ''));
        $email = $email !== '' ? strtolower($email) : null;
        $password = (string) ($_POST['password'] ?? '');
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $regionId = trim((string) ($_POST['region_id'] ?? '')) !== '' ? (int) $_POST['region_id'] : null;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($fullName === '' || $username === '' || $password === '') {
            $this->fail('Nama lengkap, username, dan password wajib diisi.');
        }

        if (!preg_match('/^[a-z0-9._-]{3,60}$/', $username)) {
            $this->fail('Username harus 3–60 karakter (huruf, angka, titik, garis bawah, atau strip).');
        }

        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('Format email tidak valid.');
        }

        if (strlen($password) < 8) {
            $this->fail('Password minimal 8 karakter.');
        }

        $role = $this->findRole($roleId);
        if (!$role) {
            $this->fail('Role yang dipilih tidak valid.');
        }

        if ($role['slug'] === 'super_admin' && $actor['role_slug'] !== 'super_admin') {
            $this->fail('Hanya Super Admin yang dapat membuat akun Super Admin.');
        }

        if ($regionId !== null && !$this->regionExists($regionId)) {
            $this->fail('Daerah/kafilah yang dipilih tidak valid.');
        }

        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            Database::query(
                'INSERT INTO users (role_id, region_id, username, email, full_name, password_hash, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$roleId, $regionId, $username, $email, $fullName, $hash, $isActive]
            );
            $newId = (int) Database::connection()->lastInsertId();

            $this->logActivity(
                $actor['id'],
                'user.create',
                $newId,
                "Menambahkan pengguna baru: {$fullName} ({$username})",
                'success'
            );

            $this->setFlash('users_success', "Pengguna \"{$fullName}\" berhasil ditambahkan.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->fail('Username atau email sudah digunakan oleh akun lain.');
            }
            error_log('Users store error: ' . $e->getMessage());
            $this->fail('Gagal menyimpan pengguna baru.');
        }

        $this->redirect('dashboard/users');
    }

    public function update(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf();

        $userId = (int) $id;
        $target = $this->findUser($userId);
        if (!$target) {
            $this->fail('Pengguna tidak ditemukan.');
        }

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $email = trim((string) ($_POST['email'] ?? ''));
        $email = $email !== '' ? strtolower($email) : null;
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $regionId = trim((string) ($_POST['region_id'] ?? '')) !== '' ? (int) $_POST['region_id'] : null;

        if ($fullName === '' || $username === '') {
            $this->fail('Nama lengkap dan username wajib diisi.');
        }

        if (!preg_match('/^[a-z0-9._-]{3,60}$/', $username)) {
            $this->fail('Username harus 3–60 karakter (huruf, angka, titik, garis bawah, atau strip).');
        }

        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('Format email tidak valid.');
        }

        $newRole = $this->findRole($roleId);
        if (!$newRole) {
            $this->fail('Role yang dipilih tidak valid.');
        }

        if (($target['role_slug'] === 'super_admin' || $newRole['slug'] === 'super_admin')
            && $actor['role_slug'] !== 'super_admin'
        ) {
            $this->fail('Hanya Super Admin yang dapat mengubah role Super Admin.');
        }

        if ($target['role_slug'] === 'super_admin'
            && $newRole['slug'] !== 'super_admin'
            && (int) $target['is_active'] === 1
            && $this->countActiveSuperAdmins() <= 1
        ) {
            $this->fail('Tidak dapat mengubah role Super Admin aktif terakhir.');
        }

        if ($regionId !== null && !$this->regionExists($regionId)) {
            $this->fail('Daerah/kafilah yang dipilih tidak valid.');
        }

        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $updatePassword = $newPassword !== '' || $confirmPassword !== '';

        if ($updatePassword) {
            if (strlen($newPassword) < 8) {
                $this->fail('Password baru minimal 8 karakter.');
            }

            if ($newPassword !== $confirmPassword) {
                $this->fail('Konfirmasi password baru tidak cocok.');
            }
        }

        try {
            if ($updatePassword) {
                $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                Database::query(
                    'UPDATE users
                     SET role_id = ?, region_id = ?, username = ?, email = ?, full_name = ?, password_hash = ?
                     WHERE id = ?',
                    [$roleId, $regionId, $username, $email, $fullName, $hash, $userId]
                );
            } else {
                Database::query(
                    'UPDATE users
                     SET role_id = ?, region_id = ?, username = ?, email = ?, full_name = ?
                     WHERE id = ?',
                    [$roleId, $regionId, $username, $email, $fullName, $userId]
                );
            }

            $desc = $updatePassword
                ? "Memperbarui data dan password pengguna: {$fullName} ({$username})"
                : "Memperbarui data pengguna: {$fullName} ({$username})";

            $this->logActivity(
                $actor['id'],
                $updatePassword ? 'user.update_password' : 'user.update',
                $userId,
                $desc,
                $updatePassword ? 'warning' : 'info'
            );

            $flash = $updatePassword
                ? "Data dan password pengguna \"{$fullName}\" berhasil diperbarui."
                : "Data pengguna \"{$fullName}\" berhasil diperbarui.";
            $this->setFlash('users_success', $flash);
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->fail('Username atau email sudah digunakan oleh akun lain.');
            }
            error_log('Users update error: ' . $e->getMessage());
            $this->fail('Gagal memperbarui data pengguna.');
        }

        $this->redirect('dashboard/users');
    }

    public function toggle(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf();

        $userId = (int) $id;
        if ($userId === $actor['id']) {
            $this->fail('Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $target = $this->findUser($userId);
        if (!$target) {
            $this->fail('Pengguna tidak ditemukan.');
        }

        if ($target['role_slug'] === 'super_admin' && $actor['role_slug'] !== 'super_admin') {
            $this->fail('Hanya Super Admin yang dapat mengubah status akun Super Admin.');
        }

        $nextStatus = (int) $target['is_active'] === 1 ? 0 : 1;

        if ($nextStatus === 0
            && $target['role_slug'] === 'super_admin'
            && $this->countActiveSuperAdmins() <= 1
        ) {
            $this->fail('Tidak dapat menonaktifkan Super Admin aktif terakhir.');
        }

        Database::query('UPDATE users SET is_active = ? WHERE id = ?', [$nextStatus, $userId]);

        $statusLabel = $nextStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';
        $this->logActivity(
            $actor['id'],
            $nextStatus === 1 ? 'user.activate' : 'user.deactivate',
            $userId,
            "Akun {$target['full_name']} ({$target['username']}) {$statusLabel}",
            $nextStatus === 1 ? 'success' : 'warning'
        );

        $this->setFlash('users_success', "Akun \"{$target['full_name']}\" berhasil {$statusLabel}.");
        $this->redirect('dashboard/users');
    }

    public function delete(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf();

        $userId = (int) $id;
        if ($userId === $actor['id']) {
            $this->fail('Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $target = $this->findUser($userId);
        if (!$target) {
            $this->fail('Pengguna tidak ditemukan.');
        }

        if ($target['role_slug'] === 'super_admin' && $actor['role_slug'] !== 'super_admin') {
            $this->fail('Hanya Super Admin yang dapat menghapus akun Super Admin.');
        }

        if ($target['role_slug'] === 'super_admin'
            && (int) $target['is_active'] === 1
            && $this->countActiveSuperAdmins() <= 1
        ) {
            $this->fail('Tidak dapat menghapus Super Admin aktif terakhir.');
        }

        Database::query('DELETE FROM users WHERE id = ?', [$userId]);

        $this->logActivity(
            $actor['id'],
            'user.delete',
            $userId,
            "Menghapus akun pengguna: {$target['full_name']} ({$target['username']})",
            'danger'
        );

        $this->setFlash('users_success', "Akun \"{$target['full_name']}\" berhasil dihapus.");
        $this->redirect('dashboard/users');
    }

    private function requireAdmin(): array
    {
        $authUser = $this->requireAuth('auth');
        $userId = (int) ($authUser['sub'] ?? 0);

        $account = Database::query(
            'SELECT u.id, u.username, u.full_name, u.is_active,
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

        if (!in_array($account['role_slug'], ['super_admin', 'admin'], true)) {
            http_response_code(403);
            exit('Akses ditolak: halaman ini hanya untuk Administrator.');
        }

        return [
            'id'        => (int) $account['id'],
            'username'  => (string) $account['username'],
            'name'      => (string) $account['full_name'],
            'role'      => (string) $account['role_name'],
            'role_slug' => (string) $account['role_slug'],
        ];
    }

    private function assertPostAndCsrf(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('dashboard/users');
        }

        if (!$this->verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
            $this->fail('Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.');
        }
    }

    private function findUser(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $row = Database::query(
            'SELECT u.id, u.role_id, u.region_id, u.username, u.email, u.full_name, u.is_active,
                    r.slug AS role_slug, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = ?
             LIMIT 1',
            [$id]
        )->fetch();

        return $row ?: null;
    }

    private function findRole(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $row = Database::query('SELECT id, slug, name FROM roles WHERE id = ? LIMIT 1', [$id])->fetch();
        return $row ?: null;
    }

    private function regionExists(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        return (bool) Database::query('SELECT 1 FROM regions WHERE id = ? LIMIT 1', [$id])->fetchColumn();
    }

    private function countActiveSuperAdmins(): int
    {
        return (int) Database::query(
            "SELECT COUNT(*)
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE r.slug = 'super_admin' AND u.is_active = 1"
        )->fetchColumn();
    }

    private function logActivity(int $actorId, string $action, int $entityId, string $description, string $tone): void
    {
        try {
            Database::query(
                'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, tone, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$actorId, $action, 'user', $entityId, $description, $tone, $_SERVER['REMOTE_ADDR'] ?? null]
            );
        } catch (\Throwable $e) {
            error_log('Activity log error: ' . $e->getMessage());
        }
    }

    private function fail(string $message): never
    {
        $this->setFlash('users_error', $message);
        $this->redirect('dashboard/users');
    }
}

