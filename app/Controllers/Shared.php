<?php
// Is file me woh code hai jo kai tab milkar use karte hain.

namespace App\Controllers;

use App\Controllers\Mlm\Mlm;
use CodeIgniter\Exceptions\PageNotFoundException;
use App\Libraries\CompanyStatuses;
use App\Models\Mlm\MlmOperations;
use App\Libraries\SchoolSpreadsheet;

class Shared extends Mlm
{
    protected ?string $schoolPage = null;
    protected const RECENT_LIMIT = 8;
    public const CERTIFICATE_THEMES = [
        'classic' => 'Classic navy and gold',
        'wave' => 'Blue and gold waves',
        'portrait' => 'Formal portrait',
        'academy' => 'Academy blue',
        'emerald' => 'Emerald ribbon',
        'minimal' => 'Modern minimal',
        'award_medal' => 'Outstanding Achievement Medal',
        'iso_9001' => 'ISO 9001 badge (sample)',
        'navy_achievement' => 'Navy Achievement Certificate',
        'sports_award' => 'School Sports Award',
        'employee_award' => 'Employee of the Year Award',
        'excellence_navy' => 'Navy & Gold Certificate of Excellence',
        'eton_sample' => 'Eton Sample · Excellence certificate',
    ];
    public const CERTIFICATE_THEME_IMAGES = [
        'award_medal' => 'achievement-medal.jpg',
        'iso_9001' => 'iso-9001-sample.jpg',
        'navy_achievement' => 'navy-achievement-reference.jpg',
        'sports_award' => 'sports-award-reference.jpg',
        'employee_award' => 'employee-award-reference.jpg',
        'excellence_navy' => 'navy-gold-excellence-reference.png',
        'eton_sample' => 'eton-sample.svg',
    ];

    protected function formRules(array $company, string $module, string $type): array
    {
        $settings = json_decode($company['form_field_settings'] ?? '', true) ?: [];
        return $settings[$module][$type] ?? [];
    }

    protected function schoolDisabledActions(array $account): array
    {
        $row = db_connect()->table('companies')->select('school_action_settings')
            ->where('id', $account['company_id'])->get()->getRowArray();
        return json_decode($row['school_action_settings'] ?? '{}', true) ?: [];
    }

    protected function writeSchoolCsvRow($csv, array $values): void
    {
        fputcsv($csv, array_map(static fn ($value) =>
            is_string($value) && preg_match('/^[\s]*[=+@-]|^[\t\r\n]/', $value) ? "'" . $value : $value, $values), escape: '');
    }

    protected function schoolExportData(array $account, string $register, array $definition): array
    {
        [, $module, $type] = $definition;
        if ($module === null) {
            return $this->schoolSupplementaryExport($account, $register);
        }
        $fields = $this->definition($module, $type)[2];
        if ($register === 'classes') {
            $fields = array_values(array_filter($fields, static fn ($field) => $field[2] === 'field_fee'));
            $fields[] = ['Class level', 'number', 'school_grade_level'];
        }
        if ($register === 'certificates') {
            $fields = array_values(array_filter($fields, static fn ($field) => !in_array($field[2], ['field_duration_months', 'field_joining_date', 'field_end_date'], true)));
        }
        if ($register === 'admissions') {
            $fields = array_values(array_filter($fields, static fn ($field) => $field[2] !== 'field_duration_months'));
            $fields[] = ['Admission fee (INR)', 'number', 'field_admission_fee'];
        }
        $query = $this->recordsQuery($account, $module, $type)
            ->select(['id', 'title', 'record_status', 'custom_status', ...array_column($fields, 2)])
            ->where('archived', 0)->orderBy('id');
        $this->limitToSchoolRegister($query, $account, $register);
        $references = [];
        foreach ($fields as [, $format]) {
            if (str_starts_with($format, 'school-')) {
                $references[$format] = $this->schoolReferenceOptions($account, $format, true);
            }
        }
        $titleLabel = match ($register) {
            'classes' => 'Class name', 'sections' => 'Section name', 'students' => 'Student name',
            'teachers' => 'Teacher name', 'bus-routes' => 'Route name', 'receipts' => 'Receipt reference', default => 'Name',
        };
        $headings = ['Record ID', $titleLabel, ...array_map(static fn ($field) =>
            \Config\MlmModules::schoolFieldLabel($field[2], $field[0]), $fields), 'Status'];
        $rows = [];
        foreach ($query->get()->getResultArray() as $record) {
            $row = [$record['id'], $record['title']];
            foreach ($fields as [, $format, $column]) {
                $value = $record[$column] ?? '';
                $row[] = $column === 'school_grade_level'
                    ? (\Config\MlmModules::SCHOOL_CLASS_LEVELS[$value] ?? $value) : ($references[$format][$value] ?? $value);
            }
            $rows[] = [...$row, $record['custom_status'] ?: $record['record_status']];
        }
        return [$headings, $rows];
    }

