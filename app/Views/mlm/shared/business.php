<?php
$theme = base_url('public/assets/syndash/css2/app.css');
$label = ($navModule ?? '') === 'Setup' && $screen === 'settings' ? 'My Company' : $menu[$screen];
$reportable = $admin && in_array($screen, ['products', 'orders', 'earnings', 'payouts', 'activity'], true);
$setupAccounts = $setupAccounts ?? false;
$accountRecords = $accountRecords ?? 'current';
$exportQuery = http_build_query(array_filter($filters, static fn ($value) => $value !== ''));
$statusOptions = match ($screen) {
    'orders' => ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'returned' => 'Returned', 'cancelled' => 'Cancelled'],
    'earnings' => ['confirmed' => 'Earned', 'returned' => 'Reversed'],
    'payouts' => ['requested' => 'Requested', 'approved' => 'Approved', 'paid' => 'Paid', 'rejected' => 'Rejected'],
    default => [],
};
$tone = static fn ($status) => match ($status) {
    'confirmed', 'paid' => 'completed', 'returned', 'cancelled', 'rejected' => 'cancelled',
    'approved' => 'active', default => 'pending',
};
$toggleEditor = $admin && in_array($screen, ['products', 'orders', 'accounts', 'placement'], true) && ! $setupAccounts;
$editorOpen = ($toggleEditor && ($editing !== null || $productDetail !== null || service('request')->getGet('mode') === 'add'))
    || ($setupAccounts && $editing !== null);
$money = static fn ($amount) => '₹' . number_format((int) $amount / 100, 2);
$decimal = static fn ($amount) => number_format((int) $amount / 100, 2, '.', '');
$orderDate = \App\Models\Mlm\MlmOperations::orderDate(...);
$businessRoute = static fn ($page) => ($navModule ?? '') === 'Setup'
    ? match ($page) { 'settings' => 'mlm/setup/company', 'accounts' => 'mlm/setup/member-logins', default => 'mlm/business/' . $page }
    : 'mlm/business/' . $page;
