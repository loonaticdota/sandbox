<?php

require_once __DIR__ . '/EventModuleBase.php';

class Branches extends EventModuleBase
{
    public function index(): void
    {
        $actor = $this->requireAdmin();

        $branches = Database::query(
            'SELECT b.id, b.code, b.name, b.description, b.maqra_display_mode,
                    b.rounds_count, b.draw_order_minutes, b.signal_type, b.rules_json,
                    b.sort_order, b.is_active,
                    (SELECT COUNT(*) FROM categories c WHERE c.branch_id = b.id) AS category_count,
                    (SELECT COUNT(*) FROM participants p
                     INNER JOIN categories c2 ON c2.id = p.category_id
                     WHERE c2.branch_id = b.id AND p.deleted_at IS NULL) AS participant_count
             FROM branches b
             ORDER BY b.sort_order ASC, b.name ASC'
        )->fetchAll();

        $categories = Database::query(
            'SELECT c.id, c.branch_id, c.code, c.name, c.gender_scope, c.min_age, c.max_age, c.team_size,
                    c.duration_prelim_label, c.duration_final_label,
                    c.maqra_draw_lead_minutes, c.maqra_draw_final_lead_minutes, c.rules_json,
                    c.display_userid, (c.display_password_hash IS NOT NULL) AS has_display_password,
                    c.is_active,
                    (SELECT COUNT(*) FROM participants p WHERE p.category_id = c.id) AS total_participant_rows,
                    (SELECT COUNT(*) FROM participants p WHERE p.category_id = c.id AND p.deleted_at IS NULL) AS participant_count,
                    (SELECT COUNT(*) FROM schedules s WHERE s.category_id = c.id) AS schedule_count
             FROM categories c
             ORDER BY c.id ASC'
        )->fetchAll();

        $categoriesByBranch = [];
        foreach ($categories as $cat) {
            $categoriesByBranch[(int) $cat['branch_id']][] = $cat;
        }

        $this->render('dashboard/branches', [
            'pageTitle'          => 'Cabang & Golongan | Manajemen Event',
            'appName'            => 'E-Musabaqah',
            'region'             => 'LPTQ Provinsi Sulawesi Tengah',
            'activeMenu'         => 'events',
            'activeEventTab'     => 'branches',
            'topbarTitle'        => 'Manajemen Event',
            'pendingCount'       => $this->pendingParticipantsCount(),
            'user'               => $actor,
            'branches'           => $branches,
            'categoriesByBranch' => $categoriesByBranch,
            'maqraDisplayModes'  => self::MAQRA_DISPLAY_MODES,
            'signalTypes'        => self::SIGNAL_TYPES,
            'totalCategories'    => count($categories),
            'csrfToken'          => $this->csrfToken(),
            'success'            => $this->getFlash('branches_success'),
            'error'              => $this->getFlash('branches_error') ?? $this->getFlash('event_mod_error'),
        ]);
    }

    public function storeBranch(): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/branches');

        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $description = $description !== '' ? $description : null;
        $maqraMode = $this->normalizeMaqraMode($_POST['maqra_display_mode'] ?? null, 'mushaf_page');
        $roundsCount = max(1, min(10, (int) ($_POST['rounds_count'] ?? 2)));
        $drawOrderMinutes = max(0, min(10080, (int) ($_POST['draw_order_minutes'] ?? 30)));
        $signalType = $this->normalizeSignalType($_POST['signal_type'] ?? null);
        $rulesJson = $this->buildBranchRulesJson();
        $sortOrder = max(0, (int) ($_POST['sort_order'] ?? 0));
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($code === '' || $name === '') {
            $this->failTo('branches_error', 'dashboard/events/branches', 'Kode dan nama cabang wajib diisi.');
        }

