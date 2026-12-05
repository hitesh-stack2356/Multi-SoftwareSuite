<?php
$marks = is_array($marks ?? null) ? $marks : [];
$documentType = $documentType ?? (! empty($facts['Receipt number']) ? 'receipt' : 'school');
$documentNumber = $documentNumber ?? ($facts['Certificate number'] ?? $facts['Marksheet number'] ?? $facts['Receipt number'] ?? '');
$isMarksheet = $documentType === 'marksheet';
$isSports = $documentType === 'sports';
$isTeacherAward = in_array($documentType, ['teacher', 'teacher_experience'], true);
$isTeacherExperience = $documentType === 'teacher_experience';
$isReceipt = $documentType === 'receipt';
$accent = $isSports ? '#b87516' : ($isTeacherAward ? '#285c9b' : '#59399a');
$recipientName = $facts['Teacher'] ?? $facts['Student'] ?? '';
$obtainedTotal = $marks ? array_sum(array_map(static fn ($row) => (float) $row[1], $marks)) : 0;
$maximumTotal = $marks ? array_sum(array_map(static fn ($row) => (float) $row[2], $marks)) : 0;
$percentage = $maximumTotal > 0 ? round(($obtainedTotal / $maximumTotal) * 100, 2) : null;
$passed = $marks !== [] && array_reduce($marks, static fn ($ok, $row) => $ok && (float) $row[1] >= (float) $row[2] * .35, true);
$grade = $percentage === null ? '—' : match (true) {
    $percentage >= 91 => 'A1', $percentage >= 81 => 'A2', $percentage >= 71 => 'B1',
    $percentage >= 61 => 'B2', $percentage >= 51 => 'C1', $percentage >= 41 => 'C2',
    $percentage >= 35 => 'D', default => 'F',
};
$hiddenFactLabels = $isReceipt ? ['Receipt number'] : ['Student', 'Teacher', 'Certificate number', 'Marksheet number', 'Result', 'Grade', 'Percentage'];
$factRows = array_filter($facts, static fn ($value, $label) => ! in_array($label, $hiddenFactLabels, true), ARRAY_FILTER_USE_BOTH);
$schoolName = ($company['certificate_issuer'] ?? '') ?: (($company['brand_name'] ?? '') ?: ($company['name'] ?? 'School'));
$logoMime = (string) ($company['logo_type'] ?? '');
$logoSrc = ! empty($company['logo']) && in_array($logoMime, ['image/png', 'image/jpeg', 'image/webp'], true)
    ? 'data:' . $logoMime . ';base64,' . base64_encode($company['logo']) : '';
