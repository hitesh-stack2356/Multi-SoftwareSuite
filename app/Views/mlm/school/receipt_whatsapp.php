<?php
// Receipt detail: compact green school-receipt theme, student/payment details and share actions.
$name = $receiptContact['title'] ?? $detail['field_student'] ?? '';
$issuer = ($company['certificate_issuer'] ?? '') ?: (($company['brand_name'] ?? '') ?: $company['name']);
$receiptNumber = ($detail['field_receipt_number'] ?? '') ?: ($detail['title'] ?? '');
$receiptDate = empty($detail['field_payment_date']) ? '—' : \App\Models\Mlm\MlmOperations::orderDate($detail['field_payment_date']);
$receiptClass = trim((string) ($detail['field_course'] ?? '')) ?: '—';
$receiptSection = $receiptSchoolDetails['section'] ?? '—';
$receiptRoll = $receiptSchoolDetails['roll_number'] ?? '—';
$receiptText = implode("\n", array_filter([
    $issuer . ' · Fee receipt',
    'Receipt: ' . $receiptNumber,
    $name === '' ? '' : 'Student: ' . $name,
    $receiptContact['field_father_s_name'] ?? '' ? "Father's name: " . $receiptContact['field_father_s_name'] : '',
    'Class: ' . $receiptClass,
    $receiptSection !== '—' ? 'Section: ' . $receiptSection : '',
    $receiptRoll !== '—' ? 'Roll number: ' . $receiptRoll : '',
    'Amount paid: ₹' . number_format((float) ($detail['field_amount'] ?? 0), 2),
    empty($detail['field_payment_mode']) ? '' : 'Payment mode: ' . $detail['field_payment_mode'],
    'Payment date: ' . $receiptDate,
]));
$printUrl = site_url('mlm/receipts/' . (int) $detail['id'] . '/print');
?>
<style>
    .receipt-detail { --receipt-green:#187348; --receipt-line:#d7eadf; margin:0 0 20px; border:1px solid var(--receipt-line); border-radius:14px; overflow:hidden; background:#fff; box-shadow:0 8px 24px #164e3210; }
    .receipt-detail-head { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px 18px; color:#144b33; background:linear-gradient(100deg,#eaf8ef,#f8fcf9); border-bottom:1px solid var(--receipt-line); }
    .receipt-detail-head h3 { margin:0; font-size:1.08rem; font-weight:700; }
    .receipt-detail-head p { margin:2px 0 0; color:#557365; font-size:.88rem; }
    .receipt-send-count { flex:none; padding:5px 10px; border-radius:999px; background:#fff; color:#32674e; font-size:.82rem; }
    .receipt-contact-row { display:grid; grid-template-columns:minmax(180px,1fr) minmax(180px,1fr) auto; align-items:end; gap:12px; padding:14px 18px 10px; }
    .receipt-contact-row label { display:block; margin:0; color:#42544b; font-size:.85rem; font-weight:700; }
    .receipt-contact-row input { display:block; width:100%; min-height:40px; margin-top:5px; padding:8px 11px; border:1px solid #cedbd2; border-radius:8px; color:#27352d; background:#fff; font-weight:400; }
    .receipt-share-actions { display:flex; align-items:center; justify-content:flex-end; gap:7px; white-space:nowrap; }
    .receipt-share-actions .btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; min-height:40px; padding:7px 11px; border-radius:8px; font-weight:650; text-decoration:none; }
    .receipt-share-actions .receipt-wa { border:1px solid #198744; color:#fff; background:#198744; }
    .receipt-share-actions .receipt-pdf { border:1px solid #187348; color:#187348; background:#fff; }
    .receipt-share-actions .receipt-email { border:1px solid #52627a; color:#40516a; background:#fff; }
    .receipt-share-actions .receipt-mark { border:1px solid #d7eadf; color:#187348; background:#f7fcf8; }
    .receipt-share-actions form { margin:0; }
    .receipt-help { margin:0; padding:0 18px 13px; color:#617166; font-size:.83rem; }
    .receipt-facts { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; padding:0 18px 17px; }
    .receipt-fact { min-width:0; padding:10px 12px; border:1px solid #e3eee7; border-radius:9px; background:#fcfefd; }
    .receipt-fact dt { margin:0 0 3px; color:#526b5d; font-size:.76rem; font-weight:700; text-transform:uppercase; letter-spacing:.035em; }
    .receipt-fact dd { margin:0; color:#26382d; font-size:.96rem; font-weight:400; overflow-wrap:anywhere; }
    .receipt-fact.is-amount { background:#eff9f2; border-color:#cce5d5; }
    .receipt-fact.is-amount dd { color:#176b47; font-size:1.1rem; }
    @media(max-width:1050px) { .receipt-contact-row { grid-template-columns:repeat(2,minmax(0,1fr)); } .receipt-share-actions { grid-column:1/-1; justify-content:flex-start; overflow-x:auto; } .receipt-facts { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media(max-width:560px) { .receipt-detail-head { align-items:flex-start; } .receipt-contact-row,.receipt-facts { grid-template-columns:1fr; } .receipt-share-actions { grid-column:auto; } }
</style>
<section class="receipt-detail" aria-labelledby="receipt-share-heading">
    <header class="receipt-detail-head">
        <div><h3 id="receipt-share-heading">Fee receipt · <?= esc($receiptNumber) ?></h3><p><?= esc($issuer) ?><?= $name === '' ? '' : ' · ' . esc($name) ?></p></div>
        <span class="receipt-send-count">Sent <?= (int) ($detail['whatsapp_send_count'] ?? 0) ?> time(s)<?= empty($detail['sent_at']) ? '' : ' · Last ' . esc(\App\Models\Mlm\MlmOperations::orderDate($detail['sent_at'])) ?></span>
    </header>
    <div class="receipt-contact-row">
        <label for="receipt-phone">WhatsApp number
            <input id="receipt-phone" name="phone" type="tel" maxlength="24" value="<?= esc($receiptContact['field_phone'] ?? '', 'attr') ?>" placeholder="+91 98765 43210">
        </label>
        <label for="receipt-email-address">Student / parent email
            <input id="receipt-email-address" type="email" maxlength="254" value="<?= esc($receiptContact['field_email'] ?? '', 'attr') ?>" placeholder="parent@example.com">
        </label>
        <div class="receipt-share-actions">
            <button id="receipt-whatsapp" class="btn receipt-wa" type="button"><span aria-hidden="true">◉</span> WhatsApp</button>
            <a class="btn receipt-pdf" target="_blank" rel="noopener" href="<?= esc($printUrl, 'attr') ?>"><span aria-hidden="true">⇩</span> PDF / Print</a>
            <button id="receipt-email" class="btn receipt-email" type="button"><span aria-hidden="true">✉</span> Email</button>
            <?php if (empty($detail['archived'])): ?><form method="post" action="<?= esc(site_url('mlm/receipts/' . (int) $detail['id'] . '/sent'), 'attr') ?>">
                <?= csrf_field() ?><button class="btn receipt-mark" type="submit"><span aria-hidden="true">✓</span> Mark sent</button>
            </form><?php endif ?>
        </div>
    </div>
    <p class="receipt-help">WhatsApp opens a prepared message. Email opens a prepared email. Use PDF / Print to save the receipt and attach it when sharing.</p>
    <dl class="receipt-facts">
        <div class="receipt-fact"><dt>Student</dt><dd><?= esc($name ?: '—') ?></dd></div>
        <?php if (! empty($receiptContact['field_father_s_name'])): ?><div class="receipt-fact"><dt>Father's name</dt><dd><?= esc($receiptContact['field_father_s_name']) ?></dd></div><?php endif ?>
        <div class="receipt-fact"><dt>Class</dt><dd><?= esc($receiptClass) ?></dd></div>
        <div class="receipt-fact"><dt>Section</dt><dd><?= esc($receiptSection) ?></dd></div>
        <div class="receipt-fact"><dt>Roll number</dt><dd><?= esc($receiptRoll) ?></dd></div>
        <div class="receipt-fact is-amount"><dt>Amount paid</dt><dd>₹<?= esc(number_format((float) ($detail['field_amount'] ?? 0), 2)) ?></dd></div>
        <div class="receipt-fact"><dt>Payment mode</dt><dd><?= esc($detail['field_payment_mode'] ?: '—') ?></dd></div>
        <div class="receipt-fact"><dt>Payment date</dt><dd><?= esc($receiptDate) ?></dd></div>
    </dl>
</section>
<script>
(() => {
    const phoneInput = document.getElementById('receipt-phone');
    const emailInput = document.getElementById('receipt-email-address');
    const receiptText = <?= json_encode($receiptText, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
    document.getElementById('receipt-whatsapp').addEventListener('click', () => {
        let phone = phoneInput.value.replace(/\D/g, '');
        if (phone.length === 10) phone = '91' + phone;
        if (!/^[1-9][0-9]{10,14}$/.test(phone)) {
            phoneInput.setCustomValidity('Enter a valid WhatsApp number with country code.');
            phoneInput.reportValidity();
            return;
        }
        phoneInput.setCustomValidity('');
        window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(receiptText), '_blank', 'noopener');
    });
    phoneInput.addEventListener('input', () => phoneInput.setCustomValidity(''));
    document.getElementById('receipt-email').addEventListener('click', () => {
        if (!emailInput.value || !emailInput.checkValidity()) {
            emailInput.setCustomValidity('Enter a valid student or parent email address.');
            emailInput.reportValidity();
            return;
        }
        emailInput.setCustomValidity('');
        const subject = 'Fee receipt ' + <?= json_encode($receiptNumber, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
        const body = receiptText + '\n\nAttach the saved PDF before sending if you need a PDF copy.';
        window.location.href = 'mailto:' + encodeURIComponent(emailInput.value.trim()).replace(/%40/gi, '@') + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
    });
    emailInput.addEventListener('input', () => emailInput.setCustomValidity(''));
})();
</script>