    protected function schoolSupplementaryExport(array $account, string $register): array
    {
        $db = db_connect();
        if ($register === 'fee-balances') {
            $rows = [];
            foreach ($this->upcomingStudentFees($account, true)['students'] as $fee) {
                if (!isset($fee['admission'])) {
                    continue;
                }
                $balance = max(0, $fee['total'] - $fee['paid']);
                $date = $fee['next_due'];
                $status = match (true) {
                    $fee['total'] <= 0 => 'Fee not set',
                    $balance === 0 => 'Paid',
                    $date !== null && $date < date('Y-m-d') => 'Overdue',
                    default => 'Pending',
                };
                $rows[] = [$fee['admission'], $fee['student'], $fee['course'], $fee['section'], $date,
                    $fee['total'] / 100, ($fee['admission_fee'] ?? 0) / 100, $fee['paid'] / 100, $balance / 100, $status];
            }
            return [['Record ID', 'Student', 'Class', 'Section', 'Next due date', 'Total fees (INR)', 'Admission fee included (INR)', 'Paid (INR)', 'Balance (INR)', 'Status'], $rows];
        }

        if ($register === 'documents') {
            $rows = $db->table('school_student_documents d')->select('d.id, s.title AS student, d.title, d.filename, d.uploaded_at')
                ->join('lms_students s', 's.id = d.student_id AND s.company_id = d.company_id')
                ->where(['d.company_id' => $account['company_id'], 's.archived' => 0])->orderBy('d.id')->get()->getResultArray();
            return [['Record ID', 'Student', 'Document name', 'Filename', 'Uploaded at'], array_map('array_values', $rows)];
        }

        $records = $db->table('school_exam_results r')
            ->select('r.id, s.title AS student, c.title AS class_name, r.exam_name, r.academic_session, r.percentage, r.passed, n.title AS next_class, r.promoted_section, r.marks')
            ->join('lms_students s', 's.id = r.student_id AND s.company_id = r.company_id')
            ->join('lms_courses c', 'c.id = r.class_id AND c.company_id = r.company_id')
            ->join('lms_courses n', 'n.id = r.promoted_class_id AND n.company_id = r.company_id', 'left')
            ->where(['r.company_id' => $account['company_id'], 's.archived' => 0])->orderBy('r.id')->get()->getResultArray();
        $rows = [];
        foreach ($records as $record) {
            $common = [$record['id'], $record['student'], $record['class_name'], $record['exam_name'], $record['academic_session']];
            if ($register === 'marks') {
                foreach (json_decode($record['marks'], true) ?: [] as $mark) {
                    $rows[] = [...$common, ...$mark];
                }
            } else {
                $rows[] = [...$common, $record['percentage'], $record['passed'] ? 'Pass' : 'Fail', $record['next_class'], $record['promoted_section']];
            }
        }
        $headings = ['Record ID', 'Student', 'Class', 'Exam', 'Academic session'];
        return [$register === 'marks' ? [...$headings, 'Subject', 'Marks obtained', 'Maximum marks']
            : [...$headings, 'Percentage', 'Result', 'Promoted to class', 'Promoted to section'], $rows];
    }

    protected function limitToSchoolRegister($query, array $account, string $register): void
    {
        if ($register === 'classes') {
            $query->where('school_grade_level IS NOT NULL', null, false);
        } elseif ($register === 'students') {
            $query->whereIn('id', $this->schoolStudentProfileIds($account, $this->schoolClassNames($account)) ?: [0]);
        } elseif ($register === 'fees') {
            $students = $this->schoolStudentProfileIds($account, $this->schoolClassNames($account));
            $codes = $this->recordsQuery($account, 'lms', 'students')->select('field_student_code')
                ->whereIn('id', $students ?: [0])->where('field_student_code IS NOT NULL', null, false)
                ->where('field_student_code !=', '');
            $query->whereIn('field_student', $codes);
        } elseif (in_array($register, ['sections', 'admissions', 'payments', 'receipts', 'certificates'], true)) {
            $query->whereIn('field_course', $this->schoolClassNames($account) ?: ['']);
        }
    }

