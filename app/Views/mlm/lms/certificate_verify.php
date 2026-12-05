<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Verify certificate</title>
    <style>
        body { margin: 0; padding: 24px; background: #f6f4f9; color: #172747; font: 16px/1.5 system-ui, sans-serif; }
        main { max-width: 620px; margin: 6vh auto; padding: clamp(20px, 5vw, 42px); background: white; border-radius: 16px; }
        dt { margin-top: 12px; font-weight: 700; } dd { margin: 3px 0; overflow-wrap: anywhere; }
        .verified { color: #146044; font-weight: 700; }
    </style>
</head>
<body><main>
    <p class="<?= (int) $certificate['generation_count'] > 0 ? 'verified' : '' ?>"><?= (int) $certificate['generation_count'] > 0 ? 'Verified certificate' : 'Certificate preview · Not issued yet' ?></p>
    <h1><?= esc($certificate['title']) ?></h1>
    <dl>
        <dt>Certificate type</dt><dd><?= $certificate['certificate_type'] === 'internship' ? 'Internship' : 'Course completion' ?></dd>
        <dt>Admission number</dt><dd><?= esc($certificate['field_admission_number']) ?></dd>
        <?php if ($certificate['father_name'] !== ''): ?><dt>Father’s name</dt><dd><?= esc($certificate['father_name']) ?></dd><?php endif ?>
        <dt>Course</dt><dd><?= esc($certificate['field_course']) ?></dd>
        <?php if (! empty($certificate['assessment_grade'])): ?><dt>Assessment grade</dt><dd><?= esc($certificate['assessment_grade']) ?></dd><?php endif ?>
        <dt>Dates</dt><dd><?= esc(\App\Models\Mlm\MlmOperations::orderDate($certificate['field_joining_date'])) ?> to <?= esc(\App\Models\Mlm\MlmOperations::orderDate($certificate['field_end_date'])) ?></dd>
        <dt>Duration</dt><dd><?= (int) $certificate['field_duration_months'] ?> month(s)</dd>
        <dt>Issued by</dt><dd><?= esc($certificate['issuer'] ?: ($certificate['certificate_issuer'] ?: ($certificate['brand_name'] ?: $certificate['name']))) ?></dd>
        <?php if (! empty($certificate['academy_details'])): ?><dd><?= esc($certificate['academy_details']) ?></dd><?php endif ?>
        <dt>Certificate reference</dt><dd><?= esc('CERT-' . $certificate['company_id'] . '-' . $certificate['id']) ?></dd>
    </dl>
</main></body>
</html>
