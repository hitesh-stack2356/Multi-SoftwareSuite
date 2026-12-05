<?php
$reportUrl = site_url('mlm/business/' . $screen);
$query = http_build_query(array_filter($filters, static fn ($value) => $value !== ''));
$formatLabel = strtoupper($format);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($label) ?> <?= $formatLabel ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/styles') ?>
</head>
<body>
<div class="wrapper syndash-workspace">
    <?= view('mlm/syndash_navigation', compact('account', 'company', 'screen')) ?>
    <div class="page-wrapper">
        <main class="page-content">
            <?= view('mlm/module_tabs', compact('account', 'screen')) ?>
            <div class="page-heading">
                <h1><?= esc($label) ?> <?= $formatLabel ?></h1>
                <a class="btn btn-outline-secondary" href="<?= esc($reportUrl . ($query === '' ? '' : '?' . $query), 'attr') ?>">Back to list</a>
            </div>
            <?= view('mlm/notices') ?>
            <?= view('mlm/export_form', compact('screen', 'format', 'filters', 'headings')) ?>
        </main>
    </div>
</div>
</body>
</html>
