<?php

class Dashboard extends Controller
{
    public function index(): void
    {
        $authUser = $this->requireAuth('auth');

        $user = [
            'id'        => (int) ($authUser['sub'] ?? 0),
            'name'      => (string) ($authUser['name'] ?? 'Administrator'),
            'role'      => (string) ($authUser['role'] ?? 'Admin'),
            'role_slug' => (string) ($authUser['role_slug'] ?? ''),
            'username'  => (string) ($authUser['username'] ?? ''),
        ];

        $totalParticipants = 0;
        $pendingCount = 0;
        $totalRegions = 0;
        $totalCategories = 0;
        $totalUsers = 0;
        $activeUsers = 0;
        $recentParticipants = [];
        $branchProgress = [];
        $activities = [];

        $statusMap = [
            'verified' => ['Terverifikasi', 'success'],
            'pending'  => ['Menunggu', 'warning'],
            'revision' => ['Perlu Revisi', 'danger'],
            'rejected' => ['Ditolak', 'danger'],
        ];

        try {
            $totalParticipants = (int) Database::query(
                'SELECT COUNT(*) FROM participants WHERE deleted_at IS NULL'
            )->fetchColumn();

            $pendingCount = (int) Database::query(
                "SELECT COUNT(*) FROM participants WHERE deleted_at IS NULL AND status = 'pending'"
            )->fetchColumn();

            $totalRegions = (int) Database::query(
                'SELECT COUNT(*) FROM regions WHERE is_active = 1'
            )->fetchColumn();

            $totalCategories = (int) Database::query(
                'SELECT COUNT(*) FROM categories WHERE is_active = 1'
            )->fetchColumn();

            $userCounts = Database::query(
                'SELECT COUNT(*) AS total, COALESCE(SUM(is_active = 1), 0) AS active FROM users'
            )->fetch();
            $totalUsers = (int) ($userCounts['total'] ?? 0);
            $activeUsers = (int) ($userCounts['active'] ?? 0);

            $rows = Database::query(
                'SELECT p.registration_code, p.full_name, p.status, p.created_at,
                        r.name AS region_name, b.name AS branch_name, c.name AS category_name
                 FROM participants p
                 INNER JOIN regions r ON r.id = p.region_id
                 INNER JOIN categories c ON c.id = p.category_id
                 INNER JOIN branches b ON b.id = c.branch_id
                 WHERE p.deleted_at IS NULL
                 ORDER BY p.created_at DESC
                 LIMIT 8'
            )->fetchAll();

            foreach ($rows as $row) {
                [$label, $badge] = $statusMap[$row['status']] ?? [$row['status'], 'primary'];
                $recentParticipants[] = [
                    'code'   => $row['registration_code'],
                    'name'   => $row['full_name'],
                    'region' => $row['region_name'],
                    'branch' => $row['branch_name'] . ' - ' . $row['category_name'],
                    'date'   => date('d M Y', strtotime($row['created_at'])),
                    'status' => $label,
                    'badge'  => $badge,
                ];
            }

            $branchRows = Database::query(
                "SELECT b.name,
                        COUNT(p.id) AS total,
                        COALESCE(SUM(p.status = 'verified'), 0) AS verified
                 FROM branches b
                 LEFT JOIN categories c ON c.branch_id = b.id
                 LEFT JOIN participants p ON p.category_id = c.id AND p.deleted_at IS NULL
                 WHERE b.is_active = 1
                 GROUP BY b.id, b.name, b.sort_order
                 ORDER BY b.sort_order ASC
                 LIMIT 6"
            )->fetchAll();

            foreach ($branchRows as $b) {
                $branchProgress[] = [
                    'name'     => $b['name'],
                    'verified' => (int) $b['verified'],
                    'total'    => (int) $b['total'],
                ];
            }

            $logRows = Database::query(
                'SELECT description, tone, created_at
                 FROM activity_logs
                 ORDER BY created_at DESC, id DESC
                 LIMIT 5'
            )->fetchAll();

            foreach ($logRows as $log) {
                $dot = in_array($log['tone'], ['success', 'warning', 'danger', 'primary'], true)
                    ? $log['tone']
                    : 'primary';
                $activities[] = [
                    'text' => $log['description'],
                    'time' => date('d M Y, H:i', strtotime($log['created_at'])),
                    'dot'  => $dot,
                ];
            }
        } catch (\Throwable $e) {
            error_log('Dashboard query error: ' . $e->getMessage());
        }

        $this->render('dashboard', [
            'pageTitle'          => 'Admin Dashboard | E-Musabaqah',
            'appName'            => 'E-Musabaqah',
            'region'             => 'LPTQ Provinsi Sulawesi Tengah',
            'activeMenu'         => 'dashboard',
            'topbarTitle'        => 'Dashboard Admin',
            'pendingCount'       => $pendingCount,
            'user'               => $user,
            'stats'              => [
                [
                    'label' => 'Total Peserta',
                    'value' => number_format($totalParticipants),
                    'meta'  => $pendingCount . ' menunggu verifikasi',
                    'tone'  => 'success',
                    'icon'  => 'users',
                ],
                [
                    'label' => 'Kafilah / Daerah',
                    'value' => number_format($totalRegions),
                    'meta'  => 'Kab/Kota aktif',
                    'tone'  => 'primary',
                    'icon'  => 'map',
                ],
                [
                    'label' => 'Golongan Lomba',
                    'value' => number_format($totalCategories),
                    'meta'  => count($branchProgress) . ' cabang aktif',
                    'tone'  => 'warning',
                    'icon'  => 'grid',
                ],
                [
                    'label' => 'Pengguna Sistem',
                    'value' => number_format($totalUsers),
                    'meta'  => $activeUsers . ' akun aktif',
                    'tone'  => 'danger',
                    'icon'  => 'shield',
                ],
            ],
            'recentParticipants' => $recentParticipants,
            'branchProgress'     => $branchProgress,
            'activities'         => $activities,
        ]);
    }
}
