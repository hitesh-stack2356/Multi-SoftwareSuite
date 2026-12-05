<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Documents</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
</head>
<body>
<div class="wrapper syndash-workspace school-full-width">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company') + ['screen' => 'school-documents', 'hideSidebar' => true]) ?>
    <div class="page-wrapper"><main class="page-content school-page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account') + ['screen' => 'school-documents', 'moduleLabel' => 'School']) ?>
        <div class="page-heading"><h1>Student Documents</h1>
            <?php if ($student !== null): ?><a class="btn btn-outline-primary" href="<?= esc(site_url('mlm/school/records/students') . '?view=' . (int) $student['id'], 'attr') ?>">Student profile</a><?php endif ?>
        </div>
        <?= view('mlm/shared/notices') ?>
        <form class="card p-3 mb-3" method="get" action="<?= esc(site_url('mlm/school/documents'), 'attr') ?>">
            <div class="d-flex flex-wrap align-items-end gap-2">
                <label class="flex-grow-1 mb-0">Student
                    <select name="student" required>
                        <option value="">Choose a student</option>
                        <?php foreach ($students as $option): ?>
                            <option value="<?= (int) $option['id'] ?>" <?= $student !== null && $student['id'] === $option['id'] ? 'selected' : '' ?>>
                                <?= esc($option['title'] . ($option['field_student_code'] ? ' · ' . $option['field_student_code'] : '')) ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                </label>
                <button type="submit" class="btn btn-primary">View documents</button>
            </div>
        </form>
        <?php if ($student !== null): ?>
            <section class="card p-3 mb-3" aria-labelledby="student-files">
                <h2 class="h5 mb-3" id="student-files"><?= esc($student['title']) ?> · Documents</h2>
                <div class="table-responsive">
                    <table class="directory">
                        <thead><tr><th scope="col">Document name</th><th scope="col">Uploaded</th><th scope="col">Action</th></tr></thead>
                        <tbody>
                            <?php foreach ($documents as $document): ?>
                                <tr><td><?= esc($document['title']) ?></td><td><?= esc($document['uploaded_at']) ?></td>
                                    <td><a class="btn btn-sm btn-outline-primary" href="<?= esc(site_url('mlm/school/documents/' . (int) $document['id'] . '/download'), 'attr') ?>">Download</a></td></tr>
                            <?php endforeach ?>
                            <?php if ($documents === []): ?><tr><td colspan="3">No documents uploaded for this student.</td></tr><?php endif ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <form class="card p-3" method="post" enctype="multipart/form-data" action="<?= esc(site_url('mlm/school/documents'), 'attr') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="student" value="<?= (int) $student['id'] ?>">
                <h2 class="h5 mb-3">Upload document</h2>
                <div class="record-fields">
                    <label>Document name<input name="title" maxlength="160" required placeholder="e.g. Previous school marksheet" value="<?= esc(old('title', '', false), 'attr') ?>"></label>
                    <label>File<input type="file" name="document" accept="application/pdf,image/jpeg,image/png,image/webp" required><small>PDF, JPEG, PNG or WebP, up to 2 MB.</small></label>
                </div>
                <div><button class="btn btn-primary" type="submit">Upload document</button></div>
            </form>
        <?php endif ?>
    </main></div>
</div>
</body>
</html>
