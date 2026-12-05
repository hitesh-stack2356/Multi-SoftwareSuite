<?php
$config = config('MlmModules');
$navigation = $config->navigation();
$colors = $config->colors();
$quickLinks = [
    ['CRM', $navigation['CRM']['crm'][1], 'Manage leads', 'Add enquiries and plan follow-ups'],
    ['MLM', $navigation['MLM']['orders'][1], 'Manage orders', 'Record and track product sales'],
    ['Setup', $navigation['Setup']['demo-access'][1], 'Demo access', 'Choose what a client can see'],
    ['Master', $navigation['Master']['client-radar'][1], 'Client Radar', 'Check instalments and review dates'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Home · Company workspace</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/styles') ?>
    <style>
        .workspace-home .home-intro h1,
        .workspace-home .home-quick h2,
        .workspace-home .home-module-header h2,
        .workspace-home .home-module-header a,
        .workspace-home .home-quick-link strong,
        .workspace-home .home-module-tiles .module-tile {
            font-weight: 400;
        }
    </style>
</head>
<body>
<div class="wrapper syndash-workspace workspace-home">
    <?= view('mlm/syndash_navigation', compact('account', 'company') + ['screen' => 'home']) ?>
    <div class="page-wrapper">
        <main class="page-content">
            <?= view('mlm/module_tabs', compact('account') + ['screen' => 'home']) ?>
            <section id="home-quick-links" aria-labelledby="quick-links-heading" class="home-quick">
                <h2 id="quick-links-heading">Quick actions</h2>
                <div class="home-quick-grid">
                    <?php foreach ($quickLinks as [$area, $path, $label, $hint]): ?>
                        <a class="home-quick-link" style="--module-color:<?= $colors[$area] ?>" href="<?= esc($config->pageUrl($path), 'attr') ?>">
                            <span class="home-quick-icon"><?= view('mlm/workspace_icon', ['iconName' => $area]) ?></span>
                            <span><strong><?= esc($label) ?></strong><small><?= esc($hint) ?></small></span>
                            <span class="home-quick-arrow"><?= view('mlm/workspace_icon', ['iconName' => 'arrow']) ?></span>
                        </a>
                    <?php endforeach ?>
                </div>
            </section>
            <div class="home-directory">
                <?php foreach ($navigation as $module => $links): ?>
                    <?php $dashboard = reset($links)[1]; ?>
                    <section class="home-module" data-module="<?= esc($module, 'attr') ?>" style="--module-color:<?= $colors[$module] ?>">
                        <div class="home-module-header">
                            <h2><?= view('mlm/workspace_icon', ['iconName' => $module]) ?><?= esc($module) ?></h2>
                            <a href="<?= esc($config->pageUrl($dashboard), 'attr') ?>" aria-label="<?= esc('Open ' . $module . ' dashboard', 'attr') ?>">Open dashboard <span aria-hidden="true">↗</span></a>
                        </div>
                        <div class="module-tiles home-module-tiles">
                            <?php foreach ($links as $key => [$label, $path]): ?>
                                <?php $isDashboard = in_array($key, ['dashboard', 'overview', 'crm-dashboard'], true); ?>
                                <a class="module-tile<?= $isDashboard ? ' module-tile-dashboard' : '' ?>" href="<?= esc($config->pageUrl($path), 'attr') ?>">
                                    <span class="home-tile-icon"><?= view('mlm/workspace_icon', ['iconName' => $key]) ?></span>
                                    <?= esc($label === 'Dashboard' ? $module . ' dashboard' : $label) ?>
                                </a>
                            <?php endforeach ?>
                        </div>
                    </section>
                <?php endforeach ?>
                <p id="module-empty" role="status" hidden>No matching pages.</p>
            </div>
        </main>
    </div>
</div>
</body>
</html>
