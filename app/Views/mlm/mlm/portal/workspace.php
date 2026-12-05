<?php
$isLogin = $screen === 'login';
$isOwner = $screen === 'companies';
$title = match ($screen) {
    'login' => 'Sign in',
    'companies' => 'Companies',
    'members' => 'Members',
    'network' => 'Sponsor network',
};
$home = $isOwner ? 'mlm/companies' : 'mlm/members';
$workspace = $isOwner ? 'Owner workspace' : (($company['brand_name'] ?? '') ?: ($company['name'] ?? 'MLM Workspace'));
$role = $isOwner ? 'Platform owner' : 'Company admin';
$theme = base_url('public/assets/syndash/');
$isDetail = isset($record);
$stats = $isDetail ? [] : match ($screen) {
    'companies' => [
        'Client companies' => count($companies),
        'Companies with members' => count(array_filter($companies, static fn ($client) => (int) $client['member_count'] > 0)),
        'Members across companies' => array_sum(array_column($companies, 'member_count')),
    ],
    'members', 'network' => [
        'Total members' => count($members),
        'Members with a sponsor' => count(array_filter($members, static fn ($member) => $member['sponsor_id'] !== null)),
        'Members who invited someone' => count($referrals),
    ],
    default => [],
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?> · MLM Workspace</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc($theme . 'css2/app.css', 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
</head>
<body>
<?php if ($isLogin): ?>
    <main class="auth-layout">
        <section class="auth-form">
            <div class="form-width">
                <div class="text-center mb-4">
                    <div class="login-brand">
                        <?php if ($loginBrand === null || ! empty($loginBrand['logo'])): ?><img src="<?= esc(($loginBrand['logo'] ?? null) ?: ($theme . 'images/logo-icon.png'), 'attr') ?>" width="44" height="44" alt=""><?php endif ?>
                        <?php if ($loginBrand === null): ?><span>Syndash</span><?php endif ?>
                    </div>
                    <h1>Sign in</h1>
                    <p class="muted">Use your owner, company admin or member email.</p>
                </div>
                <?= view('mlm/shared/notices') ?>
                <?php if ($loginPreview): ?><div class="login-preview-note"><span><strong>Company login preview</strong><br>Read-only preview. Sign-in is disabled here.</span><a href="<?= esc(site_url('mlm/setup/company?section=branding'), 'attr') ?>">Back to settings</a></div><?php endif ?>
                <form method="post" action="<?= esc(site_url('mlm/login'), 'attr') ?>">
                    <?= csrf_field() ?>
                    <?php if (! empty($loginBrand['company_id'])): ?><input type="hidden" name="company" value="<?= (int) $loginBrand['company_id'] ?>"><?php endif ?>
                    <label>Email <input type="email" name="email" required maxlength="190" autocomplete="username" placeholder="name@company.com" <?= $loginPreview ? 'disabled' : '' ?>></label>
                    <label for="login-password" class="mb-0">Password</label>
                    <div class="password-input mb-3">
                        <input id="login-password" type="password" name="password" required autocomplete="current-password" <?= $loginPreview ? 'disabled' : '' ?>>
                        <button type="button" class="password-toggle" aria-controls="login-password" aria-label="Show password" hidden>
                            <?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'eye']) ?>
                        </button>
                    </div>
                    <button class="btn btn-primary w-100" type="submit" <?= $loginPreview ? 'disabled' : '' ?>><?= $loginPreview ? 'Preview only' : 'Sign in' ?></button>
                </form>
            </div>
        </section>
        <div class="auth-intro" aria-hidden="true">
            <img class="login-art" src="<?= esc($theme . 'images/login-images/login-frent-img.jpg', 'attr') ?>" alt="">
        </div>
    </main>
    <script>
        const password = document.getElementById('login-password');
        const togglePassword = document.querySelector('[aria-controls="login-password"]');
        togglePassword.hidden = false;
        togglePassword.addEventListener('click', () => {
            const visible = password.type === 'password';
            password.type = visible ? 'text' : 'password';
            togglePassword.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
            togglePassword.setAttribute('aria-pressed', String(visible));
        });
    </script>
