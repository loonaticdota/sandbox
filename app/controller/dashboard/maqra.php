<?php

require_once __DIR__ . '/EventModuleBase.php';

class Maqra extends EventModuleBase
{
    public function index(): void
    {
        $actor = $this->requireAdmin();

        $tab = trim((string) ($_GET['tab'] ?? 'list'));
        if (!in_array($tab, ['list', 'preview'], true)) {
            $tab = 'list';
        }

        $search = trim((string) ($_GET['q'] ?? ''));
        $branchFilter = (int) ($_GET['branch'] ?? 0);
        $modeFilter = trim((string) ($_GET['mode'] ?? ''));

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(m.code LIKE ? OR m.title LIKE ? OR m.surah_name LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($branchFilter > 0) {
            $where[] = 'm.branch_id = ?';
            $params[] = $branchFilter;
        }

        if (isset(self::MAQRA_DISPLAY_MODES[$modeFilter])) {
            $where[] = 'm.display_mode = ?';
            $params[] = $modeFilter;
        } else {
            $modeFilter = '';
        }

        $sql = 'SELECT m.*, b.name AS branch_name, c.name AS category_name
                FROM maqras m
                LEFT JOIN branches b ON b.id = m.branch_id
                LEFT JOIN categories c ON c.id = m.category_id';

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY m.created_at DESC, m.id DESC';

        $maqras = Database::query($sql, $params)->fetchAll();
        $branches = Database::query('SELECT id, code, name, maqra_display_mode FROM branches WHERE is_active = 1 ORDER BY sort_order ASC, name ASC')->fetchAll();
        $categories = Database::query(
            'SELECT c.id, c.branch_id, c.name, b.name AS branch_name
             FROM categories c
             INNER JOIN branches b ON b.id = c.branch_id
             WHERE c.is_active = 1
             ORDER BY b.sort_order ASC, c.name ASC'
        )->fetchAll();

        $summary = Database::query(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(is_active = 1), 0) AS active_count,
                    COUNT(DISTINCT display_mode) AS mode_count
             FROM maqras'
        )->fetch();

        $this->render('dashboard/maqra', [
            'pageTitle'         => 'Maqra | E-Musabaqah',
            'appName'           => 'E-Musabaqah',
            'region'            => 'LPTQ Provinsi Sulawesi Tengah',
            'activeMenu'        => 'maqra',
            'topbarTitle'       => 'Manajemen Maqra',
            'pendingCount'      => $this->pendingParticipantsCount(),
            'user'              => $actor,
            'tab'               => $tab,
            'maqras'            => $maqras,
            'branches'          => $branches,
            'categories'        => $categories,
            'maqraDisplayModes' => self::MAQRA_DISPLAY_MODES,
            'summary'           => $summary,
            'filters'           => [
                'q'      => $search,
                'branch' => $branchFilter,
                'mode'   => $modeFilter,
            ],
            'csrfToken'         => $this->csrfToken(),
            'success'           => $this->getFlash('maqra_success'),
            'error'             => $this->getFlash('maqra_error') ?? $this->getFlash('event_mod_error'),
        ]);
    }

    public function create(): void
    {
        $actor = $this->requireAdmin();
        $this->renderForm($actor, null);
    }

    public function edit(string $id): void
    {
        $actor = $this->requireAdmin();
        $maqraId = (int) $id;
        $record = Database::query('SELECT * FROM maqras WHERE id = ? LIMIT 1', [$maqraId])->fetch();
        if (!$record) {
            $this->failTo('maqra_error', 'dashboard/maqra', 'Data maqra tidak ditemukan.');
        }

        $this->renderForm($actor, $record);
    }

