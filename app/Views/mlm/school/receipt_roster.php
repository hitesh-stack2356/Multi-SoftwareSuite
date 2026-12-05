<?php
$studentsByCode = array_column(array_filter($lmsStudents, static fn ($student) => ! empty($student['field_student_code'])), null, 'field_student_code');
$studentNameCounts = array_count_values(array_column($lmsStudents, 'title'));
$studentsByName = array_column($lmsStudents, null, 'title');
$totalPages = max(1, (int) ceil($totalRecords / max(1, $pageSize)));
$firstRecord = $totalRecords === 0 ? 0 : (($page - 1) * $pageSize + 1);
$lastRecord = min($totalRecords, $page * $pageSize);
$paginationQuery = $_GET;
unset($paginationQuery['page']);
?>
<style>
    .receipt-roster { overflow:hidden; }
    .receipt-roster .table-responsive { padding:14px 16px 0; }
    .receipt-roster table { min-width:1080px; width:100%; border-collapse:separate; border-spacing:0; }
    .receipt-roster thead th { padding:12px 10px; color:#181327; background:#f4e8fa; font-weight:700; white-space:nowrap; border-bottom:1px solid #e4d6ef; }
    .receipt-roster tbody td { padding:12px 10px; color:#161616; border-bottom:1px solid #eee8f2; vertical-align:middle; }
    .receipt-roster .receipt-no { display:flex; align-items:center; gap:10px; font-weight:700; white-space:nowrap; }
    .receipt-roster .receipt-file, .receipt-roster .receipt-student-icon { color:#7800a4; font-size:19px; }
    .receipt-roster .receipt-student { display:flex; align-items:center; gap:9px; white-space:nowrap; }
    .receipt-roster .receipt-student-icon { display:grid; place-items:center; width:30px; height:30px; border-radius:50%; background:#f4e8fa; }
    .receipt-roster .receipt-status { display:inline-flex; padding:5px 10px; border-radius:8px; background:#e4f9df; color:#176a1f; font-weight:700; white-space:nowrap; }
    .receipt-roster .receipt-actions { display:flex; justify-content:flex-end; gap:7px; }
    .receipt-roster .receipt-icon-btn { display:grid; place-items:center; min-width:38px; height:38px; padding:0 8px; border:1px solid #e2dce9; border-radius:8px; background:#fff; color:#65008c; font-size:18px; text-decoration:none; cursor:pointer; }
    .receipt-roster .receipt-icon-btn:hover { background:#f7effb; }
    .receipt-roster .receipt-icon-btn.whatsapp { color:#168b37; }
    .receipt-roster .receipt-footer { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; padding:14px 18px; }
    .receipt-roster .receipt-pages { display:flex; gap:6px; }
    .receipt-dialog { width:min(480px, calc(100vw - 28px)); border:1px solid #e2d7eb; border-radius:18px; padding:0; box-shadow:0 16px 48px #32164b35; }
    .receipt-dialog::backdrop { background:#13102066; }
    .receipt-dialog header { display:flex; justify-content:space-between; align-items:center; padding:14px 18px; background:#72009a; color:#fff; }
    .receipt-dialog header h2 { margin:0; font-size:1.05rem; }
    .receipt-dialog .receipt-dialog-body { padding:18px; }
    .receipt-dialog dl { display:grid; grid-template-columns:120px 1fr; gap:8px; margin:0 0 16px; }
    .receipt-dialog dt, .receipt-dialog dd { margin:0; overflow-wrap:anywhere; }
    .receipt-dialog dd { font-weight:600; }
    .receipt-dialog label { display:block; font-weight:700; }
    .receipt-dialog input { width:100%; margin-top:6px; }
    .receipt-dialog .receipt-dialog-actions { display:flex; justify-content:center; gap:10px; margin-top:18px; }
    @media(max-width:600px) { .receipt-roster .receipt-footer { align-items:flex-start; } }
</style>
<section class="receipt-roster" aria-label="Payment receipts">
    <div class="table-responsive">
        <table>
            <thead><tr><th>#</th><th>Receipt No.</th><th>Student</th><th>Course</th><th>Amount (₹)</th><th>Payment Mode</th><th>Payment Date</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $index => $row): ?>
                <?php
                $studentKey = (string) ($row['field_student'] ?? '');
                $student = $studentsByCode[$studentKey] ?? (($studentNameCounts[$studentKey] ?? 0) === 1 ? ($studentsByName[$studentKey] ?? []) : []);
                $studentName = $student['title'] ?? ($studentKey ?: 'Student not assigned');
                $receiptNo = ($row['field_receipt_number'] ?? '') ?: $row['title'];
                $status = ucfirst(str_replace('_', ' ', (string) ($row['custom_status'] ?? $row['record_status'] ?? 'completed')));
                $receiptData = [
                    'issuer' => ($company['certificate_issuer'] ?? '') ?: (($company['brand_name'] ?? '') ?: $company['name']),
                    'receipt' => $receiptNo, 'student' => $studentName, 'code' => $studentKey,
                    'course' => (string) ($row['field_course'] ?? ''), 'amount' => (string) ($row['field_amount'] ?? '0'),
                    'mode' => (string) ($row['field_payment_mode'] ?? ''),
                    'date' => \App\Models\Mlm\MlmOperations::orderDate((string) ($row['field_payment_date'] ?? '')),
                    'phone' => (string) ($student['field_phone'] ?? ''),
                ];
                ?>
                <tr>
                    <td><?= $firstRecord + $index ?></td>
                    <td><a class="receipt-no" href="<?= esc(site_url($path) . '?view=' . (int) $row['id'], 'attr') ?>"><span class="receipt-file" aria-hidden="true">▤</span><?= esc($receiptNo) ?></a></td>
                    <td><span class="receipt-student"><span class="receipt-student-icon" aria-hidden="true">♙</span><strong><?= esc($studentName) ?></strong><?= $studentKey === '' ? '' : ' (' . esc($studentKey) . ')' ?></span></td>
                    <td><?= esc($row['field_course'] ?? '—') ?></td>
                    <td><?= esc(number_format((float) ($row['field_amount'] ?? 0), 2)) ?></td>
                    <td><?= esc($row['field_payment_mode'] ?? '—') ?></td>
                    <td class="text-nowrap"><?= esc(\App\Models\Mlm\MlmOperations::orderDate((string) ($row['field_payment_date'] ?? ''))) ?></td>
                    <td><span class="receipt-status"><?= esc($status) ?></span></td>
                    <td><div class="receipt-actions">
                        <a class="receipt-icon-btn" title="View receipt" aria-label="View receipt" href="<?= esc(site_url($path) . '?view=' . (int) $row['id'], 'attr') ?>">◉</a>
                        <?php if (! $row['archived']): ?><button class="receipt-icon-btn whatsapp" type="button" title="Send on WhatsApp" aria-label="Send on WhatsApp" data-whatsapp-receipt="<?= esc(json_encode($receiptData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>">◉</button><?php endif ?>
                        <a class="receipt-icon-btn" title="Print or save as PDF" aria-label="Print or save as PDF" target="_blank" rel="noopener" href="<?= esc(site_url('mlm/receipts/' . (int) $row['id'] . '/print'), 'attr') ?>">⇩</a>
                    </div></td>
                </tr>
            <?php endforeach ?>
            <?php if ($rows === []): ?><tr><td colspan="9" class="text-center py-4">No matching receipts. Record a payment from Student Courses to create one.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
    <footer class="receipt-footer border-top">
        <span>Showing <?= $firstRecord ?>–<?= $lastRecord ?> of <?= (int) $totalRecords ?> records</span>
        <?php if ($totalRecords > 0): ?><nav class="receipt-pages" aria-label="Receipt pages">
            <?php if ($page > 1): ?><?php $paginationQuery['page'] = $page - 1 ?><a class="btn btn-sm btn-outline-secondary" href="<?= esc(site_url($path) . '?' . http_build_query($paginationQuery), 'attr') ?>" aria-label="Previous page">‹</a><?php endif ?>
            <?php for ($number = 1; $number <= $totalPages; $number++): ?><?php $paginationQuery['page'] = $number ?><a class="btn btn-sm <?= $number === $page ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= esc(site_url($path) . '?' . http_build_query($paginationQuery), 'attr') ?>"><?= $number ?></a><?php endfor ?>
            <?php if ($page < $totalPages): ?><?php $paginationQuery['page'] = $page + 1 ?><a class="btn btn-sm btn-outline-secondary" href="<?= esc(site_url($path) . '?' . http_build_query($paginationQuery), 'attr') ?>" aria-label="Next page">›</a><?php endif ?>
        </nav><?php endif ?>
    </footer>
</section>
<dialog class="receipt-dialog" id="receipt-whatsapp-dialog" aria-labelledby="receipt-whatsapp-title">
    <header><h2 id="receipt-whatsapp-title">◉ Send Receipt on WhatsApp</h2><button class="btn-close btn-close-white" type="button" data-close-receipt-dialog aria-label="Close"></button></header>
    <div class="receipt-dialog-body">
        <dl><dt>Receipt No.</dt><dd data-receipt-value="receipt"></dd><dt>Student</dt><dd data-receipt-value="student"></dd><dt>Course</dt><dd data-receipt-value="course"></dd><dt>Amount (₹)</dt><dd data-receipt-value="amount"></dd></dl>
        <form id="receipt-whatsapp-form" method="post">
            <?= csrf_field() ?><label>WhatsApp Number <span class="text-danger">*</span><input class="form-control" name="phone" type="tel" required maxlength="24" placeholder="+91 98765 43210"></label>
            <div class="receipt-dialog-actions"><button class="btn btn-primary" type="submit">◉ Send Receipt</button><button class="btn btn-outline-secondary" type="button" data-close-receipt-dialog>✕ Cancel</button></div>
        </form>
    </div>
</dialog>
<script>
(() => {
    const dialog = document.getElementById('receipt-whatsapp-dialog');
    const form = document.getElementById('receipt-whatsapp-form');
    let selectedReceipt = null;
    document.querySelectorAll('[data-whatsapp-receipt]').forEach(button => button.addEventListener('click', () => {
        selectedReceipt = JSON.parse(button.dataset.whatsappReceipt);
        dialog.dataset.receiptId = button.closest('tr').querySelector('a[aria-label="View receipt"]').href.split('view=')[1];
        dialog.querySelectorAll('[data-receipt-value]').forEach(node => node.textContent = selectedReceipt[node.dataset.receiptValue] || '—');
        form.action = <?= json_encode(site_url('mlm/receipts/')) ?> + dialog.dataset.receiptId + '/sent';
        form.elements.phone.value = selectedReceipt.phone || '';
        dialog.showModal();
    }));
    dialog.querySelectorAll('[data-close-receipt-dialog]').forEach(button => button.addEventListener('click', () => dialog.close()));
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (!selectedReceipt || !form.reportValidity()) return;
        const phone = form.elements.phone.value.replace(/[^\d]/g, '');
        if (phone.length < 8) { form.elements.phone.setCustomValidity('Enter a valid WhatsApp number.'); form.reportValidity(); form.elements.phone.addEventListener('input', () => form.elements.phone.setCustomValidity(''), {once:true}); return; }
        const message = `${selectedReceipt.issuer}\nReceipt ${selectedReceipt.receipt}\nStudent: ${selectedReceipt.student}\nCourse: ${selectedReceipt.course}\nAmount: ₹${selectedReceipt.amount}\nPayment date: ${selectedReceipt.date}`;
        window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(message), '_blank', 'noopener');
        fetch(form.action, {method:'POST', body:new FormData(form), credentials:'same-origin'}).catch(() => {});
        dialog.close();
    });
})();
</script>
