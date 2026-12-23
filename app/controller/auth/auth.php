<?php

class Auth extends Controller
{
    public function index(): void
    {
        if ($this->isAuthenticated()) {
            $this->redirect('dashboard');
        }

        $this->render('auth', [
            'pageTitle'   => 'Login Area | E-Musabaqah',
            'appName'     => 'E-Musabaqah LPTQ Provinsi Sulawesi Tengah',
            'error'       => $this->getFlash('auth_error'),
            'oldUsername' => (string) $this->getFlash('auth_old_username', ''),
            'csrfToken'   => $this->csrfToken(),
            'isDev'       => ($GLOBALS['config']['status'] ?? '') === 'development',
        ]);
    }

    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('auth');
        }

        $submittedCsrf = (string) ($_POST['csrf_token'] ?? '');
        if (!$this->verifyCsrfToken($submittedCsrf)) {
            $this->failLogin('Sesi form tidak valid. Silakan coba lagi.', '');
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $remember = !empty($_POST['remember']);

        if ($username === '' || $password === '') {
            $this->failLogin('Username dan password wajib diisi.', $username);
        }

        try {
            $stmt = Database::query(
                'SELECT u.id, u.username, u.full_name, u.password_hash, u.is_active,
                        r.slug AS role_slug, r.name AS role_name
                 FROM users u
                 INNER JOIN roles r ON r.id = u.role_id
                 WHERE u.username = ?
                 LIMIT 1',
                [$username]
            );
            $account = $stmt->fetch();
        } catch (\Throwable $e) {
            error_log('Auth login DB error: ' . $e->getMessage());
            $this->failLogin('Gagal terhubung ke database. Silakan coba beberapa saat lagi.', $username);
        }

        if (!$account || !password_verify($password, $account['password_hash'])) {
            $this->failLogin('Username atau password salah.', $username);
        }

        if ((int) $account['is_active'] !== 1) {
            $this->failLogin('Akun Anda sedang dinonaktifkan. Hubungi Administrator.', $username);
        }

        $userId = (int) $account['id'];

        try {
            Database::query('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$userId]);
            Database::query(
                'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, tone, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $userId,
                    'auth.login',
                    'user',
                    $userId,
                    $account['full_name'] . ' masuk ke sistem',
                    'info',
                    $_SERVER['REMOTE_ADDR'] ?? null,
                ]
            );
        } catch (\Throwable $e) {
            error_log('Auth login audit error: ' . $e->getMessage());
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $expirySeconds = $remember ? 60 * 60 * 24 * 7 : 60 * 60;

        $token = $this->generateToken([
            'sub'       => $userId,
            'username'  => $account['username'],
            'name'      => $account['full_name'],
            'role'      => $account['role_name'],
            'role_slug' => $account['role_slug'],
        ], $expirySeconds);

        $this->setAuthCookie($token, $expirySeconds);
        $this->redirect('dashboard');
    }

    public function logout(): void
    {
        $authUser = $this->validateToken();
        if ($authUser !== null && isset($authUser['sub'])) {
            try {
                Database::query(
                    'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, tone, ip_address)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [
                        (int) $authUser['sub'],
                        'auth.logout',
                        'user',
                        (int) $authUser['sub'],
                        ($authUser['name'] ?? 'Pengguna') . ' keluar dari sistem',
                        'info',
                        $_SERVER['REMOTE_ADDR'] ?? null,
                    ]
                );
            } catch (\Throwable $e) {
                error_log('Auth logout audit error: ' . $e->getMessage());
            }
        }

        $this->clearAuthCookie();

        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['_flash']['auth_error'], $_SESSION['_flash']['auth_old_username'], $_SESSION['csrf_token']);
            session_regenerate_id(true);
        }

        $this->redirect('auth');
    }

    private function failLogin(string $message, string $username): never
    {
        $this->setFlash('auth_error', $message);
        $this->setFlash('auth_old_username', $username);
        $this->redirect('auth');
    }
}