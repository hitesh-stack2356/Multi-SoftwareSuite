<?php
$screen = 'status-settings';
$url = site_url('mlm/status-settings');
$groups = ['records' => 'Record statuses', 'payments' => 'Client payment statuses', 'roles' => 'Company roles & designations'];
$link = static fn ($group, $key) => $url . '?' . http_build_query(['group' => $group, 'edit' => $key]);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Status settings</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
</head>
<body>
<div class="wrapper syndash-workspace setup-screen">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company', 'screen')) ?>
    <div class="page-wrapper"><main class="page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account', 'screen') + ['moduleLabel' => 'Setup']) ?>
        <div class="page-heading"><h1>Status settings</h1><?php if ($form !== null): ?><a class="btn btn-outline-secondary" href="<?= esc($url, 'attr') ?>">Back to list</a><?php endif ?></div>
        <?= view('mlm/shared/notices') ?>
        <?php if ($form === null): ?>
            <?php foreach ($groups as $group => $heading): ?>
                <section class="card radius-15">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                        <h2><?= $heading ?></h2>
                        <a class="btn btn-sm btn-primary" href="<?= esc($link($group, 'new'), 'attr') ?>">+ Add <?= $group === 'roles' ? 'role' : 'status' ?></a>
                    </div>
                    <div class="table-responsive"><table class="directory">
                        <thead><tr><th scope="col"><?= $group === 'roles' ? 'Role / designation' : 'Status' ?></th><?php if ($group !== 'roles'): ?><th scope="col">Colour</th><?php endif ?><th scope="col">Available in forms</th><?php if ($group === 'payments'): ?><th scope="col">Default</th><?php endif ?><th scope="col">Actions</th></tr></thead>
                        <tbody><?php foreach ($settings[$group] as $key => $choice): ?>
                            <tr>
                                <td><?= esc($choice['label']) ?></td>
                                <?php if ($group !== 'roles'): ?><td><span class="d-inline-block rounded-circle border align-middle me-1" style="width:16px;height:16px;background:<?= $choice['color'] ?>"></span> <?= esc($choice['color']) ?></td><?php endif ?>
                                <td><?= $group === 'records' && ! empty($choice['default']) ? 'Default' : ($choice['enabled'] ? 'Yes' : 'No') ?></td>
                                <?php if ($group === 'payments'): ?><td><?= ! empty($choice['default']) ? 'Yes' : 'No' ?></td><?php endif ?>
                                <td><?= view('mlm/shared/action_icon', ['kind' => 'edit', 'url' => $link($group, $key)]) ?></td>
                            </tr>
                        <?php endforeach ?></tbody>
                    </table></div>
                </section>
            <?php endforeach ?>
        <?php else: ?>
            <?php $group = $form['group']; $key = $form['key']; $choice = $form['choice']; ?>
            <section class="card radius-15 p-4">
                <h2 class="mb-3"><?= $key === 'new' ? 'Add ' . ($group === 'roles' ? 'role' : 'status') : 'Edit ' . ($group === 'roles' ? 'role' : 'status') ?> · <?= $groups[$group] ?></h2>
                <form method="post" action="<?= esc($url, 'attr') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="group" value="<?= $group ?>">
                    <input type="hidden" name="key" value="<?= $key ?>">
                    <div class="record-fields module-editor-fields">
                        <label><?= $group === 'roles' ? 'Role / designation name' : 'Status name' ?><input name="label" value="<?= esc($choice['label'], 'attr') ?>" maxlength="40" required></label>
                        <?php if ($group !== 'roles'): ?><label>Colour<input class="status-color-picker" name="color" type="color" value="<?= $choice['color'] ?>" required></label><?php endif ?>
                        <?php if ($group === 'records' && $key === 'new'): ?>
                            <label>Behaves like<select name="base">
                                <option value="active">Working</option><option value="inactive">On hold</option><option value="completed">Completed</option>
                            </select></label>
                        <?php elseif (isset($choice['base'])): ?>
                            <input type="hidden" name="base" value="<?= esc($choice['base'], 'attr') ?>">
                        <?php endif ?>
                        <?php if ($group === 'records'): ?>
                            <?php $availability = ! $choice['enabled'] ? 'no' : (! empty($choice['default']) ? 'default' : 'yes'); ?>
                            <label>Use in forms<select name="availability" required>
                                <option value="yes" <?= $availability === 'yes' ? 'selected' : '' ?>>Yes</option>
                                <option value="default" <?= $availability === 'default' ? 'selected' : '' ?>>Default</option>
                                <option value="no" <?= $availability === 'no' ? 'selected' : '' ?>>No</option>
                            </select><small>Default is selected automatically on new records.</small></label>
                        <?php elseif ($group === 'payments'): ?>
                        <label>Default for new records<select name="default">
                            <option value="0" <?= empty($choice['default']) ? 'selected' : '' ?>>No</option>
                            <option value="1" <?= ! empty($choice['default']) ? 'selected' : '' ?>>Yes</option>
                        </select></label>
                        <label>Available in forms<select name="enabled">
                            <option value="1" <?= $choice['enabled'] ? 'selected' : '' ?>>Yes</option>
                            <option value="0" <?= ! $choice['enabled'] ? 'selected' : '' ?>>No</option>
                        </select></label>
                        <?php else: ?>
                        <label>Available in employee role dropdown<select name="enabled">
                            <option value="1" <?= $choice['enabled'] ? 'selected' : '' ?>>Yes</option>
                            <option value="0" <?= ! $choice['enabled'] ? 'selected' : '' ?>>No</option>
                        </select><small>Active roles appear in HRMS → Employees.</small></label>
                        <?php endif ?>
                    </div>
                    <button class="btn btn-primary">Save <?= $group === 'roles' ? 'role' : 'status' ?></button> <a class="btn btn-outline-secondary" href="<?= esc($url, 'attr') ?>">Cancel</a>
                </form>
            </section>
        <?php endif ?>
    </main></div>
</div>
</body>
</html>