$numberLabel = $isReceipt ? 'Receipt No.' : ($isMarksheet ? 'Marksheet No.' : 'Certificate No.');
$paper = ($isMarksheet || $isReceipt) ? 'portrait' : 'landscape';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($title) ?> · <?= esc($documentNumber) ?></title>
<style>
    :root { --accent:<?= esc($accent, 'attr') ?>; --ink:#1d2a3d; --muted:#66758b; --line:#d7dfeb; }
    * { box-sizing:border-box; }
    @page { size:A4 <?= $paper ?>; margin:12mm; }
    body { margin:0; padding:24px; color:var(--ink); background:#eef1f6; font:15px/1.5 "Segoe UI",Arial,sans-serif; }
    .toolbar { max-width:1040px; margin:0 auto 14px; display:flex; justify-content:space-between; align-items:center; gap:12px; }
    .toolbar a,.toolbar button { display:inline-flex; align-items:center; justify-content:center; min-height:40px; border:1px solid var(--accent); border-radius:8px; padding:8px 14px; background:#fff; color:var(--accent); font:inherit; text-decoration:none; cursor:pointer; }
    .toolbar .print { color:#fff; background:var(--accent); }
    .sheet { position:relative; isolation:isolate; max-width:1040px; min-height:720px; margin:0 auto; padding:42px 48px; overflow:hidden; background:#fff; border:1px solid #cad3e1; box-shadow:0 16px 44px #26364b1f; }
    .sheet::before { content:""; position:absolute; inset:14px; z-index:-1; border:2px solid color-mix(in srgb,var(--accent) 62%,white); }
    .sheet::after { content:""; position:absolute; inset:22px; z-index:-1; border:1px solid color-mix(in srgb,var(--accent) 32%,white); }
    .sheet-marksheet { max-width:760px; min-height:940px; padding:38px; }
    .sheet-marksheet::before { inset:13px; border-width:3px; }
    .sheet-marksheet::after { inset:21px; }
    .topline { display:flex; align-items:center; justify-content:space-between; gap:20px; padding-bottom:17px; border-bottom:2px solid var(--accent); }
    .brand { display:flex; align-items:center; gap:14px; min-width:0; }
    .brand img { width:70px; height:70px; object-fit:contain; }
    .brand-text { min-width:0; }
    .brand-text strong { display:block; font-size:21px; line-height:1.2; overflow-wrap:anywhere; }
    .brand-text small { display:block; margin-top:4px; color:var(--muted); }
    .number { flex:none; text-align:right; color:var(--muted); font-size:12px; }
    .number strong { display:block; color:var(--accent); font-size:14px; }
    .document-type { margin:27px 0 4px; color:var(--accent); font-size:12px; font-weight:750; letter-spacing:.18em; text-align:center; text-transform:uppercase; }
    h1 { margin:0; text-align:center; font-family:Georgia,"Times New Roman",serif; font-size:36px; line-height:1.16; font-weight:700; overflow-wrap:anywhere; }
    .subtitle { margin:8px 0 26px; color:var(--muted); text-align:center; }
    .certificate-copy { max-width:780px; margin:20px auto 25px; text-align:center; color:#42516a; font-family:Georgia,"Times New Roman",serif; font-size:19px; }
    .recipient { margin:12px auto 18px; padding:6px 12px 12px; color:var(--accent); text-align:center; font-family:Georgia,"Times New Roman",serif; font-size:34px; font-weight:700; border-bottom:1px solid color-mix(in srgb,var(--accent) 35%,white); width:max-content; max-width:100%; overflow-wrap:anywhere; }
    .fact-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 26px; margin:22px 0; }
    .fact { display:grid; grid-template-columns:minmax(110px,.8fr) minmax(0,1.2fr); gap:12px; padding:9px 0; border-bottom:1px solid var(--line); }
    .fact dt { color:var(--muted); font-size:13px; }
    .fact dd { margin:0; text-align:right; font-weight:650; white-space:pre-line; overflow-wrap:anywhere; }
    .recognition { margin:22px auto; max-width:770px; padding:15px 20px; text-align:center; font-family:Georgia,"Times New Roman",serif; font-size:19px; background:color-mix(in srgb,var(--accent) 7%,white); border:1px solid color-mix(in srgb,var(--accent) 22%,white); border-radius:10px; }
    .marksheet-meta { display:flex; justify-content:space-between; gap:14px; margin:18px 0; padding:12px 14px; background:#f4f6fa; border-radius:8px; }
    .marksheet-meta span { color:var(--muted); font-size:12px; }
    .marksheet-meta strong { display:block; color:var(--ink); font-size:15px; }
    .report-card-label { margin:15px auto 3px; padding:6px 20px; border:1px solid #d0a245; background:#edf4ff; color:#173c73; font-weight:800; letter-spacing:.12em; text-align:center; text-transform:uppercase; }
    .report-card-session { margin:4px auto 12px; color:#9b3035; font-weight:800; text-align:center; }
    .marksheet-student-details { padding:10px 14px; border:1px solid #4c8998; background:#d9f8fb; }
    .marksheet-student-details .fact { border-bottom:1px dotted #90c5cb; }
    .marksheet-student-details .fact dt { color:#315769; font-weight:700; text-transform:uppercase; }
    .marksheet-table thead th { background:#fff1bc; color:#332c1b; }
    .marksheet-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:7px; margin:12px 0; }
    .marksheet-summary div { padding:8px 5px; border:1px solid #6e8ba8; background:#e8f3ff; text-align:center; }
    .marksheet-summary span { display:block; color:#173c73; font-size:10px; font-weight:750; text-transform:uppercase; }
    .marksheet-summary strong { display:block; margin-top:3px; }
    table { width:100%; border-collapse:collapse; margin:20px 0 14px; }
    th,td { padding:10px 12px; border:1px solid var(--line); text-align:left; }
    thead th { color:#fff; background:var(--accent); }
    tfoot th,tfoot td { font-weight:750; background:#f3f5f9; }
    .result-line { display:flex; justify-content:space-between; align-items:center; gap:12px; margin:14px 0 22px; padding:12px 14px; background:#f4f6fa; border-radius:8px; }
    .result-badge { display:inline-flex; padding:4px 12px; border-radius:99px; font-weight:750; color:<?= $passed ? '#17663f' : '#a22b3a' ?>; background:<?= $passed ? '#e1f4e9' : '#fde8e9' ?>; }
    .signatures { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:48px; margin:44px 18px 8px; }
    .signature { padding-top:9px; border-top:1px solid #8c98a9; text-align:center; color:var(--muted); font-size:12px; }
    .footer-note { margin-top:24px; padding-top:10px; border-top:1px solid var(--line); text-align:center; color:var(--muted); font-size:11px; }
    .sheet-sports,.sheet-teacher,.sheet-school { min-height:700px; display:flex; flex-direction:column; justify-content:center; }
    .sheet-sports { --accent:#aa701b; background:linear-gradient(135deg,#fffdf7 0%,#fff 48%,#fff8e9 100%); }
    .sheet-teacher { --accent:#285a9a; background:linear-gradient(135deg,#f7fbff 0%,#fff 48%,#eef5ff 100%); }
    .teacher-award-mark { width:90px; height:90px; display:grid; place-items:center; margin:22px auto 8px; border:5px double #c79a3b; border-radius:50%; color:#b48627; font-size:42px; box-shadow:0 0 0 7px #f7f0dc,0 0 0 8px #d4bb7b; }
    .sheet-teacher .document-type { color:#a77b23; }
    .sheet-teacher .recipient { border-bottom:2px solid #c79a3b; }
    .sheet-teacher .signatures { margin-top:60px; }
    .sheet-receipt { --accent:#19724c; max-width:900px; min-height:0; padding:34px 42px; background:linear-gradient(145deg,#fbfffc 0%,#fff 38%); }
    .sheet-receipt::before { border-color:#8bc7a4; }
    .sheet-receipt::after { border-color:#c8e4d3; }
    .sheet-receipt .document-type { margin-top:20px; }
    .sheet-receipt .certificate-copy { margin:8px auto 18px; font-size:17px; }
    .sheet-receipt .fact-grid { gap:0 26px; margin:18px 0; }
    .sheet-receipt .fact dt { color:#40516a; font-weight:700; }
    .sheet-receipt .fact dd { color:var(--ink); font-weight:400; }
    .sheet-receipt .fact-amount { padding:11px 14px; margin:4px 0; border:1px solid #d1ead9; border-radius:8px; background:#f0faf4; }
    .sheet-receipt .fact-amount dt,.sheet-receipt .fact-amount dd { color:#176b47; }
    .sheet-receipt .number strong { font-weight:500; }
    .sheet-receipt .signatures { margin-top:28px; }
    .sheet-receipt .footer-note { margin-top:14px; }
    .sheet-sports .recipient,.sheet-teacher .recipient { font-size:40px; }
    .sheet-sports .fact-grid,.sheet-teacher .fact-grid,.sheet-school .fact-grid { width:min(100%,760px); margin-inline:auto; }
    @media(max-width:700px) { body{padding:10px}.sheet{padding:32px 25px;min-height:0}.topline{align-items:flex-start;flex-direction:column}.number{text-align:left}.fact-grid{grid-template-columns:1fr}.marksheet-meta{flex-direction:column}.signatures{gap:22px;margin-inline:0}h1{font-size:29px}.recipient{font-size:29px} }
    @media print { body{padding:0;background:#fff}.toolbar{display:none}.sheet{max-width:none;min-height:0;margin:0;padding:30px 38px;border:0;box-shadow:none;break-after:avoid}.sheet-marksheet{padding:28px}.fact,table,tr{break-inside:avoid}.sheet::before{inset:9px}.sheet::after{inset:16px} }
</style>
</head>
<body>
<div class="toolbar"><a href="<?= esc(site_url('mlm/school/certificates/generate'), 'attr') ?>">‹ Back to documents</a><button class="print" type="button" onclick="window.print()">Print / Save as PDF</button></div>
<main class="sheet sheet-<?= esc($documentType, 'attr') ?><?= $isMarksheet ? ' sheet-marksheet' : '' ?>">
    <div class="topline">
        <div class="brand">
            <?php if ($logoSrc !== ''): ?><img src="<?= esc($logoSrc, 'attr') ?>" alt="School logo"><?php endif ?>
            <div class="brand-text"><strong><?= esc($schoolName) ?></strong>
                <?php if (! empty($company['certificate_registration_line'])): ?><small><?= esc($company['certificate_registration_line']) ?></small><?php endif ?>
            </div>
        </div>
        <div class="number"><span><?= esc($numberLabel) ?></span><strong><?= esc($documentNumber) ?></strong></div>
    </div>

    <?php if ($isMarksheet): ?>
        <div class="report-card-label">Academic report card</div>
        <h1><?= esc($title) ?></h1>
        <p class="report-card-session"><?= esc(($facts['Exam'] ?? 'School examination') . ' · ' . ($facts['Class'] ?? '')) ?><?= ! empty($facts['Section']) ? ' · Section ' . esc($facts['Section']) : '' ?></p>
        <dl class="fact-grid marksheet-student-details">
            <?php foreach ($factRows as $label => $value): ?><?php if ($value !== null && $value !== ''): ?><div class="fact"><dt><?= esc($label) ?></dt><dd><?= esc($value) ?></dd></div><?php endif ?><?php endforeach ?>
        </dl>
        <?php if ($marks !== []): ?>
            <table class="marksheet-table"><thead><tr><th>Subject</th><th>Maximum marks</th><th>Marks obtained</th><th>Grade</th></tr></thead>
                <tbody><?php foreach ($marks as $row): ?><?php $subjectPercentage = (float) $row[2] > 0 ? (float) $row[1] * 100 / (float) $row[2] : 0; ?><tr><td><?= esc((string) $row[0]) ?></td><td><?= esc((string) $row[2]) ?></td><td><?= esc((string) $row[1]) ?></td><td><?= esc(match (true) { $subjectPercentage >= 91 => 'A1', $subjectPercentage >= 81 => 'A2', $subjectPercentage >= 71 => 'B1', $subjectPercentage >= 61 => 'B2', $subjectPercentage >= 51 => 'C1', $subjectPercentage >= 41 => 'C2', $subjectPercentage >= 35 => 'D', default => 'F' }) ?></td></tr><?php endforeach ?></tbody>
                <tfoot><tr><th>Total</th><td><?= esc(number_format($maximumTotal, 2)) ?></td><td><?= esc(number_format($obtainedTotal, 2)) ?></td><td><?= esc($grade) ?></td></tr></tfoot>
            </table>
            <div class="marksheet-summary"><div><span>Overall marks</span><strong><?= esc(number_format($obtainedTotal, 2)) ?> / <?= esc(number_format($maximumTotal, 2)) ?></strong></div><div><span>Percentage</span><strong><?= esc(number_format((float) $percentage, 2)) ?>%</strong></div><div><span>Overall grade</span><strong><?= esc($grade) ?></strong></div><div><span>Result</span><strong class="<?= $passed ? 'pass' : 'fail' ?>"><?= $passed ? 'PASS' : 'FAIL' ?></strong></div></div>
        <?php endif ?>
    <?php elseif ($isReceipt): ?>
        <p class="document-type">School fee payment</p><h1><?= esc($title) ?></h1>
        <p class="certificate-copy">Payment receipt issued by <?= esc($schoolName) ?>.</p>
        <dl class="fact-grid receipt-facts"><?php foreach ($factRows as $label => $value): ?><?php if ($value !== null && $value !== ''): ?><div class="fact<?= $label === 'Amount paid' ? ' fact-amount' : '' ?>"><dt><?= esc($label) ?></dt><dd><?= esc($value) ?></dd></div><?php endif ?><?php endforeach ?></dl>
    <?php else: ?>
        <?php if ($isTeacherAward): ?><div class="teacher-award-mark" aria-hidden="true">★</div><?php endif ?>
        <p class="document-type"><?= $isSports ? 'School games & sports' : ($isTeacherExperience ? 'Teacher experience certificate' : ($isTeacherAward ? 'Staff recognition' : 'School recognition')) ?></p>
        <h1><?= esc($title) ?></h1>
        <p class="certificate-copy"><?= $isTeacherExperience ? 'This is to certify that' : ($isTeacherAward ? 'This award is proudly presented to' : 'This certificate is proudly presented to') ?></p>
        <div class="recipient"><?= esc($recipientName) ?></div>
        <p class="certificate-copy">
            <?php if ($isSports): ?>In recognition of participation and achievement in the school games and sports programme.
            <?php elseif ($isTeacherExperience): ?>For the service period and experience recorded by the school below.
            <?php elseif ($isTeacherAward): ?>In recognition of teaching excellence, dedicated service and contribution to student learning.
            <?php else: ?>In recognition of successful completion and contribution to school activities.
            <?php endif ?>
        </p>
        <?php if ($factRows !== []): ?><dl class="fact-grid">
            <?php foreach ($factRows as $label => $value): ?><?php if ($value !== null && $value !== ''): ?><div class="fact"><dt><?= esc($label) ?></dt><dd><?= esc($value) ?></dd></div><?php endif ?><?php endforeach ?>
        </dl><?php endif ?>
        <?php if (! empty($facts['Recognition']) || ! empty($facts['Additional recognition'])): ?><div class="recognition"><?= esc($facts['Recognition'] ?? $facts['Additional recognition']) ?></div><?php endif ?>
    <?php endif ?>

    <div class="signatures">
        <div class="signature"><?= $isReceipt ? 'Cashier / Accountant' : ($isSports ? 'Sports coordinator' : ($isTeacherAward ? 'School representative' : 'Class teacher')) ?></div>
        <div class="signature"><?= $isReceipt ? 'Authorized signature' : ($isTeacherAward ? 'Principal / Chairperson' : 'Principal') ?></div>
    </div>
    <?php if ($isReceipt): ?><div class="footer-note">Please retain this receipt for your records.</div>
    <?php else: ?><div class="footer-note">Issued by <?= esc($schoolName) ?> · <?= esc($documentNumber) ?>
        <?php if (! empty($company['certificate_registration_line'])): ?> · <?= esc($company['certificate_registration_line']) ?><?php endif ?>
    </div><?php endif ?>
</main>
</body>
</html>
