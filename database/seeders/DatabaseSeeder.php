<?php

return static function (PDO $pdo): void {
    // 1. Roles
    $roles = [
        ['super_admin', 'Super Admin', 'Akses penuh seluruh sistem'],
        ['admin', 'Administrator', 'Pengelolaan peserta, jadwal, dan laporan'],
        ['verifikator', 'Verifikator', 'Verifikasi berkas dan status peserta'],
        ['operator_daerah', 'Operator Daerah', 'Input dan pembaruan data kafilah daerah'],
    ];
    $roleStmt = $pdo->prepare('
        INSERT INTO `roles` (`slug`, `name`, `description`)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`)
    ');
    foreach ($roles as $r) {
        $roleStmt->execute($r);
    }

    $roleIds = $pdo->query('SELECT `slug`, `id` FROM `roles`')->fetchAll(PDO::FETCH_KEY_PAIR);

    // 2. Regions (13 Kab/Kota of Provinsi Sulawesi Tengah)
    $regions = [
        ['7271', 'Kota Palu', 'kota'],
        ['7201', 'Kab. Banggai', 'kabupaten'],
        ['7202', 'Kab. Poso', 'kabupaten'],
        ['7203', 'Kab. Donggala', 'kabupaten'],
        ['7204', 'Kab. Tolitoli', 'kabupaten'],
        ['7205', 'Kab. Buol', 'kabupaten'],
        ['7206', 'Kab. Morowali', 'kabupaten'],
        ['7207', 'Kab. Banggai Kepulauan', 'kabupaten'],
        ['7208', 'Kab. Parigi Moutong', 'kabupaten'],
        ['7209', 'Kab. Tojo Una-Una', 'kabupaten'],
        ['7210', 'Kab. Sigi', 'kabupaten'],
        ['7211', 'Kab. Banggai Laut', 'kabupaten'],
        ['7212', 'Kab. Morowali Utara', 'kabupaten'],
    ];
    $regionStmt = $pdo->prepare('
        INSERT INTO `regions` (`code`, `name`, `type`)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `type` = VALUES(`type`)
    ');
    foreach ($regions as $reg) {
        $regionStmt->execute($reg);
    }

    $regionIds = $pdo->query('SELECT `code`, `id` FROM `regions`')->fetchAll(PDO::FETCH_KEY_PAIR);

    // 3. Default Admin User (admin / admin123)
    $adminStmt = $pdo->prepare('
        INSERT INTO `users` (`role_id`, `region_id`, `username`, `email`, `full_name`, `password_hash`, `is_active`)
        VALUES (?, NULL, ?, ?, ?, ?, 1)
        ON DUPLICATE KEY UPDATE `role_id` = VALUES(`role_id`), `full_name` = VALUES(`full_name`)
    ');
    $adminStmt->execute([
        $roleIds['super_admin'],
        'admin',
        'admin@emtq.local',
        'Administrator',
        '$2y$10$Ai/GI3Nya3tiHOdZ37X3L.PdCFcvFR1Ie0xNPGHZOE9t0CJC2jSa2',
    ]);
    $adminId = (int) $pdo->query("SELECT `id` FROM `users` WHERE `username` = 'admin'")->fetchColumn();

    // 4. Default Event
    $eventStmt = $pdo->prepare('
        INSERT INTO `events` (`slug`, `name`, `host_region_id`, `year`, `starts_on`, `ends_on`, `status`)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `status` = VALUES(`status`)
    ');
    $eventStmt->execute([
        'mtq-sulteng-2026',
        'MTQ Provinsi Sulawesi Tengah 2026',
        $regionIds['7271'],
        2026,
        '2026-12-20',
        '2026-12-28',
        'registration',
    ]);
    $eventId = (int) $pdo->query("SELECT `id` FROM `events` WHERE `slug` = 'mtq-sulteng-2026'")->fetchColumn();

    // 5. Official MTQ Branches (+ KTIQ)
    $branches = [
        [
            'TIL',
            'Seni Baca Al-Qur\'an (Tilawah)',
            'mushaf_page',
            2,
            30,
            'lamp_and_bell',
            1,
            [
                'rounds' => ['Penyisihan', 'Final'],
                'lamp_cues' => ['kuning' => 'Siap / persiapan berhenti', 'hijau' => 'Mulai membaca', 'merah' => 'Berhenti'],
                'notes' => 'Bel khusus digunakan untuk golongan Tunanetra.',
            ],
        ],
        [
            'QIR',
            'Qira\'at As-Sab\'ah',
            'mushaf_page',
            2,
            30,
            'lamp',
            2,
            [
                'rounds' => ['Penyisihan', 'Final'],
                'maqra_draw' => '16 jam sebelum (Penyisihan) & 12 jam sebelum (Final)',
                'riwayat_draw_minutes' => 15,
                'notes' => 'Wajib 2 riwayat dari 1 imam qira\'at tujuh.',
            ],
        ],
        [
            'HIF',
            'Hafalan Al-Qur\'an (Tahfizh)',
            'audio_cue',
            2,
            30,
            'bell',
            3,
            [
                'rounds' => ['Penyisihan', 'Final'],
                'bell_cues' => ['2x' => 'Mulai', '1x' => 'Salah', '3x' => 'Ganti soal', '4x' => 'Selesai'],
            ],
        ],
        [
            'TAF',
            'Tafsir Al-Qur\'an',
            'question_card',
            2,
            30,
            'bell',
            4,
            [
                'rounds' => ['Penyisihan', 'Final'],
                'memorization_questions' => '4 soal hafalan (8–10 baris)',
                'grace_period_seconds' => 10,
                'notes' => 'Tanya jawab tafsir maksimal 15 menit.',
            ],
        ],
        [
            'FAH',
            'Fahmil Qur\'an (MFQ)',
            'question_card',
            3,
            30,
            'bell',
            5,
            [
                'rounds' => ['Penyisihan', 'Semifinal', 'Final'],
                'regu_questions' => '10–12 soal (nilai 100; lemparan +50 / salah -25)',
                'rebutan_questions' => '10–15 soal (+100 / -100)',
                'answer_timers_seconds' => ['ayat_faraidh' => 25, 'regu' => 10, 'rebutan_lemparan' => 5],
            ],
        ],
        [
            'SYR',
            'Syarhil Qur\'an (MSQ)',
            'theme_prompt',
            2,
            30,
            'lamp',
            6,
            [
                'rounds' => ['Penyisihan', 'Final'],
                'team_roles' => ['Qari', 'Penerjemah', 'Pensyarah'],
                'lamp_cues' => ['hijau' => '0–15 mnt', 'kuning' => '15.01 mnt', 'merah' => '19.01 mnt'],
            ],
        ],
        [
            'KHT',
            'Seni Kaligrafi Al-Qur\'an (MSKQ)',
            'theme_prompt',
            2,
            30,
            'timer_only',
            7,
            [
                'rounds' => ['Penyisihan', 'Final'],
                'notes' => 'Semua golongan berdurasi 480 menit (8 jam).',
            ],
        ],
        [
            'KTIQ',
            'Karya Tulis Ilmiah Al-Qur\'an',
            'theme_prompt',
            2,
            30,
            'timer_only',
            8,
            [
                'rounds' => ['Penyisihan', 'Final'],
            ],
        ],
    ];
    $branchStmt = $pdo->prepare('
        INSERT INTO `branches` (`code`, `name`, `maqra_display_mode`, `rounds_count`, `draw_order_minutes`, `signal_type`, `sort_order`, `rules_json`)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            `name` = VALUES(`name`),
            `maqra_display_mode` = VALUES(`maqra_display_mode`),
            `rounds_count` = VALUES(`rounds_count`),
            `draw_order_minutes` = VALUES(`draw_order_minutes`),
            `signal_type` = VALUES(`signal_type`),
            `sort_order` = VALUES(`sort_order`),
            `rules_json` = VALUES(`rules_json`)
    ');
    foreach ($branches as $b) {
        $branchStmt->execute([$b[0], $b[1], $b[2], $b[3], $b[4], $b[5], $b[6], json_encode($b[7], JSON_UNESCAPED_UNICODE)]);
    }
    $branchIds = $pdo->query('SELECT `code`, `id` FROM `branches`')->fetchAll(PDO::FETCH_KEY_PAIR);

    // 6. Official Categories (Golongan)
    // Format: [branch, code, name, gender_scope, min_age, max_age, team_size, dur_prelim, dur_final, draw_prelim_min, draw_final_min, rules_array]
    $categories = [
        // 1. Tilawah
        ['TIL', 'TIL-TRT', 'Tartil', 'campuran', null, 12, 1, '5–7 mnt', '5–7 mnt', 30, 30, ['signal' => 'Lampu kuning/hijau/merah']],
        ['TIL', 'TIL-ANK', 'Anak-anak', 'campuran', null, 14, 1, '6–8 mnt', '6–8 mnt', 30, 30, ['signal' => 'Lampu kuning/hijau/merah']],
        ['TIL', 'TIL-RMJ', 'Remaja', 'campuran', null, 24, 1, '7–9 mnt', '7–9 mnt', 30, 30, ['signal' => 'Lampu kuning/hijau/merah']],
        ['TIL', 'TIL-DWS', 'Dewasa', 'campuran', null, 40, 1, '9–10 mnt', '10–12 mnt', 30, 30, ['signal' => 'Lampu kuning/hijau/merah']],
        ['TIL', 'TIL-MTN', 'Mujawwad Tunanetra', 'campuran', null, 49, 1, '7–9 mnt', '7–9 mnt', 30, 30, ['signal' => 'Lampu + bel khusus tunanetra']],
        ['TIL', 'TIL-TTN', 'Tartil Tunanetra', 'campuran', null, 24, 1, '7–9 mnt', '7–9 mnt', 30, 30, ['signal' => 'Lampu + bel khusus tunanetra']],

        // 2. Qira'at As-Sab'ah
        ['QIR', 'QIR-MR-RMJ', 'Murattal Remaja', 'campuran', null, 24, 1, '8–10 mnt', '10–12 mnt', 960, 720, ['riwayat_draw_min' => 15, 'notes' => 'Wajib 2 riwayat dari 1 imam qira\'at tujuh']],
        ['QIR', 'QIR-MJ-RMJ', 'Mujawwad Remaja', 'campuran', null, 24, 1, '10–12 mnt', '12–15 mnt', 960, 720, ['riwayat_draw_min' => 15, 'notes' => 'Wajib 2 riwayat dari 1 imam qira\'at tujuh']],
        ['QIR', 'QIR-MR-DWS', 'Murattal Dewasa', 'campuran', null, 40, 1, '8–10 mnt', '10–12 mnt', 960, 720, ['riwayat_draw_min' => 15, 'notes' => 'Wajib 2 riwayat dari 1 imam qira\'at tujuh']],
        ['QIR', 'QIR-MJ-DWS', 'Mujawwad Dewasa', 'campuran', null, 40, 1, '10–12 mnt', '12–15 mnt', 960, 720, ['riwayat_draw_min' => 15, 'notes' => 'Wajib 2 riwayat dari 1 imam qira\'at tujuh']],

        // 3. Hafalan Al-Qur'an (Tahfizh)
        ['HIF', 'HIF-01J', '1 Juz & Tilawah', 'campuran', null, 15, 1, '6–7 mnt tilawah', '6–7 mnt tilawah', 30, 30, ['questions' => '3 soal, 5–8 baris + tilawah 6–7 mnt']],
        ['HIF', 'HIF-05J', '5 Juz & Tilawah', 'campuran', null, 20, 1, '7–8 mnt tilawah', '7–8 mnt tilawah', 30, 30, ['questions' => '3 soal, 6–10 baris + tilawah 7–8 mnt']],
        ['HIF', 'HIF-10J', '10 Juz', 'campuran', null, 22, 1, '4 soal', '4 soal', 30, 30, ['questions' => '4 soal, 12–15 baris']],
        ['HIF', 'HIF-20J', '20 Juz', 'campuran', null, 22, 1, '4 soal', '4 soal', 30, 30, ['questions' => '4 soal, 12–15 baris']],
        ['HIF', 'HIF-30J', '30 Juz', 'campuran', null, 22, 1, '4 soal', '4 soal', 30, 30, ['questions' => '4 soal, 12–15 baris']],

        // 4. Tafsir Al-Qur'an
        ['TAF', 'TAF-ARB', 'Bahasa Arab (30 Juz)', 'campuran', null, 22, 1, 'Maks. 15 mnt', 'Maks. 15 mnt', 30, 30, ['questions' => '4 soal hafalan (8–10 baris) + tanya jawab tafsir', 'grace_seconds' => 10]],
        ['TAF', 'TAF-IND', 'Bahasa Indonesia (30 Juz)', 'campuran', null, 34, 1, 'Maks. 15 mnt', 'Maks. 15 mnt', 30, 30, ['questions' => '4 soal hafalan (8–10 baris) + tanya jawab tafsir', 'grace_seconds' => 10]],
        ['TAF', 'TAF-ENG', 'Bahasa Inggris (Bertahap)', 'campuran', null, 34, 1, 'Maks. 15 mnt', 'Maks. 15 mnt', 30, 30, ['questions' => '4 soal hafalan (8–10 baris) + tanya jawab tafsir', 'grace_seconds' => 10]],

        // 5. Fahmil Qur'an (MFQ)
        ['FAH', 'FAH-REG', 'Beregu', 'campuran', null, 18, 3, '3 babak', '3 babak', 30, 30, ['regu' => '10–12 soal (100; lemparan +50/-25)', 'rebutan' => '10–15 soal (+100/-100)', 'timers' => '25 dtk ayat/faraidh, 10 dtk regu, 5 dtk rebutan/lemparan']],

        // 6. Syarhil Qur'an (MSQ)
        ['SYR', 'SYR-REG', 'Beregu', 'campuran', null, 18, 3, '15–20 mnt', '15–20 mnt', 30, 30, ['roles' => 'Qari, Penerjemah, Pensyarah', 'lamp' => 'Hijau 0–15 mnt, Kuning 15.01 mnt, Merah 19.01 mnt']],

        // 7. Seni Kaligrafi Al-Qur'an (MSKQ)
        ['KHT', 'KHT-NSK', 'Naskah', 'campuran', null, 34, 1, '480 mnt (8 jam)', '480 mnt (8 jam)', 30, 30, null],
        ['KHT', 'KHT-HMS', 'Hiasan Mushaf', 'campuran', null, 34, 1, '480 mnt (8 jam)', '480 mnt (8 jam)', 30, 30, null],
        ['KHT', 'KHT-DEK', 'Dekorasi', 'campuran', null, 34, 1, '480 mnt (8 jam)', '480 mnt (8 jam)', 30, 30, null],
        ['KHT', 'KHT-LKT', 'Lukis Kontemporer', 'campuran', null, 34, 1, '480 mnt (8 jam)', '480 mnt (8 jam)', 30, 30, null],
        ['KHT', 'KHT-DIG', 'Digital', 'campuran', null, 34, 1, '480 mnt (8 jam)', '480 mnt (8 jam)', 30, 30, ['spec' => 'A2 (420x594 mm), 300 dpi, RGB, maks. 2 baris, tanpa internet/template/Kelk']],

        // 8. KTIQ
        ['KTIQ', 'KTIQ-UM', 'Umum', 'campuran', null, 24, 1, null, null, 30, 30, null],
    ];
    $catStmt = $pdo->prepare('
        INSERT INTO `categories` (
            `branch_id`, `code`, `name`, `gender_scope`, `min_age`, `max_age`, `team_size`,
            `duration_prelim_label`, `duration_final_label`, `maqra_draw_lead_minutes`, `maqra_draw_final_lead_minutes`, `rules_json`
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            `branch_id` = VALUES(`branch_id`),
            `name` = VALUES(`name`),
            `min_age` = VALUES(`min_age`),
            `max_age` = VALUES(`max_age`),
            `team_size` = VALUES(`team_size`),
            `duration_prelim_label` = VALUES(`duration_prelim_label`),
            `duration_final_label` = VALUES(`duration_final_label`),
            `maqra_draw_lead_minutes` = VALUES(`maqra_draw_lead_minutes`),
            `maqra_draw_final_lead_minutes` = VALUES(`maqra_draw_final_lead_minutes`),
            `rules_json` = VALUES(`rules_json`)
    ');
    foreach ($categories as $c) {
        $catStmt->execute([
            $branchIds[$c[0]],
            $c[1],
            $c[2],
            $c[3],
            $c[4],
            $c[5],
            $c[6],
            $c[7],
            $c[8],
            $c[9],
            $c[10],
            $c[11] !== null ? json_encode($c[11], JSON_UNESCAPED_UNICODE) : null,
        ]);
    }
    $catIds = $pdo->query('SELECT `code`, `id` FROM `categories`')->fetchAll(PDO::FETCH_KEY_PAIR);

    // 7. Sample Participants (matches dashboard preview)
    $participants = [
        ['PST-0241', '7271', 'TIL-DWS', 'Ahmad Fauzi Hidayat', 'L', 'verified', $adminId, '2026-12-23 08:30:00'],
        ['PST-0240', '7203', 'HIF-10J', 'Siti Rahmawati', 'P', 'pending', null, null],
        ['PST-0239', '7210', 'KHT-NSK', 'Muhammad Rizki Pratama', 'L', 'verified', $adminId, '2026-12-22 15:10:00'],
        ['PST-0238', '7202', 'SYR-REG', 'Nurul Aini Safitri', 'P', 'revision', $adminId, '2026-12-22 13:45:00'],
        ['PST-0237', '7208', 'FAH-REG', 'Fadlan Akbar', 'L', 'pending', null, null],
    ];
    $pStmt = $pdo->prepare('
        INSERT INTO `participants` (`registration_code`, `event_id`, `region_id`, `category_id`, `full_name`, `gender`, `status`, `verified_by`, `verified_at`, `created_by`)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`), `status` = VALUES(`status`)
    ');
    foreach ($participants as $p) {
        $pStmt->execute([$p[0], $eventId, $regionIds[$p[1]], $catIds[$p[2]], $p[3], $p[4], $p[5], $p[6], $p[7], $adminId]);
    }

    // 8. Enable seeded categories for the default event (idempotent)
    $ecStmt = $pdo->prepare('
        INSERT IGNORE INTO `event_categories` (`event_id`, `category_id`, `is_active`)
        VALUES (?, ?, 1)
    ');
    foreach ($catIds as $cid) {
        $ecStmt->execute([$eventId, $cid]);
    }

    // 9. Attach any existing active judges to the default event if none are assigned yet
    $assignedJudgesCount = (int) $pdo->query("SELECT COUNT(*) FROM `event_judges` WHERE `event_id` = {$eventId}")->fetchColumn();
    if ($assignedJudgesCount === 0) {
        $judgeIds = $pdo->query('SELECT `id` FROM `judges` WHERE `is_active` = 1')->fetchAll(PDO::FETCH_COLUMN);
        $ejStmt = $pdo->prepare('
            INSERT IGNORE INTO `event_judges` (`event_id`, `judge_id`, `role_title`, `is_active`)
            VALUES (?, ?, ?, 1)
        ');
        foreach ($judgeIds as $jid) {
            $ejStmt->execute([$eventId, (int) $jid, 'Anggota']);
        }
    }

    // 10. Seed initial activity logs only if table is empty (keeps re-seeding idempotent)
    $existingLogs = (int) $pdo->query('SELECT COUNT(*) FROM `activity_logs`')->fetchColumn();
    if ($existingLogs === 0) {
        $logStmt = $pdo->prepare('
            INSERT INTO `activity_logs` (`user_id`, `action`, `entity_type`, `entity_id`, `description`, `tone`)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $logStmt->execute([$adminId, 'seed.init', 'event', $eventId, 'Inisialisasi database dan event MTQ Provinsi Sulawesi Tengah 2026', 'success']);
        $logStmt->execute([$adminId, 'participant.upload', 'region', $regionIds['7203'], 'Berkas peserta Kab. Donggala diunggah', 'warning']);
        $logStmt->execute([$adminId, 'participant.verify', 'region', $regionIds['7271'], 'Admin memverifikasi peserta Kota Palu', 'success']);
        $logStmt->execute([$adminId, 'participant.revision', 'region', $regionIds['7202'], '1 berkas Kab. Poso ditandai perlu revisi', 'danger']);
    }
};