    public function store(): void
    {
        $actor = $this->requireAdmin();
        $returnBranch = (int) ($_POST['return_branch'] ?? 0);
        $createBackUrl = 'dashboard/maqra/create' . ($returnBranch > 0 ? '?branch=' . $returnBranch : '');
        $this->assertPostAndCsrf($createBackUrl);

        $data = $this->validateInput($createBackUrl);
        $branchScope = $returnBranch > 0 ? $returnBranch : (int) ($data['branch_id'] ?? 0);
        $listUrl = 'dashboard/maqra' . ($branchScope > 0 ? '?branch=' . $branchScope : '');

        try {
            $code = $data['code'] !== '' ? $data['code'] : $this->generateCode();

            Database::query(
                'INSERT INTO maqras
                    (code, branch_id, category_id, title, display_mode, surah_name, juz_number, page_number, verse_range, content, notes, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $code,
                    $data['branch_id'],
                    $data['category_id'],
                    $data['title'],
                    $data['display_mode'],
                    $data['surah_name'],
                    $data['juz_number'],
                    $data['page_number'],
                    $data['verse_range'],
                    $data['content'],
                    $data['notes'],
                    $data['is_active'],
                ]
            );
            $newId = (int) Database::connection()->lastInsertId();
            $this->logActivity($actor['id'], 'maqra.create', 'maqra', $newId, "Menambahkan maqra: {$data['title']} ({$code})", 'success');
            $this->setFlash('maqra_success', "Maqra \"{$data['title']}\" ({$code}) berhasil ditambahkan.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('maqra_error', $createBackUrl, 'Kode maqra sudah digunakan.');
            }
            error_log('Maqra store error: ' . $e->getMessage());
            $this->failTo('maqra_error', $createBackUrl, 'Gagal menyimpan maqra.');
        }

        if (!empty($_POST['save_and_new'])) {
            $this->redirect('dashboard/maqra/create' . ($branchScope > 0 ? '?branch=' . $branchScope : ''));
        }

        $this->redirect($listUrl);
    }

    public function update(string $id): void
    {
        $actor = $this->requireAdmin();
        $maqraId = (int) $id;
        $returnBranch = (int) ($_POST['return_branch'] ?? 0);
        $backUrl = "dashboard/maqra/{$maqraId}/edit" . ($returnBranch > 0 ? '?branch=' . $returnBranch : '');
        $this->assertPostAndCsrf($backUrl);

        $target = Database::query('SELECT id, branch_id, code, title FROM maqras WHERE id = ? LIMIT 1', [$maqraId])->fetch();
        if (!$target) {
            $this->failTo('maqra_error', 'dashboard/maqra', 'Data maqra tidak ditemukan.');
        }

        $data = $this->validateInput($backUrl);
        $code = $data['code'] !== '' ? $data['code'] : $target['code'];
        $branchScope = $returnBranch > 0 ? $returnBranch : (int) ($data['branch_id'] ?? $target['branch_id'] ?? 0);
        $listUrl = 'dashboard/maqra' . ($branchScope > 0 ? '?branch=' . $branchScope : '');

        try {
            Database::query(
                'UPDATE maqras
                 SET code = ?, branch_id = ?, category_id = ?, title = ?, display_mode = ?,
                     surah_name = ?, juz_number = ?, page_number = ?, verse_range = ?,
                     content = ?, notes = ?, is_active = ?
                 WHERE id = ?',
                [
                    $code,
                    $data['branch_id'],
                    $data['category_id'],
                    $data['title'],
                    $data['display_mode'],
                    $data['surah_name'],
                    $data['juz_number'],
                    $data['page_number'],
                    $data['verse_range'],
                    $data['content'],
                    $data['notes'],
                    $data['is_active'],
                    $maqraId,
                ]
            );
            $this->logActivity($actor['id'], 'maqra.update', 'maqra', $maqraId, "Memperbarui maqra: {$data['title']} ({$code})", 'info');
            $this->setFlash('maqra_success', "Maqra \"{$data['title']}\" berhasil diperbarui.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('maqra_error', $backUrl, 'Kode maqra sudah digunakan oleh data lain.');
            }
            error_log('Maqra update error: ' . $e->getMessage());
            $this->failTo('maqra_error', $backUrl, 'Gagal memperbarui maqra.');
        }

        $this->redirect($listUrl);
    }