<?php else: ?>
    <div class="wrapper syndash-workspace">
        <?= view('mlm/shared/navigation/syndash_navigation', ['account' => $account, 'screen' => $screen,
            'company' => $company ?? ['name' => $workspace, 'brand_name' => null]]) ?>
        <div class="page-wrapper">
            <main class="page-content">
                <?= view('mlm/shared/navigation/module_tabs', compact('account', 'screen')) ?>
                <div class="page-heading">
                    <div>
                        <h1><?= $isDetail ? esc($record['name']) : $title ?></h1>
                        <p class="muted"><?= $isDetail ? ($isOwner ? 'Company details' : 'Member profile') : match ($screen) {
                            'companies' => 'Create client accounts and see how many members each company has.',
                            'members' => 'Add members and see who invited them.',
                            'network' => 'See each member and the people they invited directly.',
                        } ?></p>
                    </div>
                    <?php if ($isDetail): ?>
                        <a class="btn btn-outline-secondary" href="<?= esc(site_url($home), 'attr') ?>">Back to <?= $isOwner ? 'companies' : 'members' ?></a>
                    <?php elseif ($screen !== 'network'): ?>
                        <a class="btn btn-primary" href="#add-record"><?= $isOwner ? '+ Add company' : '+ Add member' ?></a>
                    <?php endif ?>
                </div>
                <?= view('mlm/shared/notices') ?>
                <?php if ($isDetail): ?>
                    <?= view('mlm/shared/details', $isOwner ? compact('record', 'isOwner', 'companyLogins') : compact('record', 'isOwner', 'sponsors', 'invited')) ?>
                <?php else: ?>
                <?= view('mlm/shared/syndash_cards', ['metrics' => array_map('number_format', $stats)]) ?>
                <div class="dashboard-grid full-width">
                    <section class="panel card radius-15" aria-labelledby="directory-heading">
                        <div class="panel-header">
                            <h2 id="directory-heading"><?= match ($screen) {
                                'companies' => 'Company directory',
                                'members' => 'Member directory',
                                'network' => 'Direct referrals',
                            } ?></h2>
                            <label class="search" hidden>
                                <span class="visually-hidden">Search <?= $isOwner ? 'companies' : 'members' ?></span>
                                <input id="directory-search" type="search" placeholder="<?= $isOwner ? 'Search companies' : 'Search members' ?>">
                            </label>
                        </div>
                        <div class="table-responsive">
                            <?php if ($isOwner): ?>
                                <table class="directory">
                                    <thead><tr><th scope="col">Company</th><th scope="col">Admin email</th><th scope="col">Members</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($companies as $client): ?>
                                        <tr data-search-row><td><a href="<?= esc(site_url('mlm/companies/' . $client['id']), 'attr') ?>"><strong><?= esc($client['name']) ?></strong></a></td><td><?= esc($client['email']) ?></td><td><?= (int) $client['member_count'] ?></td></tr>
                                    <?php endforeach ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <table class="directory">
                                    <thead><tr><th scope="col">Member</th><th scope="col"><?= $screen === 'network' ? 'People invited' : 'Sponsor' ?></th><th scope="col">Direct referrals</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($members as $member): ?>
                                        <?php $invited = $referrals[$member['id']] ?? []; ?>
                                        <tr data-search-row>
                                            <td><a href="<?= esc(site_url('mlm/members/' . $member['id']), 'attr') ?>"><strong><?= esc($member['name']) ?></strong></a><small><?= esc($member['email']) ?></small></td>
                                            <td><?= $screen === 'network' ? esc($invited === [] ? 'None yet' : implode(', ', $invited)) : esc($member['sponsor_name'] ?? 'No sponsor') ?></td>
                                            <td><span class="count"><?= count($invited) ?></span></td>
                                        </tr>
                                    <?php endforeach ?>
                                    </tbody>
                                </table>
                            <?php endif ?>
                        </div>
                        <?php if (($isOwner ? $companies : $members) === []): ?>
                            <p class="empty">No <?= $isOwner ? 'companies' : 'members' ?> have been added yet.</p>
                        <?php endif ?>
                        <p class="empty" id="no-results" role="status" hidden>No matching records.</p>
                    </section>
                    <?php if ($screen !== 'network'): ?>
                        <section class="panel form-panel card radius-15" id="add-record">
                            <h2><?= $isOwner ? 'Add company' : 'Add member' ?></h2>
                            <p class="muted"><?= $isOwner ? 'Set the email and password your client will use to sign in.' : 'A sponsor is the person who invited this member.' ?></p>
                            <form method="post" action="<?= esc(site_url($home), 'attr') ?>">
                                <?= csrf_field() ?>
                                <label><?= $isOwner ? 'Company name' : 'Full name' ?><input name="name" required maxlength="120"></label>
                                <label><?= $isOwner ? 'Admin email' : 'Member email' ?><input type="email" name="email" required maxlength="190"></label>
                                <?php if ($isOwner): ?>
                                    <label>Admin password
                                        <input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password" aria-describedby="password-help">
                                        <small id="password-help">Use 12 or more characters and an email that has no existing login.</small>
                                    </label>
                                <?php else: ?>
                                    <label>Sponsor
                                        <select name="sponsor_id">
                                            <option value="">No sponsor</option>
                                            <?php foreach ($members as $member): ?>
                                                <option value="<?= (int) $member['id'] ?>"><?= esc($member['name']) ?> (<?= esc($member['email']) ?>)</option>
                                            <?php endforeach ?>
                                        </select>
                                    </label>
                                <?php endif ?>
                                <button class="btn btn-primary w-100" type="submit"><?= $isOwner ? 'Create company' : 'Add member' ?></button>
                            </form>
                        </section>
                    <?php endif ?>
                </div>
                <?php endif ?>
            </main>
        </div>
    </div>
    <script>
        const search = document.querySelector('#directory-search');
        const rows = [...document.querySelectorAll('[data-search-row]')];
        if (search && rows.length > 0) {
            search.closest('label').hidden = false;
            const empty = document.querySelector('#no-results');
            search.addEventListener('input', () => {
                const term = search.value.trim().toLowerCase();
                rows.forEach(row => {
                    row.hidden = !row.textContent.toLowerCase().includes(term);
                });
                empty.hidden = rows.some(row => !row.hidden);
            });
        }
    </script>
<?php endif ?>
</body>
</html>
