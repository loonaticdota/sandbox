<?php
$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$icons = [
    'dashboard' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>',
    'users'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
    'shield'    => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
    'map'       => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/><line x1="8" y1="2" x2="8" y2="18"/><line x1="16" y1="6" x2="16" y2="22"/></svg>',
    'grid'      => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>',
    'clock'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
    'award'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>',
    'calendar'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
    'flag'      => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>',
    'book'      => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
    'eye'       => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
    'settings'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
    'logout'    => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
    'menu'      => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
    'bell'      => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
    'search'    => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
    'plus'      => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
    'download'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
    'edit'      => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>',
    'key'       => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>',
    'power'     => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg>',
    'check'     => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    'chevron'   => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>',
    'trash'     => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>',
];

$activeMenu = $activeMenu ?? 'dashboard';
$pendingBadge = (int) ($pendingCount ?? 0);
$activeMaqraBranch = ($activeMenu === 'maqra') ? (int) ($_GET['branch'] ?? 0) : -1;

$sidebarBranches = [];
try {
    $sidebarBranches = Database::query(
        'SELECT id, code, name FROM branches WHERE is_active = 1 ORDER BY sort_order ASC, name ASC'
    )->fetchAll();
} catch (\Throwable $e) {
    $sidebarBranches = [];
}

$maqraChildren = [];
foreach ($sidebarBranches as $sb) {
    $sbid = (int) $sb['id'];
    $maqraChildren[] = [
        'label'  => (string) $sb['name'],
        'href'   => BASEURL . 'dashboard/maqra?branch=' . $sbid,
        'active' => $activeMenu === 'maqra' && $activeMaqraBranch === $sbid,
    ];
}

$navGroups = [
    'Menu Utama' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'href' => BASEURL . 'dashboard'],
        ['key' => 'events', 'label' => 'Manajemen Event', 'icon' => 'flag', 'href' => BASEURL . 'dashboard/events'],
        ['key' => 'peserta', 'label' => 'Data Peserta', 'icon' => 'users', 'href' => BASEURL . 'dashboard/participants', 'badge' => $pendingBadge > 0 ? (string) $pendingBadge : null],
        ['key' => 'maqra', 'label' => 'Maqra', 'icon' => 'book', 'href' => BASEURL . 'dashboard/maqra', 'children' => $maqraChildren],
    ],
    'Sistem' => [
        ['key' => 'users', 'label' => 'Manajemen Pengguna', 'icon' => 'shield', 'href' => BASEURL . 'dashboard/users'],
        ['key' => 'settings', 'label' => 'Pengaturan', 'icon' => 'settings', 'href' => BASEURL . 'dashboard#pengaturan'],
        ['key' => 'logout', 'label' => 'Keluar', 'icon' => 'logout', 'href' => BASEURL . 'auth/logout', 'danger' => true],
    ],
];

$toneClasses = [
    'success' => 'bg-success-subtle text-success',
    'primary' => 'bg-primary-subtle text-primary',
    'warning' => 'bg-warning-subtle text-warning-emphasis',
    'danger'  => 'bg-danger-subtle text-danger',
    'info'    => 'bg-info-subtle text-info-emphasis',
];

