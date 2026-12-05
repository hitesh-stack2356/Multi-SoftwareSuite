<?php
$asset = base_url('public/assets/syndash/images/logo-icon.png');
$logo = ! empty($company['logo_type']) ? site_url('mlm/company-logo') : ($account['company_id'] === null ? $asset : null);
$brandName = str_replace(chr(92), '', trim((string) ($company['brand_name'] ?? '')));
$brandNamePosition = $account['company_id'] === null ? 'hidden' : \App\Models\Mlm\MlmOperations::brandNamePosition($company);
$brandTextColor = preg_match('/^#[a-fA-F0-9]{6}$/D', (string) ($company['brand_text_color'] ?? ''))
    ? $company['brand_text_color'] : '#293348';
$marqueeText = trim((string) ($company['brand_marquee'] ?? ''));
$active = $current ?? $screen;
$isAssignedLogin = ($account['demo_modules'] ?? null) !== null;
$kind = $account['company_id'] === null ? 'owner' : ($account['member_id'] === null ? 'admin' : 'member');
$role = ['owner' => 'Platform owner', 'admin' => 'Company admin', 'member' => 'Member'][$kind];
$home = ['owner' => 'mlm/companies', 'admin' => 'mlm/home', 'member' => 'mlm/business/overview'][$kind];
$currentModule = $currentModule ?? null;
$currentPage = $currentPage ?? null;
$hideHeader = $hideHeader ?? false;
$hideSidebar = $hideSidebar ?? false;
$assignedNavigation = [];
if ($isAssignedLogin) {
    $role = 'Assigned access';
    $allowedModules = json_decode($account['demo_modules'], true) ?: [];
    $assignedNavigation = array_intersect_key(config('MlmModules')->demoNavigation(), array_fill_keys($allowedModules, true));
    $permissionMap = json_decode((string) ($account['delegated_permissions'] ?? ''), true);
    if (is_array($permissionMap)) {
        foreach ($assignedNavigation as $moduleName => $modulePages) {
            foreach ($modulePages as $pageKey => $_definition) {
                if (empty($permissionMap[$moduleName][$pageKey]['view'])) unset($assignedNavigation[$moduleName][$pageKey]);
            }
            if ($assignedNavigation[$moduleName] === []) unset($assignedNavigation[$moduleName]);
        }
    }
    $home = count($assignedNavigation) === 1
        ? 'mlm/demo/' . rawurlencode((string) array_key_first($assignedNavigation)) . '/' . rawurlencode((string) array_key_first(reset($assignedNavigation)))
        : 'mlm/demo';
    $groups = [];
    foreach ($assignedNavigation as $moduleName => $pages) {
        $items = [];
        foreach ($pages as $key => [$label]) {
            $items[$key] = [$label, 'mlm/demo/' . rawurlencode($moduleName) . '/' . rawurlencode($key)];
        }
        $groups[$moduleName] = $items;
    }
} else {
$crm = in_array($active, ['crm', 'crm-dashboard'], true);
$groups = match ($kind) {
    'owner' => ['Companies' => ['companies' => ['Companies', 'mlm/companies']]],
    'admin' => [
        'Dashboard' => ['overview' => ['Overview', 'mlm/business/overview']],
        'People' => [
            'members' => ['Members', 'mlm/members'], 'network' => ['Sponsor network', 'mlm/network'],
            'accounts' => ['Member logins', 'mlm/business/accounts'], 'placement' => ['Binary placement', 'mlm/business/placement'],
        ],
        'Sales' => ['products' => ['Products', 'mlm/business/products'], 'orders' => ['Orders', 'mlm/business/orders']],
        'Payments' => ['earnings' => ['Commission', 'mlm/business/earnings'], 'payouts' => ['Payouts', 'mlm/business/payouts']],
        'Company' => ['activity' => ['Activity report', 'mlm/business/activity']],
        'Setup' => [
            'company' => ['My Company', 'mlm/setup/company'],
            'users' => ['Member logins', 'mlm/setup/member-logins'],
        ],
    ],
    'member' => [
        'Dashboard' => ['overview' => ['My dashboard', 'mlm/business/overview']],
        'Team' => ['team' => ['My team', 'mlm/business/team']],
        'Sales' => ['orders' => ['My sales', 'mlm/business/orders']],
        'Payments' => ['earnings' => ['My earnings', 'mlm/business/earnings'], 'payouts' => ['My payouts', 'mlm/business/payouts']],
    ],
};
if ($kind === 'admin' && $crm) {
    $groups = [
        'Dashboard' => ['crm-dashboard' => ['CRM dashboard', 'mlm/crm/dashboard']],
        'Leads and follow-ups' => ['crm' => ['Leads and follow-ups', 'mlm/crm']],
    ];
}
}
$icons = ['⌂', '◎', '♙', '▤', '₹', '⚙'];
?>
<?php if (! $hideHeader): ?>
<header class="top-header">
    <nav class="navbar navbar-expand syndash-toolbar" aria-label="Account">
        <div class="sidebar-header">
            <a class="workspace-brand-link" aria-label="Workspace home" href="<?= esc(site_url($home), 'attr') ?>">
                <?php if ($logo !== null): ?><img src="<?= esc($logo, 'attr') ?>" class="logo-icon-2" width="42" height="42" alt=""><?php endif ?>
                <span class="workspace-product-name">E.R.P.</span>
                <?php if ($brandNamePosition === 'logo' && $brandName !== ''): ?><span class="company-logo-name" style="color:<?= esc($brandTextColor, 'attr') ?>"><?= esc($brandName) ?></span><?php endif ?>
                <?php if ($account['company_id'] === null): ?><span class="logo-text">Syndash</span><?php endif ?>
            </a>
            <?php if (! $hideSidebar): ?><button class="toggle-btn ms-auto border-0" type="button" data-menu-toggle aria-controls="syndash-menu" aria-expanded="false" aria-label="Toggle sidebar"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'menu']) ?></button><?php endif ?>
        </div>
        <div class="company-header-center" style="color:<?= esc($brandTextColor, 'attr') ?>">
            <?php if ($brandNamePosition === 'center' && $brandName !== ''): ?>
                <span class="company-header-name" title="<?= esc($brandName, 'attr') ?>"><?= esc($brandName) ?></span>
            <?php endif ?>
            <?php if ($account['company_id'] !== null && $marqueeText !== ''): ?>
                <div class="company-marquee-header" aria-label="Company announcement">
                    <div class="company-marquee-viewport">
                        <div class="company-marquee-track">
                            <span><?= esc($marqueeText) ?></span>
                            <span aria-hidden="true"><?= esc($marqueeText) ?></span>
                        </div>
                    </div>
                </div>
            <?php endif ?>
        </div>
        <div class="right-topbar">
            <?php if ($brandNamePosition === 'right' && $brandName !== ''): ?>
                <span class="company-header-name" style="color:<?= esc($brandTextColor, 'attr') ?>" title="<?= esc($brandName, 'attr') ?>"><?= esc($brandName) ?></span>
            <?php endif ?>
            <details class="workspace-profile">
                <summary aria-label="Account profile">
                    <span class="profile-role"><strong><?= esc(strstr($account['email'], '@', true) ?: $account['email']) ?></strong><small><?= esc($role) ?></small></span>
                    <span class="profile-avatar"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'profile']) ?></span>
                </summary>
                <div class="profile-popover">
                    <a class="profile-menu-item" href="<?= esc(site_url($isAssignedLogin ? $home : 'mlm/profile'), 'attr') ?>" <?= $screen === 'profile' ? 'aria-current="page"' : '' ?>><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'profile']) ?> <?= $isAssignedLogin ? 'My Workspace' : 'My Profile' ?></a>
                    <a class="profile-menu-item" href="<?= esc(site_url('mlm/guide'), 'attr') ?>"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'Guide']) ?> Software Guide</a>
                    <div class="workspace-view-controls" aria-label="Display settings">
                        <label for="workspace-theme">Theme</label>
                        <select id="workspace-theme" data-workspace-theme>
                            <option value="light">Light</option>
                            <option value="dark">Dark</option>
                        </select>
                        <label for="workspace-screen-size">Preview size</label>
                        <select id="workspace-screen-size" data-workspace-screen>
                            <option value="auto">Use screen size</option>
                            <option value="laptop">Laptop · 1366 px</option>
                            <option value="tablet">Tablet · 820 px</option>
                            <option value="mobile">Mobile · 390 px</option>
                        </select>
                    </div>
                    <form method="post" action="<?= esc(site_url('mlm/logout'), 'attr') ?>">
                        <?= csrf_field() ?><button class="profile-menu-item" type="submit"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'logout']) ?> Sign out</button>
                    </form>
                </div>
            </details>
        </div>
    </nav>
