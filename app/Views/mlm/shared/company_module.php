<?php
// Hinglish code guide: ye LMS ka common page renderer hai.
// Is file me list, detail, add/edit form, fee/EMI, receipt aur certificate views ko
// module/type ke hisaab se assemble kiya jata hai; data controller se aata hai.
$title = $type === null ? $label . ' dashboard' : $types[$type][0];
$base = 'mlm/modules/' . $module;
$schoolFullWidth = $module === 'school' || $schoolPage !== null;
$clientPage = $module === 'master' && $type === 'clients';
$certificatePage = $module === 'lms' && $type === 'certificates';
$topicsPage = $module === 'lms' && $type === 'topics';
$certificateDetail = $certificatePage && $detail !== null;
if ($certificateDetail) {
    $title = 'Certificate Details';
} elseif ($certificatePage && service('request')->getGet('mode') === 'add') {
    $title = 'Generate Certificate';
}
$enrolmentPage = $module === 'lms' && $type === 'student-courses';
$receiptPage = $module === 'lms' && $type === 'receipts';
$feePage = $module === 'lms' && $type === 'fee-collection';
$feeScreen = service('request')->getGet('fee_screen');
$feeListScreen = $detail !== null && ($feePage || $enrolmentPage) && in_array($feeScreen, ['schedule', 'history'], true);
if ($feeListScreen) {
    $title = $feeScreen === 'schedule' ? 'EMI Schedule' : 'Payment History';
}
$certificateSnapshot = $certificatePage ? ($editing ?? $certificatePrefill) : [];
$admissionLinked = $certificatePage && ! empty($certificateSnapshot['enrolment_id']);
$certificatePhotoRule = $formRules['certificate_student_photo'] ?? 'optional';
$admissionCourseSelection = [];
if ($enrolmentPage && $editing !== null) {
    $savedDetails = json_decode($editing['details'] ?? '[]', true) ?: [];
    $admissionCourseSelection = is_array($savedDetails['_certificate_courses'] ?? null)
        ? $savedDetails['_certificate_courses'] : array_filter(explode(' + ', (string) ($editing['field_course'] ?? '')));
}
$schoolClassForm = $schoolPage === 'classes';
$schoolRegister = $schoolPage ?? ($module === 'school' ? $type : null);
if ($schoolPage !== null) {
    foreach ($fields as &$schoolField) {
        $schoolField[0] = \Config\MlmModules::schoolFieldLabel($schoolField[2], $schoolField[0]);
    }
    unset($schoolField);
}
$schoolBusList = $module === 'school' && $type === 'bus-routes';
if ($schoolPage === 'admissions') {
    $fields = array_filter($fields, static fn ($field) => $field[2] !== 'field_duration_months');
    foreach ($fields as &$field) {
        if ($field[2] === 'field_course') $field[0] = 'Class';
        if ($field[2] === 'field_batch') $field[0] = 'Section';
    }
    unset($field);
}
if ($schoolClassForm) {
    $fields = array_filter($fields, static fn ($field) => !in_array($field[2], ['field_course_code', 'field_duration_months', 'field_category'], true));
    foreach ($fields as &$field) {
        if ($field[2] === 'field_fee') $field[0] = 'Class fees (₹)';
    }
    unset($field);
}
$listFields = $clientPage ? array_values(array_filter($fields, static fn ($field) => in_array($field[2],
    ['field_website', 'field_project_or_service', 'field_payment_status', 'field_project_total', 'field_next_review'], true))) : $fields;
