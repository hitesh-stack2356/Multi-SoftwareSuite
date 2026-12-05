<?php $screen = 'profile'; $role = $account['company_id'] === null ? 'Platform owner' : ($account['member_id'] === null ? 'Company admin' : 'Member'); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
</head>
<body>
<div class="wrapper syndash-workspace">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company', 'screen')) ?>
    <div class="page-wrapper"><main class="page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account', 'screen')) ?>
        <h1 class="mb-3">My Profile</h1>
        <?= view('mlm/shared/notices') ?>
        <section class="card radius-15 p-4 profile-overview">
            <span class="profile-avatar"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'profile']) ?></span>
            <div>
                <h2><?= esc($account['email']) ?></h2>
                <p class="muted mb-2"><?= esc($company['brand_name'] ?: $company['name']) ?></p>
                <span class="record-status status-active"><?= esc($role) ?></span>
            </div>
        </section>
        <section class="card radius-15 p-4" aria-labelledby="change-password">
            <h2 class="mb-3" id="change-password">Change password</h2>
            <form method="post" action="<?= esc(site_url('mlm/profile/password'), 'attr') ?>">
                <?= csrf_field() ?>
                <div class="record-fields">
                    <?php foreach (['new_password' => 'New password', 'confirm_password' => 'Confirm new password'] as $field => $caption): ?>
                        <div class="mb-3">
                            <label class="mb-0" for="profile-<?= $field ?>"><?= $caption ?></label>
                            <div class="password-input">
                                <input id="profile-<?= $field ?>" name="<?= $field ?>" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                                <button type="button" class="password-toggle" aria-controls="profile-<?= $field ?>" aria-label="Show <?= strtolower($caption) ?>" data-password-label="<?= strtolower($caption) ?>" hidden>
                                    <span data-show><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'eye']) ?></span>
                                    <span data-hide hidden><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'eye-off']) ?></span>
                                </button>
                            </div>
                        </div>
                    <?php endforeach ?>
                </div>
                <button type="submit" class="btn btn-primary">Update password</button>
            </form>
        </section>
    </main></div>
</div>
<script>
    document.querySelectorAll('.password-toggle').forEach(button => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        button.hidden = false;
        button.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.querySelector('[data-show]').hidden = show;
            button.querySelector('[data-hide]').hidden = !show;
            button.setAttribute('aria-label', (show ? 'Hide ' : 'Show ') + button.dataset.passwordLabel);
        });
    });
</script>
</body>
</html>
