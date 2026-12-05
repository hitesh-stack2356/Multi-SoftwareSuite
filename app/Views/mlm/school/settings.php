<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>School Settings</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
</head>
<body>
<div class="wrapper syndash-workspace school-full-width">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company') + ['screen' => 'school-settings', 'hideSidebar' => true]) ?>
    <div class="page-wrapper"><main class="page-content school-page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account') + ['screen' => 'school-settings', 'moduleLabel' => 'School']) ?>
        <div class="page-heading"><h1>School Settings</h1></div>
        <?= view('mlm/shared/notices') ?>
        <form class="card p-3" method="post" action="<?= esc(site_url('mlm/school/settings'), 'attr') ?>">
            <?= csrf_field() ?>
            <h2 class="h5 mb-2">Record actions</h2>
            <p class="muted">Choose which actions to disable in each School register.</p>
            <div class="table-responsive"><table class="directory">
                <thead><tr><th scope="col">Register</th><th scope="col">Disable editing</th><th scope="col">Disable archive, restore and delete</th></tr></thead>
                <tbody>
                    <?php foreach ($registers as $key => $label): ?>
                        <tr><th scope="row"><?= esc($label) ?></th>
                            <?php foreach (['edit', 'delete'] as $action): ?>
                                <td><input class="form-check-input m-0" type="checkbox" name="disabled[<?= esc($key, 'attr') ?>][<?= $action ?>]"
                                    value="1" aria-label="<?= esc('Disable ' . $action . ' for ' . $label, 'attr') ?>"
                                    <?= !empty($disabled[$key][$action]) ? 'checked' : '' ?>></td>
                            <?php endforeach ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table></div>
            <div class="mt-3"><button type="submit" class="btn btn-primary">Save settings</button></div>
        </form>
    </main></div>
</div>
</body>
</html>
