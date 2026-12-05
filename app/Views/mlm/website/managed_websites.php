<?php
// Hinglish view guide: owner ya delegated demo login ke liye website/site pages ka editor.
use App\Controllers\ManagedWebsites;

$screen = 'websites';
$manage = site_url('mlm/websites');
$siteLink = static fn (array $site, array $query = []): string =>
    $manage . '?' . http_build_query(['site' => $site['id']] + $query);
$builtIns = ManagedWebsites::BUILT_INS;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connected sites &amp; pages</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
    <style>
        .website-add-panel { border-color:#e3d9f1; }
        .website-add-panel:not([open]) { display:none; }
        .website-add-panel > summary { display:none; }
        .website-add-trigger { display:inline-flex; align-items:center; gap:8px; border-radius:10px; padding:10px 17px; font-weight:650; }
        .website-toolbar { display:flex; flex-direction:row; justify-content:space-between; align-items:center; gap:18px; min-height:88px; padding:14px 18px; border-color:#e2dbee; }
        .website-picker { display:flex; align-items:center; gap:10px; flex:1; max-width:520px; margin:0; }
        .website-picker label { margin:0; color:#172638; font-weight:700; white-space:nowrap; }
        .website-picker select { min-width:0; margin:0; font-weight:650; }
        .website-toolbar-actions { display:flex; align-items:center; gap:10px; margin-left:auto; }
        .website-pages-panel { padding:18px; border-color:#e3dcef; }
        .website-pages-heading { display:flex; align-items:center; gap:14px; margin-bottom:16px; }
        .website-pages-icon,.website-page-icon { display:grid; place-items:center; color:#6b19c2; background:#f0e7ff; border-radius:12px; }
        .website-pages-icon { width:58px; height:58px; }
        .website-pages-icon .workspace-icon { width:30px; height:30px; }
        .website-pages-heading h2 { margin:0; color:#172638; font-size:1.35rem; font-weight:700; }
        .website-pages-heading p { margin:2px 0 0; color:#52627d; }
        .website-page-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr)); gap:12px; }
        .website-page-card { display:flex; align-items:center; gap:12px; min-width:0; min-height:82px; padding:12px 14px; border:1px solid #dce1ee; border-radius:12px; background:#fff; }
        .website-page-card.is-selected { border-color:#b98ee8; background:#fbf8ff; }
        .website-page-icon { width:46px; height:46px; flex:none; }
        .website-page-icon .workspace-icon { width:27px; height:27px; }
        .website-page-copy { display:grid; gap:3px; min-width:0; }
        .website-page-title { color:#172638; font-size:1rem; font-weight:700; line-height:1.3; }
        .website-page-copy small { color:#53627d; }
        .website-page-copy small span { margin-inline:5px; color:#9aa6b7; }
        @media(max-width:700px) { .website-toolbar { align-items:stretch; flex-direction:column; gap:12px; } .website-picker { max-width:none; } .website-toolbar-actions { margin-left:0; } .website-toolbar-actions > * { flex:1; justify-content:center; } }
    </style>
</head>
<body>
<div class="wrapper syndash-workspace">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company', 'screen')) ?>
    <div class="page-wrapper"><main class="page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account', 'screen') + ['moduleLabel' => 'Website']) ?>
        <div class="page-heading"><div><h1>Connected Sites &amp; Pages</h1><p class="muted">Manage your websites and pages from here.</p></div></div>
        <?= view('mlm/shared/notices') ?>
        <?php if ($canAddWebsite): ?>
            <details id="website-add" class="card radius-15 p-3 mb-3 website-add-panel" <?= $sites === [] ? 'open' : '' ?>>
                <summary class="btn btn-primary website-add-trigger"><span aria-hidden="true">＋</span> Add Website</summary>
                <form method="post" action="<?= esc($manage, 'attr') ?>" class="row align-items-end mt-3">
                    <?= csrf_field() ?>
                    <label class="col-md">Website name<input name="name" maxlength="120" required></label>
                    <label class="col-md">Website URL<input type="url" name="base_url" maxlength="250" placeholder="https://example.com" required></label>
                    <div class="col-md-auto mb-3"><button class="btn btn-primary">Register website</button></div>
                </form>
            </details>
        <?php endif ?>
        <?php if ($site !== null): ?>
            <div class="card radius-15 website-toolbar mb-3">
                <?php if ($canAddWebsite): ?>
                    <a class="btn btn-primary website-add-trigger" href="#website-add">＋ <span>Add Website</span></a>
                <?php endif ?>
                <form method="get" action="<?= esc($manage, 'attr') ?>" class="website-picker">
                    <label for="website-select">Website</label>
                    <select id="website-select" name="site" onchange="this.form.submit()">
                        <?php foreach ($sites as $entry): ?>
                            <option value="<?= (int) $entry['id'] ?>" <?= (int) $entry['id'] === (int) $site['id'] ? 'selected' : '' ?>><?= esc($entry['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </form>
                <div class="website-toolbar-actions">
                    <a class="btn btn-outline-primary" href="<?= esc($site['base_url'], 'attr') ?>" target="_blank" rel="noopener">↗ <span>Open Website</span></a>
                    <?php if ($canAddPage): ?><a class="btn btn-primary" href="<?= esc($siteLink($site, ['new' => 1]), 'attr') ?>">＋ <span>Add Page</span></a><?php endif ?>
                </div>
            </div>
            <details class="mb-3">
                <summary>Website adapter feed URL</summary>
                <input aria-label="Public pages feed URL" readonly value="<?= esc(site_url('website-pages/' . $site['public_key']), 'attr') ?>">
                <small>Use this URL in the target site’s adapter to render published pages and navigation in its own layout.</small>
            </details>
            <?php if ($canEditWebsite): ?><details class="mb-3">
                <summary>Edit website name or URL</summary>
                <form method="post" action="<?= esc($manage, 'attr') ?>" class="row align-items-end mt-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="site_id" value="<?= (int) $site['id'] ?>">
                    <label class="col-md">Website name<input name="name" maxlength="120" value="<?= esc($site['name'], 'attr') ?>" required></label>
                    <label class="col-md">Website URL<input type="url" name="base_url" maxlength="250" value="<?= esc($site['base_url'], 'attr') ?>" required></label>
                    <div class="col-md-auto mb-3"><button class="btn btn-outline-primary">Save website details</button></div>
                </form>
            </details><?php endif ?>
            <?php $pageRecords = array_column($pages, null, 'slug'); ?>
            <section class="card radius-15 website-pages-panel">
                <div class="website-pages-heading">
                    <span class="website-pages-icon"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'Website']) ?></span>
                    <div><h2>Website Pages</h2><p>Manage and edit pages for your website.</p></div>
                </div>
                <div class="website-page-grid">
                    <?php foreach ($builtIns + array_column($pages, 'title', 'slug') as $slug => $name): ?>
                        <article class="website-page-card<?= ($selected['slug'] ?? '') === $slug ? ' is-selected' : '' ?>">
                            <span class="website-page-icon"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => $slug]) ?></span>
                            <div class="website-page-copy">
                                <a class="website-page-title" href="<?= esc($siteLink($site, ['page' => $slug]), 'attr') ?>"><?= esc($name) ?></a>
                                <small><?= $canEditPage ? 'Edit' : 'View' ?> <span aria-hidden="true">│</span> Slug: <?= esc($slug) ?></small>
                            </div>
                            <?php if (($pageRecords[$slug]['body_format'] ?? '') === 'html'): ?><span class="badge text-bg-light">HTML</span><?php endif ?>
                        </article>
                    <?php endforeach ?>
                </div>
            </section>
            <?php if ($selected !== null || service('request')->getGet('new') === '1'): ?>
                <?php $slug = $selected['slug'] ?? ''; ?>
                <?php if (($slug === '' && $canAddPage) || ($slug !== '' && $canEditPage)): ?>
                <form method="post" enctype="multipart/form-data" action="<?= esc($manage . '/' . $site['id'] . '/pages', 'attr') ?>" class="card p-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="page_action" value="<?= $slug === '' ? 'new' : 'edit' ?>">
                    <h2><?= $slug === '' ? 'New page' : 'Edit ' . esc($selected['title']) ?></h2>
                    <div class="row">
                        <label class="col-md">Title<input name="title" id="managed-page-title" maxlength="160" value="<?= esc(old('title', $selected['title'] ?? ''), 'attr') ?>" required></label>
                        <label class="col-md">Page slug<input name="slug" id="managed-page-slug" value="<?= esc($slug, 'attr') ?>" readonly><small><?= $slug === '' ? 'Generated from the page title. Duplicate slugs receive a number.' : 'This slug is used in the page URL.' ?></small></label>
                    </div>
                    <label>Intro<input name="summary" maxlength="250" value="<?= esc(old('summary', $selected['summary'] ?? ''), 'attr') ?>"></label>
                    <label>Content format<select name="body_format">
                        <option value="text">Plain text</option>
                        <option value="html" <?= old('body_format', $selected['body_format'] ?? 'text') === 'html' ? 'selected' : '' ?>>HTML formatting</option>
                    </select></label>
                    <label>Page content<textarea class="form-control" name="body" maxlength="18000" rows="8"><?= esc(old('body', $selected['body'] ?? '')) ?></textarea>
                        <small>HTML supports headings, lists, paragraphs, bold and emphasis. For Photo gallery, enter one image URL per line instead.</small>
                    </label>
                    <div class="row">
                        <label class="col-md">Layout<select name="layout">
                            <?php foreach (ManagedWebsites::LAYOUTS as $key => $name): ?>
                                <option value="<?= $key ?>" <?= old('layout', $selected['layout'] ?? 'standard') === $key ? 'selected' : '' ?>><?= esc($name) ?></option>
                            <?php endforeach ?>
                        </select></label>
                        <label class="col-md">Image URL<input name="image_url" type="url" maxlength="250" value="<?= esc(old('image_url', $selected['image_url'] ?? ''), 'attr') ?>"></label>
                    </div>
                    <div class="row">
                        <label class="col-md">Upload page image<input name="image_upload" id="page-image" type="file" accept="image/png,image/jpeg,image/webp"><small>PNG, JPEG or WebP, up to 3 MB.</small></label>
                        <label class="col-md">Upload gallery photos<input name="gallery_uploads[]" type="file" multiple accept="image/png,image/jpeg,image/webp"><small>Choose Photo gallery as the layout. You can also paste photo URLs in Page content.</small></label>
                    </div>
                    <img id="page-image-preview" alt="Page image preview" <?= empty($selected['image_url']) ? 'hidden' : 'src="' . esc($selected['image_url'], 'attr') . '"' ?> style="max-width:min(240px,100%);max-height:150px;object-fit:contain" class="rounded mb-3 align-self-start">
                    <fieldset class="mb-3">
                        <legend class="h6"><?= $slug === 'home' ? 'Sections below Hero' : 'Page sections' ?></legend>
                        <?php if ($slug === 'home'): ?><p class="text-muted">Edit the existing section under the Hero here. Add more sections to place them underneath in this order.</p><?php endif ?>
                        <?php $sections = old('sections', json_decode($selected['sections'] ?? '', true) ?: []); ?>
                        <div id="page-sections">
                            <?php foreach ($sections as $index => $section): ?>
                                <div class="border rounded p-3 mb-2" data-page-section>
                                    <div class="d-flex justify-content-between align-items-center mb-2"><strong data-section-label><?= esc($section['title'] ?? ('Section ' . ((int) $index + 1))) ?></strong><div class="d-flex gap-2"><button type="button" class="btn btn-outline-secondary btn-sm" data-move-section="up" aria-label="Move section up">↑</button><button type="button" class="btn btn-outline-secondary btn-sm" data-move-section="down" aria-label="Move section down">↓</button></div></div>
                                    <label>Section heading<input name="sections[<?= (int) $index ?>][title]" maxlength="160" value="<?= esc($section['title'] ?? '', 'attr') ?>"></label>
                                    <label>Section text<textarea class="form-control" name="sections[<?= (int) $index ?>][text]" maxlength="1000" rows="3"><?= esc($section['text'] ?? '') ?></textarea></label>
                                    <input type="hidden" name="sections[<?= (int) $index ?>][position]" value="<?= $slug === 'home' ? 'after_hero' : 'after_content' ?>">
                                    <button type="button" class="btn btn-outline-danger btn-sm" data-remove-section>Remove section</button>
                                </div>
                            <?php endforeach ?>
                        </div>
                        <button type="button" id="add-page-section" class="btn btn-outline-primary btn-sm"><?= $slug === 'home' ? 'Add section below' : 'Add section' ?></button>
                        <template id="page-section-template">
                            <div class="border rounded p-3 mb-2" data-page-section>
                                <div class="d-flex justify-content-between align-items-center mb-2"><strong data-section-label>New section</strong><div class="d-flex gap-2"><button type="button" class="btn btn-outline-secondary btn-sm" data-move-section="up" aria-label="Move section up">↑</button><button type="button" class="btn btn-outline-secondary btn-sm" data-move-section="down" aria-label="Move section down">↓</button></div></div>
                                <label>Section heading<input data-section-key="title" maxlength="160"></label>
                                <label>Section text<textarea class="form-control" data-section-key="text" maxlength="1000" rows="3"></textarea></label>
                                <input type="hidden" data-section-key="position" value="<?= $slug === 'home' ? 'after_hero' : 'after_content' ?>">
                                <button type="button" class="btn btn-outline-danger btn-sm" data-remove-section>Remove section</button>
                            </div>
                        </template>
                    </fieldset>
                    <?php if ($slug === 'home'): ?>
                        <fieldset class="mb-3">
                            <legend class="h6">Hide existing Home sections</legend>
                            <?php $hidden = json_decode($selected['hidden_sections'] ?? '', true) ?: []; ?>
                            <div class="d-flex flex-wrap gap-3">
                                <?php foreach (ManagedWebsites::HOME_SECTIONS as $key => $name): ?>
                                    <label class="d-flex align-items-center gap-2 m-0">
                                        <input class="w-auto m-0" type="checkbox" name="hidden_sections[]" value="<?= $key ?>" <?= in_array($key, $hidden, true) ? 'checked' : '' ?>><?= esc($name) ?>
                                    </label>
                                <?php endforeach ?>
                            </div>
                        </fieldset>
                    <?php endif ?>
                    <label class="d-flex align-items-center gap-2"><input class="w-auto m-0" name="show_in_menu" type="checkbox" value="1" <?= ($selected['show_in_menu'] ?? 1) ? 'checked' : '' ?>>Show in website menu</label>
                    <label class="d-flex align-items-center gap-2"><input class="w-auto m-0" name="published" type="checkbox" value="1" <?= ($selected['published'] ?? 0) ? 'checked' : '' ?>>Publish to website</label>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary">Save page</button>
                        <?php if ($slug !== ''): ?>
                            <?php $publicPath = $slug === 'home' ? '/' : (in_array($slug, ['about', 'courses', 'faculty'], true) ? '/' : '/pages/') . rawurlencode($slug); ?>
                            <a class="btn btn-outline-primary" href="<?= esc($site['base_url'] . $publicPath, 'attr') ?>" target="_blank" rel="noopener">View on website</a>
                        <?php endif ?>
                    </div>
                </form>
                <script>
                    <?php if ($slug === ''): ?>
                    const pageTitle = document.getElementById('managed-page-title');
                    const pageSlug = document.getElementById('managed-page-slug');
                    const showSlug = () => {
                        pageSlug.value = pageTitle.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 85).replace(/-$/, '');
                    };
                    pageTitle.addEventListener('input', showSlug);
                    showSlug();
                    <?php endif ?>
                    const sectionList = document.getElementById('page-sections');
                    let sectionIndex = <?= count($sections) ? max(array_map('intval', array_keys($sections))) + 1 : 0 ?>;
                    document.getElementById('add-page-section').addEventListener('click', () => {
                        if (sectionList.children.length >= 30) return;
                        const block = document.getElementById('page-section-template').content.cloneNode(true);
                        block.querySelectorAll('[data-section-key]').forEach(input => {
                            input.name = 'sections[' + sectionIndex + '][' + input.dataset.sectionKey + ']';
                        });
                        sectionIndex++;
                        sectionList.append(block);
                    });
                    sectionList.addEventListener('click', event => {
                        const section = event.target.closest('[data-page-section]');
                        if (!section) return;
                        if (event.target.matches('[data-remove-section]')) section.remove();
                        if (event.target.matches('[data-move-section="up"]') && section.previousElementSibling) {
                            sectionList.insertBefore(section, section.previousElementSibling);
                        }
                        if (event.target.matches('[data-move-section="down"]') && section.nextElementSibling) {
                            sectionList.insertBefore(section.nextElementSibling, section);
                        }
                    });
                    sectionList.addEventListener('input', event => {
                        if (event.target.matches('[data-section-key="title"], input[name$="[title]"]')) {
                            const section = event.target.closest('[data-page-section]');
                            const label = section?.querySelector('[data-section-label]');
                            if (label) label.textContent = event.target.value || 'New section';
                        }
                    });
                    const pageImage = document.getElementById('page-image');
                    const imagePreview = document.getElementById('page-image-preview');
                    const savedImage = imagePreview.getAttribute('src');
                    let previewUrl;
                    pageImage.addEventListener('change', () => {
                        if (previewUrl) URL.revokeObjectURL(previewUrl);
                        previewUrl = pageImage.files.length ? URL.createObjectURL(pageImage.files[0]) : null;
                        imagePreview.hidden = !(previewUrl || savedImage);
                        if (previewUrl || savedImage) imagePreview.src = previewUrl || savedImage;
                        else imagePreview.removeAttribute('src');
                    });
                </script>
                <?php else: ?>
                    <p class="muted mt-3">You have view access to this page. Page editing is not enabled for this login.</p>
                <?php endif ?>
            <?php else: ?>
                <p class="muted mt-3">Select a page card to <?= $canEditPage ? 'edit it' : 'view its access status' ?><?= $canAddPage ? ', or add a new page' : '' ?>.</p>
            <?php endif ?>
        <?php endif ?>
    </main></div>
</div>
<script>
document.querySelectorAll('.website-add-trigger[href="#website-add"]').forEach(button => button.addEventListener('click', event => {
    event.preventDefault();
    const panel = document.getElementById('website-add');
    panel.open = !panel.open;
    panel.scrollIntoView({behavior: 'smooth', block: 'center'});
}));
</script>
</body>
</html>
