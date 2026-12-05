<?php
$certificateValues = [];
foreach ($fields as [$name, $format, $column]) {
    $certificateValues[$column] = [$name, $format];
}
$certificateField = static function (string $column, string $fallback) use ($certificateValues): array {
    return $certificateValues[$column] ?? [$fallback, 'text'];
};
$certificateStatus = $statuses[$detail['custom_status'] ?? $detail['record_status']]
    ?? ucfirst((string) $detail['record_status']);
$selectedCertificateStatus = $detail['custom_status'] ?? $detail['record_status'];
$certificateStatusOptions = $availableStatuses ?? [];
if (! isset($certificateStatusOptions[$selectedCertificateStatus]) && isset($statuses[$selectedCertificateStatus])) {
    $certificateStatusOptions[$selectedCertificateStatus] = $statuses[$selectedCertificateStatus];
}
$certificateInfo = [
    [
        ['Status', $certificateStatus, 'activity', true],
        ['Joining Date', $displayField($detail, 'field_joining_date', 'date') ?: '—', 'calendar'],
        [$certificateField('field_batch', 'Batch')[0], $displayField($detail, 'field_batch', 'text') ?: '—', 'layers'],
    ],
    [
        [$certificateField('field_admission_number', 'Admission Number')[0], $displayField($detail, 'field_admission_number', 'text') ?: '—', 'profile'],
        [$certificateField('field_end_date', 'End Date')[0], $displayField($detail, 'field_end_date', 'date') ?: '—', 'calendar'],
        [$certificateField('field_course', 'Course')[0], $displayField($detail, 'field_course', 'text') ?: '—', 'courses'],
        [$certificateField('field_duration_months', 'Duration (Months)')[0], $displayField($detail, 'field_duration_months', 'number') ?: '—', 'clock'],
    ],
];
?>
<section class="certificate-information" aria-labelledby="certificate-information-title">
    <div class="certificate-information-heading">
        <h3 id="certificate-information-title"><span><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'info']) ?></span>Certificate Information</h3>
        <form class="certificate-status-form" action="<?= esc(site_url('mlm/modules/lms/certificates'), 'attr') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="certificate_status_update" value="1">
            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
            <label class="visually-hidden" for="certificate-status-select">Certificate status</label>
            <select id="certificate-status-select" name="status" aria-label="Certificate status">
                <?php foreach ($certificateStatusOptions as $key => $choice): ?>
                    <option value="<?= esc($key, 'attr') ?>" <?= $selectedCertificateStatus === $key ? 'selected' : '' ?>><?= esc($choice['label'] ?? $key) ?></option>
                <?php endforeach ?>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">Update status</button>
        </form>
    </div>
    <div class="certificate-information-grid">
        <?php foreach ($certificateInfo as $column): ?>
            <dl>
                <?php foreach ($column as $item): ?>
                    <?php [$label, $value, $icon] = $item; $isStatus = $item[3] ?? false; ?>
                    <div class="certificate-information-row">
                        <dt><span><?= view('mlm/shared/icons/workspace_icon', ['iconName' => $icon]) ?></span><?= esc($label) ?></dt>
                        <dd><?= $isStatus ? '<span class="certificate-status-pill">' . esc($value) . '</span>' : esc($value) ?></dd>
                    </div>
                <?php endforeach ?>
            </dl>
        <?php endforeach ?>
    </div>
</section>
