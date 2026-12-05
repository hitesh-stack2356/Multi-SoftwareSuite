<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use App\Libraries\CompanyStatuses;
use App\Models\Mlm\MlmOperations;
use App\Libraries\SchoolSpreadsheet;

// Sab tabs ki common list, form aur save kaam.
class CompanyRecords extends Shared
{

    // Tab ka dashboard kholta hai.
    public function dashboard(string $module)
    {
        $account = $this->account();
        if ($account !== null && $account['demo_modules'] !== null) {
            $definition = config('MlmModules')->sections[$module] ?? null;
            $moduleName = $definition[0] ?? null;
            $grantedModules = json_decode($account['demo_modules'], true) ?: [];
            if (is_string($moduleName) && in_array($moduleName, $grantedModules, true)) {
                // Hinglish: assigned login ka module dashboard sample preview par kholna hai.
                return redirect()->to(site_url('mlm/demo/' . rawurlencode($moduleName) . '/dashboard'))->withCookies();
            }
        }
        return $this->records($module);
    }

    // Tab ki list aur record form dikhata hai.
    public function records(string $module, ?string $type = null)
    {
        // Hinglish: kabhi browser me galti se absolute URL type parameter ban jaye to 400 ke bajay safe LMS page par lautate hain.
        if ($type !== null && filter_var(rawurldecode($type), FILTER_VALIDATE_URL) !== false) {
            return redirect()->to(site_url('mlm/modules/lms'))->withCookies();
        }
        $transport = $module === 'school' && in_array($type, ['bus-routes', 'transport-assignments'], true);
        $transportAction = match (true) {
            $this->request->getGet('edit') !== null => 'edit',
            $this->request->getGet('mode') === 'add' => 'add',
            default => 'view',
        };
        $account = $transport ? $this->schoolTransportAccount($transportAction, $type) : $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $schoolRegister = $this->schoolPage ?? ($module === 'school' ? $type : null);
        $disabledActions = $schoolRegister === null ? [] : ($this->schoolDisabledActions($account)[$schoolRegister] ?? []);
        if ($transportAction === 'edit' && !empty($disabledActions['edit'])) {
            return redirect()->to(site_url($this->schoolPage === null ? 'mlm/modules/school/' . $type : 'mlm/school/records/' . $this->schoolPage))
                ->with('mlm_error', 'Editing is disabled for this School register.');
        }
        [$label, $types, $fields] = $this->definition($module, $type);
        $db = db_connect();
        $company = $db->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type, status_settings, form_field_settings, certificate_default_theme, certificate_custom_themes, certificate_issuer')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $metrics = [];
        $dashboardBars = [];
        $statusSettings = CompanyStatuses::load($company['status_settings']);
        $recordChoices = $module === 'master' ? $statusSettings['records'] : array_diff_key($statusSettings['records'], ['cancelled' => true]);
        $statuses = array_map(static fn ($choice) => $choice['label'], $recordChoices);
        $availableStatuses = array_filter($recordChoices, static fn ($choice) => $choice['enabled']);
        if ($module === 'lms' && $type === 'certificates' && isset($recordChoices['completed'])) {
            $availableStatuses['completed'] = $recordChoices['completed'];
        }
        $userSummary = null;
        $editing = null;
        $detail = null;
        $filters = ['q' => '', 'status' => '', 'records' => '', 'course' => '', 'payment_mode' => ''];
        $schoolFilterOptions = [];
        $schoolStudentIds = null;
        if ($transport || in_array($this->schoolPage, ['students', 'admissions', 'classes', 'sections', 'fees', 'payments', 'receipts'], true)) {
            $schoolAdmissions = $this->certificateRoster($account, true);
            $classes = $this->recordsQuery($account, 'lms', 'courses')->select('title')->where('archived', 0)
                ->where('school_grade_level IS NOT NULL', null, false)->get()->getResultArray();
            $classNames = array_unique(array_filter($transport ? array_merge(array_column($schoolAdmissions, 'course'), array_column($classes, 'title')) : array_column($classes, 'title')));
            natcasesort($classNames);
            $schoolFilterOptions['school_class'] = array_combine($classNames, $classNames);
            if ($transport || $this->schoolPage !== 'classes') {
                $schoolFilterOptions['school_section'] = $this->schoolSectionOptions($account, $schoolAdmissions);
            }
            if ($transport || in_array($this->schoolPage, ['students', 'admissions'], true)) {
                $schoolFilterOptions['school_route'] = $this->schoolReferenceOptions($account, 'school-route', true);
            }
            if (in_array($this->schoolPage, ['students', 'admissions'], true)) {
                $schoolFilterOptions['school_transport'] = ['assigned' => 'Bus assigned', 'none' => 'No bus assigned'];
            }
            if (in_array($this->schoolPage, ['students', 'admissions', 'fees'], true)) {
                $schoolFilterOptions['school_fee_status'] = ['paid' => 'Paid', 'pending' => 'Pending', 'overdue' => 'Overdue', 'unset' => 'Fee not set'];
            }
            foreach ($schoolFilterOptions as $key => $options) {
                $value = $this->request->getGet($key);
                $filters[$key] = is_string($value) && isset($options[$value]) ? $value : '';
            }
            if ($transport || $this->schoolPage === 'students') {
                $schoolClass = $filters['school_class'];
                $schoolSection = $filters['school_section'] ?? '';
                if ($schoolClass !== '' || $schoolSection !== '') {
                    $matching = array_filter($schoolAdmissions, static fn ($row) =>
                        ($schoolClass === '' || $row['course'] === $schoolClass)
                        && ($schoolSection === '' || $row['batch'] === $schoolSection));
                    $schoolStudentIds = array_unique(array_map(static fn ($row) => (int) $row['student']['id'], $matching));
                }
            }
        }
        $schoolFieldFilters = [];
        if ($module === 'school' && in_array($type, ['attendance', 'timetable', 'exams', 'teacher-salaries', 'games'], true)) {
            if (in_array($type, ['timetable', 'exams', 'games'], true)) {
                $schoolFilterOptions['school_class'] = $this->schoolReferenceOptions($account, 'school-class');
                $schoolFieldFilters['school_class'] = 'field_class';
            }
            if (in_array($type, ['timetable', 'exams'], true)) {
                $subjects = array_filter(array_column($this->recordsQuery($account, $module, $type)
                    ->select('field_subject')->distinct()->where('archived', 0)->orderBy('field_subject')->get()->getResultArray(), 'field_subject'));
                $schoolFilterOptions['school_subject'] = array_combine($subjects, $subjects);
                $schoolFieldFilters['school_subject'] = 'field_subject';
            }
            if (in_array($type, ['timetable', 'games'], true)) {
                $schoolFilterOptions['school_section'] = $this->schoolReferenceOptions($account, 'school-section');
                $schoolFieldFilters['school_section'] = 'field_section';
            }
            if (in_array($type, ['attendance', 'timetable', 'teacher-salaries'], true)) {
                $schoolFilterOptions['school_teacher'] = $this->schoolReferenceOptions($account, 'school-teacher');
                $schoolFieldFilters['school_teacher'] = 'field_teacher';
            }
            if ($type === 'timetable') {
                $schoolFilterOptions['school_season'] = $this->schoolReferenceOptions($account, 'school-season');
                $schoolFieldFilters['school_season'] = 'field_season';
                $schoolFilterOptions['school_period_type'] = $this->schoolReferenceOptions($account, 'school-period-type');
                $schoolFieldFilters['school_period_type'] = 'field_period_type';
            }
            if ($type === 'games') {
                $schoolFilterOptions['school_student'] = $this->schoolReferenceOptions($account, 'school-student');
                $schoolFieldFilters['school_student'] = 'field_student';
            }
            foreach ($schoolFieldFilters as $key => $_) {
                $value = $this->request->getGet($key);
                $filters[$key] = is_string($value) && isset($schoolFilterOptions[$key][$value]) ? $value : '';
            }
        }
        $schoolProfileIds = null;
        $schoolFeeIds = null;
        if (in_array($this->schoolPage, ['students', 'admissions'], true)
            && (($filters['school_route'] ?? '') !== '' || ($filters['school_transport'] ?? '') !== '')) {
            $assignments = $this->recordsQuery($account, 'school', 'transport-assignments')
                ->select('field_student')->distinct()->where(['archived' => 0, 'record_status' => 'active']);
            if ($filters['school_route'] !== '') {
                $assignments->where('field_bus_route', $filters['school_route']);
            }
            $assignedIds = array_column($assignments->get()->getResultArray(), 'field_student');
            $schoolProfileIds = $filters['school_transport'] === 'none'
                ? ($filters['school_route'] === '' ? array_diff(array_keys($this->schoolReferenceOptions($account, 'school-student')), $assignedIds) : [])
                : $assignedIds;
        }
        if (($filters['school_fee_status'] ?? '') !== '') {
            $matchingFees = array_filter($this->upcomingStudentFees($account, true)['students'], static function ($fee) use ($filters) {
                $status = match (true) {
                    empty($fee['total']) => 'unset',
                    $fee['paid'] >= $fee['total'] => 'paid',
                    $fee['next_due'] !== null && $fee['next_due'] < date('Y-m-d') => 'overdue',
                    default => 'pending',
                };
                return $status === $filters['school_fee_status']
                    && (($filters['school_class'] ?? '') === '' || ($fee['course'] ?? '') === $filters['school_class'])
                    && (($filters['school_section'] ?? '') === '' || ($fee['section'] ?? '') === $filters['school_section']);
            });
            $schoolFeeIds = array_column($matchingFees, 'admission');
            if ($this->schoolPage === 'students') {
                $feeStudentIds = array_column($matchingFees, 'student_id');
                $schoolProfileIds = $schoolProfileIds === null ? $feeStudentIds : array_intersect($schoolProfileIds, $feeStudentIds);
            }
        }
        // Hinglish: list pagination ke liye page size aur current page validate karte hain.
        $requestedPageSize = (int) $this->request->getGet('page_size');
        $pageSize = $module === 'lms' && $type === 'receipts'
            ? (in_array($requestedPageSize, [5, 10, 20, 50], true) ? $requestedPageSize : 5)
            : (in_array($requestedPageSize, [50, 100], true) ? $requestedPageSize : 50);
        $page = max(1, (int) $this->request->getGet('page'));
        $totalRecords = 0;
        $topicRoadmapRows = [];
        if ($type === null && $module === 'hrms') {
            $userSummary = $this->hrmsUserSummary((int) $account['company_id']);
            $metrics = [
                'Active logins' => array_sum(array_column($userSummary, 'active')),
                'Inactive logins' => array_sum(array_column($userSummary, 'inactive')),
                'Total logins' => array_sum(array_column($userSummary, 'total')),
            ];
            foreach ($userSummary as $role) {
                $dashboardBars[] = ['label' => $role['role_name'], 'count' => (int) $role['total']];
            }
            $rows = [];
        } elseif ($type === null) {
            $metrics = ['Current records' => 0, 'Completed' => 0, 'Archived' => 0];
            $rows = [];
            foreach (array_keys($types) as $recordType) {
                $records = $this->recordsQuery($account, $module, $recordType);
                $statusCounts = array_column((clone $records)->select('record_status, COUNT(*) AS total')
                    ->where('archived', 0)->groupBy('record_status')->get()->getResultArray(), 'total', 'record_status');
                $dashboardBars[] = ['label' => $types[$recordType][0], 'count' => array_sum($statusCounts),
                    'url' => site_url('mlm/modules/' . $module . '/' . $recordType)];
                $metrics['Current records'] += array_sum($statusCounts);
                $metrics['Completed'] += $statusCounts['completed'] ?? 0;
                $metrics['Archived'] += (clone $records)->where('archived', 1)->countAllResults();
                foreach ($records->where('archived', 0)->orderBy('updated_at', 'DESC')->orderBy('id', 'DESC')->limit(self::RECENT_LIMIT)->get()->getResultArray() as $row) {
                    $rows[] = $row + ['record_type' => $recordType];
                }
            }
            usort($rows, static fn ($a, $b) => [$b['updated_at'], $b['id']] <=> [$a['updated_at'], $a['id']]);
            $rows = array_slice($rows, 0, self::RECENT_LIMIT);
        } else {
            $records = $this->recordsQuery($account, $module, $type);
            if ($this->schoolPage !== null) {
                $this->limitToSchoolRegister($records, $account, $this->schoolPage);
            }
            $viewId = $this->request->getGet('view');
            $id = $viewId ?? $this->request->getGet('edit');
            if (is_string($id) && ctype_digit($id)) {
                $editing = (clone $records)->where('id', $id)->get()->getRowArray();
                if ($editing === null) {
                    throw PageNotFoundException::forPageNotFound();
                }
                if ($viewId !== null) {
                    $detail = $editing;
                    $editing = null;
                } elseif ($module === 'lms' && $type === 'certificates') {
                    return redirect()->to(site_url($this->schoolPage === 'certificates' ? 'mlm/school/certificates/generate' : 'mlm/modules/lms/certificates') . '?view=' . (int) $editing['id'])->withCookies();
                }
            }
            foreach (array_diff(array_keys($filters), array_keys($schoolFilterOptions)) as $key) {
                $value = $this->request->getGet($key);
                if (is_string($value) && mb_check_encoding($value, 'UTF-8')) {
                    $filters[$key] = mb_substr(trim($value), 0, 120);
                }
            }
            if ($filters['q'] !== '') {
                $records->groupStart()->like('title', $filters['q']);
                foreach ($fields as [, , $column]) {
                    $records->orLike($column, $filters['q']);
                }
                if ($module === 'lms' && in_array($type, ['student-courses', 'fee-collection', 'fee-calendar', 'receipts'], true)) {
                    $studentsQuery = $this->recordsQuery($account, 'lms', 'students')->select('title, field_student_code')
                        ->where('archived', 0)->groupStart()->like('title', $filters['q'])->orLike('field_student_code', $filters['q']);
                    if ($type === 'receipts') {
                        $studentsQuery->orLike('field_phone', $filters['q']);
                    }
                    $studentMatches = $studentsQuery->groupEnd()->get()->getResultArray();
                    $studentKeys = [];
                    foreach ($studentMatches as $studentMatch) {
                        if (! empty($studentMatch['field_student_code'])) $studentKeys[] = $studentMatch['field_student_code'];
                        if (! empty($studentMatch['title'])) $studentKeys[] = $studentMatch['title'];
                    }
                    if ($studentKeys !== []) {
                        $records->orWhereIn('field_student', array_values(array_unique($studentKeys)));
                    }
                }
                $records->groupEnd();
            }
            if ($module === 'lms' && $type === 'receipts') {
                if ($filters['course'] !== '') $records->where('field_course', $filters['course']);
                if ($filters['payment_mode'] !== '') $records->where('field_payment_mode', $filters['payment_mode']);
            }
            if (isset($statuses[$filters['status']])) {
                $filterStatus = $filters['status'];
                if (str_starts_with($filterStatus, 'custom_')) {
                    $records->where('custom_status', $filterStatus);
                } else {
                    $records->where('record_status', $filterStatus)->where('custom_status', null);
                }
            }
            if ($filters['records'] !== 'all') {
                $records->where('archived', $filters['records'] === 'archived' ? 1 : 0);
            }
            if ($transport) {
                if ($filters['school_route'] !== '') {
                    $records->where($type === 'bus-routes' ? 'id' : 'field_bus_route', $filters['school_route']);
                }
                if ($schoolStudentIds !== null) {
                    if ($type === 'bus-routes') {
                        $assignment = $this->recordsQuery($account, 'school', 'transport-assignments')
                            ->select('field_bus_route')->where(['archived' => 0, 'record_status' => 'active'])
                            ->whereIn('field_student', $schoolStudentIds ?: [0]);
                        $records->whereIn('id', $assignment);
                    } else {
                        $records->whereIn('field_student', $schoolStudentIds ?: [0]);
                    }
                }
            } elseif ($this->schoolPage === 'students' && $schoolStudentIds !== null) {
                $records->whereIn('id', $schoolStudentIds ?: [0]);
            } elseif (in_array($this->schoolPage, ['classes', 'sections', 'admissions'], true)) {
                if ($filters['school_class'] !== '') {
                    $records->where($this->schoolPage === 'classes' ? 'title' : 'field_course', $filters['school_class']);
                }
                if (($filters['school_section'] ?? '') !== '') {
                    $records->where($this->schoolPage === 'sections' ? 'title' : 'field_batch', $filters['school_section']);
                }
            }
            foreach ($schoolFieldFilters as $key => $column) {
                if ($filters[$key] !== '') {
                    $records->where($column, $filters[$key]);
                }
            }
            if ($schoolProfileIds !== null && $this->schoolPage === 'students') {
                $records->whereIn('id', $schoolProfileIds ?: [0]);
            } elseif ($schoolProfileIds !== null && $this->schoolPage === 'admissions') {
                $admissionIds = [];
                $matchingIds = array_fill_keys($schoolProfileIds, true);
                foreach ($schoolAdmissions as $entry) {
                    if (isset($entry['admission_id']) && isset($matchingIds[$entry['student']['id']])) {
                        $admissionIds[] = $entry['admission_id'];
                    }
                }
                $records->whereIn('id', $admissionIds ?: [0]);
            }
            if ($schoolFeeIds !== null && $this->schoolPage === 'admissions') {
                $records->whereIn('id', $schoolFeeIds ?: [0]);
            }
            if (in_array($this->schoolPage, ['payments', 'receipts'], true) && ($filters['school_class'] ?? '') !== '') {
                $records->where('field_course', $filters['school_class']);
            }
            if ($this->schoolPage === 'fees' && (($filters['school_class'] ?? '') !== '' || ($filters['school_section'] ?? '') !== '')) {
                $admissions = $this->recordsQuery($account, 'lms', 'student-courses')->select('field_student')
                    ->where('archived', 0);
                if ($filters['school_class'] !== '') {
                    $admissions->where('field_course', $filters['school_class']);
                }
                if ($filters['school_section'] !== '') {
                    $admissions->where('field_batch', $filters['school_section']);
                }
                $records->whereIn('field_student', $admissions);
            }
            $order = $module === 'website' && in_array($type, ['banners', 'featured-courses'], true)
                ? $records->orderBy('field_display_order IS NULL', 'ASC', false)->orderBy('field_display_order') : $records;
            if ($this->schoolPage === 'classes') {
                $records->where('school_grade_level IS NOT NULL', null, false)->orderBy('school_grade_level');
            }
            $totalRecords = (clone $records)->countAllResults();
            if ($module === 'lms' && $type === 'topics') {
                $topicRoadmapRows = (clone $records)->orderBy('field_course', 'ASC')->orderBy('field_day_number IS NULL', 'ASC', false)
                    ->orderBy('field_day_number', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
            }
            $rows = array_map(static fn ($row) => $row + ['record_type' => $type],
                $order->orderBy('id', 'DESC')->limit($pageSize, ($page - 1) * $pageSize)->get()->getResultArray());
        }

        // Hinglish: EMI receipt ka status asli admission balance se nikalta hai, sirf receipt record status se nahi.
        $feeRecordStatuses = [];
        $enrolmentStatuses = [];
        if ($module === 'lms' && $type === 'student-courses') {
            foreach ($rows as $enrolmentRow) {
                // Hinglish: edit form ka saved status list mein priority se dikhao; purane records ke liye date fallback rakho.
                $savedStatus = (string) ($enrolmentRow['custom_status'] ?? $enrolmentRow['record_status'] ?? '');
                if ($savedStatus !== '') {
                    $enrolmentStatuses[(int) $enrolmentRow['id']] = $savedStatus;
                    continue;
                }
                $endDate = (string) ($enrolmentRow['field_end_date'] ?? '');
                $enrolmentStatuses[(int) $enrolmentRow['id']] = $endDate !== '' && $endDate <= date('Y-m-d') ? 'completed' : 'working';
            }
        }
        if ($module === 'lms' && $type === 'fee-collection') {
            foreach ($rows as $feeRow) {
                if (empty($feeRow['enrolment_id'])) {
                    continue;
                }
                $admission = $this->recordsQuery($account, 'lms', 'student-courses')->where(['id' => $feeRow['enrolment_id'], 'archived' => 0])->get()->getRowArray();
                if ($admission !== null) {
                    $summary = $this->feeSummary($account, $admission);
                    $feeRecordStatuses[(int) $feeRow['id']] = $summary['status'];
                }
            }
        }
        $formRules = $type === null ? [] : $this->formRules($company, $module, $type);
        $lmsCourses = $module === 'lms' && in_array($type, ['certificates', 'student-courses', 'course-content', 'subjects', 'topics', 'batches', 'receipts'], true)
            ? array_column($db->table('lms_courses')->select('title')->where(['company_id' => $account['company_id'], 'archived' => 0])
                ->orderBy('title')->get()->getResultArray(), 'title') : [];
        $lmsSubjects = $module === 'lms' && $type === 'topics'
            ? array_column($this->recordsQuery($account, 'lms', 'subjects')->select('title')
                ->where('archived', 0)->orderBy('title')->get()->getResultArray(), 'title') : [];
        $topicRoadmap = [];
        if ($module === 'lms' && $type === 'topics') {
            foreach ($topicRoadmapRows as $topic) {
                $courseName = trim((string) ($topic['field_course'] ?? '')) ?: 'Course not assigned';
                $topicRoadmap[$courseName][] = $topic;
            }
            foreach ($topicRoadmap as &$courseTopics) {
                usort($courseTopics, static function (array $left, array $right): int {
                    $leftDay = isset($left['field_day_number']) && $left['field_day_number'] !== '' ? (float) $left['field_day_number'] : PHP_FLOAT_MAX;
                    $rightDay = isset($right['field_day_number']) && $right['field_day_number'] !== '' ? (float) $right['field_day_number'] : PHP_FLOAT_MAX;
                    return [$leftDay, (int) $left['id']] <=> [$rightDay, (int) $right['id']];
                });
                $nextDay = 1;
                foreach ($courseTopics as &$topic) {
                    $savedDay = (int) ($topic['field_day_number'] ?? 0);
                    $topic['roadmap_day'] = $savedDay > 0 ? $savedDay : $nextDay;
                    $nextDay = max($nextDay + 1, $topic['roadmap_day'] + 1);
                }
                unset($topic);
            }
            unset($courseTopics);
        }
        if (in_array($this->schoolPage, ['admissions', 'certificates'], true)) {
            $lmsCourses = $this->schoolClassNames($account);
        }
        $courseDurations = $module === 'lms' && in_array($type, ['certificates', 'student-courses'], true)
            ? array_column($this->recordsQuery($account, 'lms', 'courses')->select('title, field_duration_months')
                ->where('archived', 0)->where('field_duration_months IS NOT NULL', null, false)->get()->getResultArray(), 'field_duration_months', 'title') : [];
        $lmsBatches = $module === 'lms' && in_array($type, ['certificates', 'student-courses'], true)
            ? array_column($this->recordsQuery($account, 'lms', 'batches')->select('title')->where('archived', 0)->orderBy('title')->get()->getResultArray(), 'title') : [];
        $lmsStudents = $module === 'lms' && in_array($type, ['student-courses', 'fee-collection', 'fee-calendar', 'receipts'], true)
            ? $this->recordsQuery($account, 'lms', 'students')->select('id, title, field_student_code, field_father_s_name, field_phone')
                ->where('archived', 0)->orderBy('title')->get()->getResultArray() : [];
        if ($this->schoolPage !== null && $lmsStudents !== []) {
            $studentIds = array_fill_keys($this->schoolStudentProfileIds($account, $this->schoolClassNames($account)), true);
            $lmsStudents = array_values(array_filter($lmsStudents, static fn ($student) => isset($studentIds[$student['id']])));
        }
        $receiptPaymentModes = $module === 'lms' && $type === 'receipts'
            ? array_column($this->recordsQuery($account, 'lms', 'receipts')->select('field_payment_mode')->distinct()
                ->where('field_payment_mode IS NOT NULL', null, false)->where('field_payment_mode !=', '')
                ->orderBy('field_payment_mode')->get()->getResultArray(), 'field_payment_mode') : [];
        $enrolmentStudent = $module === 'lms' && $type === 'student-courses' ? $this->request->getGet('student') : null;
        $studentValues = array_map(static fn ($student) => $student['field_student_code'] ?: $student['title'], $lmsStudents);
        $enrolmentStudent = is_string($enrolmentStudent) && in_array($enrolmentStudent, $studentValues, true) ? $enrolmentStudent : '';
        $certificateStudents = $module === 'lms' && $type === 'certificates'
            && ($editing !== null || $this->request->getGet('mode') === 'add')
            ? $this->recordsQuery($account, 'lms', 'students')->select('title, field_student_code')
                ->where('archived', 0)->where('field_student_code IS NOT NULL', null, false)
                ->where('field_student_code !=', '')->orderBy('title')->get()->getResultArray() : [];
        $certificateDesign = $module === 'lms' && $type === 'certificates' && ($editing ?? $detail) !== null
            ? $db->table('lms_certificate_designs')
                ->select('theme, issuer, certificate_type, academy_details, assessment_grade, registration_line, grade_scale, msme_logo IS NOT NULL AS has_msme_logo, iso_badge IS NOT NULL AS has_iso_badge, achievement_logo IS NOT NULL AS has_achievement_logo, director_name, director_signature IS NOT NULL AS has_director_signature, teacher_signature IS NOT NULL AS has_teacher_signature, stamp_side, logo_position, background IS NOT NULL AS has_background, logo IS NOT NULL AS has_logo, student_photo IS NOT NULL AS has_photo, show_student_photo, share_screenshot IS NOT NULL AS has_screenshot, COALESCE(JSON_LENGTH(seals), stamp IS NOT NULL) AS seal_count, COALESCE(JSON_LENGTH(stamps), 0) AS stamp_count', false)
                ->where('certificate_id', ($editing ?? $detail)['id'])->get()->getRowArray() : null;
        $certificateRoster = $module === 'lms' && $type === 'certificates' && $detail === null && $editing === null
            && $filters['records'] === '' ? $this->certificateRoster($account, false, $this->schoolPage === 'certificates' ? $lmsCourses : null) : [];
        $certificatePrefill = [];
        $admissionId = $this->request->getGet('admission');
        if ($module === 'lms' && $type === 'certificates' && $editing === null && is_string($admissionId) && ctype_digit($admissionId)) {
            $certificatePrefill = $this->certificateAdmission($account, $admissionId);
        }
        $studentDetails = null;
        $studentRecords = [];
        if ($module === 'lms' && $detail !== null) {
            if ($type === 'students') {
                $studentDetails = $detail;
            } elseif ($type === 'certificates') {
                $matches = $this->recordsQuery($account, 'lms', 'students')
                    ->where(['field_student_code' => $detail['field_admission_number'], 'archived' => 0])
                    ->limit(2)->get()->getResultArray();
                $studentDetails = count($matches) === 1 && strcasecmp($matches[0]['title'], $detail['title']) === 0
                    ? $matches[0] : null;
            }
            if ($studentDetails !== null) {
                $uniqueName = $this->recordsQuery($account, 'lms', 'students')
                    ->where(['title' => $studentDetails['title'], 'archived' => 0])->countAllResults() === 1;
                foreach (['student-courses', 'fee-collection', 'fee-calendar', 'receipts'] as $category) {
                    $student = $this->recordsQuery($account, 'lms', $category)->where('archived', 0)->groupStart();
                    if ($uniqueName) {
                        $student->where('field_student', $studentDetails['title']);
                    }
                    $code = $studentDetails['field_student_code'];
                    if ($code !== null && $code !== '') {
                        $student->orWhere('field_student', $code);
                    }
                    if (! $uniqueName && ($code === null || $code === '')) {
                        continue;
                    }
                    $studentRecords[$category] = $student->groupEnd()->orderBy('id', 'DESC')->get()->getResultArray();
                }
            }
        }
        $feeSummary = $module === 'lms' && $type === 'student-courses' && $detail !== null ? $this->feeSummary($account, $detail) : null;
        $emiHistory = [];
        $emiSchedule = [];
        if ($module === 'lms' && $type === 'fee-collection' && $detail !== null) {
            $emiHistory = [$detail];
            if (! empty($detail['enrolment_id']) && ! $detail['archived']) {
                $admission = $this->recordsQuery($account, 'lms', 'student-courses')
                    ->where(['id' => $detail['enrolment_id'], 'archived' => 0])->get()->getRowArray();
                if ($admission !== null) {
                    $admissionFees = $this->feeSummary($account, $admission);
                    $emiSchedule = $admissionFees['schedule'];
                    $emiHistory = $admissionFees['payments'];
                }
            }
        }
        $receiptContact = null;
        $receiptSchoolDetails = [];
        if ($module === 'lms' && $type === 'receipts' && $detail !== null && ! empty($detail['field_student'])) {
            $receiptContact = $this->receiptStudent($account, $detail['field_student']);
            $receiptSchoolDetails = $this->receiptSchoolDetails($account, $detail, $receiptContact);
        }
        $calendarTab = null;
        $calendarDues = null;
        if ($module === 'lms' && $type === 'fee-calendar') {
            $calendarTab = $this->request->getGet('calendar_tab');
            if (! in_array($calendarTab, ['overview', 'dues', 'records'], true)) {
                $calendarTab = match (true) {
                    $this->request->getGet('due_status') !== null => 'dues',
                    $this->request->getGet('records') !== null || $filters['q'] !== '' || $filters['status'] !== '' => 'records',
                    default => 'overview',
                };
            }
            if ($calendarTab !== 'records' && $detail === null && $editing === null && $this->request->getGet('mode') !== 'add') {
                $calendarDues = $this->upcomingStudentFees($account, $this->schoolPage === 'fees');
                if ($this->schoolPage === 'fees') {
                    $calendarDues['students'] = array_values(array_filter($calendarDues['students'], static fn ($fee) =>
                        (($filters['school_class'] ?? '') === '' || ($fee['course'] ?? '') === $filters['school_class'])
                        && (($filters['school_section'] ?? '') === '' || ($fee['section'] ?? '') === $filters['school_section'])
                        && ($schoolFeeIds === null || in_array($fee['admission'] ?? null, $schoolFeeIds, true))));
                }
            }
        }
        $schoolBusRoster = $module === 'school' && $type === 'bus-routes' && $detail !== null
            ? $this->schoolBusRoster($account, (string) $detail['id']) : null;
        $schoolBusStudents = $module === 'school' && $type === 'bus-routes' && $detail === null
            ? $this->schoolBusStudents($account, array_column($rows, 'id')) : [];
        $schoolBusStudentView = false;
        $studentFilter = $this->request->getGet('student');
        if ($schoolBusRoster !== null && $studentFilter !== null) {
            $schoolBusRoster = array_values(array_filter($schoolBusRoster,
                static fn ($student) => is_string($studentFilter) && (string) $student['id'] === $studentFilter));
            if ($schoolBusRoster === []) {
                throw PageNotFoundException::forPageNotFound();
            }
            $schoolBusStudentView = true;
        }
        if ($schoolStudentIds !== null && $transport) {
            $studentKeys = array_fill_keys($schoolStudentIds, true);
            $schoolBusStudents = array_map(static fn ($students) => array_intersect_key($students, $studentKeys), $schoolBusStudents);
            if ($schoolBusRoster !== null && !$schoolBusStudentView) {
                $schoolBusRoster = array_values(array_filter($schoolBusRoster, static fn ($student) => isset($studentKeys[$student['id']])));
                foreach ($schoolBusRoster as &$student) {
                    $student['fees'] = array_values(array_filter($student['fees'], static fn ($fee) =>
                        (($filters['school_class'] ?? '') === '' || $fee['course'] === $filters['school_class'])
                        && (($filters['school_section'] ?? '') === '' || ($fee['section'] ?? '') === $filters['school_section'])));
                }
                unset($student);
            }
        }
        $schoolCanAssign = $this->canDelegated($account, 'School', 'transport-assignments', 'add');
        $recordActions = ['add' => true, 'edit' => true, 'delete' => true];
        if ($transport) {
            foreach ($recordActions as $action => $_) {
                $recordActions[$action] = $this->canDelegated($account, 'School', $type, $action);
            }
        }
        foreach ($disabledActions as $action => $disabled) {
            if (isset($recordActions[$action]) && $disabled) {
                $recordActions[$action] = false;
            }
        }
        $schoolStudentOverview = [];
        if (in_array($this->schoolPage, ['students', 'admissions'], true)) {
            $feesByStudent = [];
            $feesByAdmission = [];
            foreach ($this->upcomingStudentFees($account, true)['students'] as $fee) {
                if (isset($fee['student_id'], $fee['admission'])) {
                    $feesByStudent[$fee['student_id']][] = $fee;
                    $feesByAdmission[$fee['admission']] = $fee;
                }
            }
            $routes = $this->schoolReferenceOptions($account, 'school-route');
            $routesByStudent = [];
            foreach ($this->recordsQuery($account, 'school', 'transport-assignments')->select('field_student, field_bus_route, field_bus_fee, field_bus_fee_paid, field_bus_fee_due_date')
                ->where(['archived' => 0, 'record_status' => 'active'])->get()->getResultArray() as $assignment) {
                if (isset($routes[$assignment['field_bus_route']])) {
                    $routesByStudent[$assignment['field_student']][$assignment['field_bus_route']] = $assignment + ['name' => $routes[$assignment['field_bus_route']]];
                }
            }
            foreach ($detail === null ? $rows : [$detail] as $record) {
                $admission = $this->schoolPage === 'admissions' ? ($feesByAdmission[$record['id']] ?? null) : null;
                $studentId = $this->schoolPage === 'students' ? $record['id'] : ($admission['student_id'] ?? 0);
                $schoolStudentOverview[$record['id']] = [
                    'fees' => $this->schoolPage === 'students' ? ($feesByStudent[$studentId] ?? []) : ($admission === null ? [] : [$admission]),
                    'routes' => $routesByStudent[$studentId] ?? [],
                ];
            }
        }
        $schoolTeacherSchedule = null;
        if ($this->schoolPage === 'teachers' && $detail !== null) {
            $schoolTeacherSchedule = $this->recordsQuery($account, 'school', 'timetable')
                ->select('field_class, field_section, field_subject, field_weekday, field_start_time, field_end_time')
                ->where(['field_teacher' => $detail['id'], 'archived' => 0])
                ->orderBy('field_weekday')->orderBy('field_start_time')->get()->getResultArray();
            $classLabels = $this->schoolReferenceOptions($account, 'school-class', true);
            $dayLabels = $this->schoolReferenceOptions($account, 'school-weekday');
            foreach ($schoolTeacherSchedule as &$lesson) {
                $lesson['class'] = $classLabels[$lesson['field_class']] ?? '';
                $lesson['weekday'] = $dayLabels[$lesson['field_weekday']] ?? '';
            }
            unset($lesson);
        }
        $schoolPage = $this->schoolPage;
        $schoolOptions = [];
        $schoolLabels = [];
        foreach ($fields as [, $format]) {
            if (str_starts_with($format, 'school-')) {
                $schoolOptions[$format] = $this->schoolReferenceOptions($account, $format);
                $schoolLabels[$format] = $this->schoolReferenceOptions($account, $format, true);
            }
        }
        $schoolSummary = $module === 'school' && $type === null ? $this->schoolDashboard($account) : null;
        return view('mlm/shared/company_module', compact('account', 'company', 'module', 'type', 'label', 'types', 'fields', 'rows', 'metrics', 'dashboardBars', 'editing', 'detail', 'filters', 'userSummary', 'formRules', 'feeSummary', 'feeRecordStatuses', 'enrolmentStatuses', 'receiptContact', 'receiptSchoolDetails', 'emiHistory', 'emiSchedule', 'calendarDues', 'calendarTab', 'pageSize', 'page', 'totalRecords')
            + compact('recordActions', 'schoolTeacherSchedule', 'schoolStudentOverview', 'schoolFilterOptions', 'schoolBusRoster', 'schoolBusStudents', 'schoolBusStudentView', 'schoolCanAssign', 'schoolPage', 'schoolOptions', 'schoolLabels', 'schoolSummary', 'statuses', 'availableStatuses', 'statusSettings', 'lmsCourses', 'lmsSubjects', 'lmsStudents', 'certificateStudents', 'studentDetails', 'studentRecords', 'certificateDesign', 'certificateRoster', 'certificatePrefill', 'courseDurations', 'lmsBatches', 'enrolmentStudent', 'topicRoadmap', 'receiptPaymentModes'));
    }

    // Naya record ya badla hua record save karta hai.
    public function save(string $module, string $type)
    {
        $transport = $module === 'school' && in_array($type, ['bus-routes', 'transport-assignments'], true);
        $permission = match (true) {
            in_array($this->field('action'), ['archive', 'restore', 'delete'], true) => 'delete',
            $this->field('id') !== '' => 'edit',
            default => 'add',
        };
        $account = $transport ? $this->schoolTransportAccount($permission, $type) : $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        [, , $fields] = $this->definition($module, $type);
        $path = $this->schoolPage === null ? 'mlm/modules/' . $module . '/' . $type : 'mlm/school/records/' . $this->schoolPage;
        $back = redirect()->to(site_url($path))->withCookies();
        $schoolRegister = $this->schoolPage ?? ($module === 'school' ? $type : null);
        if ($schoolRegister !== null && !empty($this->schoolDisabledActions($account)[$schoolRegister][$permission])) {
            return $back->with('mlm_error', 'This action is disabled for this School register.');
        }
        $id = $this->field('id');
        $records = $this->recordsQuery($account, $module, $type);
        if ($this->schoolPage !== null && $id !== '') {
            $this->limitToSchoolRegister($records, $account, $this->schoolPage);
        }
        if ($id !== '' && (! ctype_digit($id) || (clone $records)->where('id', $id)->countAllResults() === 0)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $action = $this->field('action');
        if ($id !== '' && $module === 'lms' && in_array($type, ['fee-collection', 'receipts'], true)) {
            $linkedColumn = $type === 'receipts' ? 'payment_id' : 'enrolment_id';
            $linked = (clone $records)->select($linkedColumn)->where('id', $id)->get()->getRowArray();
            if (! empty($linked[$linkedColumn])) {
                return $back->with('mlm_error', 'Automatically issued payment records and receipts are read-only.');
            }
        }
        if ($id !== '' && in_array($action, ['archive', 'restore', 'delete'], true)) {
            $backQuery = [];
            foreach (['q', 'status', 'records', 'course', 'payment_mode'] as $key) {
                $value = $this->request->getPost($key);
                if (is_string($value) && trim($value) !== '') {
                    $backQuery[$key] = trim($value);
                }
            }
            foreach (['page', 'page_size'] as $key) {
                $value = $this->request->getPost($key);
                if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
                    $backQuery[$key] = (int) $value;
                }
            }
            $backUrl = site_url($path) . ($backQuery === [] ? '' : '?' . http_build_query($backQuery));
            $back = redirect()->to($backUrl)->withCookies();
            if ($action === 'delete') {
                if ($this->request->getPost('records') !== 'archived') {
                    return $back->with('mlm_error', 'Move this record to the bin before deleting it permanently.');
                }
                $deleted = $records->where(['id' => $id, 'archived' => 1])->delete();
                return $deleted ? $back->with('mlm_success', 'Record permanently deleted.')
                    : $back->with('mlm_error', 'Only records in the bin can be permanently deleted.');
            }
            $updated = $records->where('id', $id)->update(['archived' => $action === 'archive', 'updated_at' => date('Y-m-d H:i:s')]);
            return $updated ? $back->with('mlm_success', $action === 'archive' ? 'Record archived.' : 'Record restored.')
                : $back->with('mlm_error', 'Record could not be updated.');
        }

        $title = $this->field('title');
        $status = $this->field('status');
        $validationRedirect = redirect()->to(site_url($path) . ($id === '' ? '?mode=add' : '?edit=' . $id))->withCookies();
        $company = db_connect()->table('companies')->select('status_settings, form_field_settings, certificate_default_theme, certificate_custom_themes')->where('id', $account['company_id'])->get()->getRowArray();
        $company['certificate_custom_themes'] = json_decode($company['certificate_custom_themes'] ?? '{}', true) ?? [];
        $rules = $this->formRules($company, $module, $type);
        $certificate = $module === 'lms' && $type === 'certificates';
        $certificateGenerate = $certificate && $this->field('certificate_generate') === '1';
        $admissionCourses = [];
        $admissionDuration = 0;
        if ($module === 'lms' && $type === 'student-courses') {
            $submittedCourses = $this->request->getPost('admission_courses');
            if (is_array($submittedCourses)) {
                $admissionCourses = array_values(array_unique(array_filter(array_map(
                    static fn ($course) => is_string($course) ? trim($course) : '', $submittedCourses
                ))));
            }
            if ($admissionCourses !== []) {
                $courseRows = $this->recordsQuery($account, 'lms', 'courses')->select('title, field_duration_months')
                    ->where('archived', 0)->whereIn('title', $admissionCourses)->get()->getResultArray();
                if (count($courseRows) !== count($admissionCourses)) {
                    return $validationRedirect->with('mlm_error', 'Choose courses from the available LMS course list.');
                }
                $courseDurations = array_column($courseRows, 'field_duration_months', 'title');
                foreach ($admissionCourses as $courseName) {
                    $months = $courseDurations[$courseName] ?? null;
                    if ($months === null || ! ctype_digit((string) $months) || (int) $months < 1) {
                        return $validationRedirect->with('mlm_error', 'Set each selected course duration in LMS Courses first.');
                    }
                    $admissionDuration += (int) $months;
                }
                if ($admissionDuration > 120) {
                    return $validationRedirect->with('mlm_error', 'Combined course duration cannot exceed 120 months.');
                }
            }
            if ($admissionCourses === [] && $id !== '') {
                $savedAdmission = $this->recordsQuery($account, 'lms', 'student-courses')->select('field_course, details')
                    ->where(['id' => $id, 'archived' => 0])->get()->getRowArray();
                if ($savedAdmission !== null) {
                    $savedDetails = json_decode($savedAdmission['details'] ?? '[]', true) ?: [];
                    $admissionCourses = is_array($savedDetails['_certificate_courses'] ?? null)
                        ? array_values(array_filter($savedDetails['_certificate_courses'], 'is_string'))
                        : array_values(array_filter(explode(' + ', (string) $savedAdmission['field_course'])));
                    if ($admissionCourses !== []) {
                        $courseRows = $this->recordsQuery($account, 'lms', 'courses')->select('title, field_duration_months')
                            ->where('archived', 0)->whereIn('title', $admissionCourses)->get()->getResultArray();
                        if (count($courseRows) === count($admissionCourses)) {
                            foreach ($courseRows as $courseRow) {
                                $admissionDuration += (int) $courseRow['field_duration_months'];
                            }
                        }
                    }
                }
            }
            if ($admissionCourses === []) {
                return $validationRedirect->with('mlm_error', 'Select at least one course for this student admission.');
            }
        }
        $existing = $id !== '' ? (clone $records)->where('id', $id)->get()->getRowArray() : [];
        $admission = [];
        if ($certificate && $id === '') {
            $admissionId = $this->field('admission');
            if (ctype_digit($admissionId)) {
                $validationRedirect = redirect()->to(site_url($path) . '?mode=add&admission=' . $admissionId)->withCookies();
            }
            $admission = ctype_digit($admissionId) ? $this->certificateAdmission($account, $admissionId) : [];
            if ($admission === []) {
                return $validationRedirect->with('mlm_error', 'Complete the student admission, course, joining date, end date and duration in Student Courses first.');
            }
            $title = $admission['title'];
        } elseif ($certificate && ! empty($existing['enrolment_id'])) {
            $admission = $existing;
            $title = $existing['title'];
        }
        $settings = CompanyStatuses::load($company['status_settings']);
        $statuses = $module === 'master' ? $settings['records'] : array_diff_key($settings['records'], ['cancelled' => true]);
        if ($certificate && $this->field('certificate_status_update') === '1') {
            $statusRow = $id !== '' ? (clone $records)->select('record_status, custom_status, field_admission_number')->where('id', $id)->get()->getRowArray() : null;
            if ($statusRow === null || ! isset($statuses[$status])) {
                return redirect()->to(site_url($path) . ($id !== '' ? '?view=' . $id : ''))->withCookies()
                    ->with('mlm_error', 'Choose a valid certificate status.');
            }
            if (! $statuses[$status]['enabled'] && $status !== 'completed' && ($statusRow['custom_status'] ?? $statusRow['record_status']) !== $status) {
                return redirect()->to(site_url($path) . '?view=' . $id)->withCookies()
                    ->with('mlm_error', 'Choose a status enabled in Setup.');
            }
            $certificatePhotoRule = $this->formRules($company, 'lms', 'certificates')['certificate_student_photo'] ?? 'optional';
            $savedDesign = db_connect()->table('lms_certificate_designs')
                ->select('student_photo IS NOT NULL AS has_photo', false)->where('certificate_id', $id)->get()->getRowArray() ?? [];
            $design = null;
            if ($certificatePhotoRule !== 'hidden' && $status === 'completed' && empty($savedDesign['has_photo'])) {
                $student = $this->recordsQuery($account, 'lms', 'students')->select('student_photo')
                    ->where(['field_student_code' => $statusRow['field_admission_number'], 'archived' => 0])->get()->getRowArray();
                try {
                    $design = $this->certificateGenerationInput(
                        $company['certificate_default_theme'] ?? 'classic',
                        $certificatePhotoRule === 'required',
                        $student['student_photo'] ?? null
                    );
                } catch (\DomainException $error) {
                    return redirect()->to(site_url($path) . '?view=' . $id)->withCookies()->with('mlm_error', $error->getMessage());
                }
            }
            $db = db_connect();
            if ($design !== null) {
                $db->transStart();
                $db->table('lms_certificate_designs')->upsert($design + ['certificate_id' => $id]);
            }
            $updated = $records->where('id', $id)->update([
                'record_status' => $statuses[$status]['base'] ?? $status,
                'custom_status' => str_starts_with($status, 'custom_') ? $status : null,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            if ($design !== null) {
                $updated = $db->transComplete() && $updated;
            }
            $statusRedirect = redirect()->to(site_url($path) . '?view=' . $id);
            return $statusRedirect->withCookies()
                ->with($updated ? 'mlm_success' : 'mlm_error', $updated ? 'Certificate status updated.' : 'Certificate status could not be updated.');
        }
        if ($title === '' || ! mb_check_encoding($title, 'UTF-8') || mb_strlen($title) > 160
            || ! isset($statuses[$status])) {
            return $validationRedirect->with('mlm_error', 'Enter a name and select a valid status.');
        }
        if (! $statuses[$status]['enabled'] && ! ($certificate && $status === 'completed')) {
            $previous = $id === '' ? null : (clone $records)->select('record_status, custom_status')->where('id', $id)->get()->getRowArray();
            if (($previous['custom_status'] ?? $previous['record_status'] ?? null) !== $status) {
                return $validationRedirect->with('mlm_error', 'Choose a status enabled in Setup.');
            }
        }
        $details = [];
        $columns = [];
        foreach ($fields as $index => [$name, $format, $column]) {
            if (! $certificate && ($rules[$column] ?? '') === 'hidden') {
                $details[$index] = $existing[$column] ?? '';
                continue;
            }
            $value = $admission === [] ? $this->field('field_' . $index) : (string) ($admission[$column] ?? '');
            if ($this->schoolPage === 'classes' && in_array($column, ['field_course_code', 'field_duration_months'], true)) {
                $value = (string) ($existing[$column] ?? ($column === 'field_duration_months' ? 12 : ''));
            }
            if ($module === 'lms' && $type === 'student-courses' && $column === 'field_course' && $admissionCourses !== []) {
                $value = $admissionCourses[0];
            }
            if ($module === 'lms' && $type === 'student-courses' && $column === 'field_duration_months' && $admissionCourses !== []) {
                $value = (string) $admissionDuration;
            }
            if ($module === 'lms' && $type === 'student-courses' && $column === 'field_end_date'
                && $admissionCourses !== [] && ! empty($columns['field_enrolment_date'])) {
                $value = $this->admissionEndDate($columns['field_enrolment_date'], $admissionDuration);
            }
            if ($certificate && $column === 'field_duration_months' && $value === '') {
                $course = $this->recordsQuery($account, 'lms', 'courses')->select('field_duration_months')
                    ->where(['title' => $columns['field_course'] ?? '', 'archived' => 0])->get()->getRowArray();
                $value = (string) ($course['field_duration_months'] ?? '');
            }
            if ($module === 'lms' && $type === 'student-courses' && $column === 'field_duration_months' && $value === ''
                && ! empty($columns['field_course'])) {
                $course = $this->recordsQuery($account, 'lms', 'courses')->select('field_duration_months')
                    ->where(['title' => $columns['field_course'], 'archived' => 0])->limit(2)->get()->getResultArray();
                $value = count($course) === 1 ? (string) $course[0]['field_duration_months'] : '';
            }
            if ($column === 'field_payment_status') {
                $value = strcasecmp($value, 'Payment pending') === 0 ? 'Pending' : $value;
                $tone = CompanyStatuses::PAYMENTS[$value] ?? (str_starts_with($value, 'custom_') ? $value : '');
                if ($value !== '' && ! ($settings['payments'][$tone]['enabled'] ?? false)) {
                    $savedStatus = $id === '' ? null : (clone $records)->select($column)->where('id', $id)->get()->getRowArray();
                    $previous = $savedStatus[$column] ?? '';
                    if ($value !== (strcasecmp($previous, 'Payment pending') === 0 ? 'Pending' : $previous)) {
                        return $validationRedirect->with('mlm_error', 'Choose a valid payment status.');
                    }
                }
            }
            if ($column === 'field_project_or_service') {
                $choices = \Config\MlmModules::CLIENT_SERVICES;
                if ($id !== '') {
                    $saved = (clone $records)->select($column)->where('id', $id)->get()->getRowArray();
                    $choices = array_merge($choices, explode(', ', $saved[$column] ?? ''));
                }
                $submitted = $this->request->getPost('client_services');
                if (is_array($submitted)) {
                    $submitted = array_filter($submitted, 'is_string');
                    $value = implode(', ', array_intersect(array_unique(array_filter($choices)), $submitted));
                } elseif ($this->request->getPost('client_services_present') === '1') {
                    $value = '';
                }
            }
            if ($column === 'field_project_total' && $value !== '' && ! preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D', $value)) {
                return $validationRedirect->with('mlm_error', 'Enter a non-negative project total with up to two decimal places.');
            }
            if ($module === 'lms' && $type === 'receipts' && $column === 'field_receipt_number' && $id === '') {
                $value = 'RCPT-M-' . strtoupper(bin2hex(random_bytes(8)));
            }
            if ((($certificate && $column !== 'field_batch') || ($rules[$column] ?? '') === 'required') && $value === ''
                && ! ($this->schoolPage === 'classes' && $column === 'field_course_code')) {
                return $validationRedirect->with('mlm_error', $name . ' is required.');
            }
            if (! $this->validValue($value, $format)) {
                return $validationRedirect->with('mlm_error', 'Check the value for ' . $name . '.');
            }
            if ($module === 'lms' && in_array($type, ['courses', 'student-courses'], true) && $column === 'field_duration_months' && $value !== ''
                && (! ctype_digit($value) || (int) $value < 1 || (int) $value > 120)) {
                return $validationRedirect->with('mlm_error', 'Course duration must be between 1 and 120 months.');
            }
            if ($module === 'lms' && $type === 'topics' && $column === 'field_day_number'
                && ($value === '' || ! ctype_digit($value) || (int) $value < 1 || (int) $value > 9999)) {
                return $validationRedirect->with('mlm_error', 'Enter a roadmap day number from 1 to 9999.');
            }
            $optionalFreePeriodReference = $module === 'school' && $type === 'timetable'
                && ($columns['field_period_type'] ?? '') === 'free'
                && in_array($column, ['field_class', 'field_section'], true);
            if ($optionalFreePeriodReference) {
                $value = '';
            }
            if (str_starts_with($format, 'school-') && ! $optionalFreePeriodReference
                && ! isset($this->schoolReferenceOptions($account, $format)[$value])
                && ($value === '' || $value !== ($existing[$column] ?? null))) {
                return $validationRedirect->with('mlm_error', 'Select an available ' . strtolower($name) . '.');
            }
            if ($module === 'school' && in_array($column, ['field_salary_due', 'field_salary_paid'], true)
                && ! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $value)) {
                return $validationRedirect->with('mlm_error', 'Enter salary due and salary paid, using 0 if unpaid.');
            }
            if ($column === 'field_total_fee' && $value !== '' && ! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $value)) {
                return $validationRedirect->with('mlm_error', 'Enter a non-negative total fee with up to two decimal places.');
            }
            $details[$index] = $value;
            $columns[$column] = $value === '' ? null : $value;
        }
        if ($this->schoolPage === 'admissions') {
            $admissionFee = $this->field('admission_fee');
            if ($admissionFee !== '' && !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $admissionFee)) {
                return $validationRedirect->with('mlm_error', 'Enter a non-negative admission fee with up to two decimal places.');
            }
            $columns['field_admission_fee'] = $admissionFee === '' ? null : $admissionFee;
        }
        if ($this->schoolPage === 'admissions') {
            $class = $this->recordsQuery($account, 'lms', 'courses')->where(['title' => $columns['field_course'] ?? '', 'archived' => 0])
                ->where('school_grade_level IS NOT NULL', null, false)->countAllResults();
            if (count($admissionCourses) !== 1 || !$class || !in_array($columns['field_batch'] ?? '', ['A', 'B', 'C'], true)
                || empty($columns['field_student']) || empty($columns['field_enrolment_date'])) {
                return $validationRedirect->with('mlm_error', 'Choose one school class, section A–C, a student and admission date.');
            }
        }
        if ($module === 'school') {
        $invalidSchoolRecord = match ($type) {
                'attendance' => empty($columns['field_teacher']) || empty($columns['field_attendance_date'])
                    || empty($columns['field_attendance_status']),
                'timetable' => empty($columns['field_season']) || empty($columns['field_period_type'])
                    || empty($columns['field_subject']) || empty($columns['field_weekday'])
                    || empty($columns['field_period_number']) || (int) ($columns['field_period_number'] ?? 0) < 1
                    || (int) ($columns['field_period_number'] ?? 0) > 8
                    || empty($columns['field_start_time']) || empty($columns['field_end_time'])
                    || $columns['field_start_time'] >= $columns['field_end_time']
                    || (($columns['field_period_type'] ?? '') === 'free'
                        ? empty($columns['field_teacher'])
                        : (empty($columns['field_class']) || !in_array($columns['field_section'] ?? '', ['A', 'B', 'C'], true)
                            || empty($columns['field_teacher']))),
                'exams' => empty($columns['field_subject']) || empty($columns['field_exam_date'])
                    || (float) ($columns['field_maximum_marks'] ?? 0) <= 0,
                'games' => empty($columns['field_student']) || empty($columns['field_class'])
                    || !in_array($columns['field_section'] ?? '', ['A', 'B', 'C'], true)
                    || empty($columns['field_game_sport']) || empty($columns['field_event_date'])
                    || !in_array($columns['field_participation_status'] ?? '', ['registered', 'participated'], true),
                default => false,
            };
            if ($invalidSchoolRecord) {
                $message = $type === 'games'
                    ? 'Enter the event name, school student, class, section, game and date, then select the participation status.'
                    : ($type === 'attendance'
                        ? 'Choose a teacher, attendance date and attendance status.'
                        : ($type === 'timetable'
                            ? 'Choose the season, period type, teacher and time. Class lessons and games also need a class and section.'
                            : 'Complete the date, subject, times or marks required for this school record.'));
                return $validationRedirect->with('mlm_error', $message);
            }
        }
        if ($module === 'school' && $type === 'games') {
            $class = $this->recordsQuery($account, 'lms', 'courses')->select('title')
                ->where(['id' => $columns['field_class'], 'archived' => 0])->where('school_grade_level IS NOT NULL', null, false)
                ->get()->getRowArray();
            $student = $this->recordsQuery($account, 'lms', 'students')->select('title, field_student_code')
                ->where(['id' => $columns['field_student'], 'archived' => 0])->get()->getRowArray();
            if ($class === null || $student === null) {
                return $validationRedirect->with('mlm_error', 'Choose an active school student and class.');
            }
            $admission = $this->recordsQuery($account, 'lms', 'student-courses')->where([
                'field_course' => $class['title'], 'field_batch' => $columns['field_section'], 'archived' => 0,
            ])->groupStart()->where('field_student', (string) $student['field_student_code'])
                ->orWhere('field_student', $student['title'])->groupEnd()->countAllResults();
            if ($admission === 0) {
                return $validationRedirect->with('mlm_error', 'The student must have an admission in this class and section before adding game participation.');
            }
            if ($columns['field_participation_status'] === 'participated' && $columns['field_event_date'] > date('Y-m-d')) {
                return $validationRedirect->with('mlm_error', 'A future game cannot be marked as participated yet.');
            }
        }
        if ($module === 'school' && $type === 'transport-assignments') {
            $busFee = (string) ($columns['field_bus_fee'] ?? '0');
            $busPaid = (string) ($columns['field_bus_fee_paid'] ?? '0');
            if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $busFee)
                || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $busPaid)
                || (float) $busPaid > (float) $busFee) {
                return $validationRedirect->with('mlm_error', 'Enter a non-negative bus fee. Bus fee paid cannot exceed the amount due.');
            }
        }
        if ($module === 'school' && $type === 'teacher-salaries') {
            if (empty($columns['field_salary_month']) || (float) $columns['field_salary_paid'] > (float) $columns['field_salary_due']
                || ((float) $columns['field_salary_paid'] > 0 && empty($columns['field_payment_date']))) {
                return $validationRedirect->with('mlm_error', 'Select a salary month and enter a payment date for any payment within the amount due.');
            }
        }
        if ($certificate) {
            $months = $columns['field_duration_months'];
            if (mb_strlen($columns['field_admission_number']) > 100 || ! ctype_digit($months) || (int) $months < 1 || (int) $months > 120
                || $columns['field_end_date'] < $columns['field_joining_date']) {
                return $validationRedirect->with('mlm_error', 'Check the admission number, course dates and duration (1–120 months).');
            }
            $course = $columns['field_course'];
            if ($admission === [] && $course !== ($existing['field_course'] ?? null) && db_connect()->table('lms_courses')
                ->where(['company_id' => $account['company_id'], 'archived' => 0, 'title' => $course])->countAllResults() === 0) {
                return $validationRedirect->with('mlm_error', 'Select an available course from LMS.');
            }
        }
        if ($module === 'lms' && $type === 'student-courses' && ! empty($columns['field_end_date'])
            && ! empty($columns['field_enrolment_date']) && $columns['field_end_date'] < $columns['field_enrolment_date']) {
            return $validationRedirect->with('mlm_error', 'End date must be on or after the enrolment date.');
        }
        if ($module === 'lms' && $type === 'topics' && db_connect()->table('lms_courses')->where([
            'company_id' => $account['company_id'], 'archived' => 0, 'title' => $columns['field_course'] ?? '',
        ])->countAllResults() === 0) {
            return $validationRedirect->with('mlm_error', 'Choose an available course from LMS.');
        }
        if ($module === 'lms' && $type === 'student-courses' && $admissionCourses !== []) {
            $details['_certificate_courses'] = $admissionCourses;
        }
        $data = ['title' => $title, 'record_status' => $statuses[$status]['base'] ?? $status,
            'custom_status' => str_starts_with($status, 'custom_') ? $status : null, 'details' => json_encode($details, JSON_THROW_ON_ERROR),
            'updated_at' => date('Y-m-d H:i:s')] + $columns;
        if ($certificate && $id === '') {
            $data += ['enrolment_id' => $admission['enrolment_id'], 'teacher_name' => $admission['teacher_name']];
        }
        if ($module === 'lms' && $type === 'students') {
            $studentPhoto = $this->request->getFile('student_photo');
            if ($studentPhoto !== null && $studentPhoto->getError() !== UPLOAD_ERR_NO_FILE) {
                try {
                    $data['student_photo'] = \App\Libraries\WebpImage::upload($studentPhoto, 6 * 1024 * 1024, 4096, 900);
                } catch (\DomainException $error) {
                    return $validationRedirect->with('mlm_error', 'Student photo: ' . $error->getMessage());
                }
            }
        }
        if (in_array(config('MlmModules')->recordTable($module, $type), \Config\MlmModules::WEBSITE_RECORDS, true)
            && $this->request->getPost('website_publish_form') === '1') {
            $data['website_published'] = $this->request->getPost('website_published') === '1';
        }
        $db = db_connect();
        if ($module === 'lms' && $type === 'student-courses' && $id !== '' && $this->recordsQuery($account, 'lms', 'fee-collection')
                ->where('enrolment_id', $id)->countAllResults() > 0) {
            foreach (['field_total_fee', 'field_admission_fee', 'field_course', 'field_student', 'field_duration_months', 'field_end_date', 'field_enrolment_date'] as $locked) {
                $columns[$locked] = $existing[$locked];
            }
            $data = array_replace($data, $columns);
            $savedDetails = json_decode($existing['details'] ?? '[]', true) ?: [];
            $details['_certificate_courses'] = is_array($savedDetails['_certificate_courses'] ?? null)
                ? $savedDetails['_certificate_courses'] : array_filter(explode(' + ', (string) ($existing['field_course'] ?? '')));
            $data['details'] = json_encode($details, JSON_THROW_ON_ERROR);
        }
        $design = null;
        $studentPhotoUploaded = false;
        if ($certificateGenerate) {
            try {
                $photoUpload = $this->request->getFile('certificate_student_photo');
                $studentPhotoUploaded = $photoUpload !== null && $photoUpload->getError() !== UPLOAD_ERR_NO_FILE;
                $design = $this->certificateGenerationInput(
                    $company['certificate_default_theme'] ?? 'classic',
                    $status === 'completed' && ($rules['certificate_student_photo'] ?? 'optional') === 'required',
                    ($rules['certificate_student_photo'] ?? 'optional') === 'hidden' ? null : ($admission['student_photo'] ?? null)
                );
            } catch (\DomainException $error) {
                return $validationRedirect->with('mlm_error', $error->getMessage());
            }
            $db->transStart();
        }
        if ($this->schoolPage === 'classes') {
            $grade = $this->field('school_grade_level');
            $fee = $columns['field_fee'] ?? '';
            if (!isset(\Config\MlmModules::SCHOOL_CLASS_LEVELS[$grade])
                || ($fee !== '' && !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', (string) $fee))) {
                return $validationRedirect->with('mlm_error', 'Choose a class level and enter a non-negative fee if available.');
            }
            try {
                $this->saveSchoolClass($account, $id, $data, (int) $grade);
                return $back->with('mlm_success', 'Class and sections A, B and C saved.');
            } catch (\DomainException $error) {
                return $validationRedirect->with('mlm_error', $error->getMessage());
            }
        }
        if ($this->schoolPage === 'students') {
            $data['school_student'] = 1;
        }
        $saved = $id === ''
            ? $db->table(config('MlmModules')->recordTable($module, $type))->insert($data + ['company_id' => $account['company_id']])
            : $records->where('id', $id)->update($data);
        $newCertificateId = $certificate && $id === '' && $saved ? $db->insertID() : 0;
        if ($design !== null) {
            if ($saved) {
                // Keep the certificate ID captured after INSERT. Saving a student photo runs an UPDATE,
                // which resets mysqli's last insert ID before the design row is written.
                $certificateId = $id === '' ? $newCertificateId : (int) $id;
                if ($studentPhotoUploaded && isset($design['student_photo'])) {
                    $db->table('lms_students')->where([
                        'company_id' => $account['company_id'],
                        'field_student_code' => $admission['field_admission_number'],
                        'archived' => 0,
                    ])->update(['student_photo' => $design['student_photo']]);
                }
                $db->table('lms_certificate_designs')->upsert($design + ['certificate_id' => $certificateId]);
            }
            $saved = $db->transComplete() && $saved;
        }
        if ($saved && $newCertificateId) {
            if ($status === 'completed') {
                return redirect()->to(site_url($path) . '?view=' . $newCertificateId)->withCookies()
                    ->with('mlm_success', 'Certificate saved. Preview and download are ready.');
            }
            return redirect()->to(site_url($path) . '?view=' . $newCertificateId)->withCookies()
                ->with('mlm_success', 'Certificate saved. Mark it Complete when it is ready to generate the PDF.');
        }
        return $saved ? $back->with('mlm_success', 'Record saved.')
            : $validationRedirect->with('mlm_error', 'Record could not be saved.');
    }
}