</header>
<?php endif ?>
<?php if (! $hideSidebar): ?>
<div class="nav-container" id="syndash-menu">
    <div class="mobile-topbar-header">
        <?php if ($logo !== null): ?><img src="<?= esc($logo, 'attr') ?>" class="logo-icon-2" width="35" height="35" alt=""><?php endif ?>
        <?php if ($account['company_id'] === null): ?><span class="logo-text">Syndash</span><?php endif ?>
        <button type="button" class="toggle-btn ms-auto border-0" data-menu-toggle aria-label="Close sidebar">×</button>
    </div>
    <nav class="topbar-nav" aria-label="Workspace">
        <ul class="metismenu">
            <?php $position = 0; ?>
            <?php foreach ($groups as $group => $items): ?>
                <?php $icon = $icons[$position]; $iconClass = 'icon-color-' . ++$position; ?>
                <li>
                    <?php if (count($items) === 1): ?>
                        <?php $key = array_key_first($items); [$item, $path] = $items[$key]; ?>
                            <a href="<?= esc(site_url($path), 'attr') ?>" <?= ($isAssignedLogin ? ($currentPage === $key && $currentModule === $group) : $key === $active) ? 'aria-current="page"' : '' ?>>
                            <span class="parent-icon <?= $iconClass ?>" aria-hidden="true"><?= $icon ?></span><span class="menu-title"><?= esc($group) ?></span>
                        </a>
                    <?php else: ?>
                        <details class="syndash-menu-group" <?= ($isAssignedLogin ? $currentModule === $group : isset($items[$active])) ? 'data-active open' : '' ?>>
                            <summary><span class="parent-icon <?= $iconClass ?>" aria-hidden="true"><?= $icon ?></span><span class="menu-title"><?= esc($group) ?></span><span class="ms-auto" aria-hidden="true">⌄</span></summary>
                            <ul>
                                <?php foreach ($items as $key => [$item, $path]): ?>
                                    <li><a href="<?= esc(site_url($path), 'attr') ?>" <?= ($isAssignedLogin ? ($currentPage === $key && $currentModule === $group) : $key === $active) ? 'aria-current="page"' : '' ?>><?= esc($item) ?></a></li>
                                <?php endforeach ?>
                            </ul>
                        </details>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    </nav>
