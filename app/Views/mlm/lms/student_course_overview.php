<?php
// Hinglish code guide: student ke enrolled courses, total fee, paid amount aur balance
// ko ek hi overview table me dikhata hai; neeche payments, fee schedule aur receipts ke links hain.
$base = 'mlm/modules/lms/';
$studentKey = ($detail['field_student_code'] ?? '') ?: $detail['title'];
$listLink = static fn (string $type, array $query = []): string =>
    site_url($base . $type) . ($query ? '?' . http_build_query($query) : '');
$enrolments = $studentRecords['student-courses'] ?? [];
$payments = $studentRecords['fee-collection'] ?? [];
$paidByAdmission = [];
foreach ($payments as $payment) {
    if (! empty($payment['enrolment_id'])) {
        $id = (int) $payment['enrolment_id'];
        $paidByAdmission[$id] = ($paidByAdmission[$id] ?? 0) + (int) round((float) $payment['field_amount'] * 100);
    }
}
$money = static fn (int $paise): string => '₹' . number_format($paise / 100, 2);
?>
<section class="border rounded p-3 my-3">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <h3 class="h5 mb-0">Student courses and fees</h3>
        <?php if (! $detail['archived']): ?>
            <a class="btn btn-primary" href="<?= esc($listLink('student-courses', ['mode' => 'add', 'student' => $studentKey]), 'attr') ?>">Add course admission</a>
        <?php endif ?>
    </div>
    <?php if ($enrolments === []): ?>
        <p class="muted mb-0">No courses assigned yet. Add a course admission to set the fee and collect a full payment or EMI.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="directory">
                <thead><tr><th scope="col">Course</th><th scope="col">Batch</th><th scope="col">Total fee</th><th scope="col">Paid</th><th scope="col">Balance</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($enrolments as $entry): ?>
                        <?php
                        $paid = $paidByAdmission[(int) $entry['id']] ?? 0;
                        $total = $entry['field_total_fee'] === null ? null : (int) round((float) $entry['field_total_fee'] * 100);
                        ?>
                        <tr>
                            <td><?= esc($entry['field_course'] ?: $entry['title']) ?></td>
                            <td><?= esc(($entry['field_batch'] ?? '') ?: '—') ?></td>
                            <td><?= $total === null ? 'See fee details' : $money($total) ?></td>
                            <td><?= $money($paid) ?></td>
                            <td><?= $total === null ? '—' : $money(max(0, $total - $paid)) ?></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="<?= esc($listLink('student-courses', ['view' => (int) $entry['id']]), 'attr') ?>">View fees</a></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <?php foreach (['fee-collection' => 'Payments', 'fee-calendar' => 'Fee schedule', 'receipts' => 'Receipts'] as $type => $caption): ?>
        <?php $entries = $studentRecords[$type] ?? []; ?>
        <?php if ($entries === []) { continue; } ?>
        <details class="border-top mt-3 pt-2">
            <summary class="fw-semibold"><?= $caption ?> (<?= count($entries) ?>)</summary>
            <ul class="mb-0 mt-2">
                <?php foreach ($entries as $entry): ?>
                    <li>
                        <a href="<?= esc($listLink($type, ['view' => (int) $entry['id']]), 'attr') ?>"><?= esc(($entry['field_receipt_number'] ?? '') ?: $entry['title']) ?></a>
                        <?php if ($type === 'receipts'): ?>
                            <span class="badge <?= empty($entry['sent_at']) ? 'text-bg-warning' : 'text-bg-success' ?>"><?= empty($entry['sent_at']) ? 'Pending' : 'Sent' ?></span>
                            <?php if (empty($entry['sent_at'])): ?>
                                <a href="<?= esc($listLink($type, ['view' => (int) $entry['id']]) . '#receipt-whatsapp', 'attr') ?>">Send receipt</a>
                            <?php endif ?>
                        <?php endif ?>
                        <?php if (isset($entry['field_course'])): ?> · <?= esc($entry['field_course']) ?><?php endif ?>
                        <?php if (isset($entry['field_amount'])): ?> · <?= $money((int) round((float) $entry['field_amount'] * 100)) ?><?php endif ?>
                        <?php $date = $entry['field_payment_date'] ?? $entry['field_due_date'] ?? null; ?>
                        <?php if ($date !== null): ?> · <?= esc(\App\Models\Mlm\MlmOperations::orderDate($date)) ?><?php endif ?>
                    </li>
                <?php endforeach ?>
            </ul>
        </details>
    <?php endforeach ?>
</section>
