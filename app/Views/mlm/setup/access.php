<?php
$grants = $selected === null ? ($defaultAccess['modules'] ?? []) : json_decode($selected['demo_modules'], true);
$formMode = $selected !== null || (string) service('request')->getGet('mode') === 'add';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demo access · Setup</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
</head>
<body>
<div class="wrapper syndash-workspace setup-screen">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company') + ['screen' => 'demo-access']) ?>
    <div class="page-wrapper"><main class="page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account') + ['screen' => 'demo-access', 'moduleLabel' => 'Setup']) ?>
        <div class="page-heading"><div><h1>Demo access</h1><p class="muted">Manage demo logins and choose the modules, pages, and actions available to each login.</p></div>
            <a class="btn btn-primary" href="<?= esc(site_url('mlm/access?mode=add'), 'attr') ?>">New demo login</a>
        </div>
        <?= view('mlm/shared/notices') ?>
        <?php if (! $formMode): ?>
        <section class="card radius-15 company-roles-list">
            <div class="card-header"><h2>Company roles</h2><span>Choose one while creating a demo login, or use an ERP preset.</span></div>
            <div class="table-responsive"><table class="directory">
                <thead><tr><th scope="col">Role</th><th scope="col">Modules</th><th scope="col">Pages with access</th></tr></thead>
                <tbody>
                <?php foreach ($roles as $role): $pageCount = 0; foreach ($role['permission_map'] as $pages) { foreach ($pages as $rule) { if (! empty($rule['view'])) $pageCount++; } } ?>
                    <tr><td><?= esc($role['name']) ?></td><td><?= esc(implode(', ', $role['module_list'])) ?></td><td><?= $pageCount ?></td></tr>
                <?php endforeach ?>
                <?php if ($roles === []): ?><tr><td colspan="3">No custom company roles yet. ERP presets are available in the login form.</td></tr><?php endif ?>
                </tbody>
            </table></div>
        </section>
        <section class="card radius-15 demo-account-list">
            <div class="card-header"><h2>Demo accounts</h2></div>
            <div class="table-responsive"><table class="directory">
                <thead><tr><th scope="col">Email</th><th scope="col">Visible modules</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                <tbody>
                <?php foreach ($accounts as $demo): ?>
                    <tr><td><?= esc($demo['email']) ?></td><td><?= esc(implode(', ', json_decode($demo['demo_modules'], true))) ?></td>
                        <td><?= $demo['disabled'] ? 'Revoked' : 'Active' ?></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="<?= esc(site_url('mlm/access?edit=' . (int) $demo['id']), 'attr') ?>">Manage access</a></td></tr>
                <?php endforeach ?>
                <?php if ($accounts === []): ?><tr><td colspan="4">No demo accounts yet.</td></tr><?php endif ?>
                </tbody>
            </table></div>
        </section>
        <?php else: ?>
        <section class="card radius-15 p-4 demo-access-form" id="demo-form">
            <div class="demo-form-heading">
            <h2 class="mb-3"><?= $selected === null ? 'Create demo login' : 'Edit demo access' ?></h2>
                <a class="btn btn-outline-secondary" href="<?= esc(site_url('mlm/access'), 'attr') ?>">Back to list</a>
            </div>
            <form method="post" action="<?= esc(site_url('mlm/access'), 'attr') ?>">
                <?= csrf_field() ?>
                <div class="record-fields">
                    <?php if ($selected === null): ?>
                        <label>Client email<input name="email" type="email" maxlength="190" required></label>
                    <?php else: ?>
                        <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                        <label>Client email<input value="<?= esc($selected['email'], 'attr') ?>" readonly></label>
                    <?php endif ?>
                    <label><?= $selected === null ? 'Password' : 'New password (optional)' ?>
                        <input name="password" type="password" maxlength="72" autocomplete="new-password" <?= $selected === null ? 'required' : '' ?>>
                        <small>Any non-empty password up to 72 bytes. Share it privately with the client.</small>
                    </label>
                </div>
                <label>Role / access preset
                    <select name="role_id">
                        <option value="">Custom access (choose modules below)</option>
                        <optgroup label="ERP role presets">
                        <?php foreach ($roleTemplates as $templateName => $template): ?>
                            <option value="template:<?= esc($templateName, 'attr') ?>" data-modules="<?= esc(json_encode($template['modules']), 'attr') ?>" data-permissions="<?= esc(json_encode($template['permissions']), 'attr') ?>"><?= esc($templateName) ?> · <?= esc(implode(', ', $template['modules'])) ?></option>
                        <?php endforeach ?>
                        </optgroup>
                        <?php if ($roles !== []): ?><optgroup label="Saved company roles"><?php endif ?>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= (int) $role['id'] ?>" data-modules="<?= esc(json_encode($role['module_list']), 'attr') ?>" data-permissions="<?= esc(json_encode($role['permission_map']), 'attr') ?>"><?= esc($role['name']) ?> · <?= esc(implode(', ', $role['module_list'])) ?></option>
                        <?php endforeach ?>
                        <?php if ($roles !== []): ?></optgroup><?php endif ?>
                        <option value="__new__">＋ Create a new company role with this login</option>
                    </select>
                    <small>Pick a preset or company role to load its access. New company roles are shared with this company’s future logins.</small>
                </label>
                <label class="new-role-name" hidden>New company role name
                    <input type="text" name="role_name" maxlength="80" placeholder="e.g. Branch manager">
                </label>
                <?= view('mlm/shared/navigation/module_permission_tabs', [
                    'modules' => $modules, 'modulePermissions' => $selectedPermissions,
                    'enabledModules' => $grants, 'permissionTabId' => 'access-permissions', 'moduleSelectDropdown' => true,
                ]) ?>
                <button class="btn btn-primary" type="submit">Save access</button>
            </form>
            <?php if ($selected !== null): ?>
                <form method="post" action="<?= esc(site_url('mlm/access'), 'attr') ?>" class="mt-3">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                    <button class="btn btn-outline-secondary" name="action" value="<?= $selected['disabled'] ? 'enable' : 'disable' ?>"><?= $selected['disabled'] ? 'Enable access' : 'Revoke access' ?></button>
                </form>
            <?php endif ?>
        </section>
        <?php endif ?>
    </main></div>