    public function toggle(string $id): void
    {
        $actor = $this->requireAdmin();
        $returnBranch = (int) ($_POST['return_branch'] ?? 0);
        $listUrl = 'dashboard/maqra' . ($returnBranch > 0 ? '?branch=' . $returnBranch : '');
        $this->assertPostAndCsrf($listUrl);

        $maqraId = (int) $id;
        $target = Database::query('SELECT id, branch_id, title, is_active FROM maqras WHERE id = ? LIMIT 1', [$maqraId])->fetch();
        if (!$target) {
            $this->failTo('maqra_error', $listUrl, 'Data maqra tidak ditemukan.');
        }

        $next = (int) $target['is_active'] === 1 ? 0 : 1;
        Database::query('UPDATE maqras SET is_active = ? WHERE id = ?', [$next, $maqraId]);

        $label = $next === 1 ? 'diaktifkan' : 'dinonaktifkan';
        $this->logActivity($actor['id'], 'maqra.toggle', 'maqra', $maqraId, "Maqra {$target['title']} {$label}", $next === 1 ? 'success' : 'warning');
        $this->setFlash('maqra_success', "Maqra \"{$target['title']}\" berhasil {$label}.");
        $this->redirect($listUrl);
    }

    public function delete(string $id): void
    {
        $actor = $this->requireAdmin();
        $returnBranch = (int) ($_POST['return_branch'] ?? 0);
        $listUrl = 'dashboard/maqra' . ($returnBranch > 0 ? '?branch=' . $returnBranch : '');
        $this->assertPostAndCsrf($listUrl);

        $maqraId = (int) $id;
        $target = Database::query('SELECT id, branch_id, title FROM maqras WHERE id = ? LIMIT 1', [$maqraId])->fetch();
        if (!$target) {
            $this->failTo('maqra_error', $listUrl, 'Data maqra tidak ditemukan.');
        }

        Database::query('DELETE FROM maqras WHERE id = ?', [$maqraId]);
        $this->logActivity($actor['id'], 'maqra.delete', 'maqra', $maqraId, "Menghapus maqra: {$target['title']}", 'danger');
        $this->setFlash('maqra_success', "Maqra \"{$target['title']}\" berhasil dihapus.");
        $this->redirect($listUrl);
    }

    private function renderForm(array $actor, ?array $record): void
    {
        $branches = Database::query('SELECT id, code, name, maqra_display_mode FROM branches WHERE is_active = 1 ORDER BY sort_order ASC, name ASC')->fetchAll();
        $categories = Database::query(
            'SELECT c.id, c.branch_id, c.name, b.name AS branch_name
             FROM categories c
             INNER JOIN branches b ON b.id = c.branch_id
             WHERE c.is_active = 1
             ORDER BY b.sort_order ASC, c.id ASC'
        )->fetchAll();

        $isEdit = $record !== null;
        $lockedBranch = null;
        $reqBranchId = (int) ($_GET['branch'] ?? ($isEdit ? ($record['branch_id'] ?? 0) : 0));

        if ($reqBranchId > 0) {
            foreach ($branches as $br) {
                if ((int) $br['id'] === $reqBranchId) {
                    $lockedBranch = $br;
                    break;
                }
            }
        }

        if (!$isEdit && $lockedBranch !== null) {
            $record = [
                'branch_id'    => (int) $lockedBranch['id'],
                'display_mode' => $lockedBranch['maqra_display_mode'] ?? 'mushaf_page',
            ];
        }

        $returnBranchId = $lockedBranch !== null ? (int) $lockedBranch['id'] : 0;

        $this->render('dashboard/maqra_form', [
            'pageTitle'         => ($isEdit ? 'Edit Maqra' : 'Input Maqra') . ($lockedBranch ? ' — ' . $lockedBranch['name'] : '') . ' | E-Musabaqah',
            'appName'           => 'E-Musabaqah',
            'region'            => 'LPTQ Provinsi Sulawesi Tengah',
            'activeMenu'        => 'maqra',
            'topbarTitle'       => ($isEdit ? 'Edit Maqra' : 'Input Maqra Baru') . ($lockedBranch ? ' — ' . $lockedBranch['name'] : ''),
            'pendingCount'      => $this->pendingParticipantsCount(),
            'user'              => $actor,
            'isEdit'            => $isEdit,
            'record'            => $record,
            'lockedBranch'      => $lockedBranch,
            'returnBranchId'    => $returnBranchId,
            'suggestedCode'     => $isEdit ? ($record['code'] ?? '') : $this->generateCode(),
            'branches'          => $branches,
            'categories'        => $categories,
            'maqraDisplayModes' => self::MAQRA_DISPLAY_MODES,
            'csrfToken'         => $this->csrfToken(),
            'success'           => $this->getFlash('maqra_success'),
            'error'             => $this->getFlash('maqra_error') ?? $this->getFlash('event_mod_error'),
        ]);
    }

