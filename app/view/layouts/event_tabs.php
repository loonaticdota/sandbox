<?php
$activeEventTab = $activeEventTab ?? 'events';
$eventTabs = [
    ['key' => 'events',    'label' => 'Daftar Event',            'icon' => 'flag',     'href' => BASEURL . 'dashboard/events'],
    ['key' => 'schedules', 'label' => 'Jadwal & Majelis',        'icon' => 'calendar', 'href' => BASEURL . 'dashboard/events/schedules'],
];
$masterTabs = [
    ['key' => 'regions',   'label' => 'Master Kafilah',          'icon' => 'map',      'href' => BASEURL . 'dashboard/events/regions'],
    ['key' => 'branches',  'label' => 'Master Cabang',           'icon' => 'grid',     'href' => BASEURL . 'dashboard/events/branches'],
    ['key' => 'judges',    'label' => 'Master Dewan Hakim',      'icon' => 'award',    'href' => BASEURL . 'dashboard/events/judges'],
];
?>
<div class="panel-card p-2 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <ul class="nav nav-pills flex-nowrap overflow-auto gap-1" role="tablist">
        <?php foreach ($eventTabs as $tab): ?>
            <?php $isCurrent = $tab['key'] === $activeEventTab; ?>
            <li class="nav-item flex-shrink-0">
                <a
                    href="<?= $escape($tab['href']) ?>"
                    class="nav-link d-inline-flex align-items-center gap-2 py-2 px-3 small fw-medium <?= $isCurrent ? 'active' : 'text-secondary' ?>"
                    style="<?= $isCurrent ? 'background-color: var(--brand-emerald);' : '' ?>"
                >
                    <span class="d-inline-flex"><?= $icons[$tab['icon']] ?></span>
                    <span><?= $escape($tab['label']) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="d-flex align-items-center gap-1 flex-wrap">
        <span class="text-muted text-uppercase fw-semibold px-2" style="font-size: 0.65rem; letter-spacing: 0.06em;">Master Data:</span>
        <?php foreach ($masterTabs as $tab): ?>
            <?php $isCurrent = $tab['key'] === $activeEventTab; ?>
            <a
                href="<?= $escape($tab['href']) ?>"
                class="btn btn-sm d-inline-flex align-items-center gap-1 py-1 px-2 <?= $isCurrent ? 'btn-emerald' : 'btn-outline-secondary' ?>"
                style="font-size: 0.78rem;"
            >
                <span class="d-inline-flex"><?= $icons[$tab['icon']] ?></span>
                <span><?= $escape($tab['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
