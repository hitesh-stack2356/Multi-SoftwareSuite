<?php
$screen = 'client-radar';
$unscheduled = [];
foreach ($groups['Needs a date'] as $item) {
    $unscheduled[$item['id']][] = $item;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Client Radar</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
    <style>
        .radar-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; align-items: start; }
        .radar-lane { border-top: 4px solid var(--radar-accent); overflow: hidden; }
        .radar-lane header { padding: 15px 18px; background: color-mix(in srgb, var(--radar-accent) 9%, white); color: var(--radar-accent); }
        .radar-item { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 13px 18px; border-bottom: 1px solid #e3eaf2; color: #25354b; overflow-wrap: anywhere; }
        .radar-item:hover { background: #f5f8fc; }
        .radar-item time { white-space: nowrap; color: var(--radar-accent); font-size: .85rem; }
        .radar-client { border-bottom: 1px solid #e3eaf2; }
        .radar-client summary { padding: 13px 18px; cursor: pointer; }
        .radar-client summary:hover { background: #f5f8fc; }
        .radar-client-details { padding: 0 18px 14px; }
        @media (max-width: 900px) { .radar-grid { grid-template-columns: minmax(0, 1fr); } }
    </style>
</head>
<body>
<div class="wrapper syndash-workspace">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company', 'screen')) ?>
    <div class="page-wrapper"><main class="page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account', 'screen') + ['moduleLabel' => 'Master']) ?>
        <div class="page-heading">
            <div><h1>Client Radar</h1><p class="muted mb-0">Payment instalments and client reviews that need your attention.</p></div>
            <a class="btn btn-outline-primary" href="<?= esc(site_url('mlm/modules/master/clients'), 'attr') ?>">Client list</a>
        </div>
        <div class="radar-grid">
            <?php $tones = ['Overdue' => '#a02a47', 'Next 30 days' => '#135f72', 'Needs a date' => '#81560e']; ?>
            <?php foreach ($groups as $title => $items): ?>
                <section class="card radius-15 radar-lane" style="--radar-accent:<?= $tones[$title] ?>">
                    <header class="d-flex justify-content-between align-items-center">
                        <h2><?= esc($title) ?></h2><strong><?= $title === 'Needs a date' ? count($unscheduled) : count($items) ?></strong>
                    </header>
                    <?php if ($items === []): ?><p class="muted p-3 mb-0">Nothing to follow up here.</p><?php endif ?>
                    <?php if ($title === 'Needs a date'): ?>
                        <?php foreach ($unscheduled as $clientId => $clientItems): ?>
                            <details class="radar-client">
                                <summary><strong><?= esc($clientItems[0]['client']) ?></strong></summary>
                                <div class="radar-client-details">
                                    <ul class="mb-2">
                                        <?php foreach ($clientItems as $item): ?>
                                            <li><?= esc($item['action']) ?> <span class="muted">· Date not set</span></li>
                                        <?php endforeach ?>
                                    </ul>
                                    <a class="btn btn-sm btn-outline-primary" href="<?= esc(site_url('mlm/modules/master/clients') . '?edit=' . $clientId, 'attr') ?>">Set dates</a>
                                </div>
                            </details>
                        <?php endforeach ?>
                    <?php else: foreach ($items as $item): ?>
                        <a class="radar-item" href="<?= esc(site_url('mlm/modules/master/clients') . '?edit=' . $item['id'], 'attr') ?>">
                            <span><strong><?= esc($item['client']) ?></strong><small><?= esc($item['action']) ?></small></span>
                            <?php if ($item['date'] !== null): ?>
                                <time datetime="<?= esc($item['date'], 'attr') ?>"><?= esc(date('d M Y', strtotime($item['date']))) ?></time>
                            <?php else: ?><span class="btn btn-sm btn-outline-secondary">Set date</span><?php endif ?>
                        </a>
                    <?php endforeach; endif ?>
                </section>
            <?php endforeach ?>
        </div>
    </main></div>
</div>
</body>
</html>