if ($schoolPage === 'students') {
    $listFields = array_filter($listFields, static fn ($field) => in_array($field[2],
        ['field_student_code', 'field_phone', 'field_father_s_name'], true));
}
if ($enrolmentPage) {
    $listFields = array_filter($listFields, static fn ($field) => $field[2] !== 'field_student');
}
if ($receiptPage) {
    $listFields = array_filter($listFields, static fn ($field) => $field[2] !== 'field_receipt_number');
}
$path = $schoolPage !== null ? 'mlm/school/records/' . $schoolPage : ($type === null ? $base : $base . '/' . $type);
if ($schoolPage !== null) {
    $title = \Config\MlmModules::SCHOOL_SHARED_PAGES[$schoolPage][0];
}
if ($module === 'school' && $type === null) {
    $title = ($company['certificate_issuer'] ?? '') ?: (($company['brand_name'] ?? '') ?: $company['name']);
}
$link = static fn ($route) => esc(site_url($route), 'attr');
$showForm = $type !== null && ($editing !== null || service('request')->getGet('mode') === 'add');
$formTitle = $schoolBusList ? ($editing === null ? 'Add route' : 'Edit route') : ($editing === null ? 'Add record' : 'Edit ' . $editing['title']);
$showList = ! $showForm && $detail === null;
$listUrl = site_url($path) . ($filters['records'] === 'archived' ? '?records=archived' : '');
if ($calendarTab !== null) {
    $listUrl = site_url($path) . '?calendar_tab=records' . ($filters['records'] === 'archived' ? '&records=archived' : '');
}
$feeDetailUrl = $detail === null ? '' : site_url($path) . '?' . http_build_query(array_filter([
    'view' => (int) $detail['id'], 'records' => $detail['archived'] ? 'archived' : null,
]));
$paymentStatuses = \App\Libraries\CompanyStatuses::PAYMENTS;
foreach ($statusSettings['payments'] as $key => $choice) {
    if (str_starts_with($key, 'custom_')) {
        $paymentStatuses[$key] = $key;
    }
}
$formStatuses = $availableStatuses;
$defaultStatus = array_key_first(array_filter($formStatuses, static fn ($choice) => ! empty($choice['default'])));
$selectedStatus = $editing['custom_status'] ?? $editing['record_status'] ?? $defaultStatus ?? array_key_first($formStatuses);
$defaultPaymentTone = array_key_first(array_filter($statusSettings['payments'], static fn ($choice) => $choice['enabled'] && ! empty($choice['default'])));
$defaultPayment = $defaultPaymentTone === null ? '' : (array_search($defaultPaymentTone, $paymentStatuses, true) ?: '');
if (isset($statusSettings['records'][$selectedStatus])) {
    $formStatuses[$selectedStatus] = $statusSettings['records'][$selectedStatus];
}
$paymentLabel = static fn ($value) => strcasecmp((string) $value, 'Payment pending') === 0 ? 'Pending' : (string) $value;
$fieldValue = static function (array $row, string $column, string $format): string {
    $value = (string) ($row[$column] ?? '');
    return match ($format) {
        'number' => str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value,
        'time' => substr($value, 0, 5),
        default => $value,
    };
};
$studentNames = array_column(array_filter($lmsStudents, static fn ($student) => ! empty($student['field_student_code'])), 'title', 'field_student_code');
$studentsByCode = array_column(array_filter($lmsStudents, static fn ($student) => ! empty($student['field_student_code'])), null, 'field_student_code');
$studentNameCounts = array_count_values(array_column($lmsStudents, 'title'));
$studentsByName = array_column($lmsStudents, null, 'title');
$displayField = static function (array $row, string $column, string $format) use ($certificatePage, $fieldValue, $studentNames, $schoolLabels): string {
    $value = $fieldValue($row, $column, $format);
    if (isset($schoolLabels[$format][$value])) {
        return $schoolLabels[$format][$value];
    }
    if ($column === 'field_student' && isset($studentNames[$value])) {
        return $studentNames[$value] . ' (' . $value . ')';
    }
    if (! $certificatePage || $value === '') {
        return $value;
    }
    return match ($format) {
        'date' => \App\Models\Mlm\MlmOperations::orderDate($value),
        'number' => $value . ((int) $value === 1 ? ' month' : ' months'),
        default => $value,
    };
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
    <?php if ($detail !== null || $receiptPage || $enrolmentPage || $certificatePage): ?><?= view('mlm/lms/certificate_detail_styles') ?><?php endif ?>
    <style>
        .receipt-page-heading { margin-bottom: 14px; }
        .receipt-filter-card .row { display:grid; grid-template-columns:minmax(280px, 2fr) repeat(3, minmax(155px, 1fr)) auto; align-items:end; gap:12px; }
        .receipt-filter-card .row > * { width:auto; max-width:none; margin:0; }
        .receipt-filter-label { display:block; width:100%; margin:0; font-weight:600; }
        .receipt-filter-label input, .receipt-filter-label select { width:100%; }
        @media(max-width:1050px) { .receipt-filter-card .row { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
        @media(max-width:600px) { .receipt-filter-card .row { grid-template-columns:minmax(0, 1fr); } }
        <?php foreach ($statusSettings as $group => $choices): foreach ($choices as $key => $choice): ?>
            .company-status-<?= $group ?>-<?= $key ?>,
            .company-<?= $group ?>-select:has(option[data-tone="<?= $key ?>"]:checked) {
                border-color: color-mix(in srgb, <?= $choice['color'] ?> 35%, white);
                background: color-mix(in srgb, <?= $choice['color'] ?> 13%, white);
                color: color-mix(in srgb, <?= $choice['color'] ?> 45%, #172638);
            }
        <?php endforeach; endforeach ?>
    </style>
</head>
<body>
<div class="wrapper syndash-workspace<?= $module === 'setup' ? ' setup-screen' : '' ?><?= $schoolFullWidth ? ' school-full-width' : '' ?>">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company') + ['screen' => $type ?? 'dashboard', 'hideSidebar' => $schoolFullWidth]) ?>
    <div class="page-wrapper">
        <main class="page-content<?= $module === 'school' || $schoolPage !== null ? ' school-page-content' : '' ?>">
            <?= view('mlm/shared/navigation/module_tabs', compact('account') + ['screen' => $schoolPage === null ? ($type ?? 'dashboard') : 'school-' . $schoolPage, 'moduleLabel' => $schoolPage === null ? $label : 'School']) ?>
            <?php if ($receiptPage && $showList): ?>
                <div class="page-heading receipt-page-heading">
                    <span class="receipt-heading-icon"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'receipts']) ?></span>
                    <div><h1>Receipts</h1><p><strong>LMS › Receipts</strong><br>Manage student payment receipts</p></div>
                    <a class="btn btn-primary ms-auto" href="<?= $link($path) ?>?mode=add"><span aria-hidden="true">＋</span> Create Receipt</a>
                </div>
            <?php elseif ($certificateDetail): ?>
                <div class="page-heading certificate-page-heading">
                    <span class="certificate-heading-icon"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'certificates']) ?></span>
                    <div><h1>Certificate Details</h1><nav class="certificate-breadcrumb" aria-label="Breadcrumb">
                        <a href="<?= esc(site_url('mlm/modules/lms'), 'attr') ?>">LMS</a><span aria-hidden="true">›</span>
                        <a href="<?= esc(site_url('mlm/modules/lms/certificates'), 'attr') ?>">Certificates</a><span aria-hidden="true">›</span>
                        <span aria-current="page">Details</span>
                    </nav></div>
                    <a class="btn btn-outline-primary ms-auto" href="<?= esc($listUrl, 'attr') ?>">‹&nbsp; Back to List</a>
                </div>
            <?php elseif ($certificatePage && $showForm && $editing === null): ?>
                <div class="page-heading certificate-page-heading">
                    <span class="certificate-heading-icon"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'certificates']) ?></span>
                    <div><h1>Generate Certificate</h1><p>Add student details and issue the course certificate</p></div>
                    <a class="btn btn-outline-primary ms-auto" href="<?= esc($listUrl, 'attr') ?>">‹&nbsp; Back to List</a>
                </div>
            <?php else: ?>
            <div class="page-heading<?= $detail !== null && ($enrolmentPage || $receiptPage || $feePage) ? ' fee-detail-heading' : ($detail !== null && !$schoolBusList && $schoolPage === null && $module !== 'school' ? ' record-detail-heading' : '') ?>">
                <div><h1><?= esc($title) ?></h1><?php if ($detail !== null): ?><p><?= esc($label) ?> › <?= esc($title) ?> › Details</p><?php endif ?><?php if ($showForm): ?><p class="muted"><?= esc($formTitle) ?></p><?php endif ?></div>
                <?php if (! $showList): ?>
                    <a class="btn btn-outline-secondary" href="<?= esc($feeListScreen ? $feeDetailUrl : $listUrl, 'attr') ?>"><?= $feeListScreen ? 'Back to payment details' : 'Back to list' ?></a>
                <?php elseif ($schoolPage === 'certificates'): ?>
                    <a class="btn btn-primary" href="<?= $link('mlm/school/certificates/generate') ?>">+ Generate School Certificate</a>
                <?php elseif ($type !== null && $recordActions['add']): ?>
                    <a class="btn btn-primary" href="<?= $link($path) ?>?mode=add"><?= esc(match (true) {
                        $certificatePage => '+ Generate Certificate',
                        $schoolPage === 'students' => '+ Add Student',
                        $schoolPage === 'classes' => '+ Add Class',
                        $schoolPage === 'sections' => '+ Add Section',
                        $schoolPage === 'admissions' => '+ Add Admission',
                        $schoolPage === 'fees' => '+ Add Fee Due Date',
                        $schoolPage === 'payments' => '+ Add Fee Payment',
                        $schoolPage === 'teachers' => '+ Add Teacher',
                        $module === 'school' && $type === 'attendance' => '+ Add Teacher Attendance',
                        $module === 'school' && $type === 'timetable' => '+ Add Timetable Entry',
                        $module === 'school' && $type === 'exams' => '+ Add Exam',
                        $module === 'school' && $type === 'bus-routes' => '+ Add Bus Route',
                        $module === 'school' && $type === 'transport-assignments' => '+ Assign Student',
                        $module === 'school' && $type === 'teacher-salaries' => '+ Record Salary',
                        $module === 'school' && $type === 'games' => '+ Add Game Participant',
                        default => '+ Add Record',
                    }) ?></a>
                <?php endif ?>
            </div>
            <?php endif ?>
            <?php if ($showList && $schoolRegister !== null && ($account['demo_modules'] ?? null) === null): ?>
                <div class="d-flex justify-content-end mb-2"><a class="btn btn-outline-primary btn-sm"
                    href="<?= esc(site_url('mlm/school/exports/' . $schoolRegister), 'attr') ?>">Download CSV</a></div>
            <?php endif ?>
            <?= view('mlm/shared/notices') ?>
            <?php if ($schoolPage === 'fees' && $showList && in_array($calendarTab, ['overview', 'dues'], true)): ?>
                <form class="card p-3 mb-3" method="get" action="<?= $link($path) ?>">
                    <input type="hidden" name="calendar_tab" value="<?= esc($calendarTab, 'attr') ?>">
                    <div class="row align-items-end">
                        <?= view('mlm/school/record_filters', ['options' => $schoolFilterOptions, 'filters' => $filters]) ?>
                        <div class="col-md-auto mb-3"><button class="btn btn-primary">Filter</button>
                            <a class="btn btn-outline-secondary" href="<?= esc(site_url($path) . '?calendar_tab=' . $calendarTab, 'attr') ?>">Clear</a>
                        </div>
                    </div>
                </form>
            <?php endif ?>
            <?php if ($showList && $calendarTab !== null): ?>
                <nav class="d-flex flex-nowrap gap-2 overflow-auto mb-3 pb-1" aria-label="Student fee calendar views">
                    <?php foreach (['overview' => 'Fee Overview', 'dues' => 'Installment Due Dates', 'records' => 'Manual Due Dates'] as $tab => $caption): ?>
                        <a class="btn text-nowrap <?= $tab === $calendarTab ? 'btn-primary' : 'btn-outline-primary' ?>"
                           href="<?= esc(site_url($path) . '?calendar_tab=' . $tab, 'attr') ?>"
                           <?= $tab === $calendarTab ? 'aria-current="page"' : '' ?>><?= $caption ?></a>
                    <?php endforeach ?>
                </nav>
            <?php endif ?>
            <?php if ($module === 'lms' && $type === 'student-courses' && $showList && $filters['records'] === '' && $lmsStudents !== []): ?>
                <form method="get" action="<?= $link($path) ?>" class="card p-3 mb-3">
                    <input type="hidden" name="mode" value="add">
                    <div class="row align-items-end">
                        <label class="col-md">Enrol a student
                            <select name="student" required>
                                <option value="">Choose by student name</option>
                                <?php foreach ($lmsStudents as $student): ?>
                                    <option value="<?= esc($student['field_student_code'] ?: $student['title'], 'attr') ?>">
                                        <?= esc($student['title']) ?><?= empty($student['field_student_code']) ? '' : ' · ' . esc($student['field_student_code']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </label>
                        <div class="col-md-auto mb-3"><button class="btn btn-primary">Add student course</button></div>
                    </div>
                </form>
            <?php endif ?>
            <?php if ($certificatePage && $showList && $filters['records'] === ''): ?>
                <?= view('mlm/lms/certificate_roster', compact('certificateRoster', 'lmsCourses', 'lmsBatches', 'schoolPage')) ?>
            <?php endif ?>
            <?php if ($type === null): ?>
                <?php if ($module === 'lms'): ?>
                    <section class="card radius-15 p-3 mb-3" aria-labelledby="school-management-heading">
                        <h2 id="school-management-heading" class="h5 mb-3">School management</h2>
                        <a class="btn btn-primary mb-3" href="<?= $link('mlm/school/documents') ?>">School Documents</a>
                        <nav class="d-flex flex-wrap gap-2" aria-label="School management">
                            <?php foreach ([
                                'students' => 'Students',
                                'student-courses' => 'Admissions',
                                'batches' => 'Batches',
                                'subjects' => 'Subjects',
                                'fee-collection' => 'Fee collection',
                                'receipts' => 'Receipts',
                                'fee-calendar' => 'Fee calendar',
                                'certificates' => 'Certificates',
                            ] as $schoolPage => $schoolLabel): ?>
                                <a class="btn btn-outline-primary" href="<?= $link('mlm/modules/lms/' . $schoolPage) ?>"><?= esc($schoolLabel) ?></a>
                            <?php endforeach ?>
                        </nav>
                    </section>
                <?php endif ?>
                <?php if ($schoolSummary !== null): ?>
                    <?= view('mlm/school/dashboard', compact('schoolSummary')) ?>
                <?php endif ?>
                <?php if ($module === 'setup'): ?>
                    <section class="setup-dashboard-summary card radius-15" aria-label="Setup record summary">
                        <div class="setup-summary-list">
                            <?php foreach ($metrics as $metric => $count): ?>
                                <div class="setup-summary-row"><span><?= esc($metric) ?></span><strong><?= (int) $count ?></strong></div>
                            <?php endforeach ?>
                        </div>
                    </section>
                    <?php if ($dashboardBars !== []): ?>
                        <section class="setup-activity-list card radius-15" aria-label="Setup records by section">
                            <h2>Setup records</h2>
                            <?php foreach ($dashboardBars as $bar): ?>
                                <?php if (! empty($bar['url'])): ?><a class="setup-activity-row" href="<?= esc($bar['url'], 'attr') ?>"><span><?= esc($bar['label']) ?></span><strong><?= (int) $bar['count'] ?></strong><span aria-hidden="true">›</span></a>
                                <?php else: ?><div class="setup-activity-row"><span><?= esc($bar['label']) ?></span><strong><?= (int) $bar['count'] ?></strong></div><?php endif ?>
                            <?php endforeach ?>
                        </section>
                    <?php endif ?>
                <?php else: ?>
                    <?= view('mlm/shared/syndash_cards', compact('metrics')) ?>
                    <?php if ($dashboardBars !== []): ?>
                        <?php $dashboardPeak = max(1, ...array_column($dashboardBars, 'count')); $moduleColor = config('MlmModules')->colors()[$label] ?? '#6335b4'; ?>
                        <section class="home-module-chart company-dashboard-chart" style="--module-color:<?= esc($moduleColor, 'attr') ?>" aria-labelledby="activity-by-category">
                            <div class="home-module-chart-heading"><strong id="activity-by-category">Activity by Category</strong><span><?= array_sum(array_column($dashboardBars, 'count')) ?> total records</span></div>
                            <div class="home-module-chart-rows">
                                <?php foreach ($dashboardBars as $bar): ?>
                                    <?php $barMarkup = '<span class="home-module-chart-label">' . esc($bar['label']) . '</span><span class="home-module-chart-track"><span style="width:' . (int) round($bar['count'] * 100 / $dashboardPeak) . '%"></span></span><strong>' . (int) $bar['count'] . '</strong>'; ?>
                                    <?php if (! empty($bar['url'])): ?><a class="home-module-chart-row" href="<?= esc($bar['url'], 'attr') ?>"><?= $barMarkup ?></a>
                                    <?php else: ?><div class="home-module-chart-row"><?= $barMarkup ?></div><?php endif ?>
                                <?php endforeach ?>
                            </div>
                        </section>
                    <?php endif ?>
                <?php endif ?>
            <?php elseif ($showList && ($calendarTab === null || $calendarTab === 'records')): ?>
                <?php if (! $receiptPage): ?><?= view('mlm/shared/record_tabs', ['listUrl' => $calendarTab === null ? site_url($path) : site_url($path) . '?calendar_tab=records', 'viewParam' => 'records', 'selectedView' => $filters['records']]) ?><?php endif ?>
                <form method="get" action="<?= $link($path) ?>" class="card radius-15 p-3<?= $receiptPage ? ' receipt-filter-card' : '' ?>" aria-label="Record filters">
                    <?php if ($calendarTab !== null): ?><input type="hidden" name="calendar_tab" value="records"><?php endif ?>
                    <div class="row align-items-end">
                        <?= view('mlm/school/record_filters', ['options' => $schoolFilterOptions, 'filters' => $filters]) ?>
                        <?php if ($receiptPage): ?>
                            <div class="col-md receipt-search-column"><label class="receipt-filter-label">Search<input type="search" name="q" maxlength="120" value="<?= esc($filters['q'], 'attr') ?>" placeholder="Search by receipt no., student name or mobile..."></label></div>
                            <div class="col-md"><label class="receipt-filter-label"><?= $schoolPage !== null ? 'Class' : 'Course' ?><select name="course"><option value=""><?= $schoolPage !== null ? 'All classes' : 'All courses' ?></option>
                                <?php foreach ($lmsCourses as $course): ?><option value="<?= esc($course, 'attr') ?>" <?= $filters['course'] === $course ? 'selected' : '' ?>><?= esc($course) ?></option><?php endforeach ?>
                            </select></label></div>
                            <div class="col-md"><label class="receipt-filter-label">Payment Mode<select name="payment_mode"><option value="">All Payment Modes</option>
                                <?php foreach ($receiptPaymentModes as $mode): ?><option value="<?= esc($mode, 'attr') ?>" <?= $filters['payment_mode'] === $mode ? 'selected' : '' ?>><?= esc($mode) ?></option><?php endforeach ?>
                            </select></label></div>
                            <div class="col-md"><label class="receipt-filter-label">Status<select name="status"><option value="">All Status</option>
                                <?php foreach ($statuses as $key => $name): ?><option value="<?= esc($key, 'attr') ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= esc($name) ?></option><?php endforeach ?>
                            </select></label></div>
                            <div class="col-md-auto mb-3"><button class="btn btn-primary"><span aria-hidden="true">⌕</span> Search</button> <a class="btn btn-outline-secondary" href="<?= $link($path) ?>">↻ Reset</a></div>
                        <?php else: ?>
                        <div class="col-md search-column"><label>Search<input type="search" name="q" maxlength="120" value="<?= esc($filters['q'], 'attr') ?>"></label></div>
                        <div class="col-md"><label>Status<select name="status"><option value="">All statuses</option>
                            <?php foreach ($statuses as $key => $name): ?><option value="<?= $key ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= esc($name) ?></option><?php endforeach ?>
                        </select></label></div>
                        <div class="col-md"><label>Records<select name="records">
                            <?php foreach (['' => 'Current', 'archived' => 'Archived', 'all' => 'All'] as $key => $name): ?><option value="<?= $key ?>" <?= $filters['records'] === $key ? 'selected' : '' ?>><?= $name ?></option><?php endforeach ?>
                        </select></label></div>
                        <?php if (! $topicsPage): ?><div class="col-md"><label>Per page<select name="page_size"><option value="50" <?= $pageSize === 50 ? 'selected' : '' ?>>50</option><option value="100" <?= $pageSize === 100 ? 'selected' : '' ?>>100</option></select></label></div><?php endif ?>
                        <div class="col-md-auto mb-3"><button class="btn btn-primary">Filter</button> <a class="btn btn-outline-secondary" href="<?= $link($path) ?><?= $calendarTab === null ? '' : '?calendar_tab=records' ?>">Clear</a></div>
                        <?php endif ?>
                    </div>
                </form>
            <?php endif ?>
            <?php if ($userSummary !== null): ?>
                <section class="card radius-15 hrms-summary" aria-labelledby="hrms-user-summary">
                    <div class="card-body">
                        <h2 id="hrms-user-summary" class="d-flex align-items-center gap-2 mb-3"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'HRMS']) ?> User Summary</h2>
                        <div class="table-responsive">
                            <table class="directory">
                                <thead><tr><th scope="col">Role name</th><th scope="col">Active</th><th scope="col">Inactive</th><th scope="col">Total</th></tr></thead>
                                <tbody>
                                    <?php foreach ($userSummary as $role): ?>
                                        <tr><th scope="row"><?= esc($role['role_name']) ?></th><td><?= (int) $role['active'] ?></td>
                                            <td><?= (int) $role['inactive'] ?></td><td><?= (int) $role['total'] ?></td></tr>
                                    <?php endforeach ?>
                                </tbody>
                                <tfoot><tr><th scope="row">Total</th>
                                    <?php foreach (['active', 'inactive', 'total'] as $key): ?><td><?= array_sum(array_column($userSummary, $key)) ?></td><?php endforeach ?>
                                </tr></tfoot>
                            </table>
                        </div>
                    </div>
                </section>
            <?php elseif ($showList && $calendarDues !== null): ?>
                <?= view('mlm/school/calendar_dues', compact('calendarDues', 'calendarTab')) ?>
            <?php elseif ($showList && $topicsPage): ?>
                <?= view('mlm/shared/topic_roadmap', compact('topicRoadmap', 'path', 'filters')) ?>
            <?php elseif ($showList && ! $certificatePage): ?>
            <section class="card radius-15">
                <?php if ($receiptPage): ?>
                    <?= view('mlm/school/receipt_roster', compact('rows', 'path', 'page', 'pageSize', 'totalRecords', 'filters', 'lmsStudents', 'company')) ?>
                <?php else: ?>
                <div class="card-header"><h2><?= $type === null ? 'Recent records' : 'Records' ?></h2></div>
                    <div class="table-responsive">
                        <table class="directory<?= $enrolmentPage ? ' enrolment-directory' : '' ?><?= $receiptPage ? ' receipt-directory' : '' ?>">
                        <thead><tr><th scope="col"><?= $receiptPage ? 'Receipt' : ($certificatePage || $enrolmentPage ? 'Student' : 'Name') ?></th>
                            <?php if ($enrolmentPage): ?><th scope="col">Father’s name</th><?php endif ?>
                            <?php if ($type === null): ?><th scope="col">Record type</th><?php endif ?>
                            <?php foreach ($listFields as [$name]): ?><th scope="col"><?= esc($name) ?></th><?php endforeach ?>
                            <?php if ($schoolBusList): ?><th scope="col">Students</th><?php endif ?>
                            <?php if (in_array($schoolPage, ['students', 'admissions'], true)): ?><th scope="col">Fees and transport</th><?php endif ?>
                            <th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <tr><td>
                                    <?php if ($enrolmentPage): ?>
                                        <?php
                                        $studentKey = (string) ($row['field_student'] ?? '');
                                        $student = $studentsByCode[$studentKey] ?? (($studentNameCounts[$studentKey] ?? 0) === 1 ? $studentsByName[$studentKey] : []);
                                        ?>
                                        <a href="<?= esc(site_url($path) . '?view=' . (int) $row['id'], 'attr') ?>"><?= esc($student['title'] ?? ($studentKey ?: 'Student not assigned')) ?></a>
                                    <?php elseif ($receiptPage): ?>
                                        <a href="<?= esc(site_url($path) . '?view=' . (int) $row['id'] . ($row['archived'] ? '&records=archived' : ''), 'attr') ?>"><?= esc(($row['field_receipt_number'] ?? '') ?: $row['title']) ?></a>
                                    <?php elseif ($certificatePage || $feePage): ?>
                                        <a href="<?= esc(site_url($path) . '?view=' . (int) $row['id'], 'attr') ?>"><?= esc($row['title']) ?></a>
                                    <?php else: ?><?= esc($row['title']) ?><?php endif ?>
                                </td>
                                    <?php if ($enrolmentPage): ?><td><?= esc(($student['field_father_s_name'] ?? '') ?: '—') ?></td><?php endif ?>
                                    <?php if ($type === null): ?><td><?= esc($types[$row['record_type']][0] ?? $row['record_type']) ?></td><?php endif ?>
                                    <?php foreach ($listFields as [, $format, $column]): ?>
                                        <td><?php if ($column === 'field_payment_status'): ?>
                                            <?php $payment = $paymentLabel($row[$column]); ?>
                                            <?php $tone = $paymentStatuses[$payment] ?? null; ?>
                                            <span class="record-status company-status-payments-<?= $tone ?? 'neutral' ?>"><?= esc($statusSettings['payments'][$tone]['label'] ?? ($payment ?: 'Not set')) ?></span>
                                        <?php else: ?>
                                            <?= esc($receiptPage && $format === 'date' ? \App\Models\Mlm\MlmOperations::orderDate((string) ($row[$column] ?? '')) : $displayField($row, $column, $format)) ?>
                                        <?php endif ?></td>
                                    <?php endforeach ?>
                                    <?php if ($schoolBusList): ?>
                                        <?php $passengers = $schoolBusStudents[$row['id']] ?? []; $rosterUrl = site_url($path) . '?' . http_build_query(['view' => (int) $row['id']] + array_filter(array_intersect_key($filters, array_flip(['school_class', 'school_section'])))); ?>
                                        <td>
                                            <a class="fw-semibold text-nowrap" href="<?= esc($rosterUrl, 'attr') ?>"><?= count($passengers) ?> students</a>
                                            <?php foreach (array_slice($passengers, 0, 2, true) as $studentId => $studentName): ?>
                                                <a class="d-block small" href="<?= esc($rosterUrl . '&student=' . (int) $studentId, 'attr') ?>"><?= esc($studentName) ?></a>
                                            <?php endforeach ?>
                                            <?php if (count($passengers) > 2): ?><a class="small" href="<?= esc($rosterUrl, 'attr') ?>">View all</a><?php endif ?>
                                        </td>
                                    <?php endif ?>
                                    <?php if (isset($schoolStudentOverview[$row['id']])): ?>
                                        <td class="school-student-summary"><?= view('mlm/school/student_overview', ['overview' => $schoolStudentOverview[$row['id']], 'compact' => true]) ?></td>
                                    <?php endif ?>
                                    <?php if ($module === 'school' && $type === 'transport-assignments'): ?>
                                        <?php
                                        $busFee = (int) round((float) ($row['field_bus_fee'] ?? 0) * 100);
                                        $busPaid = (int) round((float) ($row['field_bus_fee_paid'] ?? 0) * 100);
                                        [$busLabel, $busTone] = \Config\MlmModules::schoolFeeStatus($busFee, $busPaid, $row['field_bus_fee_due_date'] ?? null);
                                        ?>
                                    <?php endif ?>
                                    <?php $recordStatus = $row['custom_status'] ?? $row['record_status']; $feeStatus = $feeRecordStatuses[(int) $row['id']] ?? null; $enrolmentStatus = $enrolmentStatuses[(int) $row['id']] ?? null; ?>
                                    <?php $displayEnrolmentStatus = $enrolmentStatus ?: $recordStatus; $displayEnrolmentLabel = $statuses[$displayEnrolmentStatus] ?? ucfirst(str_replace('_', ' ', $displayEnrolmentStatus)); ?>
                                    <td><span class="record-status <?= $feeStatus === 'Fully paid' || in_array($displayEnrolmentStatus, ['completed', 'fully_paid'], true) ? 'status-paid' : ($feeStatus === 'EMI pending' || in_array($displayEnrolmentStatus, ['working', 'pending'], true) ? 'status-pending' : 'company-status-records-' . esc($displayEnrolmentStatus, 'attr')) ?>"><?= esc($feeStatus ?: $displayEnrolmentLabel) ?></span><?= $row['archived'] ? ' · Archived' : '' ?><?php if ($module === 'school' && $type === 'transport-assignments'): ?>
                                            <small><span class="record-status status-<?= esc($busTone, 'attr') ?>"><?= esc($busLabel) ?></span></small>
                                        <?php endif ?></td>
                                    <td><div class="record-list-actions">
                                        <?php $recordUrl = site_url($schoolPage !== null ? $path : $base . '/' . $row['record_type']); $viewSuffix = $filters['records'] === 'archived' ? '&records=archived' : ''; ?>
                                        <?php if ($module === 'lms' && $type === 'student-courses' && ! $row['archived']): ?>
                                            <a class="btn btn-sm btn-outline-primary" href="<?= esc($recordUrl . '?view=' . (int) $row['id'], 'attr') ?>">View fees</a>
                                        <?php endif ?>
                                        <?php if ($module === 'lms' && $type === 'receipts' && ! $row['archived']): ?>
                                            <span class="receipt-action-buttons">
                                                <a class="btn btn-sm btn-success receipt-action" title="WhatsApp receipt" aria-label="WhatsApp receipt" href="<?= esc($recordUrl . '?view=' . (int) $row['id'] . '#receipt-whatsapp', 'attr') ?>"><span aria-hidden="true">◉</span> <b>(<?= (int) ($row['whatsapp_send_count'] ?? 0) ?>)</b></a>
                                                <button type="button" class="btn btn-sm btn-outline-secondary receipt-action" disabled title="Mail disabled" aria-label="Mail disabled"><span aria-hidden="true">✉</span></button>
                                            </span>
                                        <?php endif ?>
                                        <?php if ($certificatePage && ! $row['archived']): ?>
                                            <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="<?= $link('mlm/certificates/' . (int) $row['id'] . '/preview') ?>">Preview PDF</a>
                                        <?php endif ?>
                                        <?php if ($certificatePage && ! $row['archived'] && $row['record_status'] === 'completed'): ?>
                                            <a class="btn btn-sm btn-primary" href="<?= $link('mlm/certificates/' . (int) $row['id'] . '/pdf') ?>">Generate certificate</a>
                                        <?php endif ?>
                                        <?= view('mlm/shared/action_icon', ['kind' => 'details', 'url' => $recordUrl . '?view=' . (int) $row['id'] . $viewSuffix]) ?>
                                        <?php $issuedFeeRecord = $module === 'lms' && (! empty($row['payment_id']) || ! empty($row['enrolment_id'])); ?>
                                        <?php if (! $issuedFeeRecord && $recordActions['edit']): ?>
                                            <?= view('mlm/shared/action_icon', ['kind' => 'edit', 'url' => $recordUrl . '?edit=' . (int) $row['id'] . $viewSuffix]) ?>
                                        <?php endif ?>
                                        <?php if ($type !== null && ! $issuedFeeRecord && $recordActions['delete']): ?>
                                            <form method="post" action="<?= $link($path) ?>">
                                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                <?php foreach ($filters as $filterKey => $filterValue): ?><input type="hidden" name="<?= esc($filterKey, 'attr') ?>" value="<?= esc($filterValue, 'attr') ?>"><?php endforeach ?>
                                                <input type="hidden" name="page" value="<?= (int) $page ?>"><input type="hidden" name="page_size" value="<?= (int) $pageSize ?>">
                                                <?= view('mlm/shared/action_icon', ['kind' => $row['archived'] ? 'restore' : 'archive']) ?>
                                                <?php if ($row['archived'] && $filters['records'] === 'archived'): ?><?= view('mlm/shared/action_icon', ['kind' => 'delete']) ?><?php endif ?>
                                            </form>
                                        <?php endif ?>
                                    </div></td>
                                </tr>
                            <?php endforeach ?>
                            <?php if ($rows === []): ?>
                                <tr><td colspan="<?= count($listFields) + ($type === null || $enrolmentPage ? 4 : 3) + (int) $schoolBusList + (int) in_array($schoolPage, ['students', 'admissions'], true) ?>">
                                    <?php if ($module === 'lms' && $filters['records'] === '' && $filters['q'] === '' && $filters['status'] === ''): ?>
                                        <?php [$message, $target, $action] = match ($type) {
                                            'student-courses' => ['No student admissions have been recorded.', 'students', 'Open Students'],
                                            'fee-collection', 'receipts' => ['Record a full payment or EMI from a student admission to create a receipt here.', 'student-courses', 'Open Student Courses'],
                                            'fee-calendar' => ['No due dates have been scheduled.', 'fee-calendar?mode=add', 'Add due date'],
                                            'batches' => ['No batches are scheduled.', 'batches?mode=add', 'Add batch'],
                                            'subjects' => ['No subjects are linked to courses yet.', 'subjects?mode=add', 'Add subject'],
                                            'topics' => ['No topics are linked to subjects yet.', 'topics?mode=add', 'Add topic'],
                                            default => ['No current records.', null, ''],
                                        }; ?>
                                        <?= esc($message) ?>
                                        <?php if ($target !== null): ?>
                                            <?php [$route, $query] = array_pad(explode('?', $target, 2), 2, ''); ?>
                                            <a class="ms-2" href="<?= esc(site_url('mlm/modules/lms/' . $route) . ($query ? '?' . $query : ''), 'attr') ?>"><?= esc($action) ?></a>
                                        <?php endif ?>
                                    <?php else: ?>
                                        <?= $filters['records'] === 'archived' ? 'No matching records in the bin.' : 'No matching records.' ?>
                                    <?php endif ?>
                                </td></tr>
                            <?php endif ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($type !== null && $totalRecords > 0): ?>
                    <?php $totalPages = (int) ceil($totalRecords / $pageSize); $paginationQuery = $_GET; unset($paginationQuery['page']); ?>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
                        <span class="muted">Total records: <strong><?= (int) $totalRecords ?></strong></span>
                        <?php if ($totalPages > 1): ?><nav aria-label="Records pages"><div class="d-flex gap-1 flex-wrap">
                            <?php if ($page > 1): ?><?php $paginationQuery['page'] = $page - 1; ?><a class="btn btn-sm btn-outline-secondary" href="<?= esc(site_url($path) . '?' . http_build_query($paginationQuery), 'attr') ?>">Previous</a><?php endif ?>
                            <?php for ($number = 1; $number <= $totalPages; $number++): ?><?php $paginationQuery['page'] = $number; ?><a class="btn btn-sm <?= $number === $page ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= esc(site_url($path) . '?' . http_build_query($paginationQuery), 'attr') ?>"><?= $number ?></a><?php endfor ?>
                            <?php if ($page < $totalPages): ?><?php $paginationQuery['page'] = $page + 1; ?><a class="btn btn-sm btn-outline-secondary" href="<?= esc(site_url($path) . '?' . http_build_query($paginationQuery), 'attr') ?>">Next</a><?php endif ?>
                        </div></nav><?php endif ?>
                    </div>
                <?php endif ?>
                <?php endif ?>
            </section>
            <?php endif ?>
            <?php if ($feeListScreen): ?>
                <section class="card p-4 record-detail-card">
                    <p class="mb-2 fw-semibold"><?= esc($detail['title']) ?></p>
                    <?php if ($feeScreen === 'schedule'): ?>
                        <?= view('mlm/shared/emi_schedule', ['schedule' => $feeSummary['schedule'] ?? $emiSchedule, 'detailUrl' => $feeDetailUrl]) ?>
                    <?php else: ?>
                        <?= view('mlm/shared/payment_history', ['payments' => $feeSummary['payments'] ?? ($emiHistory ?: [$detail]), 'detailUrl' => $feeDetailUrl, 'statuses' => $statuses]) ?>
                    <?php endif ?>
                </section>
            <?php elseif ($schoolBusRoster !== null): ?>
                <?= view('mlm/school/bus_roster', [
                    'route' => $detail, 'roster' => $schoolBusRoster, 'canAssign' => $schoolCanAssign,
                    'singleStudent' => $schoolBusStudentView, 'canEdit' => $recordActions['edit'],
                    'schoolFilterOptions' => $schoolFilterOptions, 'filters' => $filters,
                ]) ?>
            <?php elseif ($detail !== null): ?>
                <section class="card radius-15 p-4 record-detail-card">
                    <?php if (! $certificateDetail): ?><h2 class="mb-3"><?= esc($detail['title']) ?></h2><?php endif ?>
                    <?php if ($feeSummary !== null): ?>
                        <?php if (($feeSummary['installments'] ?? 0) > 0): ?>
                            <div class="mb-3"><strong>Fee status:</strong>
                                <span class="record-status <?= $feeSummary['balance'] === 0 ? 'status-paid' : 'status-pending' ?>">
                                    <?= esc($feeSummary['status']) ?> · EMI <?= (int) $feeSummary['paid_installments'] ?>/<?= (int) $feeSummary['installments'] ?> paid
                                </span>
                            </div>
                        <?php endif ?>
                        <?= view('mlm/school/student_fee_payment', compact('detail', 'feeSummary', 'feeDetailUrl')) ?>
                    <?php endif ?>
                    <?php if ($module === 'lms' && $type === 'receipts'): ?>
                        <?= view('mlm/school/receipt_whatsapp', compact('detail', 'receiptContact', 'receiptSchoolDetails', 'company')) ?>
                    <?php endif ?>
                    <?php if ($schoolTeacherSchedule !== null): ?>
                        <section class="border rounded p-3 mb-3">
                            <h3 class="h5 mb-3">Teaching schedule</h3>
                            <div class="table-responsive"><table class="directory">
                                <thead><tr><th scope="col">Class</th><th scope="col">Section</th><th scope="col">Subject</th><th scope="col">Day</th><th scope="col">Time</th></tr></thead>
                                <tbody>
                                    <?php foreach ($schoolTeacherSchedule as $lesson): ?>
                                        <tr><td><?= esc($lesson['class']) ?></td><td><?= esc($lesson['field_section']) ?></td>
                                            <td><?= esc($lesson['field_subject']) ?></td><td><?= esc($lesson['weekday']) ?></td>
                                            <td><?= esc(substr((string) $lesson['field_start_time'], 0, 5) . '–' . substr((string) $lesson['field_end_time'], 0, 5)) ?></td></tr>
                                    <?php endforeach ?>
                                    <?php if ($schoolTeacherSchedule === []): ?><tr><td colspan="5">No timetable entries for this teacher.</td></tr><?php endif ?>
                                </tbody>
                            </table></div>
                        </section>
                    <?php endif ?>
                    <?php if (isset($schoolStudentOverview[$detail['id']])): ?>
                        <?= view('mlm/school/student_overview', ['overview' => $schoolStudentOverview[$detail['id']], 'compact' => false]) ?>
                    <?php endif ?>
                    <?php if ($schoolPage === 'students' && empty($detail['archived'])): ?>
                        <a class="btn btn-outline-primary mb-3" href="<?= esc(site_url('mlm/school/documents') . '?student=' . (int) $detail['id'], 'attr') ?>">Student Documents</a>
                    <?php endif ?>
                    <?php if ($certificatePage): ?>
                        <?= view('mlm/lms/certificate_detail_header', compact('detail', 'studentDetails', 'certificateDesign', 'statuses', 'account')) ?>
                    <?php endif ?>
                    <?php if ($certificateDetail): ?>
                        <?= view('mlm/lms/certificate_information', compact('detail', 'fields', 'displayField', 'statuses', 'availableStatuses')) ?>
                    <?php elseif ($feePage || $enrolmentPage): ?>
                        <div class="module-editor-fields record-detail-fields fee-detail-grid">
                            <label>Status<input type="text" readonly value="<?= esc(($statuses[$detail['custom_status'] ?? $detail['record_status']] ?? $detail['record_status']) . ($detail['archived'] ? ' · Archived' : ''), 'attr') ?>"></label>
                            <?php foreach ($fields as [$name, $format, $column]): ?>
                                <?php $value = $displayField($detail, $column, $format); ?>
                                <?php if ($format === 'date' && $value !== ''): ?>
                                    <?php $value = \App\Models\Mlm\MlmOperations::orderDate($value); ?>
                                <?php endif ?>
                                <label<?= $format === 'textarea' ? ' class="module-editor-wide"' : '' ?>><?= esc($name) ?>
                                    <?php if ($format === 'textarea'): ?>
                                        <textarea class="form-control" readonly rows="2"><?= esc($value) ?></textarea>
                                    <?php else: ?>
                                        <input type="text" readonly value="<?= esc($value, 'attr') ?>" placeholder="—">
                                    <?php endif ?>
                                </label>
                            <?php endforeach ?>
                        </div>
                        <?php if ($feePage && ! $detail['archived']): ?>
                            <h3 class="h6 mt-4 pt-3 border-top" id="payment-details-heading">Edit payment details</h3>
                            <form method="post" class="module-editor-fields fee-detail-grid mt-3" aria-labelledby="payment-details-heading" action="<?= $link('mlm/fees/' . (int) $detail['id'] . '/notes') ?>">
                                <?= csrf_field() ?>
                                <label>Payment mode<select name="payment_mode">
                                    <?php foreach (['Full payment', 'EMI'] as $mode): ?><option value="<?= $mode ?>" <?= ($detail['field_payment_mode'] ?? '') === $mode ? 'selected' : '' ?>><?= $mode ?></option><?php endforeach ?>
                                </select></label>
                                <label><?= $schoolPage !== null ? 'Class' : 'Course' ?><input name="payment_course" value="<?= esc($detail['field_course'] ?? '', 'attr') ?>" required></label>
                                <?php if ($detail['field_payment_mode'] === 'EMI'): ?>
                                    <label>EMI due date<input type="date" name="payment_due_date" value="<?= esc(old('payment_due_date', $detail['field_due_date'] ?? ''), 'attr') ?>"></label>
                                <?php endif ?>
                                <label class="module-editor-wide">Payment notes <span class="muted">(optional)</span><textarea class="form-control" name="payment_notes" maxlength="1000" rows="2" placeholder="Installment number or receipt reference"><?= esc(old('payment_notes', $detail['field_notes'] ?? '')) ?></textarea></label>
                                <div><button class="btn btn-outline-primary">Save payment details</button></div>
                            </form>
                        <?php endif ?>
                        <?php if ($feePage): ?><div class="d-flex flex-wrap gap-2 mt-3">
                            <?php if ($detail['field_payment_mode'] === 'EMI'): ?><a class="btn btn-outline-primary" href="<?= esc($feeDetailUrl . '&fee_screen=schedule', 'attr') ?>">EMI Schedule</a><?php endif ?>
                            <a class="btn btn-outline-primary" href="<?= esc($feeDetailUrl . '&fee_screen=history', 'attr') ?>">Payment History</a>
                        </div><?php endif ?>
                    <?php elseif (! $receiptPage): ?>
                    <dl class="record-fields module-editor-fields record-detail-fields">
                        <div><dt>Status</dt><dd><?= esc($statuses[$detail['custom_status'] ?? $detail['record_status']] ?? $statuses[$detail['record_status']]) ?><?= $detail['archived'] ? ' · Archived' : '' ?></dd></div>
                        <?php foreach ($fields as [$name, $format, $column]): ?>
                            <?php $value = $displayField($detail, $column, $format);
                            if ($column === 'field_payment_status') {
                                $value = $paymentLabel($value);
                                $value = $statusSettings['payments'][$paymentStatuses[$value] ?? '']['label'] ?? $value;
                            } ?>
                            <div<?= $format === 'textarea' ? ' class="module-editor-wide"' : '' ?>><dt><?= esc($name) ?></dt><dd><?= nl2br(esc($value === '' ? '—' : $value)) ?></dd></div>
                        <?php endforeach ?>
                    </dl>
                    <?php endif ?>
                    <?php if ($module === 'lms' && $type === 'students'): ?>
                        <?= view('mlm/lms/student_course_overview', compact('detail', 'studentRecords')) ?>
                    <?php elseif ($certificateDetail): ?>
                        <div class="certificate-related-heading"><span><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'courses']) ?></span><h3>Student Courses and Fees</h3></div>
                        <div class="certificate-related-grid">
                        <?php foreach (['student-courses', 'fee-collection', 'fee-calendar', 'receipts'] as $category): ?>
                            <?php $entries = $studentRecords[$category] ?? []; ?>
                            <section class="certificate-related-card">
                                <h4><?= view('mlm/shared/icons/workspace_icon', ['iconName' => $category]) ?><?= esc($types[$category][0]) ?></h4>
                                <?php if ($entries === []): ?><p class="muted">No matching records.</p><?php else: ?>
                                <ul class="certificate-related-list">
                                    <?php foreach ($entries as $entry): ?>
                                        <?php
                                            $entryUrl = site_url('mlm/modules/lms/' . $category) . '?view=' . (int) $entry['id'];
                                            $entryTitle = $category === 'receipts'
                                                ? (($entry['field_receipt_number'] ?? '') ?: $entry['title'])
                                                : (($entry['field_course'] ?? '') ?: $entry['title']);
                                            $entryDate = $entry['field_payment_date'] ?? $entry['field_due_date'] ?? $entry['field_enrolment_date'] ?? null;
                                            $entryStatus = $category === 'receipts'
                                                ? (empty($entry['sent_at']) ? 'Pending' : 'Sent')
                                                : (string) ($entry['field_payment_status'] ?? '');
                                            $entryStatusTone = in_array(strtolower($entryStatus), ['paid', 'completed', 'sent'], true) ? 'is-paid' : 'is-pending';
                                        ?>
                                        <li class="certificate-related-row">
                                            <div class="certificate-related-copy">
                                                <a class="certificate-related-title" href="<?= esc($entryUrl, 'attr') ?>"><?= esc($entryTitle) ?></a>
                                                <div class="certificate-related-meta">
                                                    <?php if (($entry['field_amount'] ?? null) !== null): ?><span>₹<?= esc($entry['field_amount']) ?></span><?php endif ?>
                                                    <?php if (($entry['field_payment_mode'] ?? '') !== ''): ?><span><?= esc($entry['field_payment_mode']) ?></span><?php endif ?>
                                                    <?php if ($entryStatus !== ''): ?><span class="certificate-related-status <?= $entryStatusTone ?>"><?= esc($entryStatus) ?></span><?php endif ?>
                                                    <?php if ($entryDate !== null): ?><span><?= esc(\App\Models\Mlm\MlmOperations::orderDate($entryDate)) ?></span><?php endif ?>
                                                </div>
                                            </div>
                                            <a class="certificate-related-action" href="<?= esc($entryUrl, 'attr') ?>" aria-label="View <?= esc($entryTitle, 'attr') ?>">View</a>
                                        </li>
                                    <?php endforeach ?>
                                </ul>
                                <?php endif ?>
                            </section>
                        <?php endforeach ?>
                        </div>
                    <?php endif ?>
                    <?php if ($enrolmentPage): ?>
                        <div class="enrolment-detail-actions" aria-label="Student course actions">
                            <?php if (! $detail['archived']): ?>
                                <a class="btn btn-outline-primary" href="<?= $link('mlm/modules/lms/certificates') ?>?mode=add&amp;admission=<?= (int) $detail['id'] ?>">Create certificate from admission</a>
                            <?php endif ?>
                            <?php if (($feeSummary['installments'] ?? 0) > 0): ?><a class="btn btn-outline-primary" href="<?= esc($feeDetailUrl . '&fee_screen=schedule', 'attr') ?>">EMI schedule</a><?php endif ?>
                            <a class="btn btn-outline-primary" href="<?= esc($feeDetailUrl . '&fee_screen=history', 'attr') ?>">Payment history</a>
                            <?php if (! $certificatePage && ($module !== 'lms' || (empty($detail['payment_id']) && empty($detail['enrolment_id'])))): ?>
                                <?= view('mlm/shared/action_icon', ['kind' => 'edit', 'url' => site_url($path) . '?edit=' . (int) $detail['id'] . ($filters['records'] === 'archived' ? '&records=archived' : '')]) ?>
                            <?php endif ?>
                        </div>
                    <?php elseif ($recordActions['edit'] && ! $certificatePage && ($module !== 'lms' || (empty($detail['payment_id']) && empty($detail['enrolment_id'])))): ?>
                        <div><?= view('mlm/shared/action_icon', ['kind' => 'edit', 'url' => site_url($path) . '?edit=' . (int) $detail['id'] . ($filters['records'] === 'archived' ? '&records=archived' : '')]) ?></div>
                    <?php endif ?>
                </section>
            <?php endif ?>
            <?php if ($showForm && $certificatePage && $editing === null && ! $admissionLinked): ?>
                <section class="card p-4 certificate-generate-card">
                    <p class="muted mb-0">Select a saved admission. Student and course details will fill automatically.</p>
                    <form action="<?= $link($path) ?>" method="get" class="certificate-admission-picker">
                        <input type="hidden" name="mode" value="add">
                        <label>Student admission *
                            <select name="admission" required>
                                <option value="">Select student and course admission</option>
                                <?php foreach ($certificateRoster as $rosterRow): ?>
                                    <?php if ($rosterRow['admission_id'] === null || $rosterRow['certificates'] !== []) { continue; } ?>
                                    <option value="<?= (int) $rosterRow['admission_id'] ?>" <?= (string) service('request')->getGet('admission') === (string) $rosterRow['admission_id'] ? 'selected' : '' ?>><?= esc($rosterRow['student']['title'] . ' · ' . $rosterRow['admission_number'] . ' · ' . $rosterRow['course']) ?></option>
                                <?php endforeach ?>
                            </select>
                        </label>
                        <?php $hasCertificateAdmission = array_filter($certificateRoster, static fn ($row) => $row['admission_id'] !== null && $row['certificates'] === []) !== []; ?>
                        <?php if ($hasCertificateAdmission): ?><button class="btn btn-primary" type="submit">Continue</button>
                        <?php else: ?><p class="muted">No student admissions are ready for a certificate yet. Save the course, joining date and end date in Student Courses first.</p><a class="btn btn-outline-primary" href="<?= $link('mlm/modules/lms/student-courses') ?>">Open Student Courses</a><?php endif ?>
                    </form>
                </section>
            <?php elseif ($showForm && $certificatePage && $editing === null && $admissionLinked): ?>
                <section id="record-form" class="card radius-15 p-4 certificate-generate-card">
                    <form action="<?= $link($path) ?>" method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="certificate_generate" value="1">
                        <input type="hidden" name="admission" value="<?= (int) $certificateSnapshot['enrolment_id'] ?>">
                        <input type="hidden" name="title" value="<?= esc($certificateSnapshot['title'], 'attr') ?>">
                        <div class="certificate-form-section">
                            <h2><span><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'profile']) ?></span>Student &amp; Course Details</h2>
                            <p class="muted">These values are copied from the selected admission. Edit them in Student Courses.</p>
                            <div class="certificate-form-grid">
                                <?php if (! empty($certificateSnapshot['student_photo'])): ?>
                                    <div class="certificate-form-student-photo"><img alt="<?= esc($certificateSnapshot['title'], 'attr') ?>" src="data:image/webp;base64,<?= base64_encode($certificateSnapshot['student_photo']) ?>"></div>
                                <?php else: ?>
                                    <div class="certificate-form-student-photo is-empty"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'profile']) ?><small>Add the student photo in LMS → Students.</small></div>
                                <?php endif ?>
                                <label>Student
                                    <input type="text" value="<?= esc($certificateSnapshot['title'], 'attr') ?>" readonly>
                                </label>
                                <?php foreach ($fields as [$name, $format, $column]): ?>
                                    <?php
                                    if (($formRules[$column] ?? 'optional') === 'hidden'
                                        || ! in_array($column, ['field_admission_number', 'field_course', 'field_duration_months', 'field_joining_date', 'field_enrolment_date', 'field_end_date'], true)) {
                                        continue;
                                    }
                                    $fieldLabel = match ($column) {
                                        'field_enrolment_date' => 'Joining Date',
                                        'field_duration_months' => 'Duration (Months)',
                                        default => $name,
                                    };
                                    $fieldDisplay = $displayField($certificateSnapshot, $column, $format) ?: '—';
                                    ?>
                                    <?php if ($column === 'field_course'): ?>
                                        <?php $selectedCourses = $certificateSnapshot['certificate_courses'] ?? array_filter(explode(' + ', $fieldDisplay)); ?>
                                        <label><?= esc($fieldLabel) ?><select disabled<?= count($selectedCourses) > 1 ? ' multiple size="' . min(4, count($selectedCourses)) . '"' : '' ?>>
                                            <?php foreach ($selectedCourses as $courseOption): ?><option value="<?= esc($courseOption, 'attr') ?>" selected><?= esc($courseOption) ?></option><?php endforeach ?>
                                        </select></label>
                                    <?php else: ?>
                                        <label><?= esc($fieldLabel) ?><input type="text" value="<?= esc($fieldDisplay, 'attr') ?>" readonly></label>
                                    <?php endif ?>
                                <?php endforeach ?>
                            </div>
                        </div>
                        <div class="certificate-form-section">
                            <h2><span><?= view('mlm/shared/icons/workspace_icon', ['iconName' => 'settings']) ?></span>Certificate Settings</h2>
                            <?php $hasStudentPhoto = ! empty($certificateSnapshot['student_photo']); ?>
                            <div class="certificate-form-grid certificate-settings-grid">
                                <label>Certificate Status *
                                    <select name="status" required data-certificate-status>
                                        <option value="">Choose status</option>
                                        <?php foreach ($availableStatuses as $key => $choice): ?><option value="<?= esc($key, 'attr') ?>" data-tone="<?= esc($key, 'attr') ?>"><?= esc($choice['label']) ?></option><?php endforeach ?>
                                    </select>
                                    <small>Choose Completed to enable Preview and Download on the certificate details screen.</small>
                                </label>
                                <div class="certificate-photo-setting">
                                    <input type="hidden" name="show_student_photo_present" value="1">
                                    <label class="certificate-photo-switch">
                                        <input type="checkbox" name="show_student_photo" value="1" role="switch" <?= $hasStudentPhoto ? 'checked' : '' ?> <?= $certificatePhotoRule === 'hidden' ? 'disabled' : '' ?> data-certificate-photo-toggle>
                                        <span>Show student photo on certificate</span>
                                    </label>
                                    <small>On = show the photo in the certificate. Off = hide it.</small>
                                    <?php if ($certificatePhotoRule !== 'hidden' && ! $hasStudentPhoto): ?>
                                        <label class="certificate-photo-upload">Student photo
                                            <input type="file" name="certificate_student_photo" accept="image/png,image/jpeg,image/webp" data-certificate-photo-upload>
                                            <small>Upload it here if the student profile does not have a photo yet.</small>
                                        </label>
                                    <?php elseif ($hasStudentPhoto): ?>
                                        <small>Using the student profile photo. Change it in LMS → Students.</small>
                                    <?php else: ?>
                                        <small>Photo display is hidden in Certificate Form Fields.</small>
                                    <?php endif ?>
                                </div>
                            </div>
                        </div>
                        <div class="certificate-form-actions">
                            <button class="btn btn-primary" type="submit" data-certificate-submit>Save</button>
                            <a class="btn btn-outline-secondary" href="<?= esc($listUrl, 'attr') ?>">Cancel</a>
                        </div>
                    </form>
                    <script>
                        (() => {
                            const form = document.currentScript.previousElementSibling;
                            const status = form?.querySelector('[data-certificate-status]');
                            const button = form?.querySelector('[data-certificate-submit]');
                            const photoToggle = form?.querySelector('[data-certificate-photo-toggle]');
                            const photoUpload = form?.querySelector('[data-certificate-photo-upload]');
                            if (!status) return;
                            if (button) button.textContent = 'Save';
                            const updatePhoto = () => {
                                if (photoUpload) photoUpload.required = Boolean(photoToggle?.checked);
                            };
                            photoToggle?.addEventListener('change', updatePhoto);
                            photoUpload?.addEventListener('change', () => {
                                if (photoUpload.files?.length && photoToggle) photoToggle.checked = true;
                                updatePhoto();
                            });
                            updatePhoto();
                        })();
                    </script>
                </section>
            <?php elseif ($showForm): ?>
                <section id="record-form" class="card radius-15 p-4" style="scroll-margin-top: 90px">
                    <form action="<?= $link($path) ?>" method="post" <?= $certificatePage || ($module === 'lms' && $type === 'students') ? 'enctype="multipart/form-data"' : '' ?>>
                        <?= csrf_field() ?>
                        <?php if ($editing !== null): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif ?>
                        <?php if ($certificatePage): ?><fieldset class="border rounded p-3 mb-3"><legend class="h6">Student Details</legend><?php endif ?>
                        <?php if ($admissionLinked): ?>
                            <?php if ($editing === null): ?><input type="hidden" name="admission" value="<?= (int) $certificateSnapshot['enrolment_id'] ?>"><?php endif ?>
                            <p class="muted">Copied from the student's admission.</p>
                            <!-- Hinglish: admission ki copied details ko compact list me dikhate hain. -->
                            <div class="table-responsive">
                                <table class="directory certificate-admission-list">
                                    <thead><tr><th>Detail</th><th>Saved value</th></tr></thead>
                                    <tbody>
                                        <tr><th>Student</th><td><?= esc($certificateSnapshot['title']) ?></td></tr>
                                        <?php foreach ($fields as [$name, $format, $column]): ?>
                                            <tr><th><?= esc($name) ?></th><td><?= esc($displayField($certificateSnapshot, $column, $format) ?: '—') ?></td></tr>
                                        <?php endforeach ?>
                                        <tr><th>Teacher</th><td><?= esc($certificateSnapshot['teacher_name'] ?: '—') ?></td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <?php $admissionEditUrl = site_url('mlm/modules/lms/student-courses') . '?edit=' . (int) $certificateSnapshot['enrolment_id']; ?>
                            <a class="btn btn-sm btn-outline-secondary mt-2" href="<?= esc($admissionEditUrl, 'attr') ?>">Edit admission details</a>
                        <?php else: ?>
                        <div class="record-fields module-editor-fields">
                            <label><?= $schoolBusList ? 'Route name' : ($schoolClassForm ? 'Class name' : ($schoolPage === 'admissions' ? 'Admission name / reference' : ($certificatePage ? 'Student name' : 'Name'))) ?><input name="title" <?= $certificatePage ? 'id="certificate-student-name"' : '' ?> maxlength="160" required value="<?= esc($editing['title'] ?? $certificatePrefill['title'] ?? '', 'attr') ?>"></label>
                            <?php if ($schoolClassForm): ?>
                                <label>Class level
                                    <select name="school_grade_level" required>
                                        <option value="">Choose a class level</option>
                                        <?php foreach (\Config\MlmModules::SCHOOL_CLASS_LEVELS as $level => $classLabel): ?>
                                            <option value="<?= $level ?>" <?= (string) ($editing['school_grade_level'] ?? '') === (string) $level ? 'selected' : '' ?>><?= esc($classLabel) ?></option>
                                        <?php endforeach ?>
                                    </select>
                                    <small>Sections A, B and C are created automatically.</small>
                                </label>
                            <?php endif ?>
                            <?php if ($module === 'lms' && $type === 'students'): ?>
                                <label>Student photo<input type="file" name="student_photo" accept="image/png,image/jpeg,image/webp"><small>PNG, JPEG or WebP, up to 6 MB.</small></label>
                                <?php if (! empty($editing['student_photo'])): ?><div class="certificate-student-photo-preview"><img alt="Current student photo" src="data:image/webp;base64,<?= base64_encode($editing['student_photo']) ?>"></div><?php endif ?>
                            <?php endif ?>
                            <?php if (! $certificatePage): ?><label>Status<select name="status" class="company-records-select">
                                <?php foreach ($formStatuses as $key => $choice): ?><option value="<?= $key ?>" data-tone="<?= $key ?>" <?= $selectedStatus === $key ? 'selected' : '' ?>><?= esc($choice['label']) ?></option><?php endforeach ?>
                            </select></label><?php endif ?>
                            <?php if ($schoolPage === 'admissions'): ?>
                                <label>Admission fee (₹)
                                    <input type="number" name="admission_fee" min="0" step="0.01" value="<?= esc((string) ($editing['field_admission_fee'] ?? ''), 'attr') ?>">
                                    <small>Optional one-time charge added to the first installment.</small>
                                </label>
                            <?php endif ?>
                            <?php foreach ($fields as $index => [$name, $format, $column]): ?>
                                <?php
                                $rule = ($certificatePage && $column !== 'field_batch')
                                    || ($topicsPage && in_array($column, ['field_course', 'field_day_number'], true))
                                    ? 'required' : ($formRules[$column] ?? 'optional');
                                if ($rule === 'hidden') {
                                    continue;
                                }
                                $required = $rule === 'required' ? 'required' : '';
                                ?>
                                <?php if ($enrolmentPage && $column === 'field_course'): ?>
                                    <?php $selectedCourses = array_values(array_intersect($lmsCourses, $admissionCourseSelection)); ?>
                                    <label><?= $schoolPage === 'admissions' ? 'Class' : 'Courses' ?><?= $required ? ' *' : '' ?>
                                        <select name="admission_courses[]" <?= $schoolPage === 'admissions' ? 'required' : 'multiple size="4"' ?> data-admission-courses>
                                            <?php if ($schoolPage === 'admissions'): ?><option value="">Choose class</option><?php endif ?>
                                            <?php foreach ($lmsCourses as $course): ?>
                                                <option value="<?= esc($course, 'attr') ?>" data-duration="<?= (int) ($courseDurations[$course] ?? 0) ?>" <?= in_array($course, $selectedCourses, true) ? 'selected' : '' ?>><?= esc($course) ?> · <?= (int) ($courseDurations[$course] ?? 0) ?> months</option>
                                            <?php endforeach ?>
                                        </select>
                                        <input type="hidden" name="field_<?= $index ?>" value="<?= esc($selectedCourses[0] ?? '', 'attr') ?>" data-admission-course-primary>
                                        <small>Select multiple courses for one combined admission and certificate. Use a separate admission for separate certificates.</small>
                                    </label>
                                    <?php continue; ?>
                                <?php endif ?>
                                <?php if ($column === 'field_payment_status'): ?>
                                    <?php
                                    $payment = $editing === null ? $defaultPayment : $paymentLabel($editing[$column] ?? '');
                                    $choices = array_filter($paymentStatuses, static fn ($tone) => $statusSettings['payments'][$tone]['enabled']);
                                    if ($payment !== '') {
                                        $choices[$payment] = $paymentStatuses[$payment] ?? 'neutral';
                                    }
                                    ?>
                                    <label>Payment status
                                        <select name="field_<?= $index ?>" class="company-payments-select" <?= $required ?>>
                                            <option value="">Not set</option>
                                            <?php foreach ($choices as $label => $tone): ?>
                                                <option value="<?= esc($label, 'attr') ?>" data-tone="<?= $tone ?>" <?= $label === $payment ? 'selected' : '' ?>><?= esc(isset($paymentStatuses[$label]) ? ($statusSettings['payments'][$tone]['label'] ?? $label) : $label) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    </label>
                                    <?php continue; ?>
                                <?php endif ?>
                                <?php if ($clientPage && $column === 'field_project_or_service'): ?>
                                    <?php
                                    $services = array_filter(explode(', ', $fieldValue($editing ?? [], $column, $format)));
                                    $choices = array_unique(array_merge(\Config\MlmModules::CLIENT_SERVICES, $services));
                                    ?>
                                    <fieldset class="client-service-field">
                                        <legend class="h6">Project services<?= $required ? ' *' : '' ?></legend>
                                        <input type="hidden" name="client_services_present" value="1">
                                        <details class="client-service-menu">
                                            <summary><span data-service-summary><?= esc($services ? implode(', ', $services) : 'Select services') ?></span></summary>
                                            <div class="client-service-options">
                                                <?php foreach ($choices as $choice): ?>
                                                    <label><input name="client_services[]" type="checkbox" value="<?= esc($choice, 'attr') ?>" <?= in_array($choice, $services, true) ? 'checked' : '' ?>> <?= esc($choice) ?></label>
                                                <?php endforeach ?>
                                            </div>
                                        </details>
                                        <script>
                                            (() => {
                                                const menu = document.currentScript.previousElementSibling;
                                                menu.addEventListener('change', () => {
                                                    const services = Array.from(menu.querySelectorAll('input:checked'), input => input.value);
                                                    menu.querySelector('[data-service-summary]').textContent = services.join(', ') || 'Select services';
                                                });
                                                document.addEventListener('click', event => {
                                                    if (!menu.contains(event.target)) menu.open = false;
                                                });
                                                menu.addEventListener('keydown', event => {
                                                    if (event.key === 'Escape' && menu.open) {
                                                        menu.open = false;
                                                        menu.querySelector('summary').focus();
                                                    }
                                                });
                                            })();
                                        </script>
                                    </fieldset>
                                    <?php continue; ?>
                                <?php endif ?>
                                <label<?= $format === 'textarea' ? ' class="module-editor-wide"' : '' ?>><?= esc($column === 'field_enrolment_date' ? 'Joining date' : $name) ?><?= $required ? ' *' : '' ?>
                                    <?php if ($certificatePage && $column === 'field_admission_number'): ?>
                                        <input id="certificate-admission" name="field_<?= $index ?>" list="certificate-students" maxlength="100" value="<?= esc($editing[$column] ?? $certificatePrefill[$column] ?? '', 'attr') ?>" required>
                                        <datalist id="certificate-students">
                                            <?php foreach ($certificateStudents as $student): ?>
                                                <option value="<?= esc($student['field_student_code'], 'attr') ?>" label="<?= esc($student['title'], 'attr') ?>"></option>
                                            <?php endforeach ?>
                                        </datalist>
                                        <small>Use the student’s LMS Student code to look up their saved contact.</small>
                                    <?php elseif ($certificatePage && $column === 'field_course'): ?>
                                        <?php $current = $editing[$column] ?? $certificatePrefill[$column] ?? ''; ?>
                                        <select id="certificate-course" name="field_<?= $index ?>" required>
                                            <option value="">Choose a course</option>
                                            <?php foreach (array_unique(array_filter(array_merge($lmsCourses, [$current]))) as $course): ?>
                                                <option value="<?= esc($course, 'attr') ?>" data-duration="<?= (int) ($courseDurations[$course] ?? 0) ?>" <?= $course === $current ? 'selected' : '' ?>><?= esc($course) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    <?php elseif ($column === 'field_student' && $lmsStudents !== [] && ! isset($schoolOptions[$format])): ?>
                                        <input type="text" name="field_<?= $index ?>" list="lms-student-options" maxlength="250" value="<?= esc($editing === null ? $enrolmentStudent : $fieldValue($editing, $column, $format), 'attr') ?>" <?= $required ?>>
                                        <datalist id="lms-student-options">
                                            <?php foreach ($lmsStudents as $student): ?>
                                                <option value="<?= esc($student['field_student_code'] ?: $student['title'], 'attr') ?>" label="<?= esc($student['title'], 'attr') ?>"></option>
                                            <?php endforeach ?>
                                        </datalist>
                                        <small>Search by student name or code. Selecting a student with a code saves that code.</small>
                                    <?php elseif ($column === 'field_subject' && $lmsSubjects !== []): ?>
                                        <input type="text" name="field_<?= $index ?>" list="lms-subject-options" maxlength="250" value="<?= esc($fieldValue($editing ?? [], $column, $format), 'attr') ?>" <?= $required ?>>
                                        <datalist id="lms-subject-options">
                                            <?php foreach (array_unique($lmsSubjects) as $subject): ?><option value="<?= esc($subject, 'attr') ?>"></option><?php endforeach ?>
                                        </datalist>
                                    <?php elseif ($topicsPage && $column === 'field_course'): ?>
                                        <?php $currentCourse = $fieldValue($editing ?? [], $column, $format); ?>
                                        <select name="field_<?= $index ?>" required>
                                            <option value="">Choose a course</option>
                                            <?php foreach (array_unique(array_filter(array_merge($lmsCourses, [$currentCourse]))) as $course): ?>
                                                <option value="<?= esc($course, 'attr') ?>" <?= $course === $currentCourse ? 'selected' : '' ?>><?= esc($course) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    <?php elseif ($column === 'field_course' && $lmsCourses !== []): ?>
                                        <input type="text" name="field_<?= $index ?>" list="lms-course-options" maxlength="250" value="<?= esc($fieldValue($editing ?? [], $column, $format), 'attr') ?>" <?= $required ?>>
                                        <datalist id="lms-course-options">
                                            <?php foreach ($lmsCourses as $course): ?><option value="<?= esc($course, 'attr') ?>"></option><?php endforeach ?>
                                        </datalist>
                                    <?php elseif ($enrolmentPage && $column === 'field_duration_months'): ?>
                                        <input type="number" name="field_<?= $index ?>" min="1" max="120" readonly data-admission-duration value="<?= esc($editing[$column] ?? '', 'attr') ?>">
                                        <small>Automatically totals the selected course durations.</small>
                                    <?php elseif ($enrolmentPage && $column === 'field_end_date'): ?>
                                        <input type="date" name="field_<?= $index ?>" readonly data-admission-end value="<?= esc($editing[$column] ?? '', 'attr') ?>">
                                    <?php elseif ($enrolmentPage && $column === 'field_enrolment_date'): ?>
                                        <input type="date" name="field_<?= $index ?>" data-admission-start value="<?= esc($fieldValue($editing ?? [], $column, $format), 'attr') ?>" <?= $required ?>>
                                    <?php elseif ($column === 'field_batch' && $schoolPage === 'admissions'): ?>
                                        <select name="field_<?= $index ?>" required>
                                            <option value="">Choose section</option>
                                            <?php foreach (['A', 'B', 'C'] as $section): ?>
                                                <option value="<?= $section ?>" <?= ($editing[$column] ?? '') === $section ? 'selected' : '' ?>><?= $section ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    <?php elseif ($column === 'field_batch' && ($certificatePage || $lmsBatches !== [])): ?>
                                        <input name="field_<?= $index ?>" list="lms-batch-options" maxlength="250" value="<?= esc($editing[$column] ?? $certificatePrefill[$column] ?? '', 'attr') ?>" <?= $required ?>>
                                        <datalist id="lms-batch-options">
                                            <?php foreach ($lmsBatches as $batch): ?><option value="<?= esc($batch, 'attr') ?>"></option><?php endforeach ?>
                                        </datalist>
                                    <?php elseif ($certificatePage && $column === 'field_duration_months'): ?>
                                        <input id="certificate-duration" type="number" name="field_<?= $index ?>" min="1" max="120" step="1" value="<?= esc($editing[$column] ?? '', 'attr') ?>" placeholder="6 or 12" required>
                                    <?php elseif ($feePage && $column === 'field_payment_mode'): ?>
                                        <?php $current = $fieldValue($editing ?? [], $column, $format); ?>
                                        <select name="field_<?= $index ?>" <?= $required ?>>
                                            <option value="">Choose payment mode</option>
                                            <?php foreach (array_unique(array_filter(['Full payment', 'EMI', $current])) as $mode): ?>
                                                <option value="<?= esc($mode, 'attr') ?>" <?= $mode === $current ? 'selected' : '' ?>><?= esc($mode) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    <?php elseif ($module === 'school' && $type === 'timetable' && $column === 'field_section'): ?>
                                        <select name="field_<?= $index ?>" data-timetable-section>
                                            <option value="">Choose section</option>
                                            <?php foreach (['A', 'B', 'C'] as $section): ?>
                                                <option value="<?= $section ?>" <?= ($editing[$column] ?? '') === $section ? 'selected' : '' ?>><?= $section ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    <?php elseif (isset($schoolOptions[$format])): ?>
                                        <?php $reference = $fieldValue($editing ?? [], $column, $format);
                                        if ($editing === null && $format === 'school-route') {
                                            $prefillRoute = service('request')->getGet('route');
                                            $reference = is_string($prefillRoute) ? $prefillRoute : '';
                                        } ?>
                                        <select name="field_<?= $index ?>" <?= $module === 'school' && $type === 'timetable' && $column === 'field_class' ? 'data-timetable-class' : '' ?> <?= $module === 'school' && $type === 'timetable' && $column === 'field_period_type' ? 'data-timetable-period-type required' : ($module === 'school' && $type === 'timetable' && $column === 'field_class' ? '' : 'required') ?>>
                                            <option value="">Choose <?= esc(strtolower($name)) ?></option>
                                            <?php $options = $schoolOptions[$format] + (isset($schoolLabels[$format][$reference]) ? [$reference => $schoolLabels[$format][$reference]] : []); ?>
                                            <?php foreach ($options as $key => $option): ?>
                                                <option value="<?= esc((string) $key, 'attr') ?>" <?= (string) $key === $reference ? 'selected' : '' ?>><?= esc($option) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    <?php elseif ($receiptPage && $column === 'field_receipt_number' && $editing === null): ?>
                                        <input value="Assigned automatically" disabled>
                                    <?php elseif ($format === 'branchtab'): ?>
                                        <?php $branchTab = $fieldValue($editing ?? [], $column, $format); ?>
                                        <select name="field_<?= $index ?>" <?= $required ?>>
                                            <option value="">Choose a tab / module</option>
                                            <?php foreach (['Home', 'MLM', 'CRM', 'Visit', 'Inventory', 'HRMS', 'Website', 'LMS', 'ECom', 'Master', 'Setup'] as $tab): ?>
                                                <option value="<?= esc($tab, 'attr') ?>" <?= $branchTab === $tab ? 'selected' : '' ?>><?= esc($tab) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    <?php elseif ($format === 'textarea'): ?>
                                        <textarea class="form-control mt-1" name="field_<?= $index ?>" maxlength="1000" <?= $required ?>><?= esc($fieldValue($editing ?? [], $column, $format)) ?></textarea>
                                    <?php elseif ($format === 'pin'): ?>
                                        <input type="text" name="field_<?= $index ?>" inputmode="numeric" maxlength="6" pattern="[1-9][0-9]{5}" value="<?= esc($fieldValue($editing ?? [], $column, $format), 'attr') ?>" <?= $required ?>>
                                    <?php elseif ($topicsPage && $column === 'field_day_number'): ?>
                                        <input type="number" name="field_<?= $index ?>" min="1" max="9999" step="1" placeholder="e.g. 1" value="<?= esc($fieldValue($editing ?? [], $column, $format), 'attr') ?>" required>
                                    <?php else: ?>
                                        <input type="<?= esc($format, 'attr') ?>" name="field_<?= $index ?>" <?= $module === 'school' && $type === 'timetable' && $column === 'field_period_number' ? 'min="1" max="8" step="1"' : ($format === 'number' ? 'step="any"' : 'maxlength="250"') ?> value="<?= esc($fieldValue($editing ?? [], $column, $format), 'attr') ?>" <?= $module === 'school' && $type === 'timetable' && in_array($column, ['field_subject', 'field_period_number', 'field_start_time', 'field_end_time'], true) ? 'required' : $required ?>>
                                    <?php endif ?>
                                </label>
                            <?php endforeach ?>
                        </div>
                        <?php endif ?>
                        <?php if ($certificatePage): ?>
                            </fieldset>
                            <label>Status<select name="status" class="company-records-select">
                                <?php foreach ($formStatuses as $key => $choice): ?><option value="<?= $key ?>" data-tone="<?= $key ?>" <?= $selectedStatus === $key ? 'selected' : '' ?>><?= esc($choice['label']) ?></option><?php endforeach ?>
                            </select></label>
                            <?php if (! $admissionLinked): ?>
                            <script>
                                (() => {
                                    const admission = document.getElementById('certificate-admission');
                                    const name = document.getElementById('certificate-student-name');
                                    admission.addEventListener('change', () => {
                                        const matches = Array.from(admission.list.options).filter(item => item.value === admission.value);
                                        if (matches.length === 1) name.value = matches[0].label;
                                    });
                                    const course = document.getElementById('certificate-course');
                                    const duration = document.getElementById('certificate-duration');
                                    const syncDuration = () => {
                                        const months = Number(course.selectedOptions[0]?.dataset.duration || 0);
                                        duration.value = months || '';
                                    };
                                    course.addEventListener('change', syncDuration);
                                    if (!duration.value && course.value) syncDuration();
                                })();
                            </script>
                            <?php endif ?>
                        <?php endif ?>
                        <?php if ($enrolmentPage): ?>
                            <script>
                                (() => {
                                    const courses = document.querySelector('[data-admission-courses]');
                                    const primary = document.querySelector('[data-admission-course-primary]');
                                    const duration = document.querySelector('[data-admission-duration]');
                                    const start = document.querySelector('[data-admission-start]');
                                    const end = document.querySelector('[data-admission-end]');
                                    if (!courses || !primary || !duration || !start || !end) return;
                                    const sync = () => {
                                        const selected = Array.from(courses.selectedOptions);
                                        primary.value = selected[0]?.value || '';
                                        const months = selected.reduce((sum, option) => sum + Number(option.dataset.duration || 0), 0);
                                        duration.value = months || '';
                                        if (!start.value || !months) { end.value = ''; return; }
                                        const [year, month, day] = start.value.split('-').map(Number);
                                        const first = new Date(Date.UTC(year, month - 1 + months, 1));
                                        const lastDay = new Date(Date.UTC(first.getUTCFullYear(), first.getUTCMonth() + 1, 0)).getUTCDate();
                                        end.value = new Date(Date.UTC(first.getUTCFullYear(), first.getUTCMonth(), Math.min(day, lastDay))).toISOString().slice(0, 10);
                                    };
                                    courses.addEventListener('change', sync);
                                    start.addEventListener('input', sync);
                                    sync();
                                })();
                            </script>
                        <?php endif ?>
                        <?php if ($clientPage && ($formRules['field_project_total'] ?? '') !== 'hidden'): ?>
                            <p class="muted" id="client-installments" aria-live="polite">Enter the project total to see the 50%, 30% and 20% instalment amounts.</p>
                            <script>
                                (() => {
                                    const total = document.querySelector('[name="field_7"]');
                                    const summary = document.querySelector('#client-installments');
                                    const placeholder = summary.textContent;
                                    const currency = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });
                                    const update = () => {
                                        const value = total.value;
                                        if (!/^\d{1,12}(?:\.\d{1,2})?$/.test(value)) {
                                            summary.textContent = placeholder;
                                            return;
                                        }
                                        const [units, fraction = ''] = value.split('.');
                                        const paise = Number(units) * 100 + Number(fraction.padEnd(2, '0'));
                                        const first = Math.round(paise / 2);
                                        const second = Math.round(paise * 0.3);
                                        summary.textContent = [first, second, paise - first - second]
                                            .map((amount, index) => [50, 30, 20][index] + '%: ' + currency.format(amount / 100)).join('  ·  ');
                                    };
                                    total.addEventListener('input', update);
                                    update();
                                })();
                            </script>
                        <?php endif ?>
                        <?php if (in_array(config('MlmModules')->recordTable($module, $type), \Config\MlmModules::WEBSITE_RECORDS, true)): ?>
                            <?= view('mlm/shared/website_publish', ['published' => $editing['website_published'] ?? false]) ?>
                        <?php endif ?>
                        <button class="btn btn-primary" type="submit"><?= $certificatePage ? ($editing === null ? 'Create certificate' : ($admissionLinked ? 'Update status' : 'Save student details')) : 'Save record' ?></button>
                        <a class="btn btn-outline-secondary" href="<?= $link($path) ?>">Cancel</a>
                    </form>
                    <?php if ($module === 'school' && $type === 'timetable'): ?>
                        <script>
                            (() => {
                                const form = document.querySelector('#record-form form');
                                const period = form?.querySelector('[data-timetable-period-type]');
                                const classSelect = form?.querySelector('[data-timetable-class]');
                                const sectionSelect = form?.querySelector('[data-timetable-section]');
                                if (!period || !classSelect || !sectionSelect) return;
                                const update = () => {
                                    const classLesson = period.value !== 'free';
                                    classSelect.required = classLesson;
                                    sectionSelect.required = classLesson;
                                };
                                period.addEventListener('change', update);
                                update();
                            })();
                        </script>
                    <?php endif ?>
                    <?php if ($editing !== null && $recordActions['delete']): ?>
                        <form action="<?= $link($path) ?>" method="post" class="mt-3">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
                            <input type="hidden" name="records" value="<?= esc($editing['archived'] ? 'archived' : '', 'attr') ?>">
                            <?= view('mlm/shared/action_icon', ['kind' => $editing['archived'] ? 'restore' : 'archive']) ?>
                            <?php if ($editing['archived']): ?><?= view('mlm/shared/action_icon', ['kind' => 'delete']) ?><?php endif ?>
                        </form>
                    <?php endif ?>
                </section>
            <?php endif ?>
        </main>
    </div>
</div>
</body>
</html>
