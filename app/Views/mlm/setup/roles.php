<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demo roles · Setup</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
</head>
<body>
<div class="wrapper syndash-workspace setup-screen demo-roles-page">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company') + ['screen' => 'roles']) ?>
    <div class="page-wrapper"><main class="page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account') + ['screen' => 'roles', 'moduleLabel' => 'Setup']) ?>
        <div class="page-heading">
            <div><h1>Demo roles</h1></div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-primary" href="<?= esc(site_url('mlm/form-fields'), 'attr') ?>">Form fields</a>
                <a class="btn btn-primary" href="#role-form" onclick="document.getElementById('role-form').open = true">Add role</a>
            </div>
        </div>
        <?= view('mlm/shared/notices') ?>
        <section class="card radius-15 p-4 mb-4" id="default-role-access">
            <h2 class="mb-3">Default access for new logins</h2>
            <form method="post" action="<?= esc(site_url('mlm/roles/defaults'), 'attr') ?>">
                <?= csrf_field() ?>
                <?= view('mlm/shared/navigation/module_permission_tabs', [
                    'modules' => $modules,
                    'modulePermissions' => $defaultAccess['permissions'] ?? [],
                    'enabledModules' => $defaultAccess['modules'] ?? [],
                    'permissionTabId' => 'role-default-access',
                    'compactPermissionText' => true,
                ]) ?>
                <button class="btn btn-primary" type="submit">Save default access</button>
            </form>
        </section>
        <section class="card radius-15">
            <div class="card-header"><h2>Saved roles</h2></div>
            <div class="table-responsive"><table class="directory">
                <thead><tr><th scope="col">Role</th><th scope="col">Visible modules</th><th scope="col">Page and button rules</th></tr></thead>
                <tbody>
                    <?php foreach ($roles as $role): ?>
                        <tr><td><?= esc($role['name']) ?></td><td><?= esc(implode(', ', $role['module_list'])) ?></td><td><?= esc((string) array_sum(array_map('count', $role['permission_map']))) ?> page rules</td></tr>
                    <?php endforeach ?>
                    <?php if ($roles === []): ?><tr><td colspan="3">No demo roles yet.</td></tr><?php endif ?>
                </tbody>
            </table></div>
        </section>
        <details class="card radius-15 p-4" id="role-form" style="scroll-margin-top:90px">
            <summary class="role-form-summary"><h2>Add role</h2><span class="muted">Open form</span></summary>
            <form method="post" action="<?= esc(site_url('mlm/roles'), 'attr') ?>">
                <?= csrf_field() ?>
                <label>Role name<input name="name" maxlength="80" value="<?= esc(old('name', '', false), 'attr') ?>" placeholder="Example: CRM Demo" required></label>
                <?= view('mlm/shared/navigation/module_permission_tabs', [
                    'modules' => $modules, 'modulePermissions' => [], 'enabledModules' => [],
                    'permissionTabId' => 'role-permissions',
                    'compactPermissionText' => true,
                ]) ?>
                <p class="muted role-save-hint">To save a role, enable each module you want, grant View on at least one page, and optionally select Add, Edit, or Delete. These module tabs only organize the permission choices. After saving, choose the role in Setup → Demo Access.</p>
                <button class="btn btn-primary">Save role</button>
                <a class="btn btn-outline-secondary" href="<?= esc(site_url('mlm/access'), 'attr') ?>">Open demo access</a>
            </form>
        </details>
    </main></div>
</div>
<style>
    .demo-roles-page .role-form-summary { display:flex; align-items:center; justify-content:space-between; gap:12px; cursor:pointer; list-style:none; }
    .demo-roles-page .role-form-summary::-webkit-details-marker { display:none; }
    .demo-roles-page .role-form-summary h2 { margin:0; font-size:1.1rem; font-weight:500; }
    .demo-roles-page #role-form[open] .role-form-summary { margin-bottom:16px; }
    .demo-roles-page .permission-page-hint { display:none; }
    .demo-roles-page .role-save-hint { max-width:900px; margin:-8px 0 14px; }
</style>
</body>
</html>
