<?php
$hasLogo = ! empty($company['logo_type']);
$textColor = $company['brand_text_color'] ?? '#293348';
$textColor = preg_match('/^#[a-fA-F0-9]{6}$/D', $textColor) ? $textColor : '#293348';
$themes = \App\Controllers\Shared::CERTIFICATE_THEMES
    + array_map(static fn ($theme) => $theme['name'], $company['certificate_custom_themes'] ?? []);
$details = match ($companySection) {
    'commission' => [
        'Seller commission' => $decimal($company['sale_rate']) . '%',
        'Sponsor commission per level' => $decimal($company['sponsor_rate']) . '%',
        'Sponsor levels' => $company['sponsor_levels'],
        'Rank label' => ($company['rank_name'] ?? '') ?: 'None',
        'Rank sales target' => $money($company['rank_target']),
        'Extra rank commission' => $decimal($company['rank_rate']) . '%',
    ],
    'certificate' => [
        'Default design' => $themes[$company['certificate_default_theme'] ?? 'classic'] ?? $themes['classic'],
        'School / academy' => ($company['certificate_issuer'] ?? '') ?: $brand,
        'Institute registration line' => ($company['certificate_registration_line'] ?? '') ?: 'None',
        'School / institute number' => ($company['certificate_school_number'] ?? '') ?: 'None',
        'Uploaded designs' => count($company['certificate_custom_themes'] ?? []),
    ],
    default => [
        'Company' => $brand,
        'Name position' => \App\Models\Mlm\MlmOperations::BRAND_NAME_POSITIONS[\App\Models\Mlm\MlmOperations::brandNamePosition($company)],
        'Accent colour' => strtoupper($color),
        'Text colour' => strtoupper($textColor),
        'Marquee' => ($company['brand_marquee'] ?? '') ?: 'None',
    ],
};
?>
<section class="panel card radius-15 p-4 company-settings-card" aria-labelledby="company-settings-title">
    <header class="company-settings-header mb-3">
        <h2 id="company-settings-title" class="company-settings-title"><?= esc($formTitle) ?></h2>
    </header>
    <div class="table-responsive record-list-frame">
        <table class="directory company-summary">
            <thead><tr>
                <?php foreach (array_keys($details) as $label): ?>
                    <th scope="col"><?= esc($label) ?></th>
                <?php endforeach ?>
                <th scope="col" class="text-end">Actions</th>
            </tr></thead>
            <tbody><tr>
                <?php foreach ($details as $label => $value): ?>
                    <?php $truncate = is_string($value) && mb_strwidth($value) > 24; ?>
                    <td>
                        <?php if ($companySection === 'branding' && $label === 'Company'): ?>
                            <div class="company-summary-identity">
                                <?php if ($hasLogo): ?>
                                    <img src="<?= esc(site_url('mlm/company-logo'), 'attr') ?>" alt="">
                                <?php endif ?>
                                <strong<?= $truncate ? ' class="company-summary-text" tabindex="0" title="' . esc($value, 'attr') . '"' : '' ?>><?= esc($value) ?></strong>
                            </div>
                        <?php else: ?>
                            <?php if (in_array($label, ['Accent colour', 'Text colour'], true)): ?>
                                <span class="company-swatch" style="background:<?= esc($value, 'attr') ?>" aria-hidden="true"></span>
                            <?php endif ?>
                            <?php if ($truncate): ?>
                                <span class="company-summary-text" tabindex="0" title="<?= esc($value, 'attr') ?>"><?= esc($value) ?></span>
                            <?php else: ?>
                                <?= esc((string) $value) ?>
                            <?php endif ?>
                        <?php endif ?>
                    </td>
                <?php endforeach ?>
                <td class="text-end">
                    <a class="btn btn-primary btn-sm company-edit-button" href="<?= $companyUrl($companySection, true) ?>" aria-label="<?= esc('Edit ' . strtolower($formTitle), 'attr') ?>">
                        <?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'edit']) ?> Edit
                    </a>
                </td>
            </tr></tbody>
        </table>
    </div>
</section>
