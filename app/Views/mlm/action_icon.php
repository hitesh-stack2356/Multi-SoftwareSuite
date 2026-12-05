<?php
[$symbol, $defaultLabel, $tone] = match ($kind) {
    'details' => ['ⓘ', 'Details', 'outline-secondary'],
    'edit' => ['✎', 'Edit', 'outline-primary'],
    'archive' => ['🗑︎', 'Move to bin', 'outline-danger'],
    'delete' => ['✕', 'Delete permanently', 'danger'],
    'restore' => ['↶', 'Restore', 'outline-success'],
};
$actionLabel = $label ?? $defaultLabel;
$attributes = 'class="btn btn-sm btn-' . $tone . ' record-action-icon" title="' . esc($actionLabel, 'attr')
    . '" aria-label="' . esc($actionLabel, 'attr') . '"';
?>
<?php if (in_array($kind, ['details', 'edit'], true)): ?>
    <a <?= $attributes ?> href="<?= esc($url, 'attr') ?>"><span aria-hidden="true"><?= $symbol ?></span></a>
<?php else: ?>
    <button <?= $attributes ?> type="submit" name="action" value="<?= $kind ?>" <?= $kind === 'delete' ? 'onclick="return confirm(\'Permanently delete this record? This cannot be undone.\')"' : '' ?>><span aria-hidden="true"><?= $symbol ?></span></button>
<?php endif ?>