    protected function ensureSchoolResultDocuments(int $companyId): void
    {
        $db = db_connect();
        $existingIds = array_map('intval', array_column(
            $db->table('school_issued_documents')->select('result_id')->where('company_id', $companyId)
                ->where('result_id IS NOT NULL', null, false)->get()->getResultArray(),
            'result_id'
        ));
        $query = $db->table('school_exam_results r')
            ->select('r.*, s.title AS student_name, s.field_student_code, s.field_father_s_name, s.field_phone, s.field_address, c.title AS class_name')
            ->join('lms_students s', 's.id = r.student_id AND s.company_id = r.company_id')
            ->join('lms_courses c', 'c.id = r.class_id AND c.company_id = r.company_id')
            ->where('r.company_id', $companyId);
        if ($existingIds !== []) {
            $query->whereNotIn('r.id', $existingIds);
        }
        foreach ($query->orderBy('r.id')->get()->getResultArray() as $result) {
            $year = preg_match('/^\d{4}/', (string) $result['academic_session'], $yearMatch) ? $yearMatch[0] : date('Y');
            $number = 'SCH-MK-' . $year . '-' . str_pad((string) $result['id'], 6, '0', STR_PAD_LEFT);
            $facts = [
                'Marksheet number' => $number, 'Issue date' => date('d/m/Y'), 'Student' => $result['student_name'],
                'Admission number' => $result['field_student_code'], 'Roll number' => $result['roll_number'] ?? '',
                'Class' => $result['class_name'], 'Section' => $result['section_name'] ?? '',
                'Exam' => $result['exam_name'], 'Academic session' => $result['academic_session'],
                'Result' => $result['passed'] ? 'PASS' : 'FAIL',
                'Percentage' => number_format((float) $result['percentage'], 2) . '%',
            ];
            $snapshot = ['facts' => $facts, 'marks' => json_decode((string) $result['marks'], true) ?: [],
                'document_type' => 'marksheet', 'recipient_name' => $result['student_name'], 'result_id' => (int) $result['id']];
            $db->table('school_issued_documents')->insert([
                'company_id' => $companyId, 'result_id' => (int) $result['id'], 'document_number' => $number,
                'document_type' => 'marksheet', 'title' => 'Academic Report Card · ' . $result['student_name'] . ' · ' . $result['exam_name'],
                'recipient_name' => $result['student_name'], 'recipient_code' => $result['field_student_code'],
                'class_name' => $result['class_name'], 'section_name' => $result['section_name'] ?? null,
                'document_detail' => $result['exam_name'],
                'details' => json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'issued_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    protected function receiptSchoolDetails(array $account, array $receipt, ?array $contact): array
    {
        if ($contact === null || empty($contact['id']) || empty($receipt['field_course'])) {
            return [];
        }
        $class = $this->recordsQuery($account, 'lms', 'courses')->select('id, school_grade_level')
            ->where(['title' => $receipt['field_course'], 'archived' => 0])
            ->where('school_grade_level IS NOT NULL', null, false)->limit(2)->get()->getResultArray();
        if (count($class) !== 1) {
            return [];
        }
        $studentKey = (string) ($contact['field_student_code'] ?? $receipt['field_student']);
        $admissions = $this->recordsQuery($account, 'lms', 'student-courses')->select('field_batch')
            ->where(['field_student' => $studentKey, 'field_course' => $receipt['field_course'], 'archived' => 0])
            ->orderBy('id', 'DESC')->limit(1)->get()->getResultArray();
        $result = db_connect()->table('school_exam_results')->select('roll_number, section_name')
            ->where(['company_id' => (int) $account['company_id'], 'student_id' => (int) $contact['id'], 'class_id' => (int) $class[0]['id']])
            ->orderBy('updated_at', 'DESC')->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();

        return [
            'section' => ($admissions[0]['field_batch'] ?? '') ?: ($result['section_name'] ?? 'Not assigned'),
            'roll_number' => ($result['roll_number'] ?? '') ?: 'Not assigned',
        ];
    }

    protected function documentCompany(array $account): array
    {
        return db_connect()->table('companies')->select('name, brand_name, brand_text_color, brand_name_position, brand_marquee, logo_type, logo, certificate_issuer, certificate_registration_line')
            ->where('id', $account['company_id'])->get()->getRowArray();
    }

    protected function receiptStudent(array $account, string $student): ?array
    {
        if ($student === '') {
            return null;
        }
        $matches = $this->recordsQuery($account, 'lms', 'students')->select('id, title, field_phone, field_email, field_father_s_name, field_student_code')
            ->where('archived', 0)->groupStart()->where('field_student_code', $student)
            ->orWhere('title', $student)->groupEnd()->limit(2)->get()->getResultArray();
        return count($matches) === 1 ? $matches[0] : null;
    }

    protected function certificateFatherName(array $certificate): string
    {
        if (empty($certificate['field_admission_number'])) {
            return '';
        }
        $students = db_connect()->table('lms_students')->select('field_father_s_name')
            ->where(['company_id' => $certificate['company_id'], 'archived' => 0,
                'field_student_code' => $certificate['field_admission_number'], 'title' => $certificate['title']])
            ->limit(2)->get()->getResultArray();
        return count($students) === 1 ? (string) $students[0]['field_father_s_name'] : '';
    }

    protected function feeSummary(array $account, array $enrolment): array
    {
        $total = $enrolment['field_total_fee'];
        $months = $enrolment['field_duration_months'];
        if ($total === null || $months === null) {
            $course = $this->recordsQuery($account, 'lms', 'courses')->select('field_fee, field_duration_months')
                ->where('title', $enrolment['field_course'])->where('archived', 0)->limit(2)->get()->getResultArray();
            if (count($course) === 1) {
                $total ??= $course[0]['field_fee'];
                $months ??= $course[0]['field_duration_months'];
            }
        }
        $rows = $this->recordsQuery($account, 'lms', 'fee-collection')->where('enrolment_id', $enrolment['id'])
            ->orderBy('field_payment_date', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $tuition = (int) round((float) $total * 100);
        $admissionFee = (int) round((float) ($enrolment['field_admission_fee'] ?? 0) * 100);
        $total = $tuition + $admissionFee;
        $paid = array_sum(array_map(static fn ($row) => (int) round((float) $row['field_amount'] * 100), $rows));
        $schedule = $this->monthlyFeeSchedule((string) $enrolment['field_enrolment_date'], (int) $months, $tuition, $paid, $admissionFee);
        $paidInstallments = count(array_filter($schedule, static fn ($emi) => $emi['balance'] === 0));
        $installments = count($schedule);
        return ['total' => $total, 'tuition' => $tuition, 'admission_fee' => $admissionFee, 'paid' => $paid, 'balance' => max(0, $total - $paid),
            'payments' => $rows, 'schedule' => $schedule, 'installments' => $installments,
            'paid_installments' => $paidInstallments, 'status' => $total > 0 && $paid >= $total ? 'Fully paid' : 'EMI pending'];
    }

    protected function monthlyFeeSchedule(string $joining, int $months, int $total, int $paid, int $admissionFee = 0): array
    {
        $schedule = [];
        if ($total + $admissionFee > 0 && $months > 0 && $months <= 120 && $joining !== '' && $this->validValue($joining, 'date')) {
            $start = new \DateTimeImmutable($joining);
            $first = $start->modify('first day of this month');
            $remainingPaid = max(0, $paid);
            for ($i = 0; $i < $months; $i++) {
                $month = $first->modify("+{$i} months");
                $day = min((int) $start->format('j'), (int) $month->format('t'));
                $amount = intdiv($total, $months) + ($i < $total % $months ? 1 : 0) + ($i === 0 ? $admissionFee : 0);
                $applied = min($amount, $remainingPaid);
                $remainingPaid -= $applied;
                $schedule[] = ['date' => $month->setDate((int) $month->format('Y'), (int) $month->format('n'), $day)->format('Y-m-d'),
                    'amount' => $amount, 'paid' => $applied, 'balance' => $amount - $applied];
            }
        }
        return $schedule;
    }

    protected function schoolClassNames(array $account): array
    {
        return array_column($this->recordsQuery($account, 'lms', 'courses')->select('title')
            ->where('archived', 0)->where('school_grade_level IS NOT NULL', null, false)
            ->orderBy('school_grade_level')->get()->getResultArray(), 'title');
    }

    protected function schoolStudentProfileIds(array $account, array $classes): array
    {
        $profiles = $this->recordsQuery($account, 'lms', 'students')->select('id')
            ->where('school_student', 1)->get()->getResultArray();
        $transport = $this->recordsQuery($account, 'school', 'transport-assignments')->select('field_student')
            ->where('archived', 0)->get()->getResultArray();
        $ids = array_merge(array_column($profiles, 'id'), array_column($transport, 'field_student'));
        foreach ($this->certificateRoster($account, true) as $row) {
            if (in_array($row['course'], $classes, true)) {
                $ids[] = $row['student']['id'];
            }
        }
        return array_values(array_unique($ids));
    }

    protected function upcomingStudentFees(array $account, bool $schoolOnly = false): array
    {
        $courses = [];
        foreach ($this->recordsQuery($account, 'lms', 'courses')->where('archived', 0)
            ->select('title, field_fee, field_duration_months')->get()->getResultArray() as $course) {
            $courses[$course['title']][] = $course;
        }
        $paid = array_column($this->recordsQuery($account, 'lms', 'fee-collection')
            ->select('enrolment_id, SUM(field_amount) AS paid', false)->where('enrolment_id IS NOT NULL', null, false)
            ->groupBy('enrolment_id')->get()->getResultArray(), 'paid', 'enrolment_id');
        $studentRows = $this->recordsQuery($account, 'lms', 'students')->where('archived', 0)
            ->select('id, field_student_code, title')->orderBy('title')->get()->getResultArray();
        $students = array_column(array_filter($studentRows, static fn ($student) => ! empty($student['field_student_code'])), null, 'field_student_code');
        $names = array_count_values(array_column($studentRows, 'title'));
        $studentsByName = array_column($studentRows, null, 'title');
        $dues = [];
        $overview = [];
        $linked = [];
        $admissions = $this->recordsQuery($account, 'lms', 'student-courses')->where('archived', 0);
        if ($schoolOnly) {
            $classNames = $this->schoolClassNames($account);
            $admissions->whereIn('field_course', $classNames ?: ['']);
            $schoolStudentIds = array_fill_keys($this->schoolStudentProfileIds($account, $classNames), true);
        }
        foreach ($admissions->get()->getResultArray() as $admission) {
            $matches = $courses[$admission['field_course']] ?? [];
            $course = count($matches) === 1 ? $matches[0] : [];
            $studentKey = (string) $admission['field_student'];
            $student = $students[$studentKey] ?? (($names[$studentKey] ?? 0) === 1 ? $studentsByName[$studentKey] : null);
            if ($student !== null) {
                $linked[$student['id']] = true;
            }
            $total = (int) round((float) ($admission['field_total_fee'] ?? $course['field_fee'] ?? 0) * 100);
            $admissionFee = (int) round((float) ($admission['field_admission_fee'] ?? 0) * 100);
            $received = (int) round((float) ($paid[$admission['id']] ?? 0) * 100);
            $schedule = $this->monthlyFeeSchedule((string) $admission['field_enrolment_date'],
                (int) ($admission['field_duration_months'] ?? $course['field_duration_months'] ?? 0),
                $total, $received, $admissionFee);
            $firstDue = null;
            foreach ($schedule as $index => $emi) {
                if ($emi['balance'] > 0) {
                    $firstDue ??= $emi['date'];
                    $dues[] = $emi + ['number' => $index + 1, 'admission' => $admission['id'],
                        'student' => $student['title'] ?? $studentKey, 'course' => $admission['field_course']];
                }
            }
            $overview[] = [
                'student' => $student['title'] ?? $studentKey, 'student_id' => $student['id'] ?? null, 'course' => $admission['field_course'], 'section' => $admission['field_batch'] ?? '', 'admission' => $admission['id'],
                'joining' => $admission['field_enrolment_date'], 'next_due' => $firstDue,
                'total' => $total + $admissionFee, 'admission_fee' => $admissionFee, 'paid' => $received, 'has_schedule' => $schedule !== [],
            ];
        }
        foreach ($studentRows as $student) {
            if (!isset($linked[$student['id']]) && (!$schoolOnly || isset($schoolStudentIds[$student['id']]))) {
                $overview[] = ['student' => $student['title'], 'student_id' => $student['id']];
            }
        }
        usort($dues, static fn ($a, $b) => [$a['date'], $a['admission']] <=> [$b['date'], $b['admission']]);
        usort($overview, static fn ($a, $b) => strcasecmp($a['student'], $b['student']));
        return ['dues' => $dues, 'students' => $overview];
    }

    protected function schoolReferenceOptions(array $account, string $format, bool $includeArchived = false): array
    {
        if ($format === 'school-section') {
            return ['A' => 'A', 'B' => 'B', 'C' => 'C'];
        }
        if ($format === 'school-game-status') {
            return ['registered' => 'Registered', 'participated' => 'Participated'];
        }
        if ($format === 'school-season') {
            return ['summer' => 'Summer', 'winter' => 'Winter'];
        }
        if ($format === 'school-period-type') {
            return ['class' => 'Class lesson', 'games' => 'Games & sports', 'free' => 'Teacher free period'];
        }
        if ($format === 'school-attendance') {
            return ['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'leave' => 'Leave'];
        }
        if ($format === 'school-weekday') {
            return array_combine(
                ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
                ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']
            );
        }
        [$module, $type] = match ($format) {
            'school-class' => ['lms', 'courses'],
            'school-student' => ['lms', 'students'],
            'school-route' => ['school', 'bus-routes'],
            'school-teacher' => ['hrms', 'employees'],
        };
        $query = $this->recordsQuery($account, $module, $type)->select('id, title')->orderBy('title');
        if ($format === 'school-student') {
            $query->whereIn('id', $this->schoolStudentProfileIds($account, $this->schoolClassNames($account)) ?: [0]);
        }
        if ($format === 'school-class') {
            $query->where('school_grade_level IS NOT NULL', null, false);
        }
        if (! $includeArchived) {
            $query->where('archived', 0);
        }
        return array_column($query->get()->getResultArray(), 'title', 'id');
    }

    protected function schoolTransportAccount(string $action, string $type): ?array
    {
        $account = $this->account(true);
        if ($account !== null && ($account['company_id'] === null || $account['member_id'] !== null
            || ! $this->canDelegated($account, 'School', $type, $action))) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $account;
    }

    protected function schoolSectionOptions(array $account, array $admissions): array
    {
        $sections = $this->recordsQuery($account, 'lms', 'batches')->select('title')
            ->where('archived', 0)->get()->getResultArray();
        $names = array_unique(array_filter(array_merge(array_column($admissions, 'batch'), array_column($sections, 'title'))));
        natcasesort($names);
        return array_combine($names, $names);
    }

    protected function schoolBusStudents(array $account, array $routes): array
    {
        if ($routes === []) {
            return [];
        }
        $students = $this->schoolReferenceOptions($account, 'school-student');
        $assignments = $this->recordsQuery($account, 'school', 'transport-assignments')
            ->select('field_bus_route, field_student')->whereIn('field_bus_route', $routes)
            ->where(['archived' => 0, 'record_status' => 'active'])->get()->getResultArray();
        $byRoute = [];
        foreach ($assignments as $assignment) {
            $student = $assignment['field_student'];
            if (isset($students[$student])) {
                $byRoute[$assignment['field_bus_route']][$student] = $students[$student];
            }
        }
        foreach ($byRoute as &$names) {
            asort($names, SORT_NATURAL | SORT_FLAG_CASE);
        }
        unset($names);
        return $byRoute;
    }

    protected function schoolBusRoster(array $account, string $route): array
    {
        $assignments = $this->recordsQuery($account, 'school', 'transport-assignments')
            ->select('field_student, field_pickup_stop, field_drop_stop, field_bus_fee, field_bus_fee_paid, field_bus_fee_due_date')
            ->where(['field_bus_route' => $route, 'archived' => 0, 'record_status' => 'active'])
            ->get()->getResultArray();
        if ($assignments === []) {
            return [];
        }
        $assignments = array_column($assignments, null, 'field_student');
        $students = $this->recordsQuery($account, 'lms', 'students')
            ->select('id, title, field_father_s_name, field_phone, field_email, field_address')
            ->where('archived', 0)->whereIn('id', array_keys($assignments))->orderBy('title')->get()->getResultArray();
        $fees = [];
        foreach ($this->upcomingStudentFees($account)['students'] as $fee) {
            if (isset($fee['student_id'], $fee['admission'])) {
                $fees[$fee['student_id']][] = $fee;
            }
        }
        foreach ($students as &$student) {
            $student['assignment'] = $assignments[$student['id']];
            $student['fees'] = $fees[$student['id']] ?? [];
        }
        unset($student);
        return $students;
    }

    protected function schoolDashboard(array $account): array
    {
        $routes = $this->schoolReferenceOptions($account, 'school-route');
        $students = $this->schoolReferenceOptions($account, 'school-student');
        $assignments = $this->recordsQuery($account, 'school', 'transport-assignments')
            ->select('field_bus_route, field_student')->where(['archived' => 0, 'record_status' => 'active'])
            ->groupBy(['field_bus_route', 'field_student'])->get()->getResultArray();
        $routeCounts = array_fill_keys(array_keys($routes), 0);
        foreach ($assignments as $assignment) {
            if (isset($routes[$assignment['field_bus_route']], $students[$assignment['field_student']])) {
                $routeCounts[$assignment['field_bus_route']]++;
            }
        }
        $fees = array_values(array_filter($this->upcomingStudentFees($account, true)['students'],
            static fn ($fee) => isset($fee['admission']) && $fee['total'] > 0));
        $classes = $this->schoolClassNames($account);
        $sections = $this->recordsQuery($account, 'lms', 'batches')->where('archived', 0)
            ->whereIn('field_course', $classes ?: [''])->countAllResults();
        return ['routes' => $routes, 'routeCounts' => $routeCounts, 'fees' => $fees,
            'classes' => count($classes), 'sections' => $sections, 'students' => count($this->schoolStudentProfileIds($account, $classes))];
    }

    protected function hrmsUserSummary(int $companyId): array
    {
        $rows = db_connect()->table('portal_accounts')
            ->select("CASE WHEN demo_modules IS NOT NULL THEN 'Demo user'
                WHEN member_id IS NOT NULL THEN 'Member' ELSE 'Company admin' END AS role_name,
                SUM(CASE WHEN disabled = 0 THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN disabled <> 0 THEN 1 ELSE 0 END) AS inactive, COUNT(*) AS total", false)
            ->where('company_id', $companyId)->groupBy('role_name')->orderBy('role_name')->get()->getResultArray();
        $counts = array_column($rows, null, 'role_name');
        return array_map(static fn ($role) => $counts[$role] ?? ['role_name' => $role, 'active' => 0, 'inactive' => 0, 'total' => 0],
            ['Company admin', 'Member', 'Demo user']);
    }

    protected function saveSchoolClass(array $account, string $id, array $data, int $grade): void
    {
        $db = db_connect();
        $company = $account['company_id'];
        $db->transBegin();
        try {
            $db->query('SELECT id FROM companies WHERE id = ? FOR UPDATE', [$company]);
            $courses = $this->recordsQuery($account, 'lms', 'courses');
            $duplicate = (clone $courses)->where('archived', 0)->groupStart()->where('school_grade_level', $grade)
                ->orWhere('title', $data['title'])->groupEnd();
            if ($id !== '') {
                $duplicate->where('id !=', $id);
            }
            if ($duplicate->countAllResults()) {
                throw new \DomainException('An active class already uses this name or level.');
            }
            $data['school_grade_level'] = $grade;
            if ($id === '') {
                $courses->insert($data + ['company_id' => $company]);
            } else {
                $old = (clone $courses)->where('id', $id)->get()->getRowArray();
                $courses->where('id', $id)->update($data);
                if ($old['title'] !== $data['title']) {
                    foreach (['batches', 'student-courses', 'subjects'] as $type) {
                        $this->recordsQuery($account, 'lms', $type)->where('field_course', $old['title'])
                            ->update(['field_course' => $data['title']]);
                    }
                }
            }
            foreach (['A', 'B', 'C'] as $section) {
                $sections = $this->recordsQuery($account, 'lms', 'batches');
                $criteria = ['title' => $section, 'field_course' => $data['title']];
                if (!(clone $sections)->where($criteria)->countAllResults()) {
                    $sections->insert($criteria + [
                        'company_id' => $company, 'record_status' => 'active', 'details' => '[]', 'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }
            if (!$db->transStatus() || !$db->transCommit()) {
                throw new \DomainException('Class could not be saved.');
            }
        } catch (\Throwable $error) {
            $db->transRollback();
            throw $error;
        }
    }

    protected function certificateGenerationInput(string $defaultTheme, bool $photoRequired, ?string $studentPhoto = null): array
    {
        $theme = $this->validCertificateTheme($defaultTheme) ? $defaultTheme : 'classic';
        if (! $this->validCertificateTheme($theme)) {
            throw new \DomainException('Set a valid default certificate design in Company Settings.');
        }
        $photo = $this->request->getFile('certificate_student_photo');
        if ($photo !== null && $photo->getError() !== UPLOAD_ERR_NO_FILE) {
            $studentPhoto = \App\Libraries\WebpImage::upload($photo, 6 * 1024 * 1024, 4096, 900);
        }
        $showPhoto = $this->request->getPost('show_student_photo_present') === '1'
            ? $this->request->getPost('show_student_photo') === '1'
            : $studentPhoto !== null;
        $design = ['theme' => $theme, 'show_student_photo' => $showPhoto];
        if ($studentPhoto !== null) {
            $design['student_photo'] = $studentPhoto;
        } elseif ($photoRequired) {
            throw new \DomainException('Add a student photo here or in LMS → Students before completing this certificate.');
        }
        if ($showPhoto && $studentPhoto === null) {
            throw new \DomainException('Choose a student photo before turning on Show student photo.');
        }
        return $design;
    }

    protected function validCertificateTheme(string $theme): bool
    {
        if (isset(self::CERTIFICATE_THEMES[$theme])) {
            return true;
        }
        if (! preg_match('/^custom_[a-f0-9]{16}$/D', $theme)) {
            return false;
        }
        $account = $this->moduleAccount();
        if ($account === null) {
            return false;
        }
        $row = db_connect()->table('companies')->select('certificate_custom_themes')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $themes = json_decode($row['certificate_custom_themes'] ?? '{}', true) ?: [];
        return isset($themes[$theme]['image']);
    }

    protected function admissionEndDate(string $joiningDate, int $durationMonths): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $joiningDate);
        if ($date === false || $durationMonths < 1 || $durationMonths > 120) {
            return '';
        }
        $day = (int) $date->format('j');
        $targetMonth = $date->modify('first day of this month')->modify('+' . $durationMonths . ' months');
        $targetDate = $targetMonth->setDate(
            (int) $targetMonth->format('Y'),
            (int) $targetMonth->format('n'),
            min($day, (int) $targetMonth->format('t'))
        );
        return $targetDate->format('Y-m-d');
    }

    protected function certificateOfficeInput(string $id): array
    {
        $saved = $id === '' ? [] : (db_connect()->table('lms_certificate_designs')
            ->select('stamp, seals, stamps, director_name, logo_position, certificate_type, academy_details, assessment_grade, registration_line, grade_scale, student_photo IS NOT NULL AS has_photo', false)
            ->where('certificate_id', $id)->get()->getRowArray() ?? []);
        $design = $this->certificateDesignInput($saved);
        $message = $this->field('certificate_share_message');
        if (! mb_check_encoding($message, 'UTF-8') || mb_strlen($message) > 1000) {
            throw new \DomainException('Keep the sharing message within 1,000 characters.');
        }
        $screenshot = $this->request->getFile('certificate_screenshot');
        if ($screenshot !== null && $screenshot->getError() !== UPLOAD_ERR_NO_FILE) {
            $design['share_screenshot'] = \App\Libraries\WebpImage::upload($screenshot, 3 * 1024 * 1024, 4000);
        } elseif ($this->field('remove_certificate_screenshot') === '1') {
            $design['share_screenshot'] = null;
        }
        return [$design, $message];
    }

    protected function certificateDesignInput(array $saved): array
    {
        $theme = $this->field('certificate_theme');
        $issuer = $this->field('certificate_issuer');
        $side = $this->field('certificate_stamp_side');
        if (! $this->validCertificateTheme($theme) || ! in_array($side, ['left', 'right'], true)
            || ! mb_check_encoding($issuer, 'UTF-8') || mb_strlen($issuer) > 160) {
            throw new \DomainException('Check the certificate design, issuer name and seal position.');
        }
        $position = $this->field('certificate_logo_position') ?: ($saved['logo_position'] ?? 'center');
        if (! in_array($position, ['left', 'center', 'right'], true)) {
            throw new \DomainException('Choose a valid logo position.');
        }
        $academy = $this->request->getPost('certificate_academy_details') === null
            ? ($saved['academy_details'] ?? '') : $this->field('certificate_academy_details');
        if (! mb_check_encoding($academy, 'UTF-8') || mb_strlen($academy) > 250) {
            throw new \DomainException('Keep academy details within 250 characters.');
        }
        $design = ['theme' => $theme, 'issuer' => $issuer, 'stamp_side' => $side, 'logo_position' => $position, 'academy_details' => $academy];
        $grade = $this->request->getPost('certificate_assessment_grade') === null
            ? ($saved['assessment_grade'] ?? '') : $this->field('certificate_assessment_grade');
        if (! mb_check_encoding($grade, 'UTF-8') || mb_strlen($grade) > 24) {
            throw new \DomainException('Keep the assessment grade within 24 characters.');
        }
        $design['assessment_grade'] = $grade;
        $certificateType = $this->request->getPost('certificate_type') === null
            ? ($saved['certificate_type'] ?? 'completion') : $this->field('certificate_type');
        if (! in_array($certificateType, ['completion', 'internship'], true)) {
            throw new \DomainException('Choose Course Completion or Internship.');
        }
        $design['certificate_type'] = $certificateType;
        foreach (['registration_line' => 'Registration line', 'grade_scale' => 'Grade scale'] as $key => $label) {
            $value = $this->request->getPost('certificate_' . $key) === null
                ? ($saved[$key] ?? '') : $this->field('certificate_' . $key);
            if (! mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > 250) {
                throw new \DomainException($label . ' must be within 250 characters.');
            }
            $design[$key] = $value;
        }
        $director = $this->request->getPost('certificate_director_name') === null
            ? ($saved['director_name'] ?? '') : $this->field('certificate_director_name');
        if (! mb_check_encoding($director, 'UTF-8') || mb_strlen($director) > 160) {
            throw new \DomainException('Keep the director name within 160 characters.');
        }
        $design['director_name'] = $director;
        foreach (['director_signature' => 'Director signature', 'teacher_signature' => 'Training Head signature', 'msme_logo' => 'MSME logo', 'iso_badge' => 'ISO badge', 'achievement_logo' => 'Achievement badge'] as $key => $label) {
            $image = $this->request->getFile('certificate_' . $key);
            if ($image !== null && $image->getError() !== UPLOAD_ERR_NO_FILE) {
                $design[$key] = $this->certificateImage($image, $label, $this->field('certificate_remove_bg_' . $key) === '1');
            } elseif ($this->field('remove_certificate_' . $key) === '1') {
                $design[$key] = null;
            }
        }
        $background = $this->request->getFile('certificate_background');
        if ($background !== null && $background->getError() !== UPLOAD_ERR_NO_FILE) {
            $design['background'] = \App\Libraries\WebpImage::upload($background, 5 * 1024 * 1024, 3500);
        } elseif ($this->field('remove_certificate_background') === '1') {
            $design['background'] = null;
        }
        $logo = $this->request->getFile('certificate_logo');
        if ($logo !== null && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
            $design['logo'] = $this->certificateImage($logo, 'Logo', $this->field('certificate_remove_bg_logo') === '1');
        } elseif ($this->field('remove_certificate_logo') === '1') {
            $design['logo'] = null;
        }
        $photo = $this->request->getFile('certificate_student_photo');
        if ($photo !== null && $photo->getError() !== UPLOAD_ERR_NO_FILE) {
            try {
                $design['student_photo'] = \App\Libraries\WebpImage::upload($photo, 6 * 1024 * 1024, 4096, 900);
            } catch (\DomainException $error) {
                throw new \DomainException('Student photo: ' . $error->getMessage(), previous: $error);
            }
        } elseif ($this->field('remove_certificate_student_photo') === '1') {
            $design['student_photo'] = null;
        }
        $design['show_student_photo'] = $this->field('show_certificate_student_photo') === '1';
        if ($design['show_student_photo'] && ! (array_key_exists('student_photo', $design)
                ? $design['student_photo'] !== null : ! empty($saved['has_photo']))) {
            throw new \DomainException('Upload a student photo or turn off Show student photo.');
        }
        foreach (['seals' => 'Mohar', 'stamps' => 'Stamp'] as $group => $label) {
            $images = json_decode($saved[$group] ?? 'null', true)
                ?? ($group === 'seals' && ! empty($saved['stamp']) ? [base64_encode($saved['stamp'])] : []);
            if ($this->field('clear_certificate_' . $group) === '1') {
                $images = [];
            }
            foreach ($this->request->getFileMultiple('certificate_' . $group) ?? [] as $file) {
                if ($file->getError() === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if (count($images) >= 3) {
                    throw new \DomainException('Save up to three images per Mohar or Stamp group.');
                }
                $images[] = base64_encode($this->certificateImage($file, $label, $this->field('certificate_remove_bg_' . $group) === '1'));
            }
            $design[$group] = json_encode($images, JSON_THROW_ON_ERROR);
        }
        return $design;
    }

    protected function certificateImage(\CodeIgniter\HTTP\Files\UploadedFile $file, string $label, bool $removeBackground = false): string
    {
        try {
            return \App\Libraries\WebpImage::upload($file, 512 * 1024, 1600, null, $removeBackground);
        } catch (\DomainException $error) {
            throw new \DomainException($label . ': ' . $error->getMessage(), previous: $error);
        }
    }

    /**
     * Hinglish: Student Courses se enrolled students nikal kar certificate roster banata hai.
     * Jinke certificates ban chuke hain unko Edit/Details milta hai, baaki ko Create Certificate.
     */
    protected function certificateRoster(array $account, bool $school = false, ?array $schoolClasses = null): array
    {
        $students = $this->recordsQuery($account, 'lms', 'students')->select($school ? 'id, title, field_student_code' : 'id, title, field_student_code, student_photo')
            ->where('archived', 0)->orderBy('title')->get()->getResultArray();
        $names = array_count_values(array_column($students, 'title'));
        $enrolments = [];
        foreach ($this->recordsQuery($account, 'lms', 'student-courses')->select('id AS admission_id, field_student, field_course, field_batch, field_enrolment_date AS field_joining_date, field_end_date, field_duration_months, details')
            ->where('archived', 0)->get()->getResultArray() as $row) {
            $details = json_decode($row['details'] ?? '[]', true) ?: [];
            $courses = is_array($details['_certificate_courses'] ?? null) ? $details['_certificate_courses'] : [];
            if ($courses !== []) {
                $row['field_course'] = implode(' + ', array_values(array_filter($courses, 'is_string')));
            }
            $enrolments[$row['field_student']][] = $row;
        }
        $certificates = [];
        if (! $school) {
            foreach ($this->recordsQuery($account, 'lms', 'certificates')->select('id, enrolment_id, title, field_admission_number, field_course, field_batch, field_joining_date, field_end_date, field_duration_months, generation_count, record_status')
                ->where('archived', 0)->get()->getResultArray() as $row) {
                $certificates[$row['field_admission_number']][] = $row;
            }
        }
        $course = $school ? null : $this->request->getGet('roster_course');
        $batch = $school ? null : $this->request->getGet('roster_batch');
        $status = $school ? null : $this->request->getGet('roster_status');
        $search = $school ? null : $this->request->getGet('roster_q');
        $schoolClassGrades = $schoolClasses === null ? [] : array_column(
            $this->recordsQuery($account, 'lms', 'courses')->select('title, school_grade_level')
                ->where('archived', 0)->whereIn('title', $schoolClasses ?: [''])->get()->getResultArray(),
            'school_grade_level', 'title'
        );
        $result = [];
        foreach ($students as $student) {
            $code = $student['field_student_code'] ?? '';
            $matched = $code !== '' ? ($enrolments[$code] ?? []) : [];
            if ($names[$student['title']] === 1 && $student['title'] !== $code) {
                $matched = array_merge($matched, $enrolments[$student['title']] ?? []);
            }
            $issued = $code === '' ? [] : array_filter($certificates[$code] ?? [],
                static fn ($record) => strcasecmp($record['title'], $student['title']) === 0);
            $choices = [];
            foreach (array_merge($matched, $issued) as $entry) {
                $admissionKey = $entry['admission_id'] ?? $entry['enrolment_id'] ?? null;
                $key = ! empty($admissionKey) ? ['admission', $admissionKey]
                    : ['course', $entry['field_course'], $entry['field_batch'] ?? ''];
                if (! empty($admissionKey)) {
                    $entry['admission_id'] = $admissionKey;
                }
                $choices[json_encode($key)] = $entry;
            }
            foreach ($choices ?: [['field_course' => '', 'field_batch' => '']] as $entry) {
                if ($schoolClasses !== null && !in_array($entry['field_course'], $schoolClasses, true)) {
                    continue;
                }
                $entryAdmissionNumber = (string) ($entry['field_admission_number'] ?? $code);
                $searchable = $student['title'] . ' ' . $code . ' ' . $entryAdmissionNumber . ' ' . (string) $entry['field_course'];
                if (is_string($search) && $search !== '' && mb_stripos($searchable, $search) === false) {
                    continue;
                }
                if ((is_string($course) && $course !== '' && ! in_array($course, explode(' + ', (string) $entry['field_course']), true))
                    || (is_string($batch) && $batch !== '' && $entry['field_batch'] !== $batch)) {
                    continue;
                }
                $items = array_filter($issued, static fn ($record) => ! empty($entry['admission_id'])
                    ? ((int) ($record['enrolment_id'] ?? 0) === (int) $entry['admission_id']
                        || (empty($record['enrolment_id']) && $record['field_course'] === $entry['field_course']
                            && ($record['field_batch'] ?? '') === ($entry['field_batch'] ?? '')))
                    : ($record['field_course'] === $entry['field_course'] && ($record['field_batch'] ?? '') === ($entry['field_batch'] ?? '')));
                $generated = array_filter($items, static fn ($record) => ($record['record_status'] ?? '') === 'completed') !== [];
                if (($status === 'generated' && ! $generated) || ($status === 'not_generated' && $generated)) {
                    continue;
                }
                $latestCertificate = $items !== [] ? reset($items) : [];
                $result[] = ['student' => $student, 'course' => $entry['field_course'], 'batch' => $entry['field_batch'],
                    'grade_level' => $school ? (int) ($schoolClassGrades[$entry['field_course']] ?? -99) : null,
                    'admission_id' => $entry['admission_id'] ?? null, 'admission_number' => $entryAdmissionNumber,
                    'duration' => $entry['field_duration_months'] ?? ($latestCertificate['field_duration_months'] ?? ''),
                    'joining_date' => $entry['field_joining_date'] ?? ($latestCertificate['field_joining_date'] ?? ''),
                    'end_date' => $entry['field_end_date'] ?? ($latestCertificate['field_end_date'] ?? ''),
                    'generated' => $generated, 'certificates' => $items];
            }
        }
        return $result;
    }

    /**
     * Hinglish: selected admission ka student, course, dates, duration aur teacher data
     * certificate form me prefill karne ke liye normalize karta hai.
     */
    protected function certificateAdmission(array $account, string $id): array
    {
        $admission = $this->recordsQuery($account, 'lms', 'student-courses')
            ->where(['id' => $id, 'archived' => 0])->get()->getRowArray();
        if (empty($admission['field_student']) || empty($admission['field_course']) || empty($admission['field_enrolment_date'])
            || empty($admission['field_end_date']) || $admission['field_end_date'] < $admission['field_enrolment_date']) {
            return [];
        }
        $matches = $this->recordsQuery($account, 'lms', 'students')->select('title, field_student_code, student_photo')
            ->where('archived', 0)->where('field_student_code', $admission['field_student'])->limit(2)->get()->getResultArray();
        if ($matches === []) {
            $matches = $this->recordsQuery($account, 'lms', 'students')->select('title, field_student_code, student_photo')
                ->where(['archived' => 0, 'title' => $admission['field_student']])->limit(2)->get()->getResultArray();
        }
        if (count($matches) !== 1 || empty($matches[0]['field_student_code'])) {
            return [];
        }
        $savedDetails = json_decode($admission['details'] ?? '[]', true) ?: [];
        $selectedCourses = is_array($savedDetails['_certificate_courses'] ?? null)
            ? $savedDetails['_certificate_courses'] : array_filter(explode(' + ', (string) $admission['field_course']));
        $selectedCourses = array_values(array_unique(array_filter($selectedCourses, 'is_string')));
        $courseRows = $this->recordsQuery($account, 'lms', 'courses')->select('title, field_duration_months')
            ->where('archived', 0)->whereIn('title', $selectedCourses)->get()->getResultArray();
        if ($selectedCourses === [] || count($courseRows) !== count($selectedCourses)) {
            return [];
        }
        $courseDurations = array_column($courseRows, 'field_duration_months', 'title');
        $calculatedDuration = array_sum(array_map(static fn ($course) => (int) ($courseDurations[$course] ?? 0), $selectedCourses));
        $duration = $admission['field_duration_months'] ?: $calculatedDuration;
        if ($duration === null || (float) $duration !== (float) (int) $duration || (int) $duration < 1 || (int) $duration > 120) {
            return [];
        }
        return [
            'enrolment_id' => $admission['id'], 'title' => $matches[0]['title'],
            'field_admission_number' => $matches[0]['field_student_code'], 'field_course' => implode(' + ', $selectedCourses),
            'field_joining_date' => $admission['field_enrolment_date'], 'field_end_date' => $admission['field_end_date'],
            'field_duration_months' => (int) $duration, 'field_batch' => $admission['field_batch'],
            'teacher_name' => $admission['field_teacher'], 'student_photo' => $matches[0]['student_photo'] ?? null,
            'certificate_courses' => $selectedCourses,
        ];
    }

    protected function recordsQuery(array $account, string $module, string $type)
    {
        return db_connect()->table(config('MlmModules')->recordTable($module, $type))->where('company_id', $account['company_id']);
    }

    protected function definition(string $module, ?string $type): array
    {
        $sections = config('MlmModules')->sections;
        if (! isset($sections[$module]) || ($type !== null && ! isset($sections[$module][1][$type]))) {
            throw PageNotFoundException::forPageNotFound();
        }
        [$label, $types] = $sections[$module];
        $fields = [];
        foreach ($type === null ? [] : array_slice($types[$type], 1) as $definition) {
            [$name, $format] = explode('|', $definition, 2);
            $fields[] = [$name, $format, config('MlmModules')->fieldColumn($name)];
        }
        return [$label, $types, $fields];
    }

    protected function moduleAccount(): ?array
    {
        $account = $this->account();
        if ($account !== null && ($account['company_id'] === null || $account['member_id'] !== null)) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $account;
    }

    protected function validValue(string $value, string $format): bool
    {
        if ($value === '') {
            return true;
        }
        if (! mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > ($format === 'textarea' ? 1000 : 250)) {
            return false;
        }
        return match ($format) {
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'url' => filter_var($value, FILTER_VALIDATE_URL) !== false && in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true),
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) === 1 && (int) substr($value, 0, 4) >= 1000
                && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4)),
            'time' => preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $value) === 1,
            'number' => preg_match('/^-?\d{1,12}(?:\.\d{1,4})?$/D', $value) === 1,
            'pin' => preg_match('/^[1-9][0-9]{5}$/D', $value) === 1,
            default => true,
        };
    }
}