</div>
<script>
(() => {
    const form = document.querySelector('#demo-form form');
    if (!form) return;
    const role = form.querySelector('[name="role_id"]');
    const roleName = form.querySelector('.new-role-name');
    const roleNameInput = roleName.querySelector('[name="role_name"]');
    const editor = form.querySelector('[data-module-permission-editor]');
    const fill = (modules, permissions) => {
        editor.querySelectorAll('[data-permission-module]').forEach(input => { input.checked = modules.includes(input.value); });
        editor.querySelectorAll('[data-permission-action]').forEach(input => {
            const {module, page, permissionAction} = input.dataset;
            input.checked = !!permissions?.[module]?.[page]?.[permissionAction];
        });
        const moduleSelect = editor.querySelector('[data-permission-module-select]');
        const firstEnabled = editor.querySelector('[data-permission-module]:checked');
        if (moduleSelect && firstEnabled) {
            moduleSelect.value = firstEnabled.value.toLowerCase().replace(/[^a-z0-9]+/g, '-');
            moduleSelect.dispatchEvent(new Event('change'));
        }
    };
    role.addEventListener('change', () => {
        const option = role.selectedOptions[0];
        roleName.hidden = option.value !== '__new__';
        roleNameInput.required = option.value === '__new__';
        if (!option.value) return;
        if (option.value === '__new__') return;
        try { fill(JSON.parse(option.dataset.modules || '[]'), JSON.parse(option.dataset.permissions || '{}')); }
        catch (_) { return; }
    });
    editor.addEventListener('change', event => {
        if (event.target.matches('[data-permission-module], [data-permission-action]') && role.value !== '__new__') {
            role.value = '';
            roleName.hidden = true;
            roleNameInput.required = false;
        }
    });
})();
</script>
<style>
    .demo-account-list { overflow:hidden; }
    .company-roles-list { overflow:hidden; margin-bottom:18px; }
    .company-roles-list .card-header { display:flex; align-items:center; justify-content:space-between; gap:12px; }
    .company-roles-list .card-header h2 { margin:0; font-size:1.05rem; }
    .company-roles-list .card-header span { color:#62718a; font-size:.9rem; }
    .new-role-name { margin-top:12px; }
    .demo-form-heading { display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:12px; }
    .demo-form-heading h2 { margin:0 !important; }
    .demo-access-form { padding:clamp(16px,2.2vw,28px) !important; }
    @media(max-width:600px) { .demo-form-heading { align-items:flex-start; flex-direction:column; } }
</style>
</body>
</html>
