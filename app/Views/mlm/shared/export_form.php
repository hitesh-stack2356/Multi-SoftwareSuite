<?php
$reportUrl = site_url('mlm/business/' . $screen);
$pdf = $format === 'pdf';
$formatLabel = strtoupper($format);
?>
<form class="export-form" method="post" <?= $pdf ? 'enctype="multipart/form-data"' : '' ?> action="<?= esc($reportUrl . '/' . $format, 'attr') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="choose_columns" value="1">
    <?php if ($inline ?? false): ?><input type="hidden" name="inline_export" value="1"><?php endif; ?>
    <?php foreach ($filters as $key => $value): ?>
        <input type="hidden" name="<?= esc($key, 'attr') ?>" value="<?= esc($value, 'attr') ?>">
    <?php endforeach ?>
    <?php if ($pdf): ?>
    <label>Add a logo to the PDF header and watermark?
        <select id="pdf-logo-choice" name="include_logo" required>
            <option value="">Choose option</option>
            <option value="yes">Yes</option>
            <option value="no">No</option>
        </select>
    </label>
    <img id="pdf-logo-preview" alt="Selected PDF logo" class="border rounded p-1 mb-3" style="max-width: 150px; max-height: 80px" hidden>
    <label id="pdf-logo-field" hidden>Upload logo
        <input id="pdf-logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" disabled>
        <small>PNG, JPEG or WebP, up to 512 KB and 1600 × 1600 pixels.</small>
    </label>
    <label>Watermark (optional)<input name="watermark" maxlength="60" placeholder="Example: Confidential"></label>
    <?php endif ?>
    <?php if (! empty($orders)): ?>
        <label>Orders to download
            <select name="order_scope" data-order-scope>
                <option value="all">All matching orders</option>
                <option value="selected">Choose specific orders</option>
            </select>
        </label>
        <fieldset data-order-picker data-selection-group class="mb-3" hidden disabled>
            <legend class="fs-6 fw-semibold">Select orders</legend>
            <p class="muted mb-2"><output data-order-count>0 selected</output> · Showing up to 200 orders from this list</p>
            <label class="d-flex align-items-center gap-2 mb-2">
                <input class="w-auto m-0" type="checkbox" data-select-all> Select all shown orders
            </label>
            <div class="overflow-auto border rounded p-2" style="max-height: 220px">
                <?php foreach ($orders as $order): ?>
                    <label class="d-flex align-items-start gap-2 mb-2">
                        <input class="w-auto" type="checkbox" name="order_ids[]" value="<?= (int) $order['id'] ?>">
                        <span><?= (int) $order['id'] ?> · <?= esc($order['member_name']) ?> · <?= esc($order['product_name']) ?></span>
                    </label>
                <?php endforeach ?>
            </div>
        </fieldset>
    <?php endif ?>
    <fieldset data-selection-group class="mb-3">
        <legend class="fs-6 fw-semibold">Choose columns</legend>
        <label class="d-flex align-items-center gap-2 mb-2">
            <input class="w-auto m-0" type="checkbox" data-select-all checked> Select all columns
        </label>
        <div class="d-flex flex-wrap gap-3">
            <?php foreach ($headings as $index => $heading): ?>
                <label class="d-flex align-items-center gap-2 m-0">
                    <input class="w-auto m-0" type="checkbox" name="columns[]" value="<?= $index ?>" checked>
                    <?= esc($heading) ?>
                </label>
            <?php endforeach ?>
        </div>
    </fieldset>
    <?php if ($pdf): ?><p class="alert mb-3" data-pdf-status role="status" hidden></p><?php endif ?>
    <button class="btn btn-primary align-self-start" type="submit">Download <?= $formatLabel ?></button>
