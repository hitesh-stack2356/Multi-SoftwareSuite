<?php
// Hinglish code guide: joining date aur duration ke basis par monthly EMI rows dikhata hai.
// Har row me due date, paid amount, balance, status aur payment update link hota hai.
// Hinglish: ye view joining date se bani monthly EMI schedule ko due/paid status ke saath dikhata hai.
$money = static fn (int $paise): string => '₹' . number_format($paise / 100, 2);
$filter = service('request')->getGet('emi_status');
$installmentNo = service('request')->getGet('installment');
$installmentUrl = $detailUrl . '&fee_screen=schedule';
// Hinglish: isi link se received fee add/update karne wala payment form khulta hai.
$paymentUrl = $detailUrl . '&fee_screen=payment';
$choices = ['paid' => 'Paid', 'part' => 'Part paid', 'pending' => 'Pending', 'overdue' => 'Overdue'];
?>
<section class="mt-4">
    <h3 class="h5">Monthly EMI schedule</h3>
    <?php if ($schedule === []): ?>
        <p class="muted">Save the joining date, course duration and total fee on the student admission to calculate due dates.</p>
    <?php else: ?>
        <p class="muted">The first installment is due on the joining date. Payments cover the oldest installments first.</p>
        <p><strong>Total EMI:</strong> <?= count($schedule) ?> · <strong>Paid:</strong> <?= count(array_filter($schedule, static fn ($emi) => $emi['balance'] === 0)) ?> · <strong>Remaining:</strong> <?= count(array_filter($schedule, static fn ($emi) => $emi['balance'] > 0)) ?></p>
        <?php if (is_string($installmentNo) && ctype_digit($installmentNo) && isset($schedule[(int) $installmentNo - 1])): ?>
            <h4 class="h6">Installment <?= (int) $installmentNo ?> details</h4>
            <a href="<?= esc($installmentUrl, 'attr') ?>">Show all installments</a>
        <?php else: ?>
            <form method="get" class="d-flex align-items-end gap-2 mb-3">
                <input type="hidden" name="view" value="<?= esc(service('request')->getGet('view'), 'attr') ?>">
                <input type="hidden" name="fee_screen" value="schedule">
                <label class="mb-0">Status<select name="emi_status"><option value="">All statuses</option>
                    <?php foreach ($choices as $key => $label): ?><option value="<?= $key ?>" <?= $filter === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?>
                </select></label>
                <button class="btn btn-primary">Filter</button>
            </form>
        <?php endif ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th scope="col">EMI</th><th scope="col">Due date</th><th scope="col">Amount</th><th scope="col">Paid</th><th scope="col">Balance</th><th scope="col">Status</th><th scope="col">Update</th></tr></thead>
                <tbody>
                    <?php $shown = false; foreach ($schedule as $index => $installment): ?>
                        <?php
                        // Hinglish: balance bacha ho aur due date nikal gayi ho to Overdue dikhate hain.
                        $state = $installment['balance'] === 0 ? 'paid' : ($installment['paid'] > 0 ? 'part' : (strcmp($installment['date'], date('Y-m-d')) < 0 ? 'overdue' : 'pending'));
                        if ((is_string($installmentNo) && ctype_digit($installmentNo) && (int) $installmentNo !== $index + 1)
                            || (is_string($filter) && isset($choices[$filter]) && $filter !== $state)) {
                            continue;
                        }
                        $shown = true;
                        ?>
                        <tr>
                            <td><a href="<?= esc($installmentUrl . '&installment=' . ($index + 1), 'attr') ?>"><?= $index + 1 ?></a></td>
                            <td><?= esc(\App\Models\Mlm\MlmOperations::orderDate($installment['date'])) ?></td>
                            <td><?= $money($installment['amount']) ?></td>
                            <td><?= $money($installment['paid']) ?></td>
                            <td><?= $money($installment['balance']) ?></td>
                            <td><span class="record-status status-<?= $state === 'part' ? 'partial' : $state ?>"><?= $choices[$state] ?></span></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="<?= esc($paymentUrl . '&installment=' . ($index + 1), 'attr') ?>">Update payment</a></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if (! $shown): ?><tr><td colspan="7">No matching installments.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</section>
