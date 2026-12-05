<?php
// Hinglish code guide: student ki sabhi received payments ko mode, status, date, amount
// aur notes ke saath filterable history table me dikhata hai.
// Hinglish: is view me student/course ki received payments aur unke notes/history dikhte hain.
$mode = service('request')->getGet('payment_mode');
$status = service('request')->getGet('payment_status');
$modes = array_unique(array_filter(array_column($payments, 'field_payment_mode')));
$payments = array_filter($payments, static fn ($payment) =>
    (! in_array($mode, $modes, true) || $payment['field_payment_mode'] === $mode)
    && (! is_string($status) || ! isset($statuses[$status]) || ($payment['custom_status'] ?? $payment['record_status']) === $status));
?>
<form method="get" class="module-editor-fields fee-detail-grid mb-3">
    <input type="hidden" name="view" value="<?= esc(service('request')->getGet('view'), 'attr') ?>">
    <input type="hidden" name="fee_screen" value="history">
    <?php if (service('request')->getGet('records') === 'archived'): ?><input type="hidden" name="records" value="archived"><?php endif ?>
    <label>Payment mode<select name="payment_mode"><option value="">All modes</option>
        <?php foreach ($modes as $option): ?><option value="<?= esc($option, 'attr') ?>" <?= $mode === $option ? 'selected' : '' ?>><?= esc($option) ?></option><?php endforeach ?>
    </select></label>
    <label>Status<select name="payment_status"><option value="">All statuses</option>
        <?php foreach ($statuses as $key => $label): ?><option value="<?= esc($key, 'attr') ?>" <?= $status === $key ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
    </select></label>
    <div class="align-self-end"><button class="btn btn-primary">Filter</button></div>
</form>
<div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th>Payment</th><th>Mode</th><th>Due date</th><th>Payment date</th><th>Amount (₹)</th><th>Status</th><th>Notes</th></tr></thead>
        <tbody>
            <?php foreach ($payments as $payment): ?>
                <tr>
                    <td><a href="<?= esc(site_url('mlm/modules/lms/fee-collection') . '?view=' . (int) $payment['id'] . ($payment['archived'] ? '&records=archived' : ''), 'attr') ?>"><?= esc($payment['title']) ?></a></td>
                    <td><?= esc($payment['field_payment_mode'] ?: '—') ?></td>
                    <td><?= esc(\App\Models\Mlm\MlmOperations::orderDate($payment['field_due_date'] ?? '') ?: '—') ?></td>
                    <td><?= esc(\App\Models\Mlm\MlmOperations::orderDate($payment['field_payment_date'] ?? '') ?: '—') ?></td>
                    <td><?= number_format((float) $payment['field_amount'], 2) ?></td>
                    <td><?= esc($statuses[$payment['custom_status'] ?? $payment['record_status']] ?? $payment['record_status']) ?></td>
                    <td><?= nl2br(esc($payment['field_notes'] ?: '—')) ?></td>
                </tr>
            <?php endforeach ?>
            <?php if ($payments === []): ?><tr><td colspan="7">No matching payments.</td></tr><?php endif ?>
        </tbody>
    </table>
</div>
