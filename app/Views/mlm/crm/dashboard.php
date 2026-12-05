<?php
$monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
$shortMonths = array_map(static fn ($name) => substr($name, 0, 3), $monthNames);
$monthlyTotals = array_map('array_sum', $leadDays);
$peak = max(1, max($monthlyTotals));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CRM dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
    <style>
        .workspace-crm .page-heading { margin-bottom: 14px; }
        .workspace-crm .page-heading h1 { font-weight: 500; }
        .crm-calendar td, .crm-calendar th { padding: 6px 8px; text-align: center; white-space: nowrap; }
        .crm-calendar th[scope="row"] { text-align: left; }
        .crm-calendar .has-records { background: #c8eaf1; color: #164a62; font-weight: 500; }
        .workspace-crm .page-content > .card,
        .workspace-crm .crm-metrics .card { border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 5px 18px rgb(31 41 55 / 8%); }
        .workspace-crm .page-content > .card { margin-bottom: 18px; overflow: hidden; }
        .workspace-crm .page-content > .card .card-header { display:flex; align-items:center; justify-content:space-between; min-height:58px; background:#fff; border-bottom:1px solid #e5e7eb; }
        .workspace-crm .page-content > .card .card-header h2 { font-size:1.12rem; font-weight:500; }
        .workspace-crm .crm-metrics .card { min-height:128px; border:0; color:#fff; }
        .workspace-crm .crm-metrics .bg-voilet { background:#8500bd; }
        .workspace-crm .crm-metrics .bg-primary-blue { background:#285edb; }
        .workspace-crm .crm-metrics .bg-rose { background:#f50079; }
        .workspace-crm .crm-metrics .bg-sunset { background:#ff8900; }
        .workspace-crm .crm-metrics h2 { font-size:2rem; font-weight:500; }
        .workspace-crm .crm-metrics p { font-weight:400; }
        .workspace-crm .crm-shortcuts .btn { border-radius:5px; font-weight:400; }
        .workspace-crm .crm-calendar thead th { background:#f2f3f5; }
        .workspace-crm .crm-calendar tbody tr:nth-child(odd) { background:#f5f5f5; }
        .workspace-crm .crm-calendar td:last-child, .workspace-crm .crm-calendar th:last-child { background:#252a2e; color:#fff; }
        .workspace-crm .crm-calendar td.has-records:last-child { background:#252a2e; color:#fff; }
        .workspace-crm .crm-calendar .has-records { box-shadow:inset 0 0 0 1px rgb(255 255 255 / 35%); }
        body[data-theme="dark"] .workspace-crm .page-content > .card .card-header { background:#1b2636; color:#e7edf7; border-color:#374357; }
        body[data-theme="dark"] .workspace-crm .crm-metrics .bg-voilet { background:#8500bd; color:#fff; }
        body[data-theme="dark"] .workspace-crm .crm-metrics .bg-primary-blue { background:#285edb; color:#fff; }
        body[data-theme="dark"] .workspace-crm .crm-metrics .bg-rose { background:#f50079; color:#fff; }
        body[data-theme="dark"] .workspace-crm .crm-metrics .bg-sunset { background:#ff8900; color:#fff; }
        body[data-theme="dark"] .workspace-crm .crm-calendar .has-records:not(:last-child) { background:#245365; color:#e5f9ff; }
        .crm-chart { display: grid; grid-template-columns: repeat(12, minmax(42px, 1fr)); gap: 8px; min-width: 620px; }
        .crm-chart-month { display: grid; grid-template-rows: 125px auto; text-align: center; align-items: end; }
        .crm-chart-bar { height: 100%; display: flex; flex-direction: column; justify-content: end; gap: 3px; }
        .crm-chart-bar span { display: block; background: #3467d6; border-radius: 6px 6px 0 0; margin-inline: auto; width: min(75%, 42px); }
        @media (max-width: 760px) {
            .workspace-crm .page-heading { align-items:flex-start; flex-direction:column; }
            .workspace-crm .page-heading form { width:100%; }
            .workspace-crm .page-heading form label { flex:1; }
            .workspace-crm .crm-metrics .col-12 { margin-bottom:10px; }
        }
    </style>
</head>
<body>
<div class="wrapper syndash-workspace workspace-crm">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company') + ['screen' => 'crm-dashboard']) ?>
    <div class="page-wrapper">
        <main class="page-content">
            <?= view('mlm/shared/navigation/module_tabs', compact('account') + ['screen' => 'crm-dashboard']) ?>
            <div class="page-heading">
                <div><h1>CRM dashboard</h1><p class="muted">See your leads and who to contact next.</p></div>
                <form method="get" action="<?= esc(site_url('mlm/crm/dashboard'), 'attr') ?>" class="d-flex align-items-end gap-2">
                    <label class="mb-0">Report year<input type="number" name="year" min="2000" max="<?= $currentYear + 1 ?>" value="<?= $year ?>" required></label>
                    <button class="btn btn-primary">Apply</button>
                </form>
            </div>
            <div class="crm-metrics"><?= view('mlm/shared/syndash_cards', compact('metrics')) ?></div>
            <section class="card radius-15" id="lead-status" style="scroll-margin-top: 90px">
                <div class="card-header"><h2>Lead status</h2></div>
                <div class="card-body d-flex flex-wrap gap-2">
                    <?php foreach ($statuses as $key => $name): ?>
                        <a class="btn btn-outline-primary" href="<?= esc(site_url('mlm/crm') . '?status=' . $key, 'attr') ?>"><?= esc($name) ?> <strong><?= (int) ($statusTotals[$key] ?? 0) ?></strong></a>
                    <?php endforeach ?>
                </div>
            </section>
            <section class="card radius-15">
                <div class="card-header"><h2>Next follow-ups</h2></div>
                <div class="table-responsive">
                    <table class="directory">
                        <thead><tr><th scope="col">Lead</th><th scope="col">Status</th><th scope="col">Follow-up date</th></tr></thead>
                        <tbody>
                        <?php foreach ($upcoming as $lead): ?>
                            <tr><td><a href="<?= esc(site_url('mlm/crm/' . $lead['id']), 'attr') ?>#lead-form"><?= esc($lead['name']) ?></a></td>
                                <td><?= esc($statuses[$lead['status']]) ?></td><td><?= esc($lead['follow_up']) ?></td></tr>
                        <?php endforeach ?>
                        <?php if ($upcoming === []): ?><tr><td colspan="3">No follow-ups scheduled.</td></tr><?php endif ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <?php foreach (['Leads by day' => $leadDays, 'Open follow-ups by day' => $followUpDays] as $report => $months): ?>
                <section class="card radius-15">
                    <div class="card-header"><h2><?= $year ?> <?= esc($report) ?></h2></div>
                    <div class="table-responsive">
                        <table class="directory crm-calendar">
                            <thead><tr><th scope="col">Month / Day</th>
                                <?php for ($day = 1; $day <= 31; $day++): ?><th scope="col"><?= $day ?></th><?php endfor ?>
                                <th scope="col">Total</th></tr></thead>
                            <tbody>
                                <?php foreach ($months as $month => $days): ?><tr>
                                    <th scope="row"><?= $monthNames[$month - 1] ?></th>
                                    <?php for ($day = 1; $day <= 31; $day++): ?>
                                        <td <?= isset($days[$day]) ? 'class="has-records"' : '' ?>><?= $days[$day] ?? '–' ?></td>
                                    <?php endfor ?>
                                    <td><strong><?= array_sum($days) ?></strong></td>
                                </tr><?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endforeach ?>
            <?php foreach (['Leads by product or service' => $products, 'Leads by source' => $sources] as $report => $groups): ?>
                <section class="card radius-15" id="<?= $report === 'Leads by product or service' ? 'product-leads' : 'source-leads' ?>">
                    <div class="card-header"><h2><?= $year ?> <?= esc($report) ?></h2></div>
                    <div class="table-responsive">
                        <table class="directory crm-calendar">
                            <thead><tr><th scope="col">Group</th>
                                <?php foreach ($shortMonths as $name): ?><th scope="col"><?= $name ?></th><?php endforeach ?>
                                <th scope="col">Total</th></tr></thead>
                            <tbody>
                                <?php foreach ($groups as $group => $months): ?><tr>
                                    <th scope="row"><?= esc((string) $group) ?></th>
                                    <?php for ($month = 1; $month <= 12; $month++): ?><td><?= $months[$month] ?? 0 ?></td><?php endfor ?>
                                    <td><?= array_sum($months) ?></td>
                                </tr><?php endforeach ?>
                                <?php if ($groups === []): ?><tr><td colspan="14">No dated leads for this year.</td></tr><?php endif ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endforeach ?>
            <section class="card radius-15">
                <div class="card-header"><h2><?= $year ?> monthly lead summary</h2></div>
                <div class="table-responsive p-3">
                    <div class="crm-chart" aria-label="Monthly lead count">
                        <?php foreach ($monthlyTotals as $month => $total): ?>
                            <div class="crm-chart-month">
                                <div class="crm-chart-bar"><?= $total ?><span aria-hidden="true" style="height: <?= $total === 0 ? 0 : max(3, (int) ($total * 100 / $peak)) ?>px"></span></div>
                                <small><?= $shortMonths[$month - 1] ?></small>
                            </div>
                        <?php endforeach ?>
                    </div>
                </div>
            </section>
        </main>
    </div>
</div>
</body>
</html>
