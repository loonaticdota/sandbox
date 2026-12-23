<?php

class EventModuleBase extends Controller
{
    public const MAQRA_DISPLAY_MODES = [
        'mushaf_page'   => ['label' => 'Halaman Mushaf',        'desc' => 'Menampilkan halaman penuh / gambar mushaf Al-Qur\'an'],
        'verse_range'   => ['label' => 'Potongan Ayat',         'desc' => 'Menampilkan teks surah dan rentang ayat tertentu'],
        'audio_cue'     => ['label' => 'Isyarat Audio / Lisan', 'desc' => 'Soal dibacakan / diputar audio tanpa menampilkan teks ke peserta'],
        'question_card' => ['label' => 'Kartu Soal / Paket',    'desc' => 'Menampilkan kartu atau paket pertanyaan (Fahmil/Tafsir)'],
        'theme_prompt'  => ['label' => 'Tema / Judul Karya',    'desc' => 'Menampilkan tema atau judul penulisan/pidato saja'],
        'hidden'        => ['label' => 'Disembunyikan',         'desc' => 'Tidak tampil di layar peserta (hanya hakim & operator)'],
    ];

    public const SIGNAL_TYPES = [
        'lamp'          => 'Lampu Isyarat',
        'bell'          => 'Bel',
        'lamp_and_bell' => 'Lampu + Bel',
        'timer_only'    => 'Timer / Jam',
        'none'          => 'Tanpa Isyarat',
    ];

    protected function normalizeMaqraMode(?string $mode, string $fallback = 'mushaf_page'): string
    {
        $trimmed = trim((string) $mode);
        return isset(self::MAQRA_DISPLAY_MODES[$trimmed]) ? $trimmed : $fallback;
    }

    protected function requireAdmin(): array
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

    protected function assertPostAndCsrf(string $redirectPath): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect($redirectPath);
        }

        if (!$this->verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
            $this->setFlash('event_mod_error', 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.');
            $this->redirect($redirectPath);
        }
    }

    protected function pendingParticipantsCount(): int
    {
        return (int) Database::query(
            "SELECT COUNT(*) FROM participants WHERE deleted_at IS NULL AND status = 'pending'"
        )->fetchColumn();
    }

    protected function logActivity(int $actorId, string $action, string $entityType, int $entityId, string $description, string $tone = 'info'): void
    {
        try {
            Database::query(
                'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, tone, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$actorId, $action, $entityType, $entityId, $description, $tone, $_SERVER['REMOTE_ADDR'] ?? null]
            );
        } catch (\Throwable $e) {
            error_log('Activity log error: ' . $e->getMessage());
        }
    }

    protected function failTo(string $flashKey, string $redirectPath, string $message): never
    {
        $this->setFlash($flashKey, $message);
        $this->redirect($redirectPath);
    }
}

