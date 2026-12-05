<?php
// Hinglish code guide: admission se linked student/courses ko certificate issue status ke saath dikhata hai.
$schoolCertificates = ($schoolPage ?? null) === 'certificates';
$certificateListUrl = site_url($schoolCertificates ? 'mlm/school/certificates/generate' : 'mlm/modules/lms/certificates');
$classLabel = $schoolCertificates ? 'class' : 'course';
$rosterRequest = service('request');
$rosterPageSize = 5;
$rosterTotal = count($certificateRoster);
$rosterPages = max(1, (int) ceil($rosterTotal / $rosterPageSize));
$rosterPage = min($rosterPages, max(1, (int) $rosterRequest->getGet('roster_page')));
$visibleRoster = array_slice($certificateRoster, ($rosterPage - 1) * $rosterPageSize, $rosterPageSize);
$rosterQuery = $rosterRequest->getGet();
unset($rosterQuery['roster_page']);
$dateLabel = static fn ($value) => $value ? \App\Models\Mlm\MlmOperations::orderDate((string) $value) : '—';
?>
<style>
    .certificate-roster { overflow:hidden; border:1px solid #e7def2; border-radius:1rem; background:#fff; box-shadow:0 8px 24px #462b7610; }
    .certificate-roster-toolbar { display:grid; grid-template-columns:minmax(240px,2fr) minmax(150px,1fr) minmax(150px,1fr) auto auto; gap:.75rem; align-items:end; padding:1.1rem; border-bottom:1px solid #eee8f5; }
    .certificate-roster-toolbar.school-certificate-filters { grid-template-columns:repeat(auto-fit,minmax(130px,1fr)); }
    .certificate-roster-toolbar label { display:grid; gap:.35rem; margin:0; color:#263349; font-weight:650; }
    .certificate-roster-toolbar input,.certificate-roster-toolbar select { min-height:3rem; width:100%; border:1px solid #d5d8e5; border-radius:.7rem; padding:.65rem .85rem; background:#fff; color:#253148; font:inherit; }
    .certificate-roster-toolbar .btn { min-height:3rem; display:inline-flex; justify-content:center; align-items:center; gap:.45rem; white-space:nowrap; }
    .certificate-roster-table-wrap { overflow-x:auto; padding:0 1rem; }
    .certificate-roster-table { width:100%; min-width:1020px; border-collapse:separate; border-spacing:0; }
    .certificate-roster-table thead th { padding:.8rem .7rem; background:#f5eafb; color:#221336; font-size:.92rem; font-weight:750; white-space:nowrap; }
    .certificate-roster-table tbody td { padding:.7rem; border-bottom:1px solid #eeeaf2; color:#263349; vertical-align:middle; }
    .certificate-roster-table tbody tr:last-child td { border-bottom:0; }
    .certificate-roster-student { display:flex; align-items:center; gap:.65rem; min-width:150px; }
    .certificate-roster-avatar { display:grid; place-items:center; flex:none; width:2.35rem; height:2.35rem; border-radius:50%; color:#7600a8; background:#f2e5fc; }
    .certificate-roster-avatar svg { width:1.35rem; height:1.35rem; }
    .certificate-roster-avatar img { width:100%; height:100%; border-radius:50%; object-fit:cover; }
    .certificate-roster-student a { color:#1d2637; font-weight:750; text-decoration:none; }
    .certificate-roster-student a:hover { color:#7100a3; }
    .certificate-roster-status { display:inline-flex; padding:.34rem .7rem; border-radius:.5rem; font-size:.87rem; font-weight:750; white-space:nowrap; }
    .certificate-roster-status.is-generated { color:#17623b; background:#e2f5e7; }
    .certificate-roster-status.is-pending { color:#914019; background:#fff0df; }
    .certificate-roster-actions { display:flex; justify-content:flex-end; gap:.4rem; white-space:nowrap; }
    .certificate-roster-action { display:grid; place-items:center; width:2.45rem; height:2.45rem; border:1px solid #ded5e9; border-radius:.55rem; background:#fff; color:#7400a5; text-decoration:none; }
    .certificate-roster-action svg { width:1.25rem; height:1.25rem; }
    .certificate-roster-action.is-primary { border-color:#7300a5; background:#7300a5; color:#fff; }
    .certificate-roster-action:disabled { color:#9a93a3; background:#f5f3f7; cursor:not-allowed; }
    .certificate-roster-footer { display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; padding:1rem 1.2rem; border-top:1px solid #eee8f5; }
    .certificate-roster-pagination { display:flex; gap:.4rem; }
    .certificate-roster-pagination a { display:grid; place-items:center; min-width:2.6rem; height:2.6rem; padding:0 .65rem; border:1px solid #ddd5e8; border-radius:.6rem; color:#27344a; text-decoration:none; }
    .certificate-roster-pagination a[aria-current="page"] { border-color:#7100a3; background:#7100a3; color:#fff; }
    @media (max-width:850px) { .certificate-roster-toolbar { grid-template-columns:repeat(2,minmax(0,1fr)); } .certificate-roster-toolbar .certificate-search { grid-column:1/-1; } }
    @media (max-width:520px) { .certificate-roster-toolbar { grid-template-columns:1fr; } .certificate-roster-toolbar .certificate-search { grid-column:auto; } }
</style>
<section class="certificate-roster" aria-label="Student certificates">
    <form method="get" action="<?= esc($certificateListUrl, 'attr') ?>" class="certificate-roster-toolbar<?= $schoolCertificates ? ' school-certificate-filters' : '' ?>">
        <label class="certificate-search">Search by student, admission no. or <?= $classLabel ?>
            <input type="search" name="roster_q" maxlength="120" placeholder="Search student, admission no. or <?= $classLabel ?>..." value="<?= esc(is_string($rosterRequest->getGet('roster_q')) ? $rosterRequest->getGet('roster_q') : '', 'attr') ?>">
        </label>
        <label><?= ucfirst($classLabel) ?>
            <select name="roster_course"><option value="">All <?= $schoolCertificates ? 'classes' : 'courses' ?></option>
                <?php foreach ($lmsCourses as $course): ?><option value="<?= esc($course, 'attr') ?>" <?= $rosterRequest->getGet('roster_course') === $course ? 'selected' : '' ?>><?= esc($course) ?></option><?php endforeach ?>
            </select>
        </label>
        <?php if ($schoolCertificates): ?>
            <label>Section
                <select name="roster_batch"><option value="">All sections</option>
                    <?php foreach (['A', 'B', 'C'] as $section): ?>
                        <option value="<?= $section ?>" <?= $rosterRequest->getGet('roster_batch') === $section ? 'selected' : '' ?>><?= $section ?></option>
                    <?php endforeach ?>
                </select>
            </label>
        <?php endif ?>
        <label>Status
            <select name="roster_status">
                <?php foreach (['' => 'All Status', 'generated' => 'Generated', 'not_generated' => 'Not Generated'] as $value => $caption): ?>
                    <option value="<?= esc($value, 'attr') ?>" <?= $rosterRequest->getGet('roster_status') === $value ? 'selected' : '' ?>><?= esc($caption) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <button class="btn btn-primary" type="submit"><span aria-hidden="true">⌕</span> Search</button>
        <a class="btn btn-outline-secondary" href="<?= esc($certificateListUrl, 'attr') ?>">Reset</a>
    </form>
    <div class="certificate-roster-table-wrap">
        <table class="certificate-roster-table">
            <thead><tr><th>#</th><th>Student Name</th><th>Admission No.</th><th><?= ucfirst($classLabel) ?></th><th><?= $schoolCertificates ? 'Section' : 'Duration' ?></th><?php if (!$schoolCertificates): ?><th>Joining Date</th><th>End Date</th><?php endif ?><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($visibleRoster as $index => $row): ?>
                    <?php
                    $student = $row['student'];
                    $url = $certificateListUrl;
                    $certificate = $row['certificates'] !== [] ? reset($row['certificates']) : null;
                    $generated = ! empty($row['generated']);
                    $boardCertificate = $schoolCertificates && in_array((int) ($row['grade_level'] ?? -99), [10, 12], true);
                    $generateUrl = $certificate !== null
                        ? $url . '?view=' . (int) $certificate['id']
                        : ($row['admission_id'] !== null ? $url . '?' . http_build_query(['mode' => 'add', 'admission' => $row['admission_id']]) : '');
                    if ($schoolCertificates && $certificate === null && $row['admission_id'] !== null) {
                        $generateUrl = site_url('mlm/school/certificates/generate') . '?admission=' . (int) $row['admission_id'];
                    }
                    if ($boardCertificate) {
                        $generateUrl = '';
                    }
                    $detailsUrl = $certificate !== null
                        ? $url . '?view=' . (int) $certificate['id']
                        : ($row['admission_id'] !== null
                            ? site_url($schoolCertificates ? 'mlm/school/records/admissions' : 'mlm/modules/lms/student-courses') . '?view=' . (int) $row['admission_id']
                            : site_url('mlm/modules/lms/students') . '?view=' . (int) $student['id']);
                    ?>
                    <tr>
                        <td><?= ($rosterPage - 1) * $rosterPageSize + $index + 1 ?></td>
                        <td><div class="certificate-roster-student"><span class="certificate-roster-avatar"><?php if (! empty($student['student_photo'])): ?><img alt="" src="data:image/webp;base64,<?= base64_encode($student['student_photo']) ?>"><?php else: ?><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'profile']) ?><?php endif ?></span><a href="<?= esc($detailsUrl, 'attr') ?>"><?= esc($student['title']) ?></a></div></td>
                        <td><?= esc($row['admission_number'] ?: '—') ?></td>
                        <td><?= esc($row['course'] ?: '—') ?></td>
                        <td><?= $schoolCertificates ? esc($row['batch'] ?: '—') : ($row['duration'] !== '' ? esc($row['duration']) . ' ' . ((int) $row['duration'] === 1 ? 'Month' : 'Months') : '—') ?></td>
                        <?php if (!$schoolCertificates): ?>
                        <td><?= esc($dateLabel($row['joining_date'])) ?></td>
                        <td><?= esc($dateLabel($row['end_date'])) ?></td>
                        <?php endif ?>
                        <td><span class="certificate-roster-status <?= $generated ? 'is-generated' : 'is-pending' ?>"><?= $boardCertificate ? 'Board-issued' : ($generated ? 'Generated' : 'Not Generated') ?></span></td>
                        <td><div class="certificate-roster-actions">
                            <?php if ($generateUrl !== '' && ! $generated): ?><a class="certificate-roster-action is-primary" title="<?= $certificate !== null ? 'Complete certificate' : 'Create certificate' ?>" aria-label="<?= $certificate !== null ? 'Complete certificate' : 'Create certificate' ?>" href="<?= esc($generateUrl, 'attr') ?>">+</a><?php endif ?>
                            <a class="certificate-roster-action" title="View details" aria-label="View details" href="<?= esc($detailsUrl, 'attr') ?>"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'eye']) ?></a>
                            <?php if ($certificate !== null && ($certificate['record_status'] ?? '') === 'completed'): ?>
                                <a class="certificate-roster-action" title="Download certificate PDF" aria-label="Download certificate PDF" href="<?= esc(site_url('mlm/certificates/' . (int) $certificate['id'] . '/pdf'), 'attr') ?>">↓</a>
                            <?php else: ?>
                                <button class="certificate-roster-action" type="button" title="Complete the certificate to enable download" aria-label="Complete the certificate to enable download" disabled>↓</button>
                            <?php endif ?>
                        </div></td>
                    </tr>
                <?php endforeach ?>
                <?php if ($rosterTotal === 0): ?><tr><td colspan="<?= $schoolCertificates ? 7 : 9 ?>" class="text-center py-4"><?= $schoolCertificates ? 'No matching students. Add a School Admission to generate a certificate.' : 'No matching students.' ?></td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
    <?php if ($rosterTotal > 0): ?>
        <footer class="certificate-roster-footer">
            <span>Showing <?= ($rosterPage - 1) * $rosterPageSize + 1 ?>–<?= min($rosterPage * $rosterPageSize, $rosterTotal) ?> of <?= $rosterTotal ?> records</span>
            <?php if ($rosterPages > 1): ?><nav class="certificate-roster-pagination" aria-label="Certificate roster pages">
                <?php if ($rosterPage > 1): ?><?php $rosterQuery['roster_page'] = $rosterPage - 1; ?><a href="<?= esc($certificateListUrl . '?' . http_build_query($rosterQuery), 'attr') ?>" aria-label="Previous page">‹</a><?php endif ?>
                <?php for ($number = 1; $number <= $rosterPages; $number++): ?><?php $rosterQuery['roster_page'] = $number; ?><a href="<?= esc($certificateListUrl . '?' . http_build_query($rosterQuery), 'attr') ?>" <?= $number === $rosterPage ? 'aria-current="page"' : '' ?>><?= $number ?></a><?php endfor ?>
                <?php if ($rosterPage < $rosterPages): ?><?php $rosterQuery['roster_page'] = $rosterPage + 1; ?><a href="<?= esc($certificateListUrl . '?' . http_build_query($rosterQuery), 'attr') ?>" aria-label="Next page">›</a><?php endif ?>
            </nav><?php endif ?>
        </footer>
    <?php endif ?>
</section>
