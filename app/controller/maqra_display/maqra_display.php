<?php

class MaqraDisplay extends Controller
{
    private const SESSION_KEY = 'maqra_display';

    private const MODE_LABELS = [
        'mushaf_page'   => 'Halaman Mushaf',
        'verse_range'   => 'Potongan Ayat',
        'audio_cue'     => 'Isyarat Audio / Lisan',
        'question_card' => 'Kartu Soal / Paket',
        'theme_prompt'  => 'Tema / Judul Karya',
        'hidden'        => 'Disembunyikan',
    ];

    public function index(): void
    {
        if ($this->activeCategoryId() > 0) {
            $this->redirect('maqra-display/show');
        }

        $this->render('maqra_display/login', [
            'pageTitle' => 'Login Layar Maqra | E-Musabaqah',
            'appName'   => 'E-Musabaqah',
            'error'     => $this->getFlash('maqra_display_error'),
            'oldUserId' => (string) $this->getFlash('maqra_display_old_userid', ''),
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('maqra-display');
        }

        if (!$this->verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
            $this->failLogin('Sesi form tidak valid. Silakan coba lagi.', '');
        }

        $userId = strtolower(trim((string) ($_POST['display_userid'] ?? '')));
        $password = (string) ($_POST['display_password'] ?? '');

        if ($userId === '' || $password === '') {
            $this->failLogin('User ID dan password wajib diisi.', $userId);
        }

        $category = Database::query(
            'SELECT c.id, c.name, c.display_userid, c.display_password_hash, c.is_active,
                    b.name AS branch_name, b.is_active AS branch_active
             FROM categories c
             INNER JOIN branches b ON b.id = c.branch_id
             WHERE c.display_userid = ?
             LIMIT 1',
            [$userId]
        )->fetch();

        if (!$category || empty($category['display_password_hash']) || !password_verify($password, $category['display_password_hash'])) {
            $this->failLogin('User ID atau password salah.', $userId);
        }

        if ((int) $category['is_active'] !== 1 || (int) $category['branch_active'] !== 1) {
            $this->failLogin('Golongan atau cabang ini sedang dinonaktifkan.', $userId);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION[self::SESSION_KEY] = [
                'category_id'  => (int) $category['id'],
                'userid'       => (string) $category['display_userid'],
                'logged_in_at' => date('Y-m-d H:i:s'),
            ];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->redirect('maqra-display/show');
    }

    public function show(): void
    {
        $categoryId = $this->activeCategoryId();
        if ($categoryId <= 0) {
            $this->redirect('maqra-display');
        }

        $category = Database::query(
            'SELECT c.*, b.code AS branch_code, b.name AS branch_name,
                    b.maqra_display_mode AS branch_maqra_mode,
                    b.signal_type, b.draw_order_minutes, b.rules_json AS branch_rules_json,
                    b.is_active AS branch_active
             FROM categories c
             INNER JOIN branches b ON b.id = c.branch_id
             WHERE c.id = ?
             LIMIT 1',
            [$categoryId]
        )->fetch();

        if (!$category || (int) $category['is_active'] !== 1 || (int) $category['branch_active'] !== 1) {
            unset($_SESSION[self::SESSION_KEY]);
            $this->failLogin('Sesi golongan sudah tidak aktif. Silakan login kembali.', '');
        }

        $branchId = (int) $category['branch_id'];
        $maqras = Database::query(
            'SELECT *
             FROM maqras
             WHERE is_active = 1
               AND (category_id = ? OR (branch_id = ? AND category_id IS NULL))
             ORDER BY (category_id = ?) DESC, code ASC, id ASC',
            [$categoryId, $branchId, $categoryId]
        )->fetchAll();

        $selectedId = (int) ($_GET['maqra'] ?? 0);
        $activeMaqra = null;
        if ($selectedId > 0) {
            foreach ($maqras as $m) {
                if ((int) $m['id'] === $selectedId) {
                    $activeMaqra = $m;
                    break;
                }
            }
        }
        if ($activeMaqra === null && !empty($maqras)) {
            $activeMaqra = $maqras[0];
        }

        $effectiveMode = $activeMaqra['display_mode'] ?? ($category['branch_maqra_mode'] ?? 'mushaf_page');
        $branchRules = !empty($category['branch_rules_json']) ? (json_decode($category['branch_rules_json'], true) ?: []) : [];
        $categoryRules = !empty($category['rules_json']) ? (json_decode($category['rules_json'], true) ?: []) : [];

        $this->render('maqra_display/show', [
            'pageTitle'     => 'Show Maqra — ' . $category['branch_name'] . ' (' . $category['name'] . ')',
            'appName'       => 'E-Musabaqah',
            'category'      => $category,
            'maqras'        => $maqras,
            'activeMaqra'   => $activeMaqra,
            'effectiveMode' => $effectiveMode,
            'modeLabel'     => self::MODE_LABELS[$effectiveMode] ?? $effectiveMode,
            'branchRules'   => $branchRules,
            'categoryRules' => $categoryRules,
            'userid'        => (string) ($_SESSION[self::SESSION_KEY]['userid'] ?? ''),
        ]);
    }

    public function logout(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION[self::SESSION_KEY]);
        }
        $this->redirect('maqra-display');
    }

    private function activeCategoryId(): int
    {
        return (int) ($_SESSION[self::SESSION_KEY]['category_id'] ?? 0);
    }

    private function failLogin(string $message, string $userId): never
    {
        $this->setFlash('maqra_display_error', $message);
        $this->setFlash('maqra_display_old_userid', $userId);
        $this->redirect('maqra-display');
    }
}

