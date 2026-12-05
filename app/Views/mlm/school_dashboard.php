<?php
$money = static fn (int $amount): string => '₹' . number_format($amount / 100, 2);
?>
<div class="record-fields mb-3">
    <section class="card p-3" aria-labelledby="school-route-counts">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
            <h2 class="h5 mb-0" id="school-route-counts">Students by bus route</h2>
            <a class="small" href="<?= esc(site_url('mlm/modules/school/bus-routes'), 'attr') ?>">View routes</a>
        </div>
        <div class="table-responsive"><table class="directory">
            <thead><tr><th scope="col">Route</th><th scope="col">Students</th></tr></thead>
            <tbody>
                <?php foreach ($schoolSummary['routes'] as $id => $route): ?>
                    <tr><td><a href="<?= esc(site_url('mlm/modules/school/bus-routes') . '?view=' . (int) $id, 'attr') ?>"><?= esc($route) ?></a></td><td><?= (int) $schoolSummary['routeCounts'][$id] ?></td></tr>
                <?php endforeach ?>
                <?php if ($schoolSummary['routes'] === []): ?><tr><td colspan="2">Add a bus route to begin assigning students.</td></tr><?php endif ?>
            </tbody>
        </table></div>
    </section>
    <section class="card p-3" aria-labelledby="school-fee-status">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
            <h2 class="h5 mb-0" id="school-fee-status">Student fee status</h2>
            <a class="small" href="<?= esc(site_url('mlm/school/records/fees'), 'attr') ?>">View fee balances</a>
        </div>
        <div class="table-responsive"><table class="directory">
            <thead><tr><th scope="col">Student</th><th scope="col">Class</th><th scope="col">Section</th><th scope="col">Paid</th><th scope="col">Pending</th></tr></thead>
            <tbody>
                <?php foreach (array_slice($schoolSummary['fees'], 0, 10) as $fee): ?>
                    <?php $balance = max(0, $fee['total'] - $fee['paid']); ?>
                    <tr>
                        <td><a href="<?= esc(site_url('mlm/school/records/admissions') . '?view=' . (int) $fee['admission'], 'attr') ?>"><?= esc($fee['student']) ?></a></td>
                        <td><?= esc($fee['course']) ?></td>
                        <td><?= esc($fee['section'] ?: '—') ?></td>
                        <td><?= esc($money($fee['paid'])) ?></td>
                        <td><?= $balance === 0 ? 'Fully paid' : esc($money($balance)) ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if ($schoolSummary['fees'] === []): ?><tr><td colspan="5">No school admissions with fees yet.</td></tr><?php endif ?>
            </tbody>
        </table></div>
    </section>
</div>
