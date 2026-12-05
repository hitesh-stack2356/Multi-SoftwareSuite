<?php
$money = static fn (int $amount): string => '₹' . number_format($amount / 100, 2);
$routes = $overview['routes'];
if ($compact):
    $fee = $overview['fees'][0] ?? null;
    $routeId = array_key_first($routes);
    $route = $routes[$routeId] ?? null;
?>
    <?php if ($fee !== null): ?>
        <?php [$caption, $tone] = \Config\MlmModules::schoolFeeStatus($fee['total'], $fee['paid'], $fee['next_due']); ?>
        <strong><?= esc($fee['course']) ?><?= $fee['section'] ? ' · ' . esc($fee['section']) : '' ?></strong>
        <div class="small"><span class="record-status status-<?= esc($tone, 'attr') ?>"><?= esc($caption) ?></span>
            <?= esc($money(max(0, $fee['total'] - $fee['paid']))) ?> balance</div>
    <?php else: ?><small>No school admission</small><?php endif ?>
    <?php if ($route !== null): ?>
        <small><a href="<?= esc(site_url('mlm/modules/school/bus-routes') . '?view=' . (int) $routeId, 'attr') ?>"><?= esc($route['name']) ?></a></small>
    <?php else: ?><small>No transport</small><?php endif ?>
    <?php return; ?>
<?php endif; ?>
<?php if (!$compact): ?><section class="border rounded p-3 mb-3"><h3 class="h5 mb-3">School fees and transport</h3><?php endif ?>
<div class="small mb-2"><strong>Transport</strong>
    <?php if ($routes === []): ?> <span>No transport assigned</span>
    <?php else: ?>
        <?php foreach ($routes as $id => $route): ?>
            <?php
            $busFee = (int) round((float) $route['field_bus_fee'] * 100);
            $busPaid = (int) round((float) $route['field_bus_fee_paid'] * 100);
            [$busStatus, $busTone] = \Config\MlmModules::schoolFeeStatus($busFee, $busPaid, $route['field_bus_fee_due_date']);
            ?>
            <div><a href="<?= esc(site_url('mlm/modules/school/bus-routes') . '?view=' . (int) $id, 'attr') ?>"><?= esc($route['name']) ?></a>
                <span class="record-status status-<?= esc($busTone, 'attr') ?>"><?= esc($busStatus === 'No fee' ? 'No bus fee' : 'Bus fee ' . strtolower($busStatus)) ?></span>
            </div>
        <?php endforeach ?>
    <?php endif ?>
</div>
<?php foreach ($overview['fees'] as $fee): ?>
    <?php
    $balance = max(0, $fee['total'] - $fee['paid']);
    [$caption, $tone] = \Config\MlmModules::schoolFeeStatus($fee['total'], $fee['paid'], $fee['next_due']);
    ?>
    <div class="small mb-2">
        <strong><?= esc($fee['course']) ?><?= empty($fee['section']) ? '' : ' · Section ' . esc($fee['section']) ?></strong>
        <div><span class="record-status status-<?= esc($tone, 'attr') ?>"><?= esc($caption) ?></span> · Paid <?= esc($money($fee['paid'])) ?> · Balance <?= esc($money($balance)) ?></div>
        <?php if (!empty($fee['admission_fee'])): ?><div>Admission fee <?= esc($money($fee['admission_fee'])) ?></div><?php endif ?>
        <?php if (!empty($fee['next_due'])): ?><div>Due <?= esc(\App\Models\Mlm\MlmOperations::orderDate($fee['next_due'])) ?></div><?php endif ?>
    </div>
<?php endforeach ?>
<?php if ($overview['fees'] === []): ?><div class="small muted">No school fees recorded.</div><?php endif ?>
<?php if (!$compact): ?></section><?php endif ?>
