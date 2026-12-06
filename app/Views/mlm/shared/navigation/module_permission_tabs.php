<?php
$modulePermissions = $modulePermissions ?? [];
$enabledModules = $enabledModules ?? [];
$permissionActions = ['view' => 'View', 'add' => 'Add', 'edit' => 'Edit', 'delete' => 'Delete'];
$permissionTabId = $permissionTabId ?? 'module-permissions';
$compactPermissionText = $compactPermissionText ?? false;
$moduleSelectDropdown = $moduleSelectDropdown ?? false;
$permissionColors = config('MlmModules')->colors();
?>
<section class="module-permission-editor" data-module-permission-editor="<?= esc($permissionTabId, 'attr') ?>">
    <div class="permission-heading">
        <div><h3>Module and page access</h3><?php if (! $compactPermissionText): ?><p>Select a module, then choose the pages and buttons this login can use.</p><?php endif ?></div>
    </div>
    <?php if ($moduleSelectDropdown): ?>
    <label class="permission-module-select-label">Choose module to configure
        <select data-permission-module-select aria-label="Choose module to configure">
            <?php foreach ($modules as $moduleName => $_pages): $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $moduleName)); ?>
                <option value="<?= esc($slug, 'attr') ?>"<?= array_key_first($modules) === $moduleName ? ' selected' : '' ?>><?= esc($moduleName) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <?php else: ?>
    <nav class="nav nav-tabs mb-3" role="tablist" aria-label="Choose module permissions">
        <?php foreach ($modules as $moduleName => $_pages): $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $moduleName)); ?>
            <button type="button" class="nav-link<?= array_key_first($modules) === $moduleName ? ' active' : '' ?>" role="tab"
                aria-selected="<?= array_key_first($modules) === $moduleName ? 'true' : 'false' ?>"
                data-permission-tab="<?= esc($slug, 'attr') ?>" style="--tab-color:<?= esc($permissionColors[$moduleName] ?? '#6335a1', 'attr') ?>">
                <?= view('mlm/shared/icons/workspace_icon', ['iconName' => $moduleName]) ?><span><?= esc($moduleName) ?></span>
            </button>
        <?php endforeach ?>
    </nav>
    <?php endif ?>
    <?php foreach ($modules as $moduleName => $pages): $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $moduleName)); ?>
        <div class="permission-module-panel<?= array_key_first($modules) === $moduleName ? ' active' : '' ?>" role="tabpanel" data-permission-panel="<?= esc($slug, 'attr') ?>" <?= array_key_first($modules) === $moduleName ? '' : 'hidden' ?>>
            <label class="permission-module-toggle">
                <input class="w-auto m-0" type="checkbox" name="modules[]" value="<?= esc($moduleName, 'attr') ?>"
                    data-permission-module <?= in_array($moduleName, $enabledModules, true) ? 'checked' : '' ?>>
                <span><strong>Enable <?= esc($moduleName) ?> tab</strong><?php if (! $compactPermissionText): ?><small>Only enabled modules appear in this user’s workspace.</small><?php endif ?></span>
            </label>
            <div class="permission-pages-heading">
                <div><h4>Page access and buttons</h4><?php if (! $compactPermissionText): ?><span>Set View, Add, Edit and Delete separately for each page in <?= esc($moduleName) ?>.</span><?php endif ?></div>
                <div class="permission-bulk-actions">
                    <button type="button" class="btn btn-sm btn-outline-primary" data-permission-enable-all>Enable all pages and buttons</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-permission-clear-all>Clear this module</button>
                </div>
            </div>
            <div class="permission-page-list">
                    <?php foreach ($pages as $pageKey => [$pageLabel]): ?>
                        <details class="permission-page-card">
                            <summary class="permission-page-title"><span class="permission-page-icon"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => $pageKey]) ?></span><strong><?= esc($pageLabel) ?></strong><span class="permission-page-hint">Set buttons</span><span class="permission-page-chevron" aria-hidden="true">⌄</span></summary>
                            <div class="permission-actions">
                            <?php foreach ($permissionActions as $action => $_label):
                                $checked = ! empty($modulePermissions[$moduleName][$pageKey][$action]);
                                $inputId = $permissionTabId . '-' . $slug . '-' . $pageKey . '-' . $action;
                            ?>
                                <label class="permission-check" for="<?= esc($inputId, 'attr') ?>">
                                    <input id="<?= esc($inputId, 'attr') ?>" class="w-auto m-0" type="checkbox"
                                        name="permissions[<?= esc($moduleName, 'attr') ?>][<?= esc($pageKey, 'attr') ?>][<?= esc($action, 'attr') ?>]" value="1"
                                        data-module="<?= esc($moduleName, 'attr') ?>" data-page="<?= esc($pageKey, 'attr') ?>" data-permission-action="<?= esc($action, 'attr') ?>" <?= $checked ? 'checked' : '' ?>>
                                    <span><?= esc($_label) ?></span>
                                </label>
                            <?php endforeach ?>
                            </div>
                        </details>
                    <?php endforeach ?>
            </div>
        </div>
    <?php endforeach ?>