        try {
            Database::query(
                'INSERT INTO branches (code, name, description, maqra_display_mode, rounds_count, draw_order_minutes, signal_type, rules_json, sort_order, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [mb_substr($code, 0, 24), mb_substr($name, 0, 120), $description, $maqraMode, $roundsCount, $drawOrderMinutes, $signalType, $rulesJson, $sortOrder, $isActive]
            );
            $newId = (int) Database::connection()->lastInsertId();
            $this->logActivity($actor['id'], 'branch.create', 'branch', $newId, "Menambahkan cabang lomba: {$name} ({$code})", 'success');
            $this->setFlash('branches_success', "Cabang \"{$name}\" berhasil ditambahkan.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('branches_error', 'dashboard/events/branches', 'Kode cabang sudah digunakan.');
            }
            error_log('Branch store error: ' . $e->getMessage());
            $this->failTo('branches_error', 'dashboard/events/branches', 'Gagal menambahkan cabang.');
        }

        $this->redirect('dashboard/events/branches');
    }

    public function updateBranch(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/branches');

        $branchId = (int) $id;
        $target = Database::query('SELECT id, name, rules_json FROM branches WHERE id = ? LIMIT 1', [$branchId])->fetch();
        if (!$target) {
            $this->failTo('branches_error', 'dashboard/events/branches', 'Cabang tidak ditemukan.');
        }

        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $description = $description !== '' ? $description : null;
        $maqraMode = $this->normalizeMaqraMode($_POST['maqra_display_mode'] ?? null, 'mushaf_page');
        $roundsCount = max(1, min(10, (int) ($_POST['rounds_count'] ?? 2)));
        $drawOrderMinutes = max(0, min(10080, (int) ($_POST['draw_order_minutes'] ?? 30)));
        $signalType = $this->normalizeSignalType($_POST['signal_type'] ?? null);
        $rulesJson = $this->buildBranchRulesJson($target['rules_json'] ?? null);
        $sortOrder = max(0, (int) ($_POST['sort_order'] ?? 0));
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($code === '' || $name === '') {
            $this->failTo('branches_error', 'dashboard/events/branches', 'Kode dan nama cabang wajib diisi.');
        }

        try {
            Database::query(
                'UPDATE branches
                 SET code = ?, name = ?, description = ?, maqra_display_mode = ?,
                     rounds_count = ?, draw_order_minutes = ?, signal_type = ?, rules_json = ?,
                     sort_order = ?, is_active = ?
                 WHERE id = ?',
                [mb_substr($code, 0, 24), mb_substr($name, 0, 120), $description, $maqraMode, $roundsCount, $drawOrderMinutes, $signalType, $rulesJson, $sortOrder, $isActive, $branchId]
            );
            $this->logActivity($actor['id'], 'branch.update', 'branch', $branchId, "Memperbarui cabang lomba: {$name}", 'info');
            $this->setFlash('branches_success', "Cabang \"{$name}\" berhasil diperbarui.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('branches_error', 'dashboard/events/branches', 'Kode cabang sudah digunakan oleh cabang lain.');
            }
            error_log('Branch update error: ' . $e->getMessage());
            $this->failTo('branches_error', 'dashboard/events/branches', 'Gagal memperbarui cabang.');
        }

        $this->redirect('dashboard/events/branches');
    }

    public function deleteBranch(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/branches');

        $branchId = (int) $id;
        $target = Database::query('SELECT id, name FROM branches WHERE id = ? LIMIT 1', [$branchId])->fetch();
        if (!$target) {
            $this->failTo('branches_error', 'dashboard/events/branches', 'Cabang tidak ditemukan.');
        }

        $catCount = (int) Database::query('SELECT COUNT(*) FROM categories WHERE branch_id = ?', [$branchId])->fetchColumn();
        if ($catCount > 0) {
            $this->failTo('branches_error', 'dashboard/events/branches', "Cabang \"{$target['name']}\" tidak dapat dihapus karena masih memiliki {$catCount} golongan.");
        }

        Database::query('DELETE FROM branches WHERE id = ?', [$branchId]);
        $this->logActivity($actor['id'], 'branch.delete', 'branch', $branchId, "Menghapus cabang: {$target['name']}", 'danger');
        $this->setFlash('branches_success', "Cabang \"{$target['name']}\" berhasil dihapus.");
        $this->redirect('dashboard/events/branches');
    }

    public function storeCategory(): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/branches');

        $data = $this->validateCategoryInput();

        try {
            Database::query(
                'INSERT INTO categories (
                    branch_id, code, name, gender_scope, min_age, max_age, team_size,
                    duration_prelim_label, duration_final_label,
                    maqra_draw_lead_minutes, maqra_draw_final_lead_minutes, rules_json,
                    display_userid, display_password_hash, is_active
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $data['branch_id'],
                    $data['code'],
                    $data['name'],
                    $data['gender_scope'],
                    $data['min_age'],
                    $data['max_age'],
                    $data['team_size'],
                    $data['duration_prelim_label'],
                    $data['duration_final_label'],
                    $data['maqra_draw_lead_minutes'],
                    $data['maqra_draw_final_lead_minutes'],
                    $data['rules_json'],
                    $data['display_userid'],
                    $data['display_password'] !== null ? password_hash($data['display_password'], PASSWORD_BCRYPT) : null,
                    $data['is_active'],
                ]
            );
            $newId = (int) Database::connection()->lastInsertId();
            $this->logActivity($actor['id'], 'category.create', 'category', $newId, "Menambahkan golongan: {$data['name']} ({$data['code']})", 'success');
            $this->setFlash('branches_success', "Golongan \"{$data['name']}\" berhasil ditambahkan.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('branches_error', 'dashboard/events/branches', 'Kode golongan sudah digunakan.');
            }
            error_log('Category store error: ' . $e->getMessage());
            $this->failTo('branches_error', 'dashboard/events/branches', 'Gagal menambahkan golongan.');
        }

        $this->redirect('dashboard/events/branches');
    }

    public function updateCategory(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/branches');

        $catId = (int) $id;
        $target = Database::query('SELECT id, name, rules_json, display_password_hash FROM categories WHERE id = ? LIMIT 1', [$catId])->fetch();
        if (!$target) {
            $this->failTo('branches_error', 'dashboard/events/branches', 'Golongan tidak ditemukan.');
        }

        $data = $this->validateCategoryInput($target['rules_json'] ?? null);
        $passwordHash = $data['display_password'] !== null
            ? password_hash($data['display_password'], PASSWORD_BCRYPT)
            : ($target['display_password_hash'] ?? null);

        if ($data['display_userid'] === null) {
            $passwordHash = null;
        }

        try {
            Database::query(
                'UPDATE categories
                 SET branch_id = ?, code = ?, name = ?, gender_scope = ?, min_age = ?, max_age = ?, team_size = ?,
                     duration_prelim_label = ?, duration_final_label = ?,
                     maqra_draw_lead_minutes = ?, maqra_draw_final_lead_minutes = ?, rules_json = ?,
                     display_userid = ?, display_password_hash = ?, is_active = ?
                 WHERE id = ?',
                [
                    $data['branch_id'],
                    $data['code'],
                    $data['name'],
                    $data['gender_scope'],
                    $data['min_age'],
                    $data['max_age'],
                    $data['team_size'],
                    $data['duration_prelim_label'],
                    $data['duration_final_label'],
                    $data['maqra_draw_lead_minutes'],
                    $data['maqra_draw_final_lead_minutes'],
                    $data['rules_json'],
                    $data['display_userid'],
                    $passwordHash,
                    $data['is_active'],
                    $catId,
                ]
            );
            $this->logActivity($actor['id'], 'category.update', 'category', $catId, "Memperbarui golongan: {$data['name']}", 'info');
            $this->setFlash('branches_success', "Golongan \"{$data['name']}\" berhasil diperbarui.");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $this->failTo('branches_error', 'dashboard/events/branches', 'Kode golongan sudah digunakan oleh golongan lain.');
            }
            error_log('Category update error: ' . $e->getMessage());
            $this->failTo('branches_error', 'dashboard/events/branches', 'Gagal memperbarui golongan.');
        }

        $this->redirect('dashboard/events/branches');
    }

    public function deleteCategory(string $id): void
    {
        $actor = $this->requireAdmin();
        $this->assertPostAndCsrf('dashboard/events/branches');

        $catId = (int) $id;
        $target = Database::query('SELECT id, name FROM categories WHERE id = ? LIMIT 1', [$catId])->fetch();
        if (!$target) {
            $this->failTo('branches_error', 'dashboard/events/branches', 'Golongan tidak ditemukan.');
        }

        $pCount = (int) Database::query('SELECT COUNT(*) FROM participants WHERE category_id = ?', [$catId])->fetchColumn();
        $sCount = (int) Database::query('SELECT COUNT(*) FROM schedules WHERE category_id = ?', [$catId])->fetchColumn();
        if ($pCount > 0 || $sCount > 0) {
            $this->failTo('branches_error', 'dashboard/events/branches', "Golongan \"{$target['name']}\" tidak dapat dihapus karena masih digunakan peserta atau jadwal.");
        }

        Database::query('DELETE FROM categories WHERE id = ?', [$catId]);
        $this->logActivity($actor['id'], 'category.delete', 'category', $catId, "Menghapus golongan: {$target['name']}", 'danger');
        $this->setFlash('branches_success', "Golongan \"{$target['name']}\" berhasil dihapus.");
        $this->redirect('dashboard/events/branches');
    }

    private function validateCategoryInput(?string $existingRulesJson = null): array
    {
        $branchId = (int) ($_POST['branch_id'] ?? 0);
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $genderScope = trim((string) ($_POST['gender_scope'] ?? 'campuran'));
        $minAge = trim((string) ($_POST['min_age'] ?? '')) !== '' ? (int) $_POST['min_age'] : null;
        $maxAge = trim((string) ($_POST['max_age'] ?? '')) !== '' ? (int) $_POST['max_age'] : null;
        $teamSize = max(1, (int) ($_POST['team_size'] ?? 1));
        $durationPrelim = trim((string) ($_POST['duration_prelim_label'] ?? ''));
        $durationPrelim = $durationPrelim !== '' ? mb_substr($durationPrelim, 0, 40) : null;
        $durationFinal = trim((string) ($_POST['duration_final_label'] ?? ''));
        $durationFinal = $durationFinal !== '' ? mb_substr($durationFinal, 0, 40) : null;
        $drawPrelim = trim((string) ($_POST['maqra_draw_lead_minutes'] ?? ''));
        $drawPrelim = $drawPrelim !== '' ? max(0, min(10080, (int) $drawPrelim)) : null;
        $drawFinal = trim((string) ($_POST['maqra_draw_final_lead_minutes'] ?? ''));
        $drawFinal = $drawFinal !== '' ? max(0, min(10080, (int) $drawFinal)) : null;
        $rulesJson = $this->buildCategoryRulesJson($existingRulesJson);
        $displayUserId = strtolower(trim((string) ($_POST['display_userid'] ?? '')));
        $displayUserId = $displayUserId !== '' ? $displayUserId : null;
        $displayPassword = (string) ($_POST['display_password'] ?? '');
        $displayPassword = $displayPassword !== '' ? $displayPassword : null;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($displayUserId !== null && !preg_match('/^[a-z0-9._-]{3,60}$/', $displayUserId)) {
            $this->failTo('branches_error', 'dashboard/events/branches', 'User ID Layar Maqra harus 3–60 karakter (huruf, angka, titik, garis bawah, atau strip).');
        }

        if ($displayPassword !== null && strlen($displayPassword) < 4) {
            $this->failTo('branches_error', 'dashboard/events/branches', 'Password Layar Maqra minimal 4 karakter.');
        }

        if ($branchId <= 0 || $code === '' || $name === '') {
            $this->failTo('branches_error', 'dashboard/events/branches', 'Cabang, kode, dan nama golongan wajib diisi.');
        }

        if (!Database::query('SELECT 1 FROM branches WHERE id = ? LIMIT 1', [$branchId])->fetchColumn()) {
            $this->failTo('branches_error', 'dashboard/events/branches', 'Cabang yang dipilih tidak ditemukan.');
        }

        if (!in_array($genderScope, ['putra', 'putri', 'campuran'], true)) {
            $this->failTo('branches_error', 'dashboard/events/branches', 'Kategori gender tidak valid.');
        }

        if ($minAge !== null && $maxAge !== null && $maxAge < $minAge) {
            $this->failTo('branches_error', 'dashboard/events/branches', 'Batas usia maksimal tidak boleh lebih kecil dari usia minimal.');
        }

        return [
            'branch_id'                     => $branchId,
            'code'                          => mb_substr($code, 0, 32),
            'name'                          => mb_substr($name, 0, 140),
            'gender_scope'                  => $genderScope,
            'min_age'                       => $minAge,
            'max_age'                       => $maxAge,
            'team_size'                     => $teamSize,
            'duration_prelim_label'         => $durationPrelim,
            'duration_final_label'          => $durationFinal,
            'maqra_draw_lead_minutes'       => $drawPrelim,
            'maqra_draw_final_lead_minutes' => $drawFinal,
            'rules_json'                    => $rulesJson,
            'display_userid'                => $displayUserId,
            'display_password'              => $displayPassword,
            'is_active'                     => $isActive,
        ];
    }

    private function normalizeSignalType(?string $type): string
    {
        $trimmed = trim((string) $type);
        return isset(self::SIGNAL_TYPES[$trimmed]) ? $trimmed : 'lamp';
    }

    private function buildBranchRulesJson(?string $existingJson = null): ?string
    {
        $rules = [];
        if ($existingJson) {
            $decoded = json_decode($existingJson, true);
            if (is_array($decoded)) {
                $rules = $decoded;
            }
        }

        $lampCues = [];
        foreach (['hijau', 'kuning', 'merah'] as $color) {
            $val = trim((string) ($_POST["lamp_{$color}"] ?? ''));
            if ($val !== '') {
                $lampCues[$color] = $val;
            }
        }
        if (!empty($lampCues)) {
            $rules['lamp_cues'] = $lampCues;
        } else {
            unset($rules['lamp_cues']);
        }

        $bellCues = [];
        foreach (['1x', '2x', '3x', '4x'] as $key) {
            $val = trim((string) ($_POST["bell_{$key}"] ?? ''));
            if ($val !== '') {
                $bellCues[$key] = $val;
            }
        }
        if (!empty($bellCues)) {
            $rules['bell_cues'] = $bellCues;
        } else {
            unset($rules['bell_cues']);
        }

        $maqraDraw = trim((string) ($_POST['maqra_draw_note'] ?? ''));
        if ($maqraDraw !== '') {
            $rules['maqra_draw'] = $maqraDraw;
        } else {
            unset($rules['maqra_draw']);
        }

        $notes = trim((string) ($_POST['rules_notes'] ?? ''));
        if ($notes !== '') {
            $rules['notes'] = $notes;
        } else {
            unset($rules['notes']);
        }

        return !empty($rules) ? json_encode($rules, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
    }

    private function buildCategoryRulesJson(?string $existingJson = null): ?string
    {
        $rules = [];
        if ($existingJson) {
            $decoded = json_decode($existingJson, true);
            if (is_array($decoded)) {
                $rules = $decoded;
            }
        }

        $fields = [
            'rule_questions' => 'questions',
            'rule_roles'     => 'roles',
            'rule_timers'    => 'timers',
            'rule_spec'      => 'spec',
            'rule_notes'     => 'notes',
        ];
        foreach ($fields as $postKey => $jsonKey) {
            $val = trim((string) ($_POST[$postKey] ?? ''));
            if ($val !== '') {
                $rules[$jsonKey] = $val;
            } else {
                unset($rules[$jsonKey]);
            }
        }

        return !empty($rules) ? json_encode($rules, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
    }
}