$renderNav = static function (string $idPrefix = 'desktop') use ($navGroups, $icons, $escape, $appName, $region, $activeMenu): void {
    ?>
    <div class="sidebar-brand d-flex align-items-center gap-2 px-3 py-3 border-bottom border-white border-opacity-10">
        <div class="brand-mark d-flex align-items-center justify-content-center rounded-3 fw-bold">
            EM
        </div>
        <div class="lh-sm overflow-hidden">
            <div class="fw-semibold text-white text-truncate"><?= $escape($appName) ?></div>
            <div class="small text-white-50 text-truncate" style="font-size: 0.72rem;"><?= $escape($region) ?></div>
        </div>
    </div>

    <div class="px-3 py-3 flex-grow-1 overflow-auto">
        <?php foreach ($navGroups as $groupLabel => $items): ?>
            <div class="sidebar-section-label text-uppercase small fw-semibold px-2 mb-2 mt-2">
                <?= $escape($groupLabel) ?>
            </div>
            <ul class="nav flex-column gap-1 mb-3">
                <?php foreach ($items as $item): ?>
                    <?php
                    $isActive = ($item['key'] ?? '') === $activeMenu;
                    $isDanger = $item['danger'] ?? false;
                    $children = $item['children'] ?? [];
                    $linkClass = 'nav-link sidebar-link d-flex align-items-center gap-2 rounded-2 px-3 py-2';
                    if ($isActive) {
                        $linkClass .= ' active';
                    } elseif ($isDanger) {
                        $linkClass .= ' text-danger-light';
                    }
                    ?>
                    <li class="nav-item">
                        <?php if (!empty($children)): ?>
                            <?php $collapseId = "navCollapse-{$idPrefix}-" . preg_replace('/[^a-z0-9_-]/i', '', (string) $item['key']); ?>
                            <a
                                class="<?= $linkClass ?> sidebar-toggle"
                                data-bs-toggle="collapse"
                                href="#<?= $escape($collapseId) ?>"
                                role="button"
                                aria-expanded="<?= $isActive ? 'true' : 'false' ?>"
                                aria-controls="<?= $escape($collapseId) ?>"
                            >
                                <span class="d-inline-flex flex-shrink-0"><?= $icons[$item['icon']] ?></span>
                                <span class="flex-grow-1 text-truncate"><?= $escape($item['label']) ?></span>
                                <span class="d-inline-flex flex-shrink-0 sidebar-chevron"><?= $icons['chevron'] ?></span>
                            </a>
                            <div class="collapse <?= $isActive ? 'show' : '' ?>" id="<?= $escape($collapseId) ?>">
                                <ul class="nav flex-column sidebar-submenu mt-1 mb-1 ps-3 gap-1">
                                    <?php foreach ($children as $child): ?>
                                        <li class="nav-item">
                                            <a
                                                href="<?= $escape($child['href']) ?>"
                                                class="nav-link sidebar-sublink rounded-2 px-2 py-1 text-truncate <?= !empty($child['active']) ? 'active' : '' ?>"
                                            >
                                                <?= $escape($child['label']) ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php else: ?>
                            <a class="<?= $linkClass ?>" href="<?= $escape($item['href']) ?>">
                                <span class="d-inline-flex flex-shrink-0"><?= $icons[$item['icon']] ?></span>
                                <span class="flex-grow-1 text-truncate"><?= $escape($item['label']) ?></span>
                                <?php if (!empty($item['badge'])): ?>
                                    <span class="badge rounded-pill bg-warning text-dark"><?= $escape($item['badge']) ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    </div>
    <?php
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= BASEURL ?>vendor/twbs/bootstrap/dist/css/bootstrap.min.css">
    <style>
        :root {
            --sidebar-width: 264px;
            --brand-emerald: #0f5132;
            --brand-emerald-dark: #0a3622;
            --brand-accent: #198754;
            --surface-bg: #f4f6f8;
            --card-border: #e6eaee;
        }

        body {
            background-color: var(--surface-bg);
            color: #1f2937;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        .sidebar-desktop {
            width: var(--sidebar-width);
            min-height: 100vh;
            background: linear-gradient(180deg, var(--brand-emerald) 0%, var(--brand-emerald-dark) 100%);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1020;
        }

        .sidebar-offcanvas {
            width: var(--sidebar-width) !important;
            background: linear-gradient(180deg, var(--brand-emerald) 0%, var(--brand-emerald-dark) 100%);
        }

        .brand-mark {
            width: 38px;
            height: 38px;
            flex-shrink: 0;
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.22);
            font-size: 0.85rem;
            letter-spacing: 0.04em;
        }

        .sidebar-section-label {
            color: rgba(255, 255, 255, 0.45);
            font-size: 0.68rem;
            letter-spacing: 0.08em;
        }

        .sidebar-link {
            color: rgba(255, 255, 255, 0.78);
            font-size: 0.92rem;
            font-weight: 500;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .sidebar-link:hover {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.1);
        }

        .sidebar-link.active {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.18);
            box-shadow: inset 3px 0 0 #6ee7b7;
        }

        .sidebar-link.text-danger-light {
            color: #fecaca;
        }

        .sidebar-link.text-danger-light:hover {
            color: #ffffff;
            background-color: rgba(220, 53, 69, 0.25);
        }

        .sidebar-chevron {
            transition: transform 0.18s ease;
        }

        .sidebar-toggle[aria-expanded="true"] .sidebar-chevron {
            transform: rotate(180deg);
        }

        .sidebar-submenu {
            border-left: 1px solid rgba(255, 255, 255, 0.18);
            margin-left: 1.25rem;
        }

        .sidebar-sublink {
            color: rgba(255, 255, 255, 0.68);
            font-size: 0.82rem;
            font-weight: 400;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .sidebar-sublink:hover {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.08);
        }

        .sidebar-sublink.active {
            color: #6ee7b7;
            background-color: rgba(255, 255, 255, 0.12);
            font-weight: 600;
        }

        .main-wrapper {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        @media (min-width: 992px) {
            .main-wrapper {
                margin-left: var(--sidebar-width);
            }
        }

        .topbar {
            background-color: #ffffff;
            border-bottom: 1px solid var(--card-border);
            height: 68px;
        }

        .panel-card {
            background-color: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 12px;
        }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            flex-shrink: 0;
        }

        .btn-emerald {
            background-color: var(--brand-emerald);
            border-color: var(--brand-emerald);
            color: #ffffff;
        }

        .btn-emerald:hover,
        .btn-emerald:focus {
            background-color: var(--brand-emerald-dark);
            border-color: var(--brand-emerald-dark);
            color: #ffffff;
        }

        .table > :not(caption) > * > * {
            padding: 0.85rem 1rem;
        }

        .table thead th {
            font-size: 0.76rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #6b7280;
            background-color: #f9fafb;
            border-bottom: 1px solid var(--card-border);
            font-weight: 600;
        }

        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: #e6f4ec;
            color: var(--brand-emerald);
            font-weight: 600;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .notif-dot {
            width: 8px;
            height: 8px;
            top: 7px;
            right: 7px;
        }

        .activity-dot {
            width: 9px;
            height: 9px;
            margin-top: 6px;
            flex-shrink: 0;
        }

        .filter-pill.active {
            background-color: var(--brand-emerald);
            color: #ffffff;
            border-color: var(--brand-emerald);
        }

        .progress-slim {
            height: 7px;
            border-radius: 999px;
            background-color: #edf1f4;
        }

        .progress-slim .progress-bar {
            background-color: var(--brand-accent);
            border-radius: 999px;
        }

        .btn-icon {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>

    <aside class="sidebar-desktop d-none d-lg-flex flex-column">
        <?php $renderNav('desktop'); ?>
    </aside>

    <div class="offcanvas offcanvas-start sidebar-offcanvas d-lg-none" tabindex="-1" id="mobileSidebar" aria-label="Navigasi Admin">
        <div class="d-flex flex-column h-100">
            <?php $renderNav('mobile'); ?>
        </div>
    </div>

    <div class="main-wrapper">
        <header class="topbar sticky-top px-3 px-lg-4 d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
                <button class="btn btn-light border d-lg-none p-2 lh-1" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Buka menu">
                    <?= $icons['menu'] ?>
                </button>
                <div class="lh-sm text-truncate">
                    <div class="fw-semibold text-dark fs-6"><?= $escape($topbarTitle ?? 'Dashboard Admin') ?></div>
                    <div class="text-muted small d-none d-sm-block"><?= $escape($region) ?></div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light border position-relative p-2 lh-1" type="button" aria-label="Notifikasi">
                    <?= $icons['bell'] ?>
                    <?php if ($pendingBadge > 0): ?>
                        <span class="position-absolute rounded-circle bg-danger notif-dot"></span>
                    <?php endif; ?>
                </button>

                <div class="dropdown">
                    <button class="btn btn-light border d-flex align-items-center gap-2 py-1 px-2 rounded-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar-circle d-inline-flex align-items-center justify-content-center">
                            <?= $escape(strtoupper(substr($user['name'] ?? 'A', 0, 1))) ?>
                        </span>
                        <span class="d-none d-md-inline text-start lh-sm pe-1">
                            <span class="d-block small fw-semibold text-dark"><?= $escape($user['name'] ?? 'Admin') ?></span>
                            <span class="d-block text-muted" style="font-size: 0.72rem;"><?= $escape($user['role'] ?? 'Admin') ?></span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                        <li><a class="dropdown-item small" href="<?= BASEURL ?>dashboard/users">Manajemen Pengguna</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item small text-danger" href="<?= BASEURL ?>auth/logout">Keluar</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="p-3 p-lg-4 flex-grow-1">

