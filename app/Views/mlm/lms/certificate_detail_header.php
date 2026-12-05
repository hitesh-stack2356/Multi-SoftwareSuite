<?php
$id = (int) $detail['id'];
$preview = site_url('mlm/certificates/' . $id . '/preview');
$issued = ! $detail['archived'] && $detail['record_status'] === 'completed';
?>
<div class="certificate-summary">
    <div class="certificate-student-avatar"><?php if (! empty($studentDetails['student_photo'])): ?><img alt="<?= esc($detail['title'], 'attr') ?>" src="data:image/webp;base64,<?= base64_encode($studentDetails['student_photo']) ?>"><?php else: ?><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'student-cap']) ?><?php endif ?></div>
    <div class="certificate-student-copy">
        <h2><?= esc($detail['title']) ?></h2>
        <p>Generated <?= (int) $detail['generation_count'] ?> time(s) <span>·</span> Teacher <?= esc(($detail['teacher_name'] ?? '') ?: 'Not recorded') ?></p>
    </div>
    <div class="certificate-summary-actions">
        <?php if ($issued && (($account['member_id'] ?? null) === null)): ?>
            <a class="btn btn-outline-primary" href="<?= esc($preview, 'attr') ?>" target="_blank" rel="noopener"><span aria-hidden="true">◉</span> Preview PDF</a>
        <?php endif ?>
        <?php if ($issued): ?>
            <a class="btn btn-primary" href="<?= esc(site_url('mlm/certificates/' . $id . '/pdf'), 'attr') ?>"><span aria-hidden="true">⬇</span> Download PDF</a>
        <?php endif ?>
    </div>
</div>