</div>
<button class="syndash-overlay" type="button" aria-label="Close sidebar" data-menu-toggle></button>
<script>
    (() => {
        const wrapper = document.currentScript.closest('.wrapper');
        const profile = wrapper.querySelector('.workspace-profile');
        document.addEventListener('click', event => {
            if (!profile.contains(event.target)) profile.open = false;
        });
        profile.addEventListener('keydown', event => {
            if (event.key === 'Escape' && profile.open) {
                profile.open = false;
                profile.querySelector('summary').focus();
            }
        });
        const toggles = wrapper.querySelectorAll('[data-menu-toggle]');
        const groups = wrapper.querySelectorAll('.syndash-menu-group');
        const setSidebar = open => {
            wrapper.classList.toggle('syndash-sidebar-open', open);
            toggles[0].setAttribute('aria-expanded', open);
            if (open) toggles[1].focus();
            else toggles[0].focus();
        };
        toggles.forEach(button => button.addEventListener('click', () => setSidebar(!wrapper.classList.contains('syndash-sidebar-open'))));
        groups.forEach(group => group.addEventListener('toggle', () => {
            if (group.open) groups.forEach(other => { if (group !== other) other.open = false; });
        }));
        document.addEventListener('click', event => {
            groups.forEach(group => { if (!group.contains(event.target)) group.open = false; });
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && wrapper.classList.contains('syndash-sidebar-open')) setSidebar(false);
            else if (event.key === 'Escape') groups.forEach(group => {
                if (group.open) { group.open = false; group.querySelector('summary').focus(); }
            });
        });
    })();
</script>
<?php endif ?>
<script>
    (() => {
        const themeSelect = document.querySelector('[data-workspace-theme]');
        const screenSelect = document.querySelector('[data-workspace-screen]');
        const saved = (key, fallback) => {
            try { return localStorage.getItem(key) || fallback; }
            catch { return fallback; }
        };
        const applyTheme = value => {
            document.body.dataset.theme = value === 'dark' ? 'dark' : 'light';
            try { localStorage.setItem('workspace-theme', document.body.dataset.theme); } catch {}
        };
        const applyScreen = value => {
            document.body.dataset.screenSize = ['laptop', 'tablet', 'mobile'].includes(value) ? value : 'auto';
            try { localStorage.setItem('workspace-screen-size', document.body.dataset.screenSize); } catch {}
        };
        const theme = saved('workspace-theme', 'light');
        const screen = saved('workspace-screen-size', 'auto');
        applyTheme(theme);
        applyScreen(screen);
        if (themeSelect) { themeSelect.value = document.body.dataset.theme; themeSelect.addEventListener('change', () => applyTheme(themeSelect.value)); }
        if (screenSelect) { screenSelect.value = document.body.dataset.screenSize; screenSelect.addEventListener('change', () => applyScreen(screenSelect.value)); }
    })();
</script>
