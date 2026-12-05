<?php
// Hinglish code guide: admission ki total fee, received fee, balance aur EMI progress dikhata hai.
// Isi form se full payment ya EMI collect karke receipt create hoti hai.
$rupees = static fn (int $paise): string => '₹' . number_format($paise / 100, 2);
$pending = array_values(array_filter($feeSummary['schedule'], static fn ($emi) => $emi['balance'] > 0));
?>
<section class="border rounded p-3 my-3">
    <h3 class="h5">Course fee</h3>
    <p><strong>Total:</strong> <?= $rupees($feeSummary['total']) ?> · <strong>Paid:</strong> <?= $rupees($feeSummary['paid']) ?> · <strong>Balance:</strong> <?= $rupees($feeSummary['balance']) ?></p>
    <?php if (($feeSummary['installments'] ?? 0) > 0): ?>
        <!-- Hinglish: EMI admission tab tak complete nahi hoti jab tak sab installments paid na ho. -->
        <p><strong>EMI:</strong> <?= (int) $feeSummary['paid_installments'] ?> / <?= (int) $feeSummary['installments'] ?> paid
            <span class="record-status <?= $feeSummary['balance'] === 0 ? 'status-paid' : 'status-pending' ?>"><?= esc($feeSummary['status']) ?></span></p>
    <?php endif ?>
    <?php if ($feeSummary['balance'] > 0 && ! $detail['archived']): ?>
        <form method="post" action="<?= esc(site_url('mlm/fees/' . $detail['id'] . '/collect'), 'attr') ?>" class="row align-items-end">
            <?= csrf_field() ?>
            <input type="hidden" name="payment_request" value="<?= bin2hex(random_bytes(16)) ?>">
            <label class="col-md">Payment type
                <select name="payment_mode" id="lms-fee-mode"><option>Full payment</option><option>EMI</option></select>
            </label>
            <label class="col-md" id="lms-emi-field" hidden>EMI amount (₹)
                <input name="payment_amount" type="number" step=".01" min=".01" max="<?= $feeSummary['balance'] / 100 ?>" disabled>
            </label>
            <label class="col-md">Payment date
                <input type="date" name="payment_date" value="<?= (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d') ?>" required>
            </label>
            <label class="col-md" id="lms-emi-due-field" hidden>EMI due date
                <input name="payment_due_date" type="date" value="<?= esc(old('payment_due_date', $pending[0]['date'] ?? ''), 'attr') ?>" disabled>
            </label>
            <label class="col-12">Payment notes
                <textarea class="form-control" name="payment_notes" maxlength="1000" rows="2"><?= esc(old('payment_notes', '')) ?></textarea>
            </label>
            <div class="col-md-auto mb-3"><button class="btn btn-primary">Collect fee &amp; create receipt</button></div>
        </form>
        <script>
            (() => {
                const mode = document.getElementById('lms-fee-mode');
                const amount = document.getElementById('lms-emi-field');
                const input = amount.querySelector('input');
                const due = document.getElementById('lms-emi-due-field');
                const update = () => {
                    amount.hidden = mode.value !== 'EMI';
                    input.disabled = amount.hidden;
                    input.required = !amount.hidden;
                    due.hidden = amount.hidden;
                    due.querySelector('input').disabled = due.hidden;
                };
                mode.addEventListener('change', update);
                update();
            })();
        </script>
    <?php elseif ($feeSummary['total'] <= 0): ?>
        <p class="muted">Set a total fee on the enrolment or its course before collecting payment.</p>
    <?php endif ?>
</section>
