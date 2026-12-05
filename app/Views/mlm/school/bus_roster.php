<?php
$rosterUrl = site_url('mlm/modules/school/bus-routes') . '?view=' . (int) $route['id'];
$money = static fn (int $amount): string => '₹' . number_format($amount / 100, 2);
?>
<section class="card p-3 mb-3" aria-labelledby="bus-roster-heading">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 id="bus-roster-heading" class="h5 mb-1"><?= $singleStudent ? esc($roster[0]['title']) : esc($route['title']) ?></h2>
            <div><?= $singleStudent ? esc($route['title']) : count($roster) . ' students' ?>
                <?php if (! empty($route['field_bus_number'])): ?> · Bus <?= esc($route['field_bus_number']) ?><?php endif ?>
                <?php if (! empty($route['field_driver_name'])): ?> · Driver <?= esc($route['field_driver_name']) ?><?php endif ?>
                <?php if (! empty($route['field_driver_phone'])): ?> · <?= esc($route['field_driver_phone']) ?><?php endif ?>
                <?php if (! empty($route['field_driver_email'])): ?> · <?= esc($route['field_driver_email']) ?><?php endif ?>
            </div>
        </div>
        <?php if ($singleStudent): ?>
            <a class="btn btn-outline-primary" href="<?= esc($rosterUrl, 'attr') ?>">View all students on this route</a>
        <?php else: ?>
            <div class="d-flex flex-wrap gap-2">
            <?php if ($canEdit): ?><a class="btn btn-outline-primary" href="<?= esc(site_url('mlm/modules/school/bus-routes') . '?edit=' . (int) $route['id'], 'attr') ?>">Edit route</a><?php endif ?>
            <?php if ($canAssign): ?><a class="btn btn-primary" href="<?= esc(site_url('mlm/modules/school/transport-assignments') . '?mode=add&route=' . (int) $route['id'], 'attr') ?>">Assign student</a><?php endif ?>
            </div>
        <?php endif ?>
    </div>
    <?php if (!$singleStudent): ?>
        <form class="row align-items-end mb-2" method="get" action="<?= esc(site_url('mlm/modules/school/bus-routes'), 'attr') ?>" aria-label="Student roster filters">
            <input type="hidden" name="view" value="<?= (int) $route['id'] ?>">
            <?= view('mlm/school/record_filters', ['options' => array_diff_key($schoolFilterOptions, ['school_route' => true]), 'filters' => $filters]) ?>
            <div class="col-md-auto mb-3">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a class="btn btn-outline-secondary" href="<?= esc($rosterUrl, 'attr') ?>">Clear</a>
            </div>
        </form>
    <?php endif ?>
    <div class="table-responsive">
        <table class="directory">
            <thead><tr>
                <th scope="col">Student</th><th scope="col">Father's name</th><th scope="col">Class</th><th scope="col">Section</th>
                <th scope="col">Mobile</th><th scope="col">Email</th><th scope="col">Address</th><th scope="col">Pickup / drop</th>
                <th scope="col">Fee due date</th><th scope="col">Paid</th><th scope="col">School fee status</th><th scope="col">Bus fee status</th>
            </tr></thead>
            <tbody>
                <?php foreach ($roster as $student): ?>
                    <?php foreach ($student['fees'] ?: [[]] as $fee): ?>
                        <?php
                        $due = $fee['next_due'] ?? null;
                        $balance = max(0, ($fee['total'] ?? 0) - ($fee['paid'] ?? 0));
                        [$status, $tone] = \Config\MlmModules::schoolFeeStatus($fee['total'] ?? 0, $fee['paid'] ?? 0, $due);
                        $busFee = (int) round((float) $student['assignment']['field_bus_fee'] * 100);
                        $busPaid = (int) round((float) $student['assignment']['field_bus_fee_paid'] * 100);
                        $busDue = $student['assignment']['field_bus_fee_due_date'];
                        [$busStatus, $busTone] = \Config\MlmModules::schoolFeeStatus($busFee, $busPaid, $busDue);
                        ?>
                        <tr>
                            <td><a class="fw-semibold" href="<?= esc($rosterUrl . '&student=' . (int) $student['id'], 'attr') ?>"><?= esc($student['title']) ?></a></td>
                            <td><?= esc($student['field_father_s_name'] ?: '—') ?></td>
                            <td><?= esc($fee['course'] ?? '—') ?></td>
                            <td><?= esc(($fee['section'] ?? '') ?: '—') ?></td>
                            <td><?= esc($student['field_phone'] ?: '—') ?></td>
                            <td><?= esc($student['field_email'] ?: '—') ?></td>
                            <td><?= esc($student['field_address'] ?: '—') ?></td>
                            <td><?= esc(implode(' / ', array_filter([$student['assignment']['field_pickup_stop'], $student['assignment']['field_drop_stop']])) ?: '—') ?></td>
                            <td><?= $due === null ? '—' : esc(\App\Models\Mlm\MlmOperations::orderDate($due)) ?></td>
                            <td><?= isset($fee['paid']) ? esc($money($fee['paid'])) : '—' ?></td>
                            <td><span class="record-status status-<?= $tone ?>"><?= esc($status) ?></span>
                                <?php if ($balance > 0): ?><small><?= esc($money($balance)) ?> balance</small><?php endif ?>
                            </td>
                            <td><span class="record-status status-<?= $busTone ?>"><?= esc($busStatus) ?></span>
                                <?php if ($busFee > 0): ?>
                                    <small><?= esc($money($busPaid)) ?> paid · <?= esc($money(max(0, $busFee - $busPaid))) ?> balance</small>
                                    <?php if ($busDue): ?><small>Due <?= esc(\App\Models\Mlm\MlmOperations::orderDate($busDue)) ?></small><?php endif ?>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                <?php endforeach ?>
                <?php if ($roster === []): ?><tr><td colspan="12">No students match this route and filters.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</section>
