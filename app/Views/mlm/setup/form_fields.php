<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Form fields · Setup</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
</head>
<body>
<div class="wrapper syndash-workspace setup-screen">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company') + ['screen' => 'form-fields']) ?>
    <div class="page-wrapper"><main class="page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account') + ['screen' => 'form-fields', 'moduleLabel' => 'Setup']) ?>
        <div class="page-heading"><h1>Form fields</h1></div>
        <?= view('mlm/shared/notices') ?>
        <p>Configure optional, required and hidden fields for the company admin’s record forms. Hidden fields keep their saved values.</p>
        <form class="mb-3" method="get">
            <label>Form
                <select id="form-choice" name="type">
                    <?php foreach ($sections as $key => [$label, $forms]): ?>
                        <optgroup label="<?= esc($label, 'attr') ?>">
                            <?php foreach ($forms as $form => [$name]): ?>
                                <option value="<?= esc($form, 'attr') ?>" data-module="<?= esc($key, 'attr') ?>" <?= $key === $module && $form === $type ? 'selected' : '' ?>><?= esc($name) ?></option>
                            <?php endforeach ?>
                        </optgroup>
                    <?php endforeach ?>
                </select>
            </label>
            <input id="form-module" type="hidden" name="module" value="<?= esc($module, 'attr') ?>">
            <button class="btn btn-outline-primary">Open form settings</button>
        </form>
        <form method="post" action="<?= esc(site_url('mlm/form-fields'), 'attr') ?>" class="card p-4">
            <?= csrf_field() ?>
            <input type="hidden" name="module" value="<?= esc($module, 'attr') ?>">
            <input type="hidden" name="type" value="<?= esc($type, 'attr') ?>">
            <div class="row">
                <?php foreach ($fields as [$name, , $column]): ?>
                    <label class="col-sm-6 col-lg-4"><?= esc($name) ?>
                        <select name="fields[<?= esc($column, 'attr') ?>]">
                            <?php foreach (['optional' => 'Show · Optional', 'required' => 'Show · Required', 'hidden' => 'Hide'] as $value => $option): ?>
                                <option value="<?= $value ?>" <?= ($rules[$column] ?? 'optional') === $value ? 'selected' : '' ?>><?= $option ?></option>
                            <?php endforeach ?>
                        </select>
                    </label>
                <?php endforeach ?>
            </div>
            <?php if ($fields === []): ?><p>This form uses only its built-in name and status fields.</p><?php endif ?>
            <button class="btn btn-primary align-self-start">Save field settings</button>
        </form>
    </main></div>
</div>
<script>
    const formChoice = document.getElementById('form-choice');
    formChoice.addEventListener('change', () => {
        document.getElementById('form-module').value = formChoice.selectedOptions[0].dataset.module;
    });
</script>
</body>
</html>
