<?php
$detailsOnly = $selected !== null && service('request')->getGet('mode') === 'view';
$showForm = $selected !== null || service('request')->getGet('mode') === 'add';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CRM · Leads and follow-ups</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
</head>
<body>
<div class="wrapper syndash-workspace workspace-crm">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company') + ['screen' => 'crm']) ?>
    <div class="page-wrapper">
        <main class="page-content">
            <?= view('mlm/shared/navigation/module_tabs', compact('account') + ['screen' => 'crm']) ?>
            <div class="page-heading"><div><h1>Leads and follow-ups</h1><p class="muted">Keep track of potential customers and when to contact them next.</p></div>
                <a href="<?= esc(site_url('mlm/crm'), 'attr') ?><?= $showForm ? '' : '?mode=add' ?>" class="btn <?= $showForm ? 'btn-outline-secondary' : 'btn-primary' ?>"><?= $showForm ? 'Back to list' : '+ Add lead' ?></a>
            </div>
            <?= view('mlm/shared/notices') ?>
            <?php if (! $showForm): ?>
            <?= view('mlm/shared/record_tabs', ['listUrl' => site_url('mlm/crm'), 'viewParam' => 'records', 'selectedView' => $filters['records']]) ?>
            <form method="get" class="card radius-15 p-3" action="<?= esc(site_url('mlm/crm'), 'attr') ?>">
                <div class="row align-items-end">
                    <div class="col-md search-column"><label>Search<input type="search" name="q" maxlength="120" value="<?= esc($filters['q'], 'attr') ?>" placeholder="Name, email or phone"></label></div>
                    <div class="col-md"><label>Status<select name="status"><option value="">All statuses</option>
                        <?php foreach ($statuses as $key => $name): ?>
                            <option value="<?= $key ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= $name ?></option>
                        <?php endforeach ?>
                    </select></label></div>
                    <div class="col-md"><label>Records<select name="records">
                        <?php foreach (['' => 'Active', 'archived' => 'Archived', 'all' => 'All records'] as $key => $name): ?>
                            <option value="<?= $key ?>" <?= $filters['records'] === $key ? 'selected' : '' ?>><?= $name ?></option>
                        <?php endforeach ?>
                    </select></label></div>
                    <div class="col-md-auto mb-3"><button class="btn btn-primary">Filter</button> <a class="btn btn-outline-secondary" href="<?= esc(site_url('mlm/crm'), 'attr') ?>">Clear</a></div>
                </div>
            </form>
            <div class="dashboard-grid full-width">
                <section class="card radius-15 table-responsive" aria-label="Leads">
                    <table class="directory">
                        <thead><tr><th scope="col">Name</th><th scope="col">Contact</th><th scope="col">Status</th><th scope="col">Next follow-up</th><th scope="col">Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($leads as $lead): ?>
                            <tr>
                                <td><a href="<?= esc(site_url('mlm/crm/' . $lead['id']), 'attr') ?>#lead-form"><?= esc($lead['name']) ?></a></td>
                                <td><?= esc($lead['email']) ?><small><?= esc($lead['phone']) ?></small></td>
                                <td><?= esc($statuses[$lead['status']]) ?><?= $lead['archived'] ? ' · Archived' : '' ?></td>
                                <td><?= esc($lead['follow_up'] ?? '—') ?></td>
                                <td><div class="d-flex gap-2">
                                    <?php $leadUrl = site_url('mlm/crm/' . $lead['id']); ?>
                                    <?= view('mlm/shared/action_icon', ['kind' => 'details', 'url' => $leadUrl . '?mode=view']) ?>
                                    <?= view('mlm/shared/action_icon', ['kind' => 'edit', 'url' => $leadUrl]) ?>
                                    <form method="post" action="<?= esc($leadUrl, 'attr') ?>">
                                        <?= csrf_field() ?>
                                        <?php if ($filters['records'] === 'archived'): ?><input type="hidden" name="records" value="archived"><?php endif ?>
                                        <?= view('mlm/shared/action_icon', ['kind' => $lead['archived'] ? 'restore' : 'archive']) ?>
                                        <?php if ($lead['archived'] && $filters['records'] === 'archived'): ?><?= view('mlm/shared/action_icon', ['kind' => 'delete']) ?><?php endif ?>
                                    </form>
                                </div></td>
                            </tr>
                        <?php endforeach ?>
                        <?php if ($leads === []): ?><tr><td colspan="5">No leads yet.</td></tr><?php endif ?>
                        </tbody>
                    </table>
                </section>
            </div>
            <?php elseif ($detailsOnly): ?>
                <section class="card radius-15 p-4">
                    <h2 class="mb-3"><?= esc($selected['name']) ?></h2>
                    <dl class="record-fields module-editor-fields">
                        <?php foreach (['email' => 'Email', 'phone' => 'Phone', 'lead_source' => 'Lead source',
                            'product_interest' => 'Product or service', 'follow_up' => 'Next follow-up', 'notes' => 'Notes'] as $field => $caption): ?>
                            <div><dt><?= $caption ?></dt><dd><?= nl2br(esc($selected[$field] ?: '—')) ?></dd></div>
                        <?php endforeach ?>
                        <div><dt>Status</dt><dd><?= esc($statuses[$selected['status']]) ?></dd></div>
                    </dl>
                    <div><?= view('mlm/shared/action_icon', ['kind' => 'edit', 'url' => site_url('mlm/crm/' . $selected['id'])]) ?></div>
                </section>
            <?php else: ?>
                <section class="card radius-15 p-4" id="lead-form">
                    <h2 class="mb-3"><?= $selected === null ? 'Add lead' : 'Edit lead' ?></h2>
                    <form method="post" action="<?= esc(site_url('mlm/crm' . ($selected === null ? '' : '/' . $selected['id'])), 'attr') ?>">
                        <?= csrf_field() ?>
                        <div class="record-fields module-editor-fields">
                        <label>Name<input name="name" maxlength="120" required value="<?= esc($selected['name'] ?? '', 'attr') ?>"></label>
                        <label>Email<input type="email" name="email" maxlength="190" value="<?= esc($selected['email'] ?? '', 'attr') ?>"></label>
                        <label>Phone<input type="tel" name="phone" maxlength="30" value="<?= esc($selected['phone'] ?? '', 'attr') ?>"></label>
                        <label>Lead source<input name="lead_source" maxlength="120" placeholder="Website, referral or walk-in" value="<?= esc($selected['lead_source'] ?? '', 'attr') ?>"></label>
                        <label>Product or service of interest<input name="product_interest" maxlength="120" value="<?= esc($selected['product_interest'] ?? '', 'attr') ?>"></label>
                        <label>Status<select name="status">
                            <?php foreach ($statuses as $key => $name): ?>
                                <option value="<?= esc($key, 'attr') ?>" <?= ($selected['status'] ?? 'new') === $key ? 'selected' : '' ?>><?= esc($name) ?></option>
                            <?php endforeach ?>
                        </select></label>
                        <label>Next follow-up<input type="date" name="follow_up" value="<?= esc($selected['follow_up'] ?? '', 'attr') ?>"></label>
                        <label class="module-editor-wide">Notes<textarea class="form-control mt-1" name="notes" maxlength="1000" rows="4"><?= esc($selected['notes'] ?? '') ?></textarea></label>
                        </div>
                        <button type="submit" class="btn btn-primary">Save lead</button>
                    </form>
                    <?php if ($selected !== null): ?>
                        <form class="mt-3" method="post" action="<?= esc(site_url('mlm/crm/' . $selected['id']), 'attr') ?>">
                            <?= csrf_field() ?>
                            <?= view('mlm/shared/action_icon', ['kind' => $selected['archived'] ? 'restore' : 'archive']) ?>
                        </form>
                    <?php endif ?>
                </section>
            <?php endif ?>
        </main>
    </div>
</div>
</body>
</html>