$link = static fn ($page) => esc(site_url($businessRoute($page)), 'attr');
$brand = $company['brand_name'] ?: $company['name'];
$color = preg_match('/^#[a-fA-F0-9]{6}$/D', $company['brand_color']) ? $company['brand_color'] : '#673ab7';
$isSetupCompany = $screen === 'settings' && ($navModule ?? '') === 'Setup';
$companyEdit = $isSetupCompany && service('request')->getGet('mode') === 'edit';
$companySections = ['branding' => 'Company branding', 'commission' => 'Commission & rank', 'certificate' => 'Certificate artwork'];
$companyUrl = static fn (string $section, bool $edit = false) => esc(site_url('mlm/setup/company') . '?section=' . $section . ($edit ? '&mode=edit' : ''), 'attr');
$options = static function (array $records, string $field, string $title, int $selectedId = 0): void {
    ?>
    <label><?= esc($title) ?>
        <select name="<?= esc($field, 'attr') ?>" required>
            <option value="">Choose <?= esc(strtolower($title)) ?></option>
            <?php foreach ($records as $entry): ?>
                <option value="<?= (int) $entry['id'] ?>" <?= (int) $entry['id'] === $selectedId ? 'selected' : '' ?>><?= esc($entry['name']) ?><?= isset($entry['email']) ? ' (' . esc($entry['email']) . ')' : '' ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <?php
};
$columns = match ($screen) {
    'accounts' => $setupAccounts ? ['Member', 'Email', 'Login type', 'Access', 'Actions'] : ['Member', 'Email', 'Login'],
    'placement' => ['Member', 'Parent', 'Side'],
    'team' => ['Name', 'Sponsor level'],
    'products' => ['Product', 'Price', 'Status', 'Action'],
    'orders' => $admin ? ['Order number', 'Date', 'Seller', 'Product', 'Total', 'Status', 'Action'] : ['Order number', 'Date', 'Product', 'Total', 'Status'],
    'earnings' => ['Order', 'Member', 'Reason', 'Amount', 'Status'],
    'payouts' => $admin ? ['Request', 'Member', 'Amount', 'Status', 'Payment reference', 'Action'] : ['Request', 'Amount', 'Status', 'Payment reference'],
    'activity' => ['Time', 'Who', 'Change'],
    default => [],
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($label) ?> · <?= esc($brand) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc($theme, 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
    <style>
        .syndash-company { border-inline-start: 3px solid <?= $color ?>; }
        .table-actions { display: flex; flex-wrap: wrap; gap: 6px; }
        .order-actions { align-items: center; flex-wrap: nowrap; white-space: nowrap; }
        .table-actions input { min-width: 130px; margin: 0; }
        .directory caption { padding-inline: 16px; }
        .business-form { width: 100%; }
        .business-editor { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 20px; }
        .business-editor > label { min-width: 0; margin-bottom: 0; }
        .business-editor > p { grid-column: 1 / -1; margin: 0; }
        .business-editor > button { grid-column: 1 / -1; justify-self: start; }
        .order-editor { grid-template-columns: repeat(2, minmax(0, 1fr)) minmax(90px, 0.4fr); }
        @media (max-width: 680px) { .business-editor { grid-template-columns: minmax(0, 1fr); } }
        .settings-content, .settings-form { max-width: none; }
        .setup-login-bin-tabs { display:flex; gap:8px; margin:0 0 12px; }
        .settings-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
        .settings-grid fieldset { min-width: 0; padding: 16px; border: 1px solid var(--line); border-radius: 10px; }
        .settings-grid legend { float: none; width: auto; padding: 0 6px; margin-bottom: 0; font-size: 1rem; font-weight: 700; }
        .settings-grid input[type="color"] { width: 72px; min-width: 72px; max-width: 72px; height: 40px; padding: 4px; cursor: pointer; }
        .certificate-default-preview { display:block; width:auto; max-width:220px; height:96px; object-fit:contain; padding:6px; margin:8px 0 12px; border:1px solid #d8dced; border-radius:8px; background:#fff; }
        .settings-content, .settings-content * { font-weight:400 !important; }
        .settings-content .module-permission-editor * { font-weight:400 !important; }
        .settings-content h1 { font-size:2rem; }
        .settings-content h2, .settings-content h3, .settings-content h4, .settings-content legend { font-weight:400 !important; }
        .settings-content .settings-grid fieldset, .settings-content .settings-grid > fieldset { background:#fff; }
        .setup-screen .settings-grid { grid-template-columns:minmax(0, 1fr); }
        .setup-screen .settings-grid fieldset { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:8px 16px; }
        .setup-screen .settings-grid legend { grid-column:1 / -1; }
        .setup-screen .settings-grid fieldset > p { grid-column:1 / -1; }
        .setup-screen .settings-grid fieldset > label:not(:has(> input[type=checkbox])) { display:grid; grid-template-columns:minmax(125px, .8fr) minmax(0, 1.2fr); align-items:center; column-gap:10px; margin:0; font-size:.9rem; }
        .setup-screen .settings-grid fieldset > label:not(:has(> input[type=checkbox])) > :is(input, select, textarea) { grid-column:2; margin-top:0; min-width:0; }
        .setup-screen .settings-grid fieldset > label:not(:has(> input[type=checkbox])) > small { grid-column:2; margin-top:2px; font-size:.72rem; }
        .setup-screen .settings-grid fieldset > label:has(> input[type=checkbox]) { display:flex; align-items:center; gap:8px; margin:2px 0; }
        .company-setting-tabs { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:20px; padding:6px; border:1px solid #e4ddee; border-radius:14px; background:#f8f5fc; }
        .syndash-workspace .page-content .company-setting-tabs { flex-wrap:nowrap; overflow-x:auto; }
        .company-setting-tabs a { display:inline-flex; flex:none; white-space:nowrap; align-items:center; gap:6px; padding:7px 12px; border-radius:7px; color:#111; font-size:.85rem; text-decoration:none; }
        .company-setting-tabs .workspace-icon, .company-edit-button .workspace-icon { width:16px; height:16px; flex:none; }
        .company-edit-button { display:inline-flex; align-items:center; gap:6px; white-space:nowrap; }
        .company-setting-tabs a[aria-current="page"] { color:#fff; background:#673ab7; }
        .company-setting-tabs a:hover:not([aria-current]) { background:#ede4f9; }
        .company-settings-card { overflow:hidden; }
        .company-settings-card .company-settings-title { font-weight:700 !important; margin:0; }
        .company-settings-header, .company-settings-actions { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
        .company-settings-actions { justify-content:flex-end; border-top:1px solid #ece5f3; padding-top:18px; }
        .company-settings-card .company-summary { min-width:760px; }
        .company-summary-identity { display:flex; align-items:center; gap:10px; }
        .company-summary-identity img { width:38px; height:38px; flex:none; object-fit:contain; border:1px solid #e4ddee; border-radius:6px; background:#fff; }
        .company-summary-identity strong { font-weight:650 !important; }
        .company-summary-text { display:block; min-width:0; max-width:24ch; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .company-summary-text:focus { white-space:normal; overflow-wrap:anywhere; }
        .settings-content .company-settings-card table.company-summary thead th { color:#111; font-weight:650 !important; }
        .company-settings-card .company-summary td:last-child { white-space:normal; }
        .company-swatch { display:inline-block; width:16px; height:16px; margin-inline-end:8px; border:1px solid #0003; border-radius:4px; vertical-align:middle; }
        .company-settings-card input[type="file"]::file-selector-button { border:0; padding:6px 10px; margin-inline-end:8px; border-radius:6px; background:#f1e8fa; color:#542997; }
        @media (max-width: 620px) {
            .setup-screen .company-settings-card .settings-grid fieldset { grid-template-columns:minmax(0, 1fr); gap:8px; }
            .setup-screen .settings-grid fieldset > label:not(:has(> input[type=checkbox])) { grid-template-columns:minmax(105px, .8fr) minmax(0, 1.2fr); }
        }
        .settings-content .certificate-default-item { min-width:0; padding:14px; margin-bottom:14px; border:1px solid #e0e3eb; border-radius:10px; background:#fff; }
        .settings-content .certificate-default-item > label:first-child { font-size:1rem; color:#202a39; }
        .settings-content .certificate-default-help { display:block; margin:-8px 0 10px; color:#65738a; }
        .settings-content .settings-help { padding:10px 12px; border-left:3px solid #673ab7; border-radius:4px; background:#f8f5fd; color:#526078; }
        @media (max-width: 900px) { .settings-grid { grid-template-columns: 1fr; gap: 16px; } }
        .certificate-designer-grid { display:grid; grid-template-columns:minmax(0, 1fr) minmax(0, 1fr); gap:16px; align-items:start; }
        .certificate-designer-panel { min-width:0; padding:16px; border:1px solid #e4ddee; border-radius:12px; }
        .certificate-designer-panel h3 { margin-bottom:14px; }
        .certificate-designer-panel input[type="file"] { max-width:100%; }
        .certificate-preview-stage { display:grid; justify-items:center; gap:12px; padding:12px; border:1px solid #e4ddee; border-radius:10px; background:#f8f5fc; }
        .certificate-preview-image { display:block; width:100%; max-height:390px; object-fit:contain; }
        .certificate-preview-dialog { width:min(92vw, 960px); padding:16px; border:1px solid #e4ddee; border-radius:12px; }
        .certificate-preview-dialog::backdrop { background:#201533a0; }
        .certificate-preview-dialog img { display:block; width:100%; max-height:75vh; object-fit:contain; }
        .certificate-designer [hidden] { display:none !important; }
        @media (max-width: 760px) {
            .certificate-designer-grid { grid-template-columns:minmax(0, 1fr); }
        }
    </style>
</head>
<body>
<div class="wrapper syndash-workspace<?= ($navModule ?? '') === 'Setup' ? ' setup-screen' : '' ?>">
            <?= view('mlm/shared/navigation/syndash_navigation', ['account' => $account, 'company' => $company, 'screen' => $screen, 'current' => $navScreen ?? $screen]) ?>
    <div class="page-wrapper">
        <main class="page-content<?= $screen === 'settings' ? ' settings-content' : '' ?>">
            <?= view('mlm/shared/navigation/module_tabs', ['account' => $account, 'screen' => $navScreen ?? $screen, 'moduleLabel' => $navModule]) ?>
            <div class="page-heading">
                <h1><?= esc($label) ?></h1>
                <div class="d-flex gap-2 flex-wrap justify-content-end ms-auto">
                <?php if ($toggleEditor): ?>
                    <a class="btn <?= $editorOpen ? 'btn-outline-secondary' : 'btn-primary' ?>" href="<?= $link($screen) ?><?= $editorOpen ? '' : '?mode=add' ?>"><?= $editorOpen ? 'Back to list' : match ($screen) {
                        'products' => '+ Add product', 'orders' => '+ Record sale', 'accounts' => 'Set member password', 'placement' => 'Set placement',
                    } ?></a>
                <?php endif ?>
                <?php if ($reportable && ! $editorOpen): ?>
                        <a class="btn btn-outline-success" data-export-dialog="csv" href="<?= esc(site_url('mlm/business/' . $screen . '/csv/options') . ($exportQuery === '' ? '' : '?' . $exportQuery), 'attr') ?>">Download CSV</a>
                        <a class="btn btn-outline-primary" data-export-dialog="pdf" href="<?= esc(site_url('mlm/business/' . $screen . '/pdf') . ($exportQuery === '' ? '' : '?' . $exportQuery), 'attr') ?>">Download PDF</a>
                <?php endif ?>
                </div>
            </div>
            <?= view('mlm/shared/notices') ?>
            <?php if ($reportable && ! $editorOpen): ?>
                <?php foreach (['csv', 'pdf'] as $format): ?>
                    <dialog id="export-<?= $format ?>" class="export-dialog" aria-labelledby="export-title-<?= $format ?>">
                        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                            <h2 class="m-0" id="export-title-<?= $format ?>"><?= strtoupper($format) ?> options</h2>
                            <form method="dialog"><button class="btn-close" type="submit" aria-label="Close"></button></form>
                        </div>
                        <?= view('mlm/shared/export_form', compact('screen', 'format', 'filters', 'headings') + ['inline' => true, 'orders' => $screen === 'orders' ? $rows : []]) ?>
                    </dialog>
                <?php endforeach ?>
                <script>
                    document.querySelectorAll('[data-export-dialog]').forEach(link => {
                        const dialog = document.getElementById('export-' + link.dataset.exportDialog);
                        link.addEventListener('click', event => {
                            if (!dialog.showModal || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                            event.preventDefault();
                            dialog.showModal();
                        });
                    });
                </script>
            <?php endif ?>
            <?php if ($screen === 'products' && ! $editorOpen): ?>
                <?= view('mlm/shared/record_tabs', ['listUrl' => site_url('mlm/business/products'), 'viewParam' => 'status', 'selectedView' => $filters['status']]) ?>
            <?php endif ?>
            <?php if ($setupAccounts && ! $editorOpen): ?>
                <section class="card radius-15 p-3 mb-3" aria-label="Company admin and login setup">
                    <div class="company-settings-header">
                        <div>
                            <h2 class="h6 mb-1">Signed-in company admin</h2>
                            <a href="<?= esc(site_url('mlm/profile'), 'attr') ?>"><?= esc($account['email']) ?></a>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-primary" href="<?= esc(site_url('mlm/access'), 'attr') ?>">Set up assigned login</a>
                        </div>
                    </div>
                </section>
                <nav class="setup-login-bin-tabs record-view-tabs" aria-label="Member login records">
                    <?php foreach (['current' => 'Current', 'bin' => 'Bin', 'all' => 'All logins'] as $viewKey => $viewLabel): ?>
                        <a class="btn btn-sm <?= $accountRecords === $viewKey ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= esc(site_url('mlm/setup/member-logins') . ($viewKey === 'current' ? '' : '?records=' . $viewKey), 'attr') ?>" <?= $accountRecords === $viewKey ? 'aria-current="page"' : '' ?>><?= esc($viewLabel) ?></a>
                    <?php endforeach ?>
                </nav>
            <?php endif ?>
            <?php if (! $editorOpen && in_array($screen, ['products', 'orders', 'earnings', 'payouts', 'activity'], true)): ?>
                <form class="card radius-15 p-3" method="get" action="<?= $link($screen) ?>">
                    <?php if ($screen === 'products'): ?><input type="hidden" name="status" value="<?= esc($filters['status'], 'attr') ?>"><?php endif ?>
                    <div class="row align-items-end">
                        <div class="col-md search-column"><label>Search<input name="q" type="search" maxlength="120" value="<?= esc($filters['q'], 'attr') ?>" placeholder="<?= esc(match ($screen) {
                            'products' => 'Product name', 'orders' => 'Order number or product', 'earnings' => 'Member or order number',
                            'payouts' => 'Member or payment reference', default => 'Account or action',
                        }, 'attr') ?>"></label></div>
                        <?php if ($statusOptions !== []): ?><div class="col-md"><label>Status<select name="status">
                            <?php foreach (['' => 'All'] + $statusOptions as $value => $name): ?>
                                <option value="<?= $value ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= $name ?></option>
                            <?php endforeach ?>
                        </select></label></div><?php endif ?>
                        <?php if ($screen !== 'products'): ?>
                            <div class="col-md"><label>From<input type="date" name="from" value="<?= esc($filters['from'], 'attr') ?>"></label></div>
                            <div class="col-md"><label>To<input type="date" name="to" value="<?= esc($filters['to'], 'attr') ?>"></label></div>
                        <?php endif ?>
                        <div class="col-md-auto mb-3"><button class="btn btn-primary" type="submit">Filter</button> <a class="btn btn-outline-secondary" href="<?= $link($screen) ?>">Clear</a></div>
                    </div>
                </form>
            <?php endif ?>
            <?php if ($screen === 'overview'): ?>
                <p class="muted"><?= $admin ? 'Track company sales, commissions and payout requests.' : 'Track your own sales, earnings and payouts.' ?></p>
                <?= view('mlm/shared/syndash_cards', ['metrics' => [
                    'Confirmed sales' => $money($sales), 'Commission earned' => $money($earned),
                    'Payouts in progress' => $money($reservedPayouts), 'Payouts paid' => $money($paidPayouts),
                ]]) ?>
                <?php if ($orderStatusTotals !== []): ?>
                    <?php $orderPeak = max(1, ...array_values($orderStatusTotals)); ?>
                    <section class="home-module-chart company-dashboard-chart" style="--module-color:<?= esc($color, 'attr') ?>" aria-labelledby="order-activity-heading">
                        <div class="home-module-chart-heading"><strong id="order-activity-heading">Order activity</strong><span><?= array_sum($orderStatusTotals) ?> total orders</span></div>
                        <div class="home-module-chart-rows">
                            <?php foreach (['pending' => 'Pending', 'confirmed' => 'Confirmed', 'returned' => 'Returned', 'cancelled' => 'Cancelled'] as $status => $statusLabel): ?>
                                <?php $count = $orderStatusTotals[$status] ?? 0; ?>
                                <a class="home-module-chart-row" href="<?= $link('orders') ?>?status=<?= esc($status, 'attr') ?>">
                                    <span class="home-module-chart-label"><?= esc($statusLabel) ?></span>
                                    <span class="home-module-chart-track"><span style="width:<?= (int) round($count * 100 / $orderPeak) ?>%"></span></span>
                                    <strong><?= (int) $count ?></strong>
                                </a>
                            <?php endforeach ?>
                        </div>
                    </section>
                <?php endif ?>
                <?php if (! $admin): ?>
                    <div class="panel card radius-15 p-4"><h2>My rank</h2><p><?= esc($rank) ?></p>
                        <h2>Available for payout</h2><p class="mb-0"><?= $money($available) ?></p></div>
                <?php endif ?>
                <section class="card radius-15">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2><?= $admin ? 'Recent orders' : 'My recent sales' ?></h2>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= $link('orders') ?>">View orders</a>
                    </div>
                    <div class="table-responsive">
                        <table class="directory">
                            <thead><tr><th scope="col">Order number</th><th scope="col">Date</th><th scope="col">Product</th><?php if ($admin): ?><th scope="col">Seller</th><?php endif ?><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr><td><?= (int) $order['id'] ?></td><td class="text-nowrap"><?= esc($orderDate($order['created_at'])) ?></td><td><?= esc($order['product_name']) ?></td>
                                    <?php if ($admin): ?><td><?= esc($order['member_name']) ?></td><?php endif ?>
                                    <td><?= $money($order['total']) ?></td><td><span class="record-status status-<?= $tone($order['status']) ?>"><?= esc(ucfirst($order['status'])) ?></span></td></tr>
                            <?php endforeach ?>
                            <?php if ($recentOrders === []): ?><tr><td colspan="<?= $admin ? 6 : 5 ?>">No orders yet.</td></tr><?php endif ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif ?>

            <?php if ($columns !== [] && ! $editorOpen): ?>
                <section class="panel card radius-15 mt-3">
                    <div class="table-responsive">
                        <table class="directory">
                            <thead><tr><?php foreach ($columns as $column): ?><th scope="col"><?= esc($column) ?></th><?php endforeach ?></tr></thead>
                            <tbody>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                <?php if ($screen === 'orders'): ?>
                                    <td><?= (int) $row['id'] ?></td>
                                    <td class="text-nowrap"><?= esc($orderDate($row['created_at'])) ?></td>
                                    <?php if ($admin): ?><td><?= esc($row['member_name']) ?></td><?php endif ?>
                                    <td><?= esc($row['product_name']) ?> × <?= (int) $row['quantity'] ?></td>
                                    <td><?= $money($row['total']) ?></td><td><span class="record-status status-<?= $tone($row['status']) ?>"><?= esc(ucfirst($row['status'])) ?></span></td>
                                    <?php if ($admin): ?><td>
                                        <?php if (in_array($row['status'], ['pending', 'confirmed'], true)): ?>
                                            <form class="table-actions order-actions" method="post" action="<?= $link($screen) ?>">
                                                <?= csrf_field() ?><input type="hidden" name="order" value="<?= (int) $row['id'] ?>">
                                                <?php if ($row['status'] === 'pending'): ?>
                                                    <button class="btn btn-sm btn-success" name="action" value="confirm">Confirm</button>
                                                <?php endif ?>
                                                <button class="btn btn-sm btn-outline-danger" name="action" value="<?= $row['status'] === 'pending' ? 'cancel' : 'return' ?>"><?= $row['status'] === 'pending' ? 'Cancel order' : 'Record return' ?></button>
                                                <?php if ($row['status'] === 'pending'): ?>
                                                    <a class="btn btn-sm btn-outline-primary" href="<?= $link('orders') ?>?edit=<?= (int) $row['id'] ?>">Update order</a>
                                                <?php endif ?>
                                            </form>
                                        <?php endif ?>
                                    </td><?php endif ?>
                                <?php elseif ($screen === 'products'): ?>
                                    <td><?= esc($row['name']) ?></td>
                                    <td><?= $money($row['price']) ?></td><td><span class="record-status status-<?= $row['archived'] ? 'neutral' : 'active' ?>"><?= $row['archived'] ? 'Archived' : 'Active' ?></span></td>
                                    <td><div class="d-flex gap-2">
                                        <?= view('mlm/shared/action_icon', ['kind' => 'details', 'url' => site_url('mlm/business/products') . '?view=' . (int) $row['id']]) ?>
                                        <?= view('mlm/shared/action_icon', ['kind' => 'edit', 'label' => 'Edit product', 'url' => site_url('mlm/business/products') . '?edit=' . (int) $row['id']]) ?>
                                        <form method="post" action="<?= $link($screen) ?>">
                                            <?= csrf_field() ?><input type="hidden" name="product" value="<?= (int) $row['id'] ?>"><input type="hidden" name="status" value="<?= esc($filters['status'], 'attr') ?>">
                                            <?= view('mlm/shared/action_icon', ['kind' => $row['archived'] ? 'restore' : 'archive']) ?>
                                            <?php if ($row['archived'] && $filters['status'] === 'archived'): ?><?= view('mlm/shared/action_icon', ['kind' => 'delete']) ?><?php endif ?>
                                        </form>
                                    </div></td>
                                <?php elseif ($screen === 'payouts'): ?>
                                    <td>#<?= (int) $row['id'] ?><small><?= esc($row['created_at']) ?></small></td>
                                    <?php if ($admin): ?><td><?= esc($row['name']) ?></td><?php endif ?>
                                    <td><?= $money($row['amount']) ?></td><td><span class="record-status status-<?= $tone($row['status']) ?>"><?= esc(ucfirst($row['status'])) ?></span></td><td><?= esc($row['payment_reference'] ?? '—') ?></td>
                                    <?php if ($admin): ?><td>
                                        <?php if (in_array($row['status'], ['requested', 'approved'], true)): ?>
                                            <form class="table-actions" method="post" action="<?= $link($screen) ?>">
                                                <?= csrf_field() ?><input type="hidden" name="payout" value="<?= (int) $row['id'] ?>">
                                                <?php if ($row['status'] === 'requested'): ?>
                                                    <button class="btn btn-sm btn-primary" name="action" value="approve">Approve</button>
                                                <?php else: ?>
                                                    <input name="reference" maxlength="120" aria-label="Payment reference" placeholder="Payment reference">
                                                    <button class="btn btn-sm btn-success" name="action" value="pay">Mark paid</button>
                                                <?php endif ?>
                                                <button class="btn btn-sm btn-outline-danger" name="action" value="reject">Reject</button>
                                            </form>
                                        <?php endif ?>
                                    </td><?php endif ?>
                                <?php else: ?>
                                    <?php $cells = match ($screen) {
                                        'accounts' => $setupAccounts ? [$row['name'], $row['email'], $row['demo_modules'] !== null ? 'Assigned login' : 'MLM member', $row['disabled'] ? 'In bin' : 'Active'] : [$row['name'], $row['email'], $row['login_id'] === null ? 'Login not created' : 'Login created'],
                                        'placement' => [$row['name'], $row['parent_name'] ?? '—', ucfirst($row['placement_side'] ?? 'Unplaced')],
                                        'team' => [$row['name'], $row['level']],
                                        'earnings' => ['#' . $row['order_id'], $row['name'], (int) $row['level'] === 0 ? 'Personal sale' : 'Sponsor level ' . $row['level'],
                                            $money($row['amount']), $row['status'] === 'returned' ? 'Reversed' : 'Earned'],
                                        'activity' => [$row['created_at'], $row['email'], $row['action']],
                                    }; ?>
                                    <?php foreach ($cells as $cell): ?><td><?= esc($cell) ?></td><?php endforeach ?>
                                    <?php if ($screen === 'accounts' && $setupAccounts): ?>
                                        <td><div class="d-flex gap-2 flex-nowrap">
                                            <a class="btn btn-sm btn-outline-primary" href="<?= esc(site_url('mlm/setup/member-logins') . '?edit=' . (int) $row['login_id'] . ($accountRecords === 'current' ? '' : '&records=' . $accountRecords), 'attr') ?>">Edit</a>
                                            <form method="post" action="<?= $link($screen) ?>">
                                                <?= csrf_field() ?><input type="hidden" name="login_id" value="<?= (int) $row['login_id'] ?>"><input type="hidden" name="records" value="<?= esc($accountRecords, 'attr') ?>">
                                                <button class="btn btn-sm <?= $row['disabled'] ? 'btn-outline-success' : 'btn-outline-danger' ?>" name="action" value="<?= $row['disabled'] ? 'restore' : 'archive' ?>"><?= $row['disabled'] ? 'Restore' : 'Delete' ?></button>
                                                <?php if ($row['disabled'] && $accountRecords === 'bin'): ?><button class="btn btn-sm btn-danger" name="action" value="delete" onclick="return confirm('Permanently delete this login? The member record will remain. This cannot be undone.')">Delete permanently</button><?php endif ?>
                                            </form>
                                        </div></td>
                                    <?php endif ?>
                                <?php endif ?>
                                </tr>
                            <?php endforeach ?>
                            <?php if ($rows === []): ?><tr><td colspan="<?= count($columns) ?>">No records yet.</td></tr><?php endif ?>
                            </tbody>
                            <?php if (in_array($screen, ['orders', 'earnings', 'payouts', 'activity'], true)): ?>
                                <caption>Showing up to 200 recent records.</caption>
                            <?php endif ?>
                        </table>
                    </div>
                </section>
            <?php endif ?>

            <?php $formTitle = match (true) {
                $screen === 'accounts' && $setupAccounts => 'Edit member login',
                $screen === 'accounts' => 'Set or reset member password',
                $screen === 'placement' => 'Set left or right placement',
                $screen === 'products' => $editing === null ? 'Add product' : 'Edit ' . $editing['name'],
                $screen === 'orders' && $admin => $editing === null ? 'Record a sale' : 'Update order ' . $editing['id'],
                $screen === 'payouts' && ! $admin => 'Request a payout',
                $screen === 'settings' => ($navModule ?? '') === 'Setup'
                    ? $companySections[$companySection]
                    : 'Company settings',
                default => null,
            }; ?>
            <?php if ($isSetupCompany): ?>
                <nav class="company-setting-tabs record-view-tabs" aria-label="My Company sections">
                    <?php foreach ($companySections as $section => $label): ?>
                        <?php [$tabLabel, $icon] = match ($section) {
                            'branding' => ['Branding', 'company'],
                            'commission' => ['Commission', 'activity'],
                            'certificate' => ['Certificates', 'certificates'],
                        }; ?>
                        <a href="<?= $companyUrl($section) ?>" aria-label="<?= esc($label, 'attr') ?>" <?= $section === $companySection ? 'aria-current="page"' : '' ?>>
                            <?= view('mlm/shared/icons/workspace_icon', ['iconName' => $icon]) ?><span><?= esc($tabLabel) ?></span>
                        </a>
                    <?php endforeach ?>
                </nav>
            <?php endif ?>
            <?php if ($isSetupCompany && ! $companyEdit): ?>
                <?= view('mlm/shared/company_settings_summary', compact('company', 'companySection', 'companyUrl', 'formTitle', 'brand', 'color', 'decimal', 'money')) ?>
            <?php elseif ($productDetail !== null): ?>
                <section class="card radius-15 p-4">
                    <h2 class="mb-3"><?= esc($productDetail['name']) ?></h2>
                    <dl class="record-fields module-editor-fields">
                        <div><dt>Price</dt><dd><?= $money($productDetail['price']) ?></dd></div>
                        <div><dt>Status</dt><dd><?= $productDetail['archived'] ? 'Archived' : 'Active' ?></dd></div>
                    </dl>
                    <div><?= view('mlm/shared/action_icon', ['kind' => 'edit', 'url' => site_url('mlm/business/products') . '?edit=' . (int) $productDetail['id']]) ?></div>
                </section>
            <?php elseif ($formTitle !== null && ($setupAccounts ? $editorOpen : (! $toggleEditor || $editorOpen))): ?>
                <section id="business-form" class="panel card radius-15 p-4 <?= $screen === 'settings' ? 'settings-form' : 'business-form' ?><?= $isSetupCompany ? ' company-settings-card' : '' ?>">
                    <div class="company-settings-header mb-3"><h2 class="<?= $isSetupCompany ? 'company-settings-title' : '' ?>"><?= esc($isSetupCompany ? 'Edit ' . strtolower($formTitle) : $formTitle) ?></h2>
                        <?php if ($editing !== null): ?><a href="<?= $link($screen) ?><?= $setupAccounts && $accountRecords !== 'current' ? '?records=' . esc($accountRecords, 'attr') : '' ?>">Cancel edit</a><?php endif ?>
                    </div>
                    <form method="post" action="<?= $link($screen) ?>" <?= match (true) {
                        $screen === 'settings' => 'enctype="multipart/form-data"',
                        $screen === 'orders' => 'class="business-editor order-editor"',
                        default => 'class="business-editor"',
                    } ?>>
                        <?= csrf_field() ?>
                        <?php if ($screen === 'settings' && ($navModule ?? '') === 'Setup'): ?>
                            <input type="hidden" name="settings_section" value="<?= esc($companySection, 'attr') ?>">
                            <?php if ($companySection === 'branding'): ?>
                                <input type="hidden" name="sale_rate" value="<?= $decimal($company['sale_rate']) ?>">
                                <input type="hidden" name="sponsor_rate" value="<?= $decimal($company['sponsor_rate']) ?>">
                                <input type="hidden" name="sponsor_levels" value="<?= (int) $company['sponsor_levels'] ?>">
                                <input type="hidden" name="rank_name" value="<?= esc($company['rank_name'] ?? '', 'attr') ?>">
                                <input type="hidden" name="rank_target" value="<?= $decimal($company['rank_target']) ?>">
                                <input type="hidden" name="rank_rate" value="<?= $decimal($company['rank_rate']) ?>">
                            <?php elseif ($companySection === 'certificate'): ?>
                                <input type="hidden" name="sale_rate" value="<?= $decimal($company['sale_rate']) ?>">
                                <input type="hidden" name="sponsor_rate" value="<?= $decimal($company['sponsor_rate']) ?>">
                                <input type="hidden" name="sponsor_levels" value="<?= (int) $company['sponsor_levels'] ?>">
                                <input type="hidden" name="rank_name" value="<?= esc($company['rank_name'] ?? '', 'attr') ?>">
                                <input type="hidden" name="rank_target" value="<?= $decimal($company['rank_target']) ?>">
                                <input type="hidden" name="rank_rate" value="<?= $decimal($company['rank_rate']) ?>">
                                <input type="hidden" name="brand_name" value="<?= esc($company['brand_name'] ?? '', 'attr') ?>">
                                <input type="hidden" name="brand_color" value="<?= esc($color, 'attr') ?>">
                                <input type="hidden" name="brand_text_color" value="<?= esc($company['brand_text_color'] ?? '#293348', 'attr') ?>">
                            <?php else: ?>
                                <input type="hidden" name="brand_name" value="<?= esc($company['brand_name'] ?? '', 'attr') ?>">
                                <input type="hidden" name="brand_color" value="<?= esc($color, 'attr') ?>">
                                <input type="hidden" name="brand_text_color" value="<?= esc($company['brand_text_color'] ?? '#293348', 'attr') ?>">
                            <?php endif ?>
                        <?php endif ?>
                        <?php if ($screen === 'accounts' && $setupAccounts): ?>
                            <input type="hidden" name="action" value="edit_login"><input type="hidden" name="login_id" value="<?= (int) $editing['id'] ?>"><input type="hidden" name="records" value="<?= esc($accountRecords, 'attr') ?>">
                            <?php if ($editing['member_id'] !== null): ?><label>Member name<input name="name" maxlength="120" required value="<?= esc($editing['name'] ?? '', 'attr') ?>"></label><?php endif ?>
                            <label>Login email<input type="email" name="email" maxlength="190" required value="<?= esc($editing['email'], 'attr') ?>"></label>
                            <label>Reset password <span class="muted">(optional)</span><input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password"><small>Leave blank to keep the current password. Use 12 or more characters to reset it.</small></label>
                            <p class="muted">Login type: <?= $editing['demo_modules'] !== null ? 'Assigned access' : 'MLM member' ?> · Access: <?= $editing['disabled'] ? 'In bin' : 'Active' ?></p>
                        <?php elseif ($screen === 'accounts'): ?>
                            <?php $options($rows, 'member', 'Member') ?>
                            <label>New password<input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"></label>
                            <p class="muted">Share the member’s registered email and the password securely. The member uses the same portal login page.</p>
                        <?php elseif ($screen === 'placement'): ?>
                            <?php $options($rows, 'member', 'Member'); $options($rows, 'parent', 'Placement parent'); ?>
                            <label>Side<select name="side" required><option value="left">Left</option><option value="right">Right</option></select></label>
                            <p class="muted">Placement shows team position. Sponsor commissions follow the member who invited the seller.</p>
                        <?php elseif ($screen === 'products'): ?>
                            <input type="hidden" name="action" value="<?= $editing === null ? 'create' : 'edit' ?>">
                            <?php if ($editing !== null): ?><input type="hidden" name="product" value="<?= (int) $editing['id'] ?>"><?php endif ?>
                            <label>Product name<input name="name" maxlength="120" required value="<?= esc($editing['name'] ?? '', 'attr') ?>"></label>
                            <label>Price (₹)<input name="price" type="number" min="0.01" max="10000000" step="0.01" required value="<?= $editing === null ? '' : $decimal($editing['price']) ?>"></label>
                            <?= view('mlm/shared/website_publish', ['published' => $editing['website_published'] ?? false]) ?>
                        <?php elseif ($screen === 'orders'): ?>
                            <input type="hidden" name="action" value="<?= $editing === null ? 'create' : 'edit' ?>">
                            <?php if ($editing !== null): ?>
                                <input type="hidden" name="order" value="<?= (int) $editing['id'] ?>">
                            <?php endif ?>
                            <?php
                            $currentProduct = (int) ($editing['product_id'] ?? 0);
                            $options($members, 'member', 'Seller', (int) ($editing['member_id'] ?? 0));
                            $options(array_filter($products, static fn (array $product): bool =>
                                ! $product['archived'] || (int) $product['id'] === $currentProduct), 'product', 'Product', $currentProduct);
                            ?>
                            <label>Quantity<input name="quantity" type="number" min="1" max="1000" value="<?= (int) ($editing['quantity'] ?? 1) ?>" required></label>
                            <?php if ($editing === null): ?>
                                <p class="muted">Saving generates the order number. Confirm the order after the sale to record commission.</p>
                            <?php else: ?>
                                <p class="muted">Changing the product uses its current price. Keeping the same product preserves the order’s original unit price.</p>
                            <?php endif ?>
                        <?php elseif ($screen === 'payouts'): ?>
                            <p>Available for payout <strong><?= $money($available) ?></strong></p>
                            <?php if ($available > 0): ?>
                                <label>Amount (₹)<input name="amount" type="number" min="0.01" max="<?= $decimal($available) ?>" step="0.01" required></label>
                            <?php else: ?>
                                <p class="muted"><?= $available < 0 ? 'Returned sales reduced your balance. Future earnings will cover the difference.' : 'Your next eligible sale or sponsor commission can add to this balance.' ?></p>
                            <?php endif ?>
                        <?php elseif ($screen === 'settings'): ?>
                            <?php if (! $isSetupCompany || $companySection !== 'certificate'): ?>
                            <div class="settings-grid mb-4">
                                <?php if (! $isSetupCompany || $companySection === 'branding'): ?>
                                <fieldset>
                                    <legend>Company identity</legend>
                                    <label>Company display name<input name="brand_name" maxlength="120" value="<?= esc(str_replace(chr(92), '', (string) ($company['brand_name'] ?? '')), 'attr') ?>" placeholder="<?= esc($company['name'], 'attr') ?>"><small>Choose where this name appears in the header.</small></label>
                                    <?php if (! $isSetupCompany): ?><label>Certificate issuer name<input name="certificate_issuer" maxlength="160" value="<?= esc($company['certificate_issuer'] ?? '', 'attr') ?>" placeholder="<?= esc($brand, 'attr') ?>"><small>Printed on certificates. Blank uses the company display name.</small></label><?php endif ?>
                                    <label>Workspace accent colour<input name="brand_color" type="color" value="<?= $color ?>"><small>Sets the company colour used in the workspace.</small></label>
                                    <label>Company name text colour<input name="brand_text_color" type="color" value="<?= esc($company['brand_text_color'] ?? '#293348', 'attr') ?>"><small>Sets the colour of the company name and marquee message.</small></label>
                                    <label>Company name position
                                        <select name="brand_name_position">
                                            <?php foreach (\App\Models\Mlm\MlmOperations::BRAND_NAME_POSITIONS as $position => $positionLabel): ?>
                                                <option value="<?= esc($position, 'attr') ?>" <?= \App\Models\Mlm\MlmOperations::brandNamePosition($company) === $position ? 'selected' : '' ?>><?= esc($positionLabel) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    </label>
                                    <label>Marquee message<input name="brand_marquee" maxlength="240" value="<?= esc($company['brand_marquee'] ?? '', 'attr') ?>" placeholder="Add any announcement or message"><small>Optional custom text scrolls in the moving bar.</small></label>
                                    <label>Workspace and login logo<input name="logo" type="file" accept="image/png,image/jpeg,image/webp"><small>PNG, JPEG or WebP, up to 512 KB.</small></label>
                                    <?php if ($company['logo_type'] !== null): ?><label class="d-flex align-items-center gap-2"><input class="w-auto m-0" type="checkbox" name="remove_logo" value="1">Remove current logo</label><?php endif ?>
                                </fieldset>
                                <?php endif ?>
                                <?php if (! $isSetupCompany || $companySection === 'commission'): ?>
                                <fieldset>
                                    <legend>Sales commission and rank</legend>
                                    <label>Seller earns (%)<input name="sale_rate" type="number" min="0" max="100" step="0.01" required value="<?= $decimal($company['sale_rate']) ?>"><small>Share of a confirmed sale paid to its seller.</small></label>
                                    <label>Sponsor earns per level (%)<input name="sponsor_rate" type="number" min="0" max="100" step="0.01" required value="<?= $decimal($company['sponsor_rate']) ?>"><small>Commission paid at each sponsor level.</small></label>
                                    <label>Number of sponsor levels<input name="sponsor_levels" type="number" min="0" max="10" required value="<?= (int) $company['sponsor_levels'] ?>"><small>Set to 0 to turn sponsor commissions off.</small></label>
                                    <label>Rank label<input name="rank_name" maxlength="60" value="<?= esc($company['rank_name'] ?? '', 'attr') ?>"><small>Name displayed when a member reaches this rank.</small></label>
                                    <label>Sales target for this rank (₹)<input name="rank_target" type="number" min="0" step="0.01" required value="<?= $decimal($company['rank_target']) ?>"><small>Personal sales amount needed to reach the rank.</small></label>
                                    <label>Extra commission at this rank (%)<input name="rank_rate" type="number" min="0" max="100" step="0.01" required value="<?= $decimal($company['rank_rate']) ?>"><small>Additional seller commission for this rank.</small></label>
                                    <p class="muted mb-0">These settings apply to new orders. Set the sales target to ₹0 to disable the rank bonus.</p>
                                </fieldset>
                                <?php endif ?>
                            </div>
                            <?php endif ?>
                                <?php if (! $isSetupCompany || $companySection === 'certificate'): ?>
                            <section class="certificate-designer mb-4" data-certificate-designer>
                                <?php $certificateThemes = \App\Controllers\Shared::CERTIFICATE_THEMES + array_map(static fn ($item) => $item['name'], $company['certificate_custom_themes'] ?? []); ?>
                                <?php $certificateTheme = $company['certificate_default_theme'] ?? 'classic'; $certificateTheme = isset($certificateThemes[$certificateTheme]) ? $certificateTheme : 'classic'; ?>
                                <?php $certificateThemeImages = \App\Controllers\Shared::CERTIFICATE_THEME_IMAGES + [
                                    'classic' => 'classic-preview.png',
                                    'wave' => 'wave-preview.png',
                                    'portrait' => 'portrait-preview.png',
                                    'academy' => 'academy-preview.png',
                                    'emerald' => 'emerald-preview.png',
                                    'minimal' => 'minimal-preview.png',
                                ]; ?>
                                <?php $customThemeImage = $company['certificate_custom_themes'][$certificateTheme]['image'] ?? ''; ?>
                                <?php $certificateThemeImage = $certificateThemeImages[$certificateTheme] ?? ''; ?>
                                <?php $previewSource = $customThemeImage !== '' ? 'data:image/webp;base64,' . $customThemeImage : ($certificateThemeImage !== '' ? base_url('public/assets/certificates/samples/' . $certificateThemeImage) : ''); ?>
                                <div id="certificate-template-step" class="certificate-designer-grid mb-3">
                                    <section class="certificate-designer-panel" aria-labelledby="certificate-template-heading">
                                        <h3 class="h5" id="certificate-template-heading">Template settings</h3>
                                <label>Default certificate design / uploaded template
                                    <select name="certificate_default_theme">
                                        <?php foreach ($certificateThemes as $key => $themeName): ?>
                                            <option value="<?= esc($key, 'attr') ?>" <?= $certificateTheme === $key ? 'selected' : '' ?>><?= esc($themeName) ?></option>
                                        <?php endforeach ?>
                                    </select>
                                    <small>Choose a built-in design or one of your custom templates.</small>
                                </label>
                                <?php if ($isSetupCompany): ?>
                                    <label>School name
                                        <input name="certificate_issuer" maxlength="160" value="<?= esc($company['certificate_issuer'] ?? '', 'attr') ?>" placeholder="<?= esc($brand, 'attr') ?>">
                                        <small>Printed as the default issuer on certificates. Leave blank to use the company name.</small>
                                    </label>
                                <?php endif ?>
                                <label>Institute registration line<input name="certificate_registration_line" maxlength="250" value="<?= esc($company['certificate_registration_line'] ?? '', 'attr') ?>" placeholder="Registered Under Legislation of Ministry of Corporate Affairs, Govt. Of India"><small>Printed below the institute name on every certificate.</small></label>
                                <label>School / institute number<input name="certificate_school_number" maxlength="60" value="<?= esc($company['certificate_school_number'] ?? '', 'attr') ?>" placeholder="School registration or affiliation number"><small>Printed on the Eton Sample school certificate layout.</small></label>
                                <div class="border-top pt-3 mt-3">
                                    <h3 class="h6">Custom templates</h3>
                                    <label>Action
                                        <select name="certificate_theme_edit">
                                            <option value="">Add a new design</option>
                                            <?php foreach ($company['certificate_custom_themes'] ?? [] as $key => $template): ?>
                                                <option value="<?= esc($key, 'attr') ?>">Edit <?= esc($template['name']) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    </label>
                                    <div class="record-fields">
                                        <label>Design name<input name="certificate_theme_name" maxlength="80" placeholder="For example: School Annual Awards"><small>Used to identify the design in the template list.</small></label>
                                        <label>Certificate background<input type="file" name="certificate_theme_upload" accept="image/png,image/jpeg,image/webp"><small>Upload a landscape or portrait PNG, JPEG or WebP design. Up to 8 MB. Leave the file empty to keep an existing template background.</small></label>
                                    </div>
                                </div>
                                    </section>
                                    <aside class="certificate-designer-panel" aria-labelledby="certificate-preview-heading">
                                        <h3 class="h5" id="certificate-preview-heading">Template preview</h3>
                                        <p class="muted" data-certificate-no-preview <?= $previewSource !== '' ? 'hidden' : '' ?>>This template is rendered when you generate a certificate. Select a design with a sample or upload a background to preview it here.</p>
                                        <div class="certificate-preview-stage" data-certificate-preview <?= $previewSource === '' ? 'hidden' : '' ?>>
                                            <img class="certificate-preview-image" <?= $previewSource !== '' ? 'src="' . esc($previewSource, 'attr') . '"' : '' ?> alt="Certificate template sample">
                                            <button class="btn btn-outline-primary" type="button" data-certificate-enlarge>View full preview</button>
                                        </div>
                                        <dialog class="certificate-preview-dialog" aria-label="Full certificate template preview">
                                            <div class="d-flex justify-content-end mb-2">
                                                <button class="btn btn-outline-secondary" type="button" data-certificate-close>Close</button>
                                            </div>
                                            <img alt="Full certificate template sample">
                                        </dialog>
                                    </aside>
                                </div>
                                <details class="certificate-designer-panel" data-certificate-artwork>
                                    <summary class="mb-2">Branding &amp; artwork</summary>
                                    <p class="settings-help">Upload logos, seals and signatures, then choose where each image appears and how wide it is.</p>
                                <div class="row">
                                    <?php foreach (\App\Models\Mlm\MlmOperations::CERTIFICATE_IMAGES as $key => $label): ?>
                                        <?php
                                            $layoutKey = $key;
                                            $itemLayout = $company['certificate_artwork_layout'][$layoutKey] ?? [];
                                            $builtInDefaults = ['iso_badge' => 'iso-9001-sample.jpg', 'achievement_logo' => 'achievement-medal.jpg'];
                                            $defaultPreview = ! empty($company['certificate_images'][$key])
                                                ? 'data:image/webp;base64,' . $company['certificate_images'][$key]
                                                : (isset($builtInDefaults[$key]) ? base_url('public/assets/certificates/samples/' . $builtInDefaults[$key]) : '');
                                        ?>
                                        <div class="col-md-6"><div class="certificate-default-item">
                                            <label><?= esc($label) ?><input type="file" name="certificate_default_<?= esc($key, 'attr') ?>" accept="image/png,image/jpeg,image/webp"></label>
                                            <small class="certificate-default-help"><?= esc(match ($key) {
                                                'logo' => 'Institute or company logo printed on the certificate.',
                                                'msme_logo' => 'Optional MSME mark.',
                                                'iso_badge' => 'Built-in demo ISO badge; upload your own to replace it.',
                                                'achievement_logo' => 'Built-in demo medal; upload your own to replace it.',
                                                'seal' => 'Official seal or mohar image.',
                                                'stamp' => 'Additional stamp image.',
                                                'school_stamp' => 'School stamp printed on the certificate.',
                                                'director_signature' => 'Director’s signature image.',
                                                default => 'Training head’s signature image.',
                                            }) ?></small>
                                            <label class="d-flex gap-2 align-items-center"><input type="checkbox" class="w-auto m-0" name="certificate_default_remove_bg_<?= esc($key, 'attr') ?>" value="1">Remove light/white background from this upload</label>
                                            <?php if ($defaultPreview !== ''): ?>
                                                <img class="certificate-default-preview" src="<?= esc($defaultPreview, 'attr') ?>" alt="Default <?= esc(strtolower($label), 'attr') ?> used on every certificate">
                                                <?php if (empty($company['certificate_images'][$key])): ?><small>Built-in demo artwork · upload to replace</small><?php endif ?>
                                            <?php endif ?>
                                            <?php if (in_array($key, $company['certificate_image_keys'] ?? [], true)): ?>
                                                <label class="d-flex gap-2 align-items-center"><input type="checkbox" class="w-auto m-0" name="remove_certificate_default_<?= esc($key, 'attr') ?>" value="1">Remove saved default</label>
                                            <?php endif ?>
                                            <div class="row">
                                                <label class="col-8">Certificate position
                                                    <select name="certificate_artwork_layout[<?= esc($layoutKey, 'attr') ?>][position]">
                                                        <?php foreach (['top_left' => 'Top left', 'top_center' => 'Top center', 'top_right' => 'Top right', 'middle_left' => 'Middle left', 'middle_right' => 'Middle right', 'bottom_left' => 'Bottom left', 'bottom_center' => 'Bottom center', 'bottom_right' => 'Bottom right'] as $position => $positionName): ?>
                                                            <option value="<?= esc($position, 'attr') ?>" <?= ($itemLayout['position'] ?? match ($layoutKey) { 'logo' => 'top_center', 'msme_logo' => 'top_left', 'iso_badge' => 'top_right', 'achievement_logo' => 'bottom_center', 'seal', 'director_signature' => 'bottom_left', default => 'bottom_right' }) === $position ? 'selected' : '' ?>><?= esc($positionName) ?></option>
                                                        <?php endforeach ?>
                                                    </select>
                                                </label>
                                                <label class="col-4">Width (%)<input type="number" name="certificate_artwork_layout[<?= esc($layoutKey, 'attr') ?>][size]" min="4" max="24" step="1" value="<?= (int) ($itemLayout['size'] ?? match ($layoutKey) { 'logo' => 16, 'director_signature', 'teacher_signature' => 14, default => 9 }) ?>"></label>
                                            </div>
                                        </div></div>
                                    <?php endforeach ?>
                                </div>
                                </details>
                                <script>
                                    (() => {
                                        const editor = document.currentScript.closest('[data-certificate-designer]');
                                        const artwork = editor.querySelector('[data-certificate-artwork]');
                                        artwork.addEventListener('invalid', () => { artwork.open = true; }, true);
                                        const select = editor.querySelector('[name="certificate_default_theme"]');
                                        const target = editor.querySelector('[name="certificate_theme_edit"]');
                                        const name = editor.querySelector('[name="certificate_theme_name"]');
                                        const upload = editor.querySelector('[name="certificate_theme_upload"]');
                                        const preview = editor.querySelector('[data-certificate-preview]');
                                        const image = preview.querySelector('img');
                                        const noPreview = editor.querySelector('[data-certificate-no-preview]');
                                        const dialog = editor.querySelector('dialog');
                                        const images = <?= json_encode($certificateThemeImages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                                        const customImages = <?= json_encode(array_map(static fn ($item) => 'data:image/webp;base64,' . $item['image'], $company['certificate_custom_themes'] ?? []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                                        const base = <?= json_encode(base_url('public/assets/certificates/samples/'), JSON_HEX_TAG) ?>;
                                        let uploadUrl;
                                        const updatePreview = () => {
                                            if (uploadUrl) URL.revokeObjectURL(uploadUrl);
                                            const file = upload.files[0];
                                            uploadUrl = file && ['image/png', 'image/jpeg', 'image/webp'].includes(file.type)
                                                ? URL.createObjectURL(file) : '';
                                            const source = uploadUrl || customImages[target.value || select.value] || (images[select.value] ? base + images[select.value] : '');
                                            preview.hidden = !source;
                                            noPreview.hidden = Boolean(source);
                                            if (source) image.src = source;
                                            else image.removeAttribute('src');
                                        };
                                        const customNames = <?= json_encode(array_map(static fn ($item) => $item['name'], $company['certificate_custom_themes'] ?? []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                                        target.addEventListener('change', () => {
                                            name.value = customNames[target.value] || '';
                                            updatePreview();
                                        });
                                        select.addEventListener('change', updatePreview);
                                        upload.addEventListener('change', updatePreview);
                                        preview.querySelector('button').addEventListener('click', () => {
                                            dialog.querySelector('img').src = image.src;
                                            dialog.showModal();
                                        });
                                        dialog.querySelector('button').addEventListener('click', () => dialog.close());
                                    })();
                                </script>
                            </section>
                            <?php endif ?>
                        <?php endif ?>
                        <?php if ($isSetupCompany): ?>
                            <div class="company-settings-actions">
                                <a class="btn btn-outline-primary" href="<?= $companyUrl($companySection) ?>">Cancel</a>
                                <button class="btn btn-primary" type="submit"><?= $companySection === 'certificate' ? 'Save certificate design' : 'Save changes' ?></button>
                            </div>
                        <?php elseif ($screen !== 'payouts' || $available > 0): ?>
                            <button class="btn btn-primary" type="submit"><?= match ($screen) {
                                'orders' => $editing === null ? 'Save order' : 'Update order',
                                'payouts' => 'Request payout',
                                default => 'Save',
                            } ?></button>
                        <?php endif ?>
                    </form>
                </section>
            <?php endif ?>
        </main>
    </div>
</div>
</body>
</html>
