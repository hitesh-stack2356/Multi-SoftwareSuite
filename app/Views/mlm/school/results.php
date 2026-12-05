<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>School Results</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
</head>
<body>
<div class="wrapper syndash-workspace school-full-width">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company') + ['screen' => 'school-results', 'hideSidebar' => true]) ?>
    <div class="page-wrapper"><main class="page-content school-page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account') + ['screen' => 'school-results', 'moduleLabel' => 'School']) ?>
        <div class="page-heading"><h1>Results &amp; promotion</h1>
            <a class="btn btn-outline-primary" href="<?= esc(site_url('mlm/modules/school/exams'), 'attr') ?>">Manage exams</a>
        </div>
        <?= view('mlm/shared/notices') ?>
        <form class="card p-4 mb-3" method="post" action="<?= esc(site_url('mlm/school/results'), 'attr') ?>">
            <?= csrf_field() ?>
            <div class="record-fields">
                <label>Class
                    <select name="class_id" required>
                        <option value="">Choose class</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?= (int) $class['id'] ?>" <?= (string) old('class_id') === (string) $class['id'] ? 'selected' : '' ?>><?= esc($class['title']) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label>Exam name<input name="exam" maxlength="160" required value="<?= esc(old('exam', '', false), 'attr') ?>"><small>Use the same name as in School → Exams.</small></label>
                <label>Academic session<input name="academic_session" maxlength="32" required value="<?= esc(old('academic_session', '', false), 'attr') ?>" placeholder="2026–27"></label>
                <label>Next class admission date<input type="date" name="promotion_date" value="<?= esc(old('promotion_date', '', false), 'attr') ?>"><small>Set the date to promote passing students. Leave it blank to save results only.</small></label>
            </div>
            <label>Marks CSV<textarea class="form-control" name="marks_csv" rows="8" required placeholder="student_code,subject,marks"><?= esc(old('marks_csv', '', false)) ?></textarea>
                <small>Paste one row per student and subject. Use the student code from Admissions and the subject name from Exams.</small>
            </label>
            <p class="muted">Pass mark is 35% in every subject. Sections use the overall percentage. A: 75% or above. B: 60% to under 75%. C: below 60% for passing students.</p>
            <div><button type="submit" class="btn btn-primary">Save results</button></div>
        </form>
        <section class="card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5">Recent results</h2>
                <div class="d-flex gap-2 flex-wrap">
                    <a class="btn btn-outline-primary btn-sm" href="<?= esc(site_url('mlm/school/exports/results'), 'attr') ?>">Results CSV</a>
                    <a class="btn btn-outline-primary btn-sm" href="<?= esc(site_url('mlm/school/exports/marks'), 'attr') ?>">Subject marks CSV</a>
                </div>
            </div>
            <div class="table-responsive"><table class="directory">
                <thead><tr><th scope="col">Student</th><th scope="col">Class</th><th scope="col">Exam</th><th scope="col">Session</th><th scope="col">Marks %</th><th scope="col">Result</th><th scope="col">Promotion</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($results as $result): ?>
                        <?php $page = site_url('mlm/school/results/print'); $batch = http_build_query(['class' => $result['class_id'], 'exam' => $result['exam_name'], 'session' => $result['academic_session']]); ?>
                        <tr>
                            <td><?= esc($result['student_name']) ?></td><td><?= esc($result['class_name']) ?></td>
                            <td><?= esc($result['exam_name']) ?></td><td><?= esc($result['academic_session']) ?></td><td><?= esc($result['percentage']) ?>%</td>
                            <td><span class="record-status status-<?= $result['passed'] ? 'paid' : 'overdue' ?>"><?= $result['passed'] ? 'Pass' : 'Fail' ?></span></td>
                            <td><?= $result['next_class'] === null ? '—' : esc($result['next_class'] . ' · ' . $result['promoted_section']) ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="<?= esc($page . '?id=' . $result['id'], 'attr') ?>">Marksheet</a>
                                <a class="btn btn-sm btn-outline-primary" href="<?= esc($page . '?' . $batch, 'attr') ?>">Class marksheets</a>
                                <?php if ($result['passed'] && !in_array((int) $result['class_grade_level'], [10, 12], true)): ?><a class="btn btn-sm btn-outline-primary" href="<?= esc($page . '?id=' . $result['id'] . '&format=certificate', 'attr') ?>">Certificate</a><?php endif ?>
                                <?php if (!in_array((int) $result['class_grade_level'], [10, 12], true)): ?><a class="btn btn-sm btn-outline-primary" href="<?= esc($page . '?' . $batch . '&format=certificate', 'attr') ?>">Class certificates</a><?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($results === []): ?><tr><td colspan="8">No results saved yet.</td></tr><?php endif ?>
                </tbody>
            </table></div>
            <p class="muted mt-3 mb-0">Class 10 and 12 results and marksheets stay in the school record. Board certificates are issued by the relevant board. School certificates are available for eligible game participants.</p>
        </section>
    </main></div>
</div>
</body>
</html>
