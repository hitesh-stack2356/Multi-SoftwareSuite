<fieldset id="certificate-office" class="border rounded p-3 my-3" style="scroll-margin-top:260px">
    <legend class="h5">Stamp, Mohar &amp; Certificate Branding</legend>
    <p class="muted">Hinglish: yahan upload ki hui mohar/seal certificate preview aur final PDF par dikhengi. Multiple files add karke unki position select kar sakte hain. Saved files ko owner hi edit karega.</p>
    <legend class="h6">Office Details · Certificate Design</legend>
    <div class="certificate-style-preview mb-3" data-certificate-preview="<?= esc($certificateDesign['theme'] ?? 'classic', 'attr') ?>" aria-label="Certificate style preview">
        <small class="d-block mb-2">Certificate front: <?= esc(($certificateDesign['issuer'] ?? '') ?: (($company['certificate_issuer'] ?? '') ?: ($company['brand_name'] ?: $company['name']))) ?></small>
        <span>Certificate of Completion</span>
    </div>
    <input type="hidden" name="certificate_design" value="1">
    <div class="row">
        <label class="col-md-6">Design
            <select name="certificate_theme" data-certificate-theme>
                <?php $selectableCertificateThemes = array_diff_key(\App\Controllers\CompanyModules::CERTIFICATE_THEMES, \App\Controllers\CompanyModules::CERTIFICATE_THEME_IMAGES) + array_map(static fn ($item) => $item['name'], $company['certificate_custom_themes'] ?? []); $selectedTheme = $certificateDesign['theme'] ?? 'classic'; $selectedTheme = isset($selectableCertificateThemes[$selectedTheme]) ? $selectedTheme : 'classic'; ?>
                <?php foreach ($selectableCertificateThemes as $theme => $name): ?>
                    <option value="<?= $theme ?>" <?= $selectedTheme === $theme ? 'selected' : '' ?>><?= esc($name) ?></option>
                <?php endforeach ?>
            </select>
            <small>Select a paper layout. ISO and achievement marks below/above are combined on the same certificate.</small>
            <?php $themeImages = []; ?>
            <span class="certificate-theme-sample<?= isset($themeImages[$selectedTheme]) ? '' : ' is-empty' ?>" data-theme-sample>
                <?php if (isset($themeImages[$selectedTheme])): ?>
                    <img src="<?= esc(base_url('public/assets/certificates/samples/' . $themeImages[$selectedTheme]), 'attr') ?>" alt="<?= esc(\App\Controllers\CompanyModules::CERTIFICATE_THEMES[$selectedTheme] . ' sample', 'attr') ?>">
                    <span><?= esc(\App\Controllers\CompanyModules::CERTIFICATE_THEMES[$selectedTheme]) ?></span>
                <?php endif ?>
            </span>
            <script type="application/json" data-theme-images><?= json_encode(array_map(static fn ($filename) => base_url('public/assets/certificates/samples/' . $filename), $themeImages), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
            <script type="application/json" data-theme-names><?= json_encode($selectableCertificateThemes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
        </label>
        <label class="col-md-6">Name on certificate
            <input name="certificate_issuer" maxlength="160" value="<?= esc($certificateDesign['issuer'] ?? '', 'attr') ?>" placeholder="<?= esc(($company['certificate_issuer'] ?? '') ?: ($company['brand_name'] ?: $company['name']), 'attr') ?>">
            <small>Blank rakhen to company ka default name certificate ke front par aayega.</small>
        </label>
        <label class="col-md-6">Certificate type
            <select name="certificate_type">
                <option value="completion">Course Completion</option>
                <option value="internship" <?= ($certificateDesign['certificate_type'] ?? '') === 'internship' ? 'selected' : '' ?>>Internship</option>
            </select>
        </label>
        <label class="col-md-6">Centre / Academy address and contact
            <input name="certificate_academy_details" maxlength="250" value="<?= esc($certificateDesign['academy_details'] ?? '', 'attr') ?>" placeholder="Centre name, address or institute contact">
            <small>Appears on the certificate and its QR verification page.</small>
        </label>
        <label class="col-md-6">Assessment grade
            <input name="certificate_assessment_grade" maxlength="24" value="<?= esc($certificateDesign['assessment_grade'] ?? '', 'attr') ?>" placeholder="Example: A">
            <small>If entered, the certificate prints: “has passed the assessment with ‘A’ Grade.”</small>
        </label>
        <label class="col-md-6">Institute registration line
            <input name="certificate_registration_line" maxlength="250" value="<?= esc($certificateDesign['registration_line'] ?? '', 'attr') ?>" placeholder="Uses the default from Company Settings">
        </label>
        <label class="col-md-6">Grade scale
            <input name="certificate_grade_scale" maxlength="250" value="<?= esc($certificateDesign['grade_scale'] ?? '', 'attr') ?>">
        </label>
        <label class="col-md-6">Logo position
            <select name="certificate_logo_position">
                <?php foreach (['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $key => $name): ?>
                    <option value="<?= $key ?>" <?= ($certificateDesign['logo_position'] ?? 'center') === $key ? 'selected' : '' ?>><?= $name ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label class="col-md-6">Canva certificate background
            <input type="file" name="certificate_background" accept="image/png,image/jpeg,image/webp">
            <small>Upload the clean Canva artwork. Fixed logo, ISO badge, achievement badge, grade and signatures stay in this artwork; student fields are overlaid automatically.</small>
        </label>
        <?php if (! empty($certificateDesign['has_background'])): ?>
            <div class="col-md-6">
                <label class="d-flex align-items-center gap-2"><input class="w-auto m-0" type="checkbox" name="remove_certificate_background" value="1">Remove saved background</label>
            </div>
        <?php endif ?>
        <p class="col-12 muted">Leave uploads blank to use your saved certificate images or the defaults from Company Settings.</p>
        <?php foreach (['logo' => 'Client logo', 'msme_logo' => 'MSME logo', 'iso_badge' => 'ISO badge', 'achievement_logo' => 'Achievement badge', 'student_photo' => 'Student photo (optional)'] as $key => $caption): ?>
            <div class="col-md-6">
                <label><?= esc($caption) ?>
                    <input type="file" name="certificate_<?= $key ?>" accept="image/png,image/jpeg,image/webp">
                    <small><?= $key === 'student_photo' ? 'PNG, JPEG or WebP, up to 6 MB and 4096 × 4096 px. Resized and saved as WebP.' : 'PNG, JPEG or WebP, up to 512 KB.' ?></small>
                </label>
                <?php if ($key !== 'student_photo'): ?>
                    <label class="d-flex align-items-center gap-2"><input class="w-auto m-0" type="checkbox" name="certificate_remove_bg_<?= esc($key, 'attr') ?>" value="1">Remove light/white background on upload</label>
                <?php endif ?>
                <?php if (! empty($certificateDesign['has_' . ($key === 'student_photo' ? 'photo' : $key)])): ?>
                    <label class="d-flex align-items-center gap-2"><input class="w-auto m-0" type="checkbox" name="remove_certificate_<?= $key ?>" value="1">Remove saved image</label>
                <?php endif ?>
                <?php if ($key === 'student_photo'): ?>
                    <label class="d-flex align-items-center gap-2"><input class="w-auto m-0" type="checkbox" name="show_certificate_student_photo" value="1" <?= ! empty($certificateDesign['show_student_photo']) ? 'checked' : '' ?>>Show student photo on certificate</label>
                <?php endif ?>
            </div>
        <?php endforeach ?>
        <?php foreach (['seals' => ['Mohar', 'seal_count'], 'stamps' => ['Stamps', 'stamp_count']] as $key => [$caption, $countKey]): ?>
            <div class="col-md-6">
                <label><?= $caption ?>
                    <input type="file" name="certificate_<?= $key ?>[]" data-mark-upload accept="image/png,image/jpeg,image/webp" multiple>
                    <small><?= (int) ($certificateDesign[$countKey] ?? 0) ?> saved. Up to 3, 512 KB per image.</small>
                <span class="d-block small" data-mark-filenames aria-live="polite"></span>
                </label>
                <label class="d-flex align-items-center gap-2"><input class="w-auto m-0" type="checkbox" name="certificate_remove_bg_<?= esc($key, 'attr') ?>" value="1">Remove light/white background on upload</label>
                <?php if (! empty($certificateDesign[$countKey])): ?>
                    <label class="d-flex align-items-center gap-2"><input class="w-auto m-0" type="checkbox" name="clear_certificate_<?= $key ?>" value="1">Clear saved <?= strtolower($caption) ?></label>
                <?php endif ?>
            </div>
        <?php endforeach ?>
        <label class="col-md-6">Mohar position <small>Stamps appear on the opposite side.</small>
            <select name="certificate_stamp_side">
                <option value="left" <?= ($certificateDesign['stamp_side'] ?? '') === 'left' ? 'selected' : '' ?>>Bottom left</option>
                <option value="right" <?= ($certificateDesign['stamp_side'] ?? 'right') === 'right' ? 'selected' : '' ?>>Bottom right</option>
            </select>
        </label>
    </div>
</fieldset>
<fieldset class="border rounded p-3 my-3">
    <legend class="h6">Signatures</legend>
    <div class="row">
        <label class="col-md-6">Director name<input name="certificate_director_name" maxlength="160" value="<?= esc($certificateDesign['director_name'] ?? '', 'attr') ?>"></label>
        <div class="col-md-6"><p><strong>Training Head</strong></p><p><?= esc(($editing['teacher_name'] ?? '') ?: 'Training Head name comes from the teacher saved on the admission.') ?></p></div>
        <?php foreach (['director_signature' => 'Director signature', 'teacher_signature' => 'Training Head signature'] as $key => $caption): ?>
            <div class="col-md-6">
                <label><?= $caption ?><input type="file" name="certificate_<?= $key ?>" accept="image/png,image/jpeg,image/webp"><small>PNG, JPEG or WebP, up to 512 KB.</small></label>
                <?php if (! empty($certificateDesign['has_' . $key])): ?>
                    <label class="d-flex align-items-center gap-2"><input class="w-auto m-0" type="checkbox" name="remove_certificate_<?= $key ?>" value="1">Remove saved signature</label>
                <?php endif ?>
            </div>
        <?php endforeach ?>
    </div>
</fieldset>
<script>
    (() => {
        const office = document.getElementById('certificate-office');
        const theme = office.querySelector('[data-certificate-theme]');
        const sample = office.querySelector('[data-theme-sample]');
        const imagePaths = JSON.parse(office.querySelector('[data-theme-images]').textContent);
        const themeNames = JSON.parse(office.querySelector('[data-theme-names]').textContent);
        const updateSample = () => {
            const imagePath = imagePaths[theme.value];
            sample.replaceChildren();
            sample.classList.toggle('is-empty', !imagePath);
            if (!imagePath) return;
            const image = document.createElement('img');
            image.src = imagePath;
            image.alt = `${themeNames[theme.value]} sample`;
            const caption = document.createElement('span');
            caption.textContent = themeNames[theme.value];
            sample.append(image, caption);
        };
        theme.addEventListener('change', () => {
            office.querySelector('[data-certificate-preview]').dataset.certificatePreview = theme.value;
            updateSample();
        });
        office.querySelectorAll('[data-mark-upload]').forEach(input => {
            input.addEventListener('change', () => {
                input.parentElement.querySelector('[data-mark-filenames]').textContent =
                    Array.from(input.files, file => file.name).join(', ');
            });
        });
    })();
</script>
<fieldset class="border rounded p-3 my-3">
    <legend class="h6">Sharing options</legend>
    <label>Message for WhatsApp or email<textarea name="certificate_share_message" class="form-control" maxlength="1000" rows="3"><?= esc($editing['share_message'] ?? '') ?></textarea></label>
    <label>Screenshot (optional)<input type="file" name="certificate_screenshot" accept="image/png,image/jpeg,image/webp"><small>Up to 3 MB. Saved as WebP.</small></label>
    <?php if (! empty($certificateDesign['has_screenshot'])): ?>
        <label class="d-flex align-items-center gap-2"><input class="w-auto m-0" name="remove_certificate_screenshot" value="1" type="checkbox">Remove saved screenshot</label>
    <?php endif ?>
</fieldset>
