<?php if ($account['company_id'] !== null && $account['member_id'] === null): ?>
    <?php
    $isCrm = in_array($screen, ['crm', 'crm-dashboard'], true);
    $navigation = config('MlmModules')->navigation();
    $module = $moduleLabel ?? match ($screen) {
        'home' => 'Home',
        'profile' => 'Profile',
        'guide' => 'Guide',
        default => $isCrm ? 'CRM' : 'MLM',
    };
    $assignedLogin = ($account['demo_modules'] ?? null) !== null;
    if ($assignedLogin) {
        $grantedModules = json_decode($account['demo_modules'], true) ?: [];
        $navigation = array_intersect_key(config('MlmModules')->demoNavigation(), array_fill_keys($grantedModules, true));
        $permissionMap = json_decode((string) ($account['delegated_permissions'] ?? ''), true);
        if (is_array($permissionMap)) {
            foreach ($navigation as $moduleName => $modulePages) {
                foreach ($modulePages as $pageKey => $_definition) {
                    if (empty($permissionMap[$moduleName][$pageKey]['view'])) unset($navigation[$moduleName][$pageKey]);
                }
                if ($navigation[$moduleName] === []) unset($navigation[$moduleName]);
            }
        }
        $tabs = [];
        foreach ($navigation as $name => $pages) {
            $first = $name === 'Website' && isset($pages['websites']) ? 'websites' : (string) array_key_first($pages);
            $tabs[$name] = 'mlm/demo/' . rawurlencode($name) . '/' . rawurlencode($first);
        }
        $tabs['Guide'] = 'mlm/guide';
    } else {
        $tabs = ['Home' => 'mlm/home'];
        foreach ($navigation as $name => $pages) {
            $tabs[$name] = reset($pages)[1];
        }
        $tabs['Guide'] = 'mlm/guide';
    }
    if ($module === 'School') {
        unset($tabs['Visit']);
    }
    if ($module === 'Visit' && isset($navigation['Visit']['locations'])) {
        unset($navigation['Visit']['locations']);
    }
    $colors = config('MlmModules')->colors();
    $colors['Guide'] = '#265782';
    // CRM ke liye screenshot wale chaar seedhe shortcut dikhate hain.
    $modulePages = $navigation[$module] ?? [];
    if ($isCrm && ! $assignedLogin) {
        $modulePages = [
            'crm-dashboard' => ['Dashboard', 'mlm/crm/dashboard'],
            'crm' => ['Leads', 'mlm/crm'],
            'crm-products' => ['Products', 'mlm/crm/dashboard#product-leads'],
            'crm-status' => ['Lead Status', 'mlm/crm/dashboard#lead-status'],
        ];
    }
    ?>
    <div class="workspace-tab-bar">
    <nav aria-label="Modules" class="syndash-modules nav nav-tabs animated-tab-nav">
        <?php foreach ($tabs as $name => $path): ?>
            <a class="nav-link<?= $module === $name ? ' active' : '' ?>" style="--tab-color:<?= $colors[$name] ?>"
                <?= $module === $name ? 'aria-current="page"' : '' ?> href="<?= esc(site_url($path), 'attr') ?>"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => $name]) ?><span><?= esc($name) ?></span></a>
        <?php endforeach ?>
        <span class="tab-indicator" aria-hidden="true" hidden></span>
    </nav>
    <?php if ($modulePages !== []): ?>
        <nav class="module-shortcuts animated-tab-nav<?= $module === 'School' ? ' school-shortcuts' : '' ?>" aria-label="<?= $module ?> pages" style="--module-color:<?= $colors[$module] ?>">
            <?php foreach ($modulePages as $key => [$label, $path]): ?>
                <?php $shortcutUrl = $assignedLogin
                    ? site_url('mlm/demo/' . rawurlencode($module) . '/' . rawurlencode((string) $key))
                    : ($isCrm ? site_url($path) : config('MlmModules')->pageUrl($path)); ?>
                <?php $isActive = $screen === $key || ($isCrm && $key === 'crm-dashboard' && $screen === 'crm-dashboard'); ?>
                <a class="btn btn-sm <?= $isActive ? 'btn-primary' : 'btn-outline-primary' ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?><?= $isCrm && in_array($key, ['crm-products', 'crm-status'], true) ? ' data-crm-anchor' : '' ?> href="<?= esc($shortcutUrl, 'attr') ?>"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => $key]) ?><span><?= esc($label) ?></span></a>
            <?php endforeach ?>
            <span class="tab-indicator" aria-hidden="true" hidden></span>
        </nav>
    <?php endif ?>
    </div>
    <script>
        (() => {
            const bar = document.currentScript.previousElementSibling;
            const content = bar.parentElement;
            const measure = () => content.style.setProperty('--workspace-tabs-height', bar.offsetHeight + 'px');
            measure();
            new ResizeObserver(measure).observe(bar);
        })();
        document.querySelectorAll('.animated-tab-nav').forEach(nav => {
            const indicator = nav.querySelector('.tab-indicator');
            const active = nav.querySelector('[aria-current="page"]');
            if (!active) return;

            let selected = active;
            let navigationTimer;
            const placeIndicator = () => {
                indicator.style.setProperty('--indicator-left', selected.offsetLeft + 'px');
                indicator.style.setProperty('--indicator-width', selected.offsetWidth + 'px');
                indicator.style.setProperty('--indicator-color', getComputedStyle(selected).getPropertyValue('--tab-color').trim()
                    || getComputedStyle(nav).getPropertyValue('--module-color').trim());
                indicator.hidden = false;
            };
            placeIndicator();
            new ResizeObserver(placeIndicator).observe(nav);
            window.addEventListener('pageshow', () => {
                selected = active;
                placeIndicator();
            });
            nav.addEventListener('click', event => {
                const link = event.target.closest('a[href]');
                if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey
                    || matchMedia('(prefers-reduced-motion: reduce)').matches) return;

                selected = link;
                placeIndicator();
                if (link.pathname === location.pathname && link.search === location.search && link.hash) return;

                event.preventDefault();
                clearTimeout(navigationTimer);
                navigationTimer = setTimeout(() => location.assign(link.href), 180);
            });
        });
        const crmAnchors = document.querySelectorAll('[data-crm-anchor]');
        const setCrmAnchor = () => {
            crmAnchors.forEach(link => link.removeAttribute('aria-current'));
            const nav = document.querySelector('.module-shortcuts[aria-label="CRM pages"]');
            const dashboardLink = nav?.querySelector('a[href*="/crm/dashboard"]:not([data-crm-anchor])');
            if (!location.hash) {
                if (nav && dashboardLink && location.pathname.includes('/crm/dashboard')) dashboardLink.setAttribute('aria-current', 'page');
                return;
            }
            dashboardLink?.removeAttribute('aria-current');
            const selected = [...crmAnchors].find(link => new URL(link.href).hash === location.hash);
            selected?.setAttribute('aria-current', 'page');
            const indicator = nav?.querySelector('.tab-indicator');
            if (selected && indicator) {
                indicator.style.setProperty('--indicator-left', selected.offsetLeft + 'px');
                indicator.style.setProperty('--indicator-width', selected.offsetWidth + 'px');
                indicator.style.setProperty('--indicator-color', '#ec1768');
                indicator.hidden = false;
            }
        };
        setCrmAnchor();
        window.addEventListener('hashchange', setCrmAnchor);
    </script>
<?php endif ?>