</section>
<style>
    .module-permission-editor { margin:22px 0; padding:20px; border:1px solid #e1daf0; border-radius:16px; background:#fff; box-shadow:0 4px 16px #38235c0b; }
    .module-permission-editor, .module-permission-editor * { font-family:inherit; }
    .permission-heading { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; }
    .permission-heading h3 { margin:0; color:#172638; font-size:1.15rem; font-weight:700; }
    .permission-heading p { margin:4px 0 0; color:#5c6b83; }
    .module-permission-editor .nav-tabs { gap:6px; overflow-x:auto; flex-wrap:nowrap; padding:7px; border:1px solid #dce3ef; border-radius:12px; background:#fbfaff; }
    .module-permission-editor .nav-tabs .nav-link { display:inline-flex; align-items:center; gap:8px; flex:none; white-space:nowrap; color:var(--tab-color,#6335a1); border:1px solid transparent; border-radius:9px; font-weight:650; }
    .module-permission-editor .nav-tabs .nav-link.active { color:#fff; background:var(--tab-color,#6335a1); border-color:var(--tab-color,#6335a1); }
    .permission-module-select-label { display:grid; gap:6px; margin:0 0 14px; color:#344054; font-weight:650; }
    .permission-module-select-label select { width:100%; min-height:44px; padding:8px 12px; border:1px solid #cbd5e1; border-radius:9px; background:#fff; color:#172638; }
    .permission-module-panel { padding:16px; border:1px solid #e5e0ef; border-radius:12px; background:#fff; }
    .permission-module-toggle { display:flex; align-items:center; gap:12px; width:100%; padding:13px 15px; margin:0 0 18px; border:1px solid #ded5ee; border-radius:11px; background:#f9f6ff; }
    .permission-module-toggle input, .permission-check input { flex:none; accent-color:#6335b4; }
    .permission-module-toggle span { display:grid; gap:2px; }
    .permission-module-toggle small { color:#62718a; font-weight:400; }
    .permission-pages-heading { display:flex; justify-content:space-between; align-items:baseline; gap:12px; margin-bottom:10px; }
    .permission-pages-heading h4 { margin:0; font-size:1rem; font-weight:700; }
    .permission-pages-heading span { color:#62718a; font-size:.9rem; }
    .permission-bulk-actions { display:flex; flex-wrap:wrap; gap:7px; }
    .permission-bulk-actions .btn { font-weight:400; }
    .permission-page-list { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr)); gap:8px; align-items:start; }
    .permission-page-card { min-width:0; border:1px solid #dce3ef; border-radius:10px; background:#fff; }
    .permission-page-title { display:flex; align-items:center; gap:10px; min-height:56px; padding:9px 12px; color:#172638; cursor:pointer; list-style:none; }
    .permission-page-title::-webkit-details-marker { display:none; }
    .permission-page-title strong { flex:1; }
    .permission-page-hint { color:#69788f; font-size:.83rem; font-weight:400; }
    .permission-page-chevron { color:#69788f; transition:transform .15s ease; }
    .permission-page-card[open] { border-color:#cdb9eb; box-shadow:0 3px 12px #38235c0b; }
    .permission-page-card[open] .permission-page-title { background:#fbf9ff; border-radius:10px 10px 0 0; }
    .permission-page-card[open] .permission-page-chevron { transform:rotate(180deg); }
    .permission-page-icon { display:grid; place-items:center; width:32px; height:32px; flex:none; border-radius:9px; color:#6335b4; background:#f0e8ff; }
    .permission-actions { display:flex; align-items:center; gap:8px; flex-wrap:wrap; padding:10px 12px 12px 54px; border-top:1px solid #edf0f5; }
    .module-permission-editor .permission-check { display:flex; align-items:center; gap:6px; margin:0; padding:5px 8px; border:1px solid #e4e7ee; border-radius:7px; color:#46556b; font-size:.84rem; font-weight:550; }
    .permission-check:has(input:checked) { color:#4f2798; border-color:#d4c1f0; background:#f7f1ff; }
    @media(max-width:650px) { .module-permission-editor { padding:12px; } .permission-module-panel { padding:10px; } .permission-pages-heading { align-items:flex-start; flex-direction:column; gap:8px; } .permission-actions { padding-left:12px; } }
</style>
<script>
(() => {
    const root = document.querySelector('[data-module-permission-editor="<?= esc($permissionTabId, 'attr') ?>"]');
    if (!root) return;
    const showPanel = slug => {
        root.querySelectorAll('[data-permission-tab]').forEach(item => {
            const selected = item.dataset.permissionTab === slug;
            item.classList.toggle('active', selected);
            item.setAttribute('aria-selected', selected ? 'true' : 'false');
        });
        root.querySelectorAll('[data-permission-panel]').forEach(panel => {
            const selected = panel.dataset.permissionPanel === slug;
            panel.classList.toggle('active', selected);
            panel.hidden = !selected;
        });
    };
    root.querySelectorAll('[data-permission-tab]').forEach(tab => tab.addEventListener('click', () => {
        showPanel(tab.dataset.permissionTab);
    }));
    root.querySelector('[data-permission-module-select]')?.addEventListener('change', event => showPanel(event.target.value));
    root.querySelectorAll('.permission-page-card').forEach(card => card.addEventListener('toggle', () => {
        if (!card.open) return;
        const panel = card.closest('[data-permission-panel]');
        panel.querySelectorAll('.permission-page-card[open]').forEach(other => { if (other !== card) other.open = false; });
    }));
    root.querySelectorAll('[data-permission-module]').forEach(moduleToggle => moduleToggle.addEventListener('change', () => {
        const panel = moduleToggle.closest('[data-permission-panel]');
        panel.querySelectorAll('[data-permission-action]').forEach(input => {
            if (input.dataset.permissionAction === 'view') input.checked = moduleToggle.checked;
            else if (!moduleToggle.checked) input.checked = false;
        });
    }));
    root.querySelectorAll('[data-permission-action]').forEach(input => input.addEventListener('change', () => {
        const panel = input.closest('[data-permission-panel]');
        const moduleToggle = panel.querySelector('[data-permission-module]');
        if (input.checked) {
            moduleToggle.checked = true;
            if (input.dataset.permissionAction !== 'view') panel.querySelector('[data-permission-action="view"]').checked = true;
        } else if (input.dataset.permissionAction === 'view') {
            panel.querySelectorAll('[data-permission-action]').forEach(action => { if (action.dataset.permissionAction !== 'view') action.checked = false; });
            moduleToggle.checked = [...root.querySelectorAll('[data-permission-panel] input[data-permission-action="view"]')].some(view => view.checked);
        }
    }));
    root.querySelectorAll('[data-permission-enable-all]').forEach(button => button.addEventListener('click', () => {
        const panel = button.closest('[data-permission-panel]');
        panel.querySelector('[data-permission-module]').checked = true;
        panel.querySelectorAll('[data-permission-action]').forEach(input => { input.checked = true; });
    }));
    root.querySelectorAll('[data-permission-clear-all]').forEach(button => button.addEventListener('click', () => {
        const panel = button.closest('[data-permission-panel]');
        panel.querySelector('[data-permission-module]').checked = false;
        panel.querySelectorAll('[data-permission-action]').forEach(input => { input.checked = false; });
    }));
})();
</script>