</form>
<script>
    (() => {
        const form = document.currentScript.previousElementSibling;
        const scope = form.querySelector('[data-order-scope]');
        form.querySelectorAll('[data-selection-group]').forEach(group => {
            const all = group.querySelector('[data-select-all]');
            const inputs = Array.from(group.querySelectorAll('input[name]'));
            const orderCount = group.querySelector('[data-order-count]');
            const update = () => {
                const count = inputs.filter(input => input.checked).length;
                all.checked = count === inputs.length;
                all.indeterminate = count > 0 && count < inputs.length;
                if (orderCount) {
                    const selecting = scope.value === 'selected';
                    group.hidden = !selecting;
                    group.disabled = !selecting;
                    orderCount.value = count + ' selected';
                }
                inputs[0].setCustomValidity(count ? '' : (orderCount ? 'Select at least one order.' : 'Select at least one column.'));
            };
            group.addEventListener('change', event => {
                if (event.target === all) inputs.forEach(input => { input.checked = all.checked; });
                update();
            });
            if (orderCount) scope.addEventListener('change', update);
            update();
        });
    })();
</script>
<?php if ($pdf): ?><script>
    const logoChoice = document.getElementById('pdf-logo-choice');
    const logoField = document.getElementById('pdf-logo-field');
    const logoInput = document.getElementById('pdf-logo');
    const logoPreview = document.getElementById('pdf-logo-preview');
    let logoPreviewUrl;
    function updateLogoField() {
        const includeLogo = logoChoice.value === 'yes';
        logoField.hidden = !includeLogo;
        logoInput.disabled = !includeLogo;
        logoInput.required = includeLogo;
        logoPreview.hidden = !includeLogo || !logoPreviewUrl;
    }
    logoChoice.addEventListener('change', updateLogoField);
    logoInput.addEventListener('change', () => {
        if (logoPreviewUrl) URL.revokeObjectURL(logoPreviewUrl);
        logoPreviewUrl = logoInput.files.length ? URL.createObjectURL(logoInput.files[0]) : null;
        if (logoPreviewUrl) logoPreview.src = logoPreviewUrl;
        else logoPreview.removeAttribute('src');
        updateLogoField();
    });
    updateLogoField();

    const pdfForm = logoChoice.form;
    const pdfStatus = pdfForm.querySelector('[data-pdf-status]');
    const pdfButton = pdfForm.querySelector('button[type="submit"]');
    const tokenName = <?= json_encode(csrf_token()) ?>;
    const tokenHeader = <?= json_encode(csrf_header()) ?>;

    function updateDownloadStatus(message, tone) {
        pdfStatus.className = 'alert alert-' + tone + ' mb-3';
        pdfStatus.textContent = message;
        pdfStatus.hidden = false;
    }

    pdfForm.addEventListener('submit', async event => {
        event.preventDefault();
        pdfButton.disabled = true;
        updateDownloadStatus('Preparing PDF…', 'info');
        try {
            const response = await fetch(pdfForm.action, { method: 'POST', body: new FormData(pdfForm) });
            let token = response.headers.get(tokenHeader);
            if (!response.ok || !response.headers.get('Content-Type')?.includes('application/pdf')) {
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                token ??= page.querySelector('input[name="' + tokenName + '"]')?.value;
                const message = page.querySelector('.alert-danger[role="alert"]')?.textContent.trim();
                updateDownloadStatus(message || 'PDF download failed. Reload the page and try again.', 'danger');
            } else {
                const file = await response.blob();
                const url = URL.createObjectURL(file);
                const link = document.createElement('a');
                link.href = url;
                link.download = response.headers.get('Content-Disposition')?.match(/filename="([^"]+)"/)?.[1] || 'report.pdf';
                document.body.append(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(url), 30000);
                updateDownloadStatus('PDF ready. Your download has started.', 'success');
            }
            if (token) {
                document.querySelectorAll('input[name="' + tokenName + '"]').forEach(field => { field.value = token; });
            }
        } catch {
            updateDownloadStatus('PDF download failed. Check your connection and try again.', 'danger');
        } finally {
            pdfButton.disabled = false;
        }
    });
</script><?php endif ?>
