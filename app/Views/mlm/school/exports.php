<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>School CSV Downloads</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
</head>
<body>
<div class="wrapper syndash-workspace school-full-width">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company') + ['screen' => 'school-exports', 'hideSidebar' => true]) ?>
    <div class="page-wrapper"><main class="page-content school-page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account') + ['screen' => 'school-exports', 'moduleLabel' => 'School']) ?>
        <div class="page-heading">
            <div><h1>CSV Downloads</h1><p><?= esc($schoolName) ?></p></div>
            <a class="btn btn-primary" href="<?= esc(site_url('mlm/school/exports/all'), 'attr') ?>">Download all records</a>
        </div>
        <section class="card p-3">
            <div class="table-responsive">
                <table class="directory">
                    <thead><tr><th scope="col">School register</th><th scope="col" class="text-end">Download</th></tr></thead>
                    <tbody>
                        <?php foreach ($registers as $key => [$label]): ?>
                            <tr><td><?= esc($label) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary"
                                href="<?= esc(site_url('mlm/school/exports/' . $key), 'attr') ?>" aria-label="<?= esc('Download ' . $label . ' CSV', 'attr') ?>">Download CSV</a></td></tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main></div>
</div>
</body>
</html>
