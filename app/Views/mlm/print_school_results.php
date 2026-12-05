<?php
$schoolName = ($company['certificate_issuer'] ?? '') ?: (($company['brand_name'] ?? '') ?: $company['name']);
$logoMime = (string) ($company['logo_type'] ?? '');
$logoSrc = ! empty($company['logo']) && in_array($logoMime, ['image/png', 'image/jpeg', 'image/webp'], true)
    ? 'data:' . $logoMime . ';base64,' . base64_encode($company['logo']) : '';
$gradeFor = static fn (float $percentage): string => match (true) {
    $percentage >= 91 => 'A1', $percentage >= 81 => 'A2', $percentage >= 71 => 'B1',
    $percentage >= 61 => 'B2', $percentage >= 51 => 'C1', $percentage >= 41 => 'C2',
    $percentage >= 35 => 'D', default => 'F',
};
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $certificate ? 'School certificate' : 'School report cards' ?></title>
<style>
:root{--navy:#173c73;--blue:#2678a5;--cyan:#d9f8fb;--ink:#152338;--muted:#51647a;--line:#24354d;--gold:#d6a844}
*{box-sizing:border-box}
@page{size:A4 portrait;margin:8mm}
body{margin:0;padding:24px;background:#edf1f6;color:var(--ink);font:13px/1.42 "Segoe UI",Arial,sans-serif}
.toolbar{max-width:820px;margin:0 auto 14px;display:flex;justify-content:flex-end}
.toolbar button{border:0;border-radius:8px;padding:10px 16px;background:var(--navy);color:white;font:inherit;font-weight:700;cursor:pointer}
.report{position:relative;width:min(100%,790px);min-height:1040px;margin:0 auto 24px;padding:18px;border:3px double var(--navy);background:#fff;box-shadow:0 12px 35px #182a441c;break-after:page}
.report:last-child{break-after:auto}
.inner{min-height:995px;border:1px solid #8ba8c7;padding:15px;display:flex;flex-direction:column}
.edge{height:8px;margin:-15px -15px 12px;background:linear-gradient(90deg,var(--navy) 0 6%,#31a8ad 6% 8%,transparent 8% 92%,var(--gold) 92% 94%,var(--navy) 94%)}
.serial-row{display:flex;justify-content:space-between;gap:14px;padding-bottom:7px;border-bottom:1px solid #bec9d7;color:#30435b;font-size:10px;font-weight:700}
.school-heading{display:grid;grid-template-columns:76px 1fr 68px;align-items:center;gap:10px;padding:10px 4px 12px;text-align:center}
.school-logo,.student-photo{width:68px;height:68px;object-fit:contain}
.student-photo{border:1px solid #c5d4e4;border-radius:4px}
.school-heading h2{margin:0;color:var(--navy);font:700 23px/1.18 Georgia,"Times New Roman",serif;text-transform:uppercase}
.school-heading p{margin:4px 0 0;color:var(--muted);font-weight:600}
.ribbon{align-self:center;margin:0 auto 5px;padding:5px 28px;border:1px solid var(--gold);border-radius:3px;background:#eef5ff;color:var(--navy);font:700 16px Georgia,"Times New Roman",serif;letter-spacing:.08em;text-transform:uppercase;text-align:center}
.session{text-align:center;color:#a82f32;font-weight:800;letter-spacing:.03em;margin:3px 0}
.student-details{display:grid;grid-template-columns:1fr 1fr;gap:0 24px;margin:10px 0 12px;padding:10px 12px;border:1.5px solid #43798b;border-radius:4px;background:var(--cyan)}
.detail{display:grid;grid-template-columns:minmax(105px,.6fr) minmax(0,1fr);gap:8px;padding:4px 0;border-bottom:1px dotted #90c5cb}
.detail:nth-last-child(-n+2){border-bottom:0}
.detail span{color:#315769;font-size:10px;font-weight:800;text-transform:uppercase}
.detail strong{overflow-wrap:anywhere}
.mark-table,.summary-table{width:100%;border-collapse:collapse}
.mark-table{margin:2px 0 10px}
.mark-table th,.mark-table td{border:1px solid var(--line);padding:7px 8px;text-align:center}
.mark-table thead th{background:#fff1bc;color:#332c1b;font-size:10px}
.mark-table th:first-child,.mark-table td:first-child{text-align:left}
.mark-table tbody tr:nth-child(even){background:#f7fbff}
.mark-table tfoot th,.mark-table tfoot td{background:#e8f0ff;font-weight:800}
.scholastic-head{margin:4px 0 0;padding:5px 8px;background:#d9d8b7;color:#273445;text-align:center;font-weight:800;font-size:10px;text-transform:uppercase;letter-spacing:.04em}
.summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:7px;margin:7px 0}
.summary-box{display:grid;grid-template-columns:1fr auto;align-items:center;min-height:50px;border:1px solid #6e8ba8;background:#e8f3ff}
.summary-box span{padding:7px;color:var(--navy);font-size:9px;font-weight:800;text-transform:uppercase}
.summary-box strong{min-width:48px;padding:8px 6px;border-left:1px solid #6e8ba8;background:#fff;text-align:center}
.outcome{display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;margin:6px 0;padding:8px 10px;border:1px solid #ced8e5;background:#f8fafc}
.pass{color:#16663e}.fail{color:#a62235}
.spacer{flex:1;min-height:15px}
.signatures{display:grid;grid-template-columns:repeat(4,1fr);gap:15px;margin:22px 0 0}
.sign{padding-top:6px;border-top:1px dotted #44556a;text-align:center;color:#394d64;font-size:10px;font-weight:700}
.footer{margin-top:10px;padding-top:7px;border-top:1px solid #c3ceda;text-align:center;color:#627188;font-size:9px}
.certificate-copy{text-align:center;margin:32px auto;max-width:600px;color:var(--muted);font:18px/1.5 Georgia,"Times New Roman",serif}
.certificate-name{margin:20px auto;padding:10px;border-bottom:2px solid var(--gold);color:var(--navy);font:700 34px Georgia,"Times New Roman",serif;text-align:center}
@media(max-width:600px){body{padding:8px}.report{min-height:0;padding:12px}.inner{min-height:0;padding:10px}.edge{margin:-10px -10px 8px}.school-heading{grid-template-columns:48px 1fr 48px;gap:5px}.school-logo,.student-photo{width:46px;height:46px}.school-heading h2{font-size:15px}.student-details{grid-template-columns:1fr}.detail:nth-last-child(-n+2){border-bottom:1px dotted #90c5cb}.summary-grid{grid-template-columns:repeat(2,1fr)}.signatures{grid-template-columns:repeat(2,1fr)}}
@media print{body{padding:0;background:#fff}.toolbar{display:none}.report{width:auto;min-height:0;margin:0;padding:10px;border:3px double var(--navy);box-shadow:none}.inner{min-height:265mm;padding:12px}.edge{margin:-12px -12px 8px}.student-details,.mark-table thead th,.mark-table tfoot th,.mark-table tfoot td,.summary-box,.summary-box span,.summary-box strong,.outcome,.scholastic-head{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
</style>
</head>
<body>
<div class="toolbar"><button type="button" onclick="window.print()">Print / Save as PDF</button></div>
<?php foreach ($results as $result): ?>
    <?php
    $marks = json_decode((string) $result['marks'], true) ?: [];
    $obtained = array_sum(array_map(static fn ($row) => (float) ($row[1] ?? 0), $marks));
    $maximum = array_sum(array_map(static fn ($row) => (float) ($row[2] ?? 0), $marks));
    $percentage = $maximum > 0 ? round($obtained * 100 / $maximum, 2) : (float) $result['percentage'];
    $passed = (bool) $result['passed'];
    $grade = $result['overall_grade'] ?? $gradeFor($percentage);
    $classLabel = (string) $result['class_name'];
    if ($result['section_name'] !== '') $classLabel .= ' · Section ' . $result['section_name'];
    ?>
    <article class="report">
        <div class="inner">
            <div class="edge"></div>
            <div class="serial-row">
                <span><?= esc(($company['certificate_school_number'] ?? '') ?: (($company['certificate_registration_line'] ?? '') ?: 'School report card')) ?></span>
                <span>Marksheet No. <?= esc($result['document_number']) ?></span>
            </div>
            <header class="school-heading">
                <div><?php if ($logoSrc !== ''): ?><img class="school-logo" src="<?= esc($logoSrc, 'attr') ?>" alt="School logo"><?php endif ?></div>
                <div><h2><?= esc($schoolName) ?></h2><p>Annual Academic Report Card</p></div>
                <div><?php if (! empty($result['student_photo'])): ?><img class="student-photo" src="data:image/webp;base64,<?= base64_encode($result['student_photo']) ?>" alt="Student photo"><?php endif ?></div>
            </header>
            <div class="ribbon"><?= $certificate ? 'Certificate of Achievement' : 'Student Marksheet' ?></div>
            <div class="session">ACADEMIC SESSION: <?= esc($result['academic_session']) ?></div>
            <div class="session" style="color:var(--navy)"><?= esc($result['exam_name']) ?> · <?= esc($classLabel) ?></div>
            <?php if ($certificate): ?>
                <p class="certificate-copy">This certificate is awarded to</p>
                <div class="certificate-name"><?= esc($result['student_name']) ?></div>
                <p class="certificate-copy">for passing <?= esc($result['exam_name']) ?> with <?= esc(number_format($percentage, 2)) ?>% marks.</p>
            <?php else: ?>
                <section class="student-details" aria-label="Student information">
                    <div class="detail"><span>Student name</span><strong><?= esc($result['student_name']) ?></strong></div>
                    <div class="detail"><span>Admission no.</span><strong><?= esc($result['field_student_code'] ?: '—') ?></strong></div>
                    <div class="detail"><span>Father's name</span><strong><?= esc($result['field_father_s_name'] ?: '—') ?></strong></div>
                    <div class="detail"><span>Roll no.</span><strong><?= esc($result['roll_number'] ?: '—') ?></strong></div>
                    <div class="detail"><span>Class</span><strong><?= esc($classLabel) ?></strong></div>
                    <div class="detail"><span>Mobile</span><strong><?= esc($result['field_phone'] ?: '—') ?></strong></div>
                    <?php if (! empty($result['field_address'])): ?><div class="detail"><span>Address</span><strong><?= esc($result['field_address']) ?></strong></div><?php endif ?>
                    <div class="detail"><span>Exam</span><strong><?= esc($result['exam_name']) ?></strong></div>
                </section>
                <div class="scholastic-head">Subject-wise marks</div>
                <table class="mark-table">
                    <thead><tr><th>Subject</th><th>Maximum marks</th><th>Marks obtained</th><th>Grade</th></tr></thead>
                    <tbody>
                        <?php foreach ($marks as $index => $row): ?>
                            <?php $subjectPercentage = (float) ($row[2] ?? 0) > 0 ? (float) $row[1] * 100 / (float) $row[2] : 0; ?>
                            <tr><td><?= (int) $index + 1 ?>. <?= esc((string) ($row[0] ?? '')) ?></td><td><?= esc((string) ($row[2] ?? '')) ?></td><td><?= esc((string) ($row[1] ?? '')) ?></td><td><?= esc($gradeFor($subjectPercentage)) ?></td></tr>
                        <?php endforeach ?>
                    </tbody>
                    <tfoot><tr><th>Total</th><th><?= esc(number_format($maximum, 2)) ?></th><th><?= esc(number_format($obtained, 2)) ?></th><th><?= esc($grade) ?></th></tr></tfoot>
                </table>
                <div class="summary-grid">
                    <div class="summary-box"><span>Overall marks</span><strong><?= esc(number_format($obtained, 2)) ?> / <?= esc(number_format($maximum, 2)) ?></strong></div>
                    <div class="summary-box"><span>Percentage</span><strong><?= esc(number_format($percentage, 2)) ?>%</strong></div>
                    <div class="summary-box"><span>Overall grade</span><strong><?= esc($grade) ?></strong></div>
                    <div class="summary-box"><span>Result</span><strong class="<?= $passed ? 'pass' : 'fail' ?>"><?= $passed ? 'PASS' : 'FAIL' ?></strong></div>
                </div>
                <div class="outcome"><span>Class teacher remarks: ______________________________</span><span>Result: <strong class="<?= $passed ? 'pass' : 'fail' ?>"><?= $passed ? 'PASS' : 'FAIL' ?></strong></span></div>
                <?php if ($result['next_class'] !== null): ?><div class="outcome"><span>Promotion: <?= esc($result['next_class']) ?> · Section <?= esc($result['promoted_section']) ?></span></div><?php endif ?>
            <?php endif ?>
            <div class="spacer"></div>
            <div class="signatures"><div class="sign">Date</div><div class="sign">Class teacher</div><div class="sign">Checked by</div><div class="sign">Principal</div></div>
            <div class="footer">Issued by <?= esc($schoolName) ?> · <?= esc($result['document_number']) ?> · <?= esc($result['academic_session']) ?></div>
        </div>
    </article>
<?php endforeach ?>
</body>
</html>
