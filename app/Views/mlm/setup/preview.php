<?php
// Hinglish view guide: delegated login ka assigned module preview; Website editor par direct redirect hota hai.
$config = config('MlmModules');
$colors = $config->colors();
$link = static fn ($module = '', $page = '') => esc(site_url('mlm/demo'
    . ($module === '' ? '' : '/' . $module) . ($page === '' ? '' : '/' . $page)), 'attr');
$isDashboard = $module !== null && array_key_first($navigation[$module]) === $page;
$singleModule = count($navigation) === 1;
$workspaceName = ($company['brand_name'] ?? '') ?: ($company['name'] ?? 'Company workspace');
$title = $module === null ? $workspaceName : ($isDashboard ? $module . ' dashboard' : $navigation[$module][$page][0]);
$accent = $colors[$module ?? 'Home'];
$section = array_column($config->sections, 1, 0)[$module ?? ''] ?? [];
$sampleRows = match ($module) {
    'CRM' => [['Northstar enquiry', 'New', 'Website'], ['Willow Services', 'Qualified', 'Referral'], ['Oakline Studio', 'Won', 'Walk-in']],
    'MLM' => [['Sample Starter Kit', 'Confirmed', '₹1,000'], ['Sample Wellness Pack', 'Pending', '₹750'], ['Sample Essentials', 'Returned', '₹500']],
    'LMS' => [['Web Design Fundamentals', 'Active', '12 enrolments'], ['Business Analytics', 'Active', '8 enrolments'], ['Excel Basics', 'Completed', '16 enrolments']],
    'Inventory' => [['Starter Kit', 'In stock', 'Main warehouse'], ['Shipping Box', 'In stock', 'Dispatch bay'], ['Display Stand', 'Low stock', 'Main warehouse']],
    'HRMS' => [['Aditi Sharma', 'Active', 'Operations'], ['Rahul Mehta', 'Active', 'Sales'], ['Maya Rao', 'Active', 'Support']],
    'Website' => [['Spring collection', 'Published', 'Home page'], ['Course catalogue', 'Draft', 'Courses'], ['Contact banner', 'Published', 'Contact']],
    'ECom' => [['Starter Kit', 'Active', '₹1,000'], ['Travel Pack', 'Active', '₹750'], ['Gift Set', 'Draft', '₹500']],
    'Visit' => [['Northstar outlet', 'Scheduled', 'Field sales'], ['Oakline warehouse', 'Completed', 'Stock check'], ['Willow branch', 'Scheduled', 'Follow-up']],
    'Master' => [['Northstar Retail', 'Active', 'Retail'], ['Willow Services', 'Active', 'Services'], ['Oakline Studio', 'Active', 'Design']],
    default => [],
};
$statusCounts = array_count_values(array_map(static fn ($row) => (string) ($row[1] ?? 'Other'), $sampleRows));
$statusLookup = array_change_key_case($statusCounts, CASE_LOWER);
$dashboardMetrics = [
    'Total records' => count($sampleRows),
    'Active / published' => array_sum(array_intersect_key($statusLookup, array_flip(['active', 'published', 'completed', 'confirmed', 'won', 'in stock']))),
    'Pending / draft' => array_sum(array_intersect_key($statusLookup, array_flip(['pending', 'draft', 'new', 'low stock', 'scheduled']))),
    'Pages' => count($navigation[$module ?? array_key_first($navigation)] ?? []),
];
$chartPalette = ['#6639b7', '#2864d7', '#11877f', '#c03b78', '#d47a18', '#596579'];
$chartMax = max($statusCounts ?: [1]);
$chartStops = [];
$chartOffset = 0;
$chartTotal = max(1, array_sum($statusCounts));
foreach ($statusCounts as $index => $count) {
    $nextOffset = $chartOffset + ($count / $chartTotal * 100);
    $chartStops[] = $chartPalette[count($chartStops) % count($chartPalette)] . ' ' . $chartOffset . '% ' . $nextOffset . '%';
    $chartOffset = $nextOffset;
}
$donutBackground = implode(', ', $chartStops);
$recentLabel = match ($module) { 'CRM' => 'Recent leads', 'MLM', 'ECom' => 'Sample sales', 'LMS' => 'Sample courses', default => 'Sample records' };
$sampleHeaders = match ($module) { 'CRM' => ['Lead', 'Status', 'Source'], 'MLM', 'ECom' => ['Product', 'Status', 'Amount'], 'LMS' => ['Course', 'Status', 'Enrolments'], default => ['Name', 'Status', 'Details'] };
if (! $isDashboard && isset($section[$page])) {
    $sampleHeaders = ['Name', 'Status'];
    $record = [$section[$page][0] . ' example', 'Active'];
    foreach (array_slice($section[$page], 1) as $field) {
        [$label, $format] = explode('|', $field, 2);
        $sampleHeaders[] = $label;
        $record[] = match ($format) {
            'email' => 'sample@example.test', 'url' => 'https://example.test/sample',
            'tel' => '+91 90000 00000', 'date' => '2026-12-01', 'time' => '09:00',
            'number' => '25', 'textarea' => 'Sample notes for this record',
            default => 'Sample ' . strtolower($label),
        };
    }
    $sampleRows = [$record];
} elseif (! $isDashboard && $module === 'MLM') {
    [$sampleHeaders, $sampleRows] = match ($page) {
        'members' => [['Member', 'Status', 'Sponsor'], [['Aarav Sharma', 'Active', 'Isha Mehta'], ['Isha Mehta', 'Active', '—']]],
        'network', 'placement' => [['Member', 'Sponsor', 'Position'], [['Aarav Sharma', 'Isha Mehta', 'Left'], ['Maya Rao', 'Isha Mehta', 'Right']]],
        'earnings' => [['Member', 'Reason', 'Commission'], [['Aarav Sharma', 'Personal sale', '₹100'], ['Isha Mehta', 'Sponsor level 1', '₹50']]],
        'payouts' => [['Member', 'Status', 'Amount'], [['Aarav Sharma', 'Requested', '₹100'], ['Isha Mehta', 'Paid', '₹50']]],
        default => [$sampleHeaders, $sampleRows],
    };
} elseif (! $isDashboard && $module === 'CRM' && $page === 'products') {
    $sampleHeaders = ['Product', 'Status', 'Price'];
    $sampleRows = [['Starter Kit', 'Active', '₹1,000'], ['Travel Pack', 'Active', '₹750']];
} elseif (! $isDashboard && $module === 'CRM' && $page === 'lead-status') {
    $sampleHeaders = ['Lead status', 'Sample count'];
    $sampleRows = [['New', '1'], ['Qualified', '1'], ['Won', '1']];
}
$tableHeaders = $sampleHeaders;
$tableRows = $sampleRows;
if (is_array($liveRecords)) {
    $tableHeaders = array_column($liveFields, 1);
    $tableRows = array_map(static fn ($record) => array_map(
        static fn ($column) => (string) (($record[$column] ?? '') !== '' ? $record[$column] : '—'),
        array_column($liveFields, 0)
    ), $liveRecords);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
    <style>
        .demo-panel { border-top: 3px solid <?= $accent ?>; width:100%; max-width:none; }
        .demo-tabs { display: flex; gap: 8px; overflow-x: auto; padding: 8px 0; }
        .demo-tabs a { flex: 0 0 auto; }
        .demo-hero { padding: 14px 0; color: #202b3c; background: transparent; max-width:none; border:0!important; box-shadow:none!important; }
        .demo-hero h1 { color: #202b3c; margin:0; }
        .demo-hero p { color: #64748b; margin: 4px 0 0; }
        .demo-filter { max-width: 520px; }
        .demo-account-header { min-height: 66px; }
        .demo-layout { display:grid; grid-template-columns: 245px minmax(0,1fr); gap:22px; align-items:start; }
        .demo-sidebar { position:sticky; top:14px; padding:12px; min-height:calc(100vh - 110px); border-radius:12px; }
        .demo-sidebar a { display:flex; padding:10px 12px; border-radius:8px; text-decoration:none; }
        .demo-sidebar a[aria-current="page"] { background:<?= $accent ?>; color:#fff; }
        .demo-content { min-width:0; }
        .demo-content .demo-tabs { padding-top:0; }
        .demo-content .demo-hero { margin-bottom:18px; }
        .demo-assigned-workspace { font-family:"Roboto",Arial,sans-serif; font-size:15px; }
        .demo-assigned-workspace .demo-hero { padding:10px 0 14px; margin-bottom:18px; border-bottom:1px solid #e7def5!important; }
        .demo-content .row > div { padding-bottom:4px; }
        .demo-content .row .card { min-height:90px; margin-bottom:10px; border-radius:12px; }
        .demo-content .row .card-body { padding:14px 16px; }
        .demo-content .row .card h2 { font-size:1.4rem; }
        .demo-content > .row { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,300px)); gap:12px; margin:0 0 14px; }
        .demo-content > .row > div { width:auto; max-width:300px; padding:0; }
        .demo-content > .row .card { margin:0; }
        .demo-content > .row .card { min-height:112px; overflow:hidden; position:relative; }
        .demo-content > .row .card-body { position:relative; padding:18px 20px; }
        .demo-content > .row .card-body::after { content:"▦"; position:absolute; top:12px; right:14px; display:grid; place-items:center; width:38px; height:38px; border-radius:11px; background:#ffffff2b; color:#fff; font-size:21px; }
        .demo-analytics { display:grid; grid-template-columns:minmax(0,1.45fr) minmax(280px,1fr); gap:18px; width:100%; margin:0 0 18px; }
        .demo-analytics-panel { min-width:0; padding:18px 20px; border:1px solid #e4eaf2; border-radius:14px; background:#fff; box-shadow:0 3px 14px #182a440d; }
        .demo-analytics-panel h2 { margin:0; font-size:1.12rem; }
        .demo-analytics-panel p { margin:3px 0 14px; color:#64748b; font-size:.88rem; }
        .demo-bar-row { display:grid; grid-template-columns:minmax(110px,1fr) minmax(100px,2fr) 28px; gap:12px; align-items:center; margin:14px 0; font-size:.9rem; }
        .demo-bar-track { height:16px; overflow:hidden; border-radius:5px; background:repeating-linear-gradient(90deg,#f2f5fa 0,#f2f5fa calc(25% - 1px),#e3eaf3 calc(25% - 1px),#e3eaf3 25%); }
        .demo-bar-fill { display:block; height:100%; min-width:3px; border-radius:5px; background:var(--chart-color); }
        .demo-bar-value { text-align:right; font-weight:650; }
        .demo-share { display:flex; align-items:center; justify-content:center; min-height:185px; }
        .demo-donut { display:grid; place-items:center; width:155px; aspect-ratio:1; border-radius:50%; background:conic-gradient(<?= $donutBackground ?>); }
        .demo-donut::after { content:""; width:88px; aspect-ratio:1; border-radius:50%; background:#fff; }
        .demo-legend { display:grid; gap:7px; margin:8px 0 0; padding:0; list-style:none; font-size:.88rem; }
        .demo-legend li { display:flex; align-items:center; gap:8px; }
        .demo-legend-swatch { width:10px; height:10px; flex:none; border-radius:50%; background:var(--chart-color); }
        .demo-assigned-workspace .top-header { position:fixed; top:0; left:0; right:0; z-index:15; }
        .demo-assigned-workspace .top-header .sidebar-header { flex:0 0 295px; }
        .demo-assigned-workspace .page-wrapper,
        .demo-assigned-workspace:has(.syndash-modules) .page-wrapper { margin:70px 0 0!important; padding:0; }
        .demo-assigned-workspace .page-content { width:100%; max-width:none; margin-inline:0; padding:0 32px 28px; font-family:inherit; }
        .demo-assigned-workspace .workspace-tab-bar { margin-inline:-32px; padding-inline:32px; }
        @media(max-width:800px) { .demo-layout { grid-template-columns:1fr; } .demo-sidebar { position:static; display:flex; overflow:auto; gap:6px; } .demo-sidebar a { flex:0 0 auto; } }
        @media(max-width:800px) {
            .demo-assigned-workspace .top-header .sidebar-header { flex-basis:auto; }
            .demo-assigned-workspace .page-wrapper,
            .demo-assigned-workspace:has(.syndash-modules) .page-wrapper { margin:70px 0 0!important; }
            .demo-assigned-workspace .page-content { width:100%; padding:0 16px 18px; }
            .demo-assigned-workspace .workspace-tab-bar { margin-inline:-16px; padding-inline:16px; }
            .demo-content > .row { grid-template-columns:repeat(auto-fill,minmax(170px,1fr)); }
            .demo-content > .row > div { max-width:none; }
            .demo-panel { width:100%; }
            .demo-analytics { grid-template-columns:1fr; }
        }
        @container workspace (max-width:640px) {
            .demo-assigned-workspace .page-wrapper,
            .demo-assigned-workspace:has(.syndash-modules) .page-wrapper { margin:82px 0 0!important; }
            .demo-assigned-workspace .workspace-tab-bar { margin-inline:-12px; padding-inline:12px; }
        }
    </style>
</head>
<body>
<div class="wrapper syndash-workspace demo-assigned-workspace">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company') + ['screen' => 'demo', 'currentModule' => $module, 'currentPage' => $page]) ?>
    <div class="page-wrapper"><main class="page-content">
    <div class="workspace-tab-bar">
    <nav aria-label="Assigned module tabs" class="syndash-modules nav nav-tabs animated-tab-nav">
        <a class="nav-link<?= $module === null ? ' active' : '' ?>" <?= $module === null ? 'aria-current="page"' : '' ?> style="--tab-color:#603ab2" href="<?= esc(site_url('mlm/demo'), 'attr') ?>"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'Home']) ?><span>Home</span></a>
        <?php foreach ($navigation as $name => $pages): $firstPage = (string) array_key_first($pages); ?>
            <a class="nav-link<?= $module === $name ? ' active' : '' ?>" <?= $module === $name ? 'aria-current="page"' : '' ?> style="--tab-color:<?= $colors[$name] ?>" href="<?= esc(site_url('mlm/demo/' . rawurlencode($name) . '/' . rawurlencode($firstPage)), 'attr') ?>"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => $name]) ?><span><?= esc($name) ?></span></a>
        <?php endforeach ?>
    </nav>
    <?php if ($module !== null): ?>
        <nav aria-label="<?= esc($module, 'attr') ?> pages" class="module-shortcuts animated-tab-nav" style="--module-color:<?= $accent ?>">
            <?php foreach ($navigation[$module] as $key => [$label]): ?>
                <a class="btn btn-sm <?= $page === $key ? 'btn-primary' : 'btn-outline-primary' ?>" <?= $page === $key ? 'aria-current="page"' : '' ?> href="<?= $link($module, $key) ?>"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => $key]) ?><span><?= esc($label) ?></span></a>
            <?php endforeach ?>
            <span class="tab-indicator" aria-hidden="true" hidden></span>
        </nav>
    <?php endif ?>
    </div>
    <script>
        (() => {
            const bar = document.currentScript.previousElementSibling;
            const content = bar.parentElement;
            const measure = () => content.style.setProperty('--workspace-tabs-height', bar.offsetHeight + 'px');
            measure();
            new ResizeObserver(measure).observe(bar);
        })();
    </script>
    <div class="demo-content">
        <?php if ($module === null): ?>
            <div class="home-directory">
                <?php foreach ($navigation as $name => $pages): $firstPage = (string) array_key_first($pages); ?>
                    <section class="home-module" data-module="<?= esc($name, 'attr') ?>" style="--module-color:<?= $colors[$name] ?>">
                        <div class="home-module-header">
                            <h2><?= view('mlm/shared/icons/workspace_icon', ['iconName' => $name]) ?><?= esc($name) ?></h2>
                            <a href="<?= $link($name, $firstPage) ?>" aria-label="<?= esc('Open ' . $name . ' dashboard', 'attr') ?>">Open dashboard <span aria-hidden="true">↗</span></a>
                        </div>
                        <div class="module-tiles home-module-tiles">
                            <?php foreach ($pages as $key => [$label]): $isModuleDashboard = in_array($key, ['dashboard', 'overview', 'crm-dashboard'], true); ?>
                                <a class="module-tile<?= $isModuleDashboard ? ' module-tile-dashboard' : '' ?>" href="<?= $link($name, $key) ?>">
                                    <span class="home-tile-icon"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => $key]) ?></span>
                                    <?= esc($label === 'Dashboard' ? $name . ' dashboard' : $label) ?>
                                </a>
                            <?php endforeach ?>
                        </div>
                    </section>
                <?php endforeach ?>
            </div>
        <?php else: ?>
            <section class="card radius-15 demo-hero"><h1><?= esc($title) ?></h1></section>
            <?php if ($isDashboard): ?>
                <?= view('mlm/shared/syndash_cards', ['metrics' => $dashboardMetrics]) ?>
                <section class="demo-analytics" aria-label="Dashboard charts">
                    <div class="demo-analytics-panel">
                        <h2>Activity by Category</h2><p><?= count($sampleRows) ?> sample records</p>
                        <?php foreach ($statusCounts as $index => $count): ?>
                            <div class="demo-bar-row">
                                <span><?= esc($index) ?></span>
                                <span class="demo-bar-track"><span class="demo-bar-fill" style="--chart-color:<?= $chartPalette[array_search($index, array_keys($statusCounts), true) % count($chartPalette)] ?>;width:<?= round($count / $chartMax * 100) ?>%"></span></span>
                                <span class="demo-bar-value"><?= (int) $count ?></span>
                            </div>
                        <?php endforeach ?>
                    </div>
                    <div class="demo-analytics-panel">
                        <h2>Share by Category</h2><p><?= $chartTotal ?> total records</p>
                        <div class="demo-share"><div class="demo-donut" role="img" aria-label="Sample record status distribution"></div></div>
                        <ul class="demo-legend">
                            <?php foreach ($statusCounts as $index => $count): $colorIndex = array_search($index, array_keys($statusCounts), true) % count($chartPalette); ?>
                                <li><span class="demo-legend-swatch" style="--chart-color:<?= $chartPalette[$colorIndex] ?>"></span><span><?= esc($index) ?></span><strong class="ms-auto"><?= number_format($count / $chartTotal * 100, 1) ?>%</strong></li>
                            <?php endforeach ?>
                        </ul>
                    </div>
                </section>
            <?php endif ?>
            <section class="card radius-15 demo-panel">
                <div class="card-header"><h2><?= esc($isDashboard ? $recentLabel : $title) ?></h2></div>
                <div class="card-body">
                    <label class="demo-filter">Search <?= is_array($liveRecords) ? 'records' : 'sample records' ?><input type="search" id="demo-search" autocomplete="off"></label>
                    <div class="table-responsive"><table class="directory">
                        <thead><tr><?php foreach ($tableHeaders as $heading): ?><th scope="col"><?= esc($heading) ?></th><?php endforeach ?></tr></thead>
                        <tbody>
                        <?php foreach ($tableRows as $row): ?><tr data-demo-row>
                            <?php foreach ($row as $value): ?><td><?= esc($value) ?></td><?php endforeach ?>
                        </tr><?php endforeach ?>
                        <?php if (is_array($liveRecords) && $liveRecords === []): ?><tr><td colspan="<?= max(1, count($tableHeaders)) ?>" class="text-center muted">No records found for this page.</td></tr><?php endif ?>
                        </tbody>
                    </table></div>
                    <p id="demo-empty" class="muted mb-0" role="status" hidden>No matching records found.</p>
                </div>
            </section>
        <?php endif ?>
      </div>
    </main></div>
</div>
<?php if ($module !== null): ?>
<script>
    const records = [...document.querySelectorAll('[data-demo-row]')];
    document.querySelector('#demo-search').addEventListener('input', event => {
        const query = event.target.value.trim().toLowerCase();
        records.forEach(row => { row.hidden = !row.textContent.toLowerCase().includes(query); });
        document.querySelector('#demo-empty').hidden = records.some(row => !row.hidden);
    });
</script>
<?php endif ?>
</body>
</html>