    private function validateInput(string $redirectPath = 'dashboard/maqra'): array
    {
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $branchId = trim((string) ($_POST['branch_id'] ?? '')) !== '' ? (int) $_POST['branch_id'] : null;
        $categoryId = trim((string) ($_POST['category_id'] ?? '')) !== '' ? (int) $_POST['category_id'] : null;
        $title = trim((string) ($_POST['title'] ?? ''));
        $displayMode = $this->normalizeMaqraMode($_POST['display_mode'] ?? null, 'mushaf_page');
        $surahName = trim((string) ($_POST['surah_name'] ?? ''));
        $surahName = $surahName !== '' ? mb_substr($surahName, 0, 100) : null;
        $juzNumber = trim((string) ($_POST['juz_number'] ?? '')) !== '' ? (int) $_POST['juz_number'] : null;
        $pageNumber = trim((string) ($_POST['page_number'] ?? '')) !== '' ? (int) $_POST['page_number'] : null;
        $verseRange = trim((string) ($_POST['verse_range'] ?? ''));
        $verseRange = $verseRange !== '' ? mb_substr($verseRange, 0, 40) : null;
        $content = trim((string) ($_POST['content'] ?? ''));
        $content = $content !== '' ? $content : null;
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $notes = $notes !== '' ? mb_substr($notes, 0, 255) : null;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($title === '') {
            $this->failTo('maqra_error', $redirectPath, 'Judul maqra wajib diisi.');
        }

        if ($juzNumber !== null && ($juzNumber < 1 || $juzNumber > 30)) {
            $this->failTo('maqra_error', $redirectPath, 'Nomor Juz harus antara 1 sampai 30.');
        }

        if ($pageNumber !== null && ($pageNumber < 1 || $pageNumber > 604)) {
            $this->failTo('maqra_error', $redirectPath, 'Nomor halaman mushaf harus antara 1 sampai 604.');
        }

        if ($branchId !== null && !Database::query('SELECT 1 FROM branches WHERE id = ? LIMIT 1', [$branchId])->fetchColumn()) {
            $this->failTo('maqra_error', $redirectPath, 'Cabang tidak valid.');
        }

        if ($categoryId !== null && !Database::query('SELECT 1 FROM categories WHERE id = ? LIMIT 1', [$categoryId])->fetchColumn()) {
            $this->failTo('maqra_error', $redirectPath, 'Golongan tidak valid.');
        }

        return [
            'code'         => mb_substr($code, 0, 32),
            'branch_id'    => $branchId,
            'category_id'  => $categoryId,
            'title'        => mb_substr($title, 0, 160),
            'display_mode' => $displayMode,
            'surah_name'   => $surahName,
            'juz_number'   => $juzNumber,
            'page_number'  => $pageNumber,
            'verse_range'  => $verseRange,
            'content'      => $content,
            'notes'        => $notes,
            'is_active'    => $isActive,
        ];
    }

    private function generateCode(): string
    {
        $maxNum = (int) Database::query(
            "SELECT COALESCE(MAX(CAST(SUBSTRING(code, 5) AS UNSIGNED)), 0)
             FROM maqras
             WHERE code REGEXP '^MQR-[0-9]+$'"
        )->fetchColumn();

        return sprintf('MQR-%03d', $maxNum + 1);
    }
}

