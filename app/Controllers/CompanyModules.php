<?php
// Hinglish controller guide: LMS, CRM, Website aur company module records ka central controller.
// Yahan list/filter, add/edit, fees/EMI, receipts, certificates aur pagination ka business logic hai.

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use App\Libraries\CompanyStatuses;
use App\Libraries\MlmOperations;
use App\Libraries\SchoolSpreadsheet;

class CompanyModules extends Mlm
{
    private ?string $schoolPage = null;
    private const RECENT_LIMIT = 8;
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

    public function statusSettings()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $company = db_connect()->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type, status_settings')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $settings = CompanyStatuses::load($company['status_settings']);
        $group = $this->request->getGet('group');
        $key = $this->request->getGet('edit');
        $form = null;
        if (is_string($group) && isset($settings[$group]) && is_string($key)) {
            if ($key !== 'new' && ! isset($settings[$group][$key])) {
                throw PageNotFoundException::forPageNotFound();
            }
            $form = ['group' => $group, 'key' => $key, 'choice' => $settings[$group][$key]
                ?? ['label' => '', 'color' => '#214a8f', 'enabled' => true, 'base' => 'active']];
        }
        return view('mlm/status_settings', compact('account', 'company', 'settings', 'form'));
    }

    public function saveStatusSettings()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $back = redirect()->to(site_url('mlm/status-settings'))->withCookies();
        $db = db_connect();
        $row = $db->table('companies')->select('status_settings')->where('id', $account['company_id'])->get()->getRowArray();
        $settings = CompanyStatuses::load($row['status_settings']);
        $group = $this->field('group');
        $key = $this->field('key');
        if (! isset($settings[$group]) || ($key !== 'new' && ! isset($settings[$group][$key]))) {
            throw PageNotFoundException::forPageNotFound();
        }
        $invalid = redirect()->to(site_url('mlm/status-settings') . '?' . http_build_query(['group' => $group, 'edit' => $key]))->withCookies();
        $name = $this->field('label');
        $color = $group === 'roles' ? '#6335b4' : $this->field('color');
        if ($name === '' || ! mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 40
            || ($group !== 'roles' && ! preg_match('/^#[a-fA-F0-9]{6}$/D', $color))) {
            return $invalid->with('mlm_error', $group === 'roles' ? 'Enter a valid role name.' : 'Enter a valid name and color.');
        }
        foreach ($settings[$group] as $existingKey => $choice) {
            if ($existingKey !== $key && mb_strtolower($choice['label']) === mb_strtolower($name)) {
                return $invalid->with('mlm_error', 'A status with that name already exists.');
            }
        }
        $key = $key === 'new' ? 'custom_' . bin2hex(random_bytes(8)) : $key;
        $availability = $this->field('availability');
        if ($group === 'records' && ! in_array($availability, ['yes', 'default', 'no'], true)) {
            return $invalid->with('mlm_error', 'Choose Yes, Default, or No.');
        }
        $isDefault = $group === 'records' ? $availability === 'default' : ($group === 'payments' && $this->field('default') === '1');
        $enabled = $group === 'records' ? $availability !== 'no' : $this->field('enabled') === '1';
        $choice = ['label' => $name, 'color' => $color, 'enabled' => $enabled, 'default' => $isDefault];
        if ($isDefault && ! $choice['enabled']) {
            return $invalid->with('mlm_error', 'Set Available in forms to Yes before making this status the default.');
        }
        if ($group === 'records' && str_starts_with($key, 'custom_')) {
            $base = $this->field('base');
            if (! in_array($base, ['active', 'inactive', 'completed'], true)) {
                return $invalid->with('mlm_error', 'Choose how the status should behave.');
            }
            $choice['base'] = $settings[$group][$key]['base'] ?? $base;
        }
        if ($isDefault) {
            foreach (array_keys($settings[$group]) as $existingKey) {
                $settings[$group][$existingKey]['default'] = false;
            }
        }
        $settings[$group][$key] = $choice;
        if (! array_filter(array_diff_key($settings['records'], ['cancelled' => true]), static fn ($choice) => $choice['enabled'])) {
            return $invalid->with('mlm_error', 'Keep at least one shared record status enabled.');
        }
        $updated = $db->table('companies')->where('id', $account['company_id'])->where('status_settings', $row['status_settings'])
            ->update(['status_settings' => json_encode($settings, JSON_THROW_ON_ERROR)]);
        return $updated && $db->affectedRows() === 1 ? $back->with('mlm_success', $group === 'roles' ? 'Company role saved.' : 'Status saved.')
            : $invalid->with('mlm_error', 'No changes saved. Refresh if settings were updated elsewhere.');
    }

    public function clientRadar()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $db = db_connect();
        $company = $db->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $clients = $this->recordsQuery($account, 'master', 'clients')->where('archived', 0)
            ->where('record_status !=', 'cancelled')->orderBy('title')->get()->getResultArray();
        $today = new \DateTimeImmutable('today', new \DateTimeZone('Asia/Kolkata'));
        $cutoff = $today->modify('+30 days')->format('Y-m-d');
        $groups = ['Overdue' => [], 'Next 30 days' => [], 'Needs a date' => []];
        $add = static function (array $client, string $action, ?string $date) use (&$groups, $today, $cutoff): void {
            if ($date !== null && $date > $cutoff) {
                return;
            }
            $group = $date === null ? 'Needs a date' : ($date < $today->format('Y-m-d') ? 'Overdue' : 'Next 30 days');
            $groups[$group][] = ['id' => $client['id'], 'client' => $client['title'], 'action' => $action, 'date' => $date];
        };
        foreach ($clients as $client) {
            if ($client['record_status'] !== 'completed') {
                $add($client, 'Client review', $client['field_next_review']);
            }
            $payment = strtolower(trim($client['field_payment_status'] ?? ''));
            if (in_array($payment, ['paid', 'cancelled', 'on hold'], true)) {
                continue;
            }
            foreach ([50, 30, 20] as $percent) {
                $due = $client['field_' . $percent . '_due_date'];
                if ($client['field_' . $percent . '_received_on'] === null
                    && ($due !== null || $client['field_project_total'] > 0 || in_array($payment, ['pending', 'payment pending', 'partially paid'], true))) {
                    $add($client, $percent . '% instalment', $due);
                }
            }
        }
        foreach ($groups as &$items) {
            usort($items, static fn ($a, $b) => [$a['date'], $a['client']] <=> [$b['date'], $b['client']]);
        }
        unset($items);
        return view('mlm/client_radar', compact('account', 'company', 'groups'));
    }

    public function formFields()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $company = db_connect()->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type, form_field_settings')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $sections = config('MlmModules')->sections;
        $module = $this->request->getGet('module') ?? 'master';
        $type = is_string($module) && isset($sections[$module])
            ? ($this->request->getGet('type') ?? array_key_first($sections[$module][1])) : null;
        if (! is_string($module) || ! is_string($type)) {
            throw PageNotFoundException::forPageNotFound();
        }
        [$label, $types, $fields] = $this->definition($module, $type);
        if ($module === 'lms' && $type === 'certificates') {
            $fields[] = ['Student photo', 'image', 'certificate_student_photo'];
        }
        $rules = $this->formRules($company, $module, $type);
        return view('mlm/form_fields', compact('account', 'company', 'sections', 'module', 'type', 'fields', 'rules'));
    }

    public function saveFormFields()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $module = $this->field('module');
        $type = $this->field('type');
        [, , $fields] = $this->definition($module, $type);
        if ($module === 'lms' && $type === 'certificates') {
            $fields[] = ['Student photo', 'image', 'certificate_student_photo'];
        }
        $submitted = $this->request->getPost('fields');
        $rules = [];
        foreach ($fields as [, , $column]) {
            $choice = is_array($submitted) ? ($submitted[$column] ?? null) : null;
            if (in_array($choice, ['required', 'hidden'], true)) {
                $rules[$column] = $choice;
            }
        }
        $db = db_connect();
        $db->transStart();
        $company = $db->query('SELECT form_field_settings FROM companies WHERE id = ? FOR UPDATE', [$account['company_id']])->getRowArray();
        $settings = json_decode($company['form_field_settings'] ?? '', true) ?: [];
        $settings[$module][$type] = $rules;
        $db->table('companies')->where('id', $account['company_id'])
            ->update(['form_field_settings' => json_encode($settings, JSON_THROW_ON_ERROR)]);
        $saved = $db->transComplete();
        return redirect()->to(site_url('mlm/form-fields') . '?' . http_build_query(compact('module', 'type')))->withCookies()
            ->with($saved ? 'mlm_success' : 'mlm_error', $saved ? 'Form fields saved.' : 'Form fields could not be saved.');
    }

    private function formRules(array $company, string $module, string $type): array
    {
        $settings = json_decode($company['form_field_settings'] ?? '', true) ?: [];
        return $settings[$module][$type] ?? [];
    }

    public function schoolSettings()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $company = $this->documentCompany($account);
        $registers = array_map(static fn ($page) => $page[0], \Config\MlmModules::SCHOOL_SHARED_PAGES)
            + array_map(static fn ($page) => $page[0], config('MlmModules')->sections['school'][1]);
        $disabled = $this->schoolDisabledActions($account);
        if (strtolower($this->request->getMethod()) === 'post') {
            $posted = $this->request->getPost('disabled');
            $posted = is_array($posted) ? $posted : [];
            $disabled = [];
            foreach ($registers as $key => $_) {
                foreach (['edit', 'delete'] as $action) {
                    if (is_array($posted[$key] ?? null) && ($posted[$key][$action] ?? null) === '1') {
                        $disabled[$key][$action] = true;
                    }
                }
            }
            $saved = db_connect()->table('companies')->where('id', $account['company_id'])
                ->update(['school_action_settings' => json_encode($disabled, JSON_THROW_ON_ERROR)]);
            return redirect()->to(site_url('mlm/school/settings'))->withCookies()
                ->with($saved ? 'mlm_success' : 'mlm_error', $saved ? 'School action settings saved.' : 'School settings could not be saved.');
        }
        return view('mlm/school_settings', compact('account', 'company', 'registers', 'disabled'));
    }

    private function schoolDisabledActions(array $account): array
    {
        $row = db_connect()->table('companies')->select('school_action_settings')
            ->where('id', $account['company_id'])->get()->getRowArray();
        return json_decode($row['school_action_settings'] ?? '{}', true) ?: [];
    }

    public function schoolExports(?string $register = null)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }

        $company = $this->documentCompany($account);
        $schoolName = ($company['certificate_issuer'] ?? '') ?: (($company['brand_name'] ?? '') ?: $company['name']);
        $registers = \Config\MlmModules::SCHOOL_SHARED_PAGES;
        foreach (config('MlmModules')->sections['school'][1] as $key => [$label]) {
            $registers[$key] = [$label, 'school', $key];
        }
        $registers['fee-balances'] = ['Fee balances', null, null];
        $registers['results'] = ['Exam results', null, null];
        $registers['marks'] = ['Subject marks', null, null];
        $registers['documents'] = ['Student document register', null, null];
        if ($register === null) {
            return view('mlm/school_exports', compact('account', 'company', 'schoolName', 'registers'));
        }
        if ($register !== 'all' && !isset($registers[$register])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $csv = fopen('php://temp', 'w+');
        fwrite($csv, "\xEF\xBB\xBF");
        if ($register === 'all') {
            $this->writeSchoolCsvRow($csv, ['School', 'Register', 'Record ID', 'Field', 'Value']);
            foreach ($registers as $key => [$label]) {
                [$headings, $rows] = $this->schoolExportData($account, $key, $registers[$key]);
                foreach ($rows as $row) {
                    foreach (array_slice($headings, 1, null, true) as $index => $heading) {
                        $this->writeSchoolCsvRow($csv, [$schoolName, $label, $row[0], $heading, $row[$index]]);
                    }
                }
            }
        } else {
            [$headings, $rows] = $this->schoolExportData($account, $register, $registers[$register]);
            $this->writeSchoolCsvRow($csv, ['School', ...$headings]);
            foreach ($rows as $row) {
                $this->writeSchoolCsvRow($csv, [$schoolName, ...$row]);
            }
        }
        rewind($csv);
        $body = stream_get_contents($csv);
        fclose($csv);

        return $this->response->setContentType('text/csv', 'UTF-8')
            ->setHeader('Cache-Control', 'no-store')->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', 'attachment; filename="school-' . $register . '.csv"')->setBody($body);
    }

    private function writeSchoolCsvRow($csv, array $values): void
    {
        fputcsv($csv, array_map(static fn ($value) =>
            is_string($value) && preg_match('/^[\s]*[=+@-]|^[\t\r\n]/', $value) ? "'" . $value : $value, $values), escape: '');
    }

    private function schoolExportData(array $account, string $register, array $definition): array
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

    private function schoolSupplementaryExport(array $account, string $register): array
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

    private function limitToSchoolRegister($query, array $account, string $register): void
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

    public function schoolRecords(string $page)
    {
        if ($page === 'certificates') {
            return redirect()->to(site_url('mlm/school/certificates/generate'));
        }
        $definition = \Config\MlmModules::SCHOOL_SHARED_PAGES[$page] ?? null;
        if ($definition === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->schoolPage = $page;
        [, $module, $type] = $definition;
        try {
            return strtolower($this->request->getMethod()) === 'post'
                ? $this->save($module, $type)
                : $this->records($module, $type);
        } finally {
            $this->schoolPage = null;
        }
    }

    public function schoolCertificates()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $company = $this->documentCompany($account);
        $normalizeSubject = static fn ($value) => mb_strtolower((string) preg_replace('/[^\pL\pN]+/u', '', trim((string) $value)));
        $types = [
            'school' => 'School Certificate', 'marksheet' => 'School Marksheet',
            'sports' => 'Game / Sports Certificate', 'teacher' => 'Teacher Award Certificate',
            'teacher_experience' => 'Teacher Experience Certificate',
        ];
        $classRows = $this->recordsQuery($account, 'lms', 'courses')->select('id, title, school_grade_level')
            ->where('archived', 0)->where('school_grade_level IS NOT NULL', null, false)->orderBy('school_grade_level')
            ->get()->getResultArray();
        $classes = array_column($classRows, 'title');
        $classNamesById = array_column($classRows, 'title', 'id');
        $classIdsByName = array_column($classRows, 'id', 'title');
        $classGrades = array_column($classRows, 'school_grade_level', 'title');
        $subjectsByClass = [];
        $classIds = array_column($classRows, 'id');
        if ($classIds !== []) {
            foreach (db_connect()->table('school_timetable')->select('field_class, field_subject')
                ->where(['company_id' => $account['company_id'], 'archived' => 0])
                ->whereIn('field_class', $classIds)->whereIn('field_period_type', ['class', 'games'])
                ->where('field_subject IS NOT NULL', null, false)->where('field_subject !=', '')
                ->groupBy(['field_class', 'field_subject'])->orderBy('field_subject')->get()->getResultArray() as $subjectRow) {
                $className = $classNamesById[(int) $subjectRow['field_class']] ?? '';
                if ($className !== '') {
                    $subjectsByClass[$className][] = ['name' => $subjectRow['field_subject'], 'maximum' => 100];
                }
            }
            foreach (db_connect()->table('school_exams')->select('field_class, field_subject, field_maximum_marks')
                ->where(['company_id' => $account['company_id'], 'archived' => 0])
                ->whereIn('field_class', $classIds)->where('field_subject IS NOT NULL', null, false)
                ->where('field_subject !=', '')->where('field_maximum_marks >', 0)
                ->orderBy('id')->get()->getResultArray() as $subjectRow) {
                $className = $classNamesById[(int) $subjectRow['field_class']] ?? '';
                if ($className === '') {
                    continue;
                }
                $subjects = array_column($subjectsByClass[$className] ?? [], null, 'name');
                $subjects[$subjectRow['field_subject']] = [
                    'name' => $subjectRow['field_subject'], 'maximum' => (float) $subjectRow['field_maximum_marks'],
                ];
                $subjectsByClass[$className] = array_values($subjects);
            }
        }
        $students = [];
        foreach ($this->certificateRoster($account, true, $classes) as $row) {
            if (empty($row['admission_id']) || empty($row['course'])) {
                continue;
            }
            $students[$row['admission_id']] = [
                'id' => $row['admission_id'],
                'student_id' => $row['student']['id'],
                'class' => $row['course'],
                'grade_level' => (int) ($classGrades[$row['course']] ?? -99),
                'section' => $row['batch'] ?? '',
                'name' => $row['student']['title'],
                'code' => $row['admission_number'],
            ];
        }
        $studentIds = $this->schoolStudentProfileIds($account, $classes);
        $studentProfiles = $studentIds === [] ? [] : array_column(
            $this->recordsQuery($account, 'lms', 'students')->select('id, title, field_student_code')
                ->where('archived', 0)->whereIn('id', $studentIds)->get()->getResultArray(), null, 'id'
        );
        $sportsParticipants = [];
        foreach ($this->recordsQuery($account, 'school', 'games')->select(
            'id, title, field_student, field_class, field_section, field_game_sport, field_event_date, field_achievement_position'
        )->where(['archived' => 0, 'field_participation_status' => 'participated'])
            ->whereIn('record_status', ['active', 'completed'])
            ->where('field_event_date <=', date('Y-m-d'))->orderBy('field_event_date', 'DESC')->get()->getResultArray() as $game) {
            $student = $studentProfiles[(int) $game['field_student']] ?? null;
            $class = $classNamesById[(int) $game['field_class']] ?? '';
            if ($student === null || $class === '' || $game['field_game_sport'] === '') {
                continue;
            }
            $sportsParticipants[$game['id']] = [
                'id' => $game['id'], 'student_id' => $student['id'], 'name' => $student['title'],
                'code' => $student['field_student_code'], 'class' => $class,
                'grade_level' => (int) ($classGrades[$class] ?? -99), 'section' => $game['field_section'],
                'sport' => $game['field_game_sport'], 'event' => $game['title'],
                'event_date' => $game['field_event_date'], 'achievement' => $game['field_achievement_position'],
            ];
        }
        $this->ensureSchoolResultDocuments((int) $account['company_id']);
        $teachers = $this->recordsQuery($account, 'hrms', 'employees')->select('id, title')
            ->where('archived', 0)->orderBy('title')->get()->getResultArray();
        $issuedDocuments = db_connect()->table('school_issued_documents')
            ->select('id, document_number, document_type, title, recipient_name, class_name, section_name, details, issued_at')
            ->where('company_id', $account['company_id'])->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        if (strtolower($this->request->getMethod()) !== 'post') {
            $admission = $this->request->getGet('admission');
            $selectedStudent = is_string($admission) ? ($students[$admission] ?? null) : null;
            return view('mlm/school_certificates', compact('account', 'company', 'classes', 'types', 'students', 'sportsParticipants', 'teachers', 'selectedStudent', 'issuedDocuments', 'subjectsByClass'));
        }

        $type = $this->field('document_type');
        $recipientId = $this->field('recipient');
        $student = match ($type) {
            'teacher', 'teacher_experience' => null,
            'sports' => $sportsParticipants[$recipientId] ?? null,
            default => $students[$recipientId] ?? null,
        };
        $isTeacherDocument = in_array($type, ['teacher', 'teacher_experience'], true);
        $recipient = $isTeacherDocument ? (array_column($teachers, 'title', 'id')[$recipientId] ?? '') : ($student['name'] ?? '');
        $title = $this->field('document_title') ?: match ($type) {
            'marksheet' => 'Academic Report Card', 'sports' => 'Games & Sports Achievement',
            'teacher' => 'Teacher of the Year', 'teacher_experience' => 'Teacher Experience Certificate',
            default => ($types[$type] ?? 'School Certificate'),
        };
        $detail = $this->field('document_detail');
        $number = trim($this->field('document_number'));
        $marks = [];
        $error = '';
        if (! isset($types[$type]) || $recipient === '' || mb_strlen($title) > 160 || mb_strlen($detail) > 500
            || mb_strlen($number) > 60 || ($number !== '' && ! preg_match('/^[A-Za-z0-9][A-Za-z0-9\/._-]{1,59}$/D', $number))
            || (in_array($type, ['marksheet', 'teacher', 'teacher_experience'], true) && $detail === '')) {
            $error = 'Choose a document type and recipient, and complete the required details.';
        } elseif ($type === 'school' && in_array((int) ($student['grade_level'] ?? -99), [10, 12], true)) {
            $error = 'Class 10 and 12 board certificates are issued by the relevant board. Use the marksheet or a recorded game certificate.';
        } elseif ($type === 'marksheet') {
            $lines = preg_split('/\R/u', $this->field('marks'));
            if (!$lines || count($lines) > 30) {
                $error = 'Enter at most 30 subjects.';
            } else {
                foreach ($lines as $line) {
                    $columns = array_map('trim', explode('|', $line));
                    if (count($columns) !== 3 || $columns[0] === '' || mb_strlen($columns[0]) > 80
                        || ! preg_match('/^\d{1,4}(?:\.\d{1,2})?$/D', $columns[1])
                        || ! preg_match('/^\d{1,4}(?:\.\d{1,2})?$/D', $columns[2])
                        || (float) $columns[2] <= 0 || (float) $columns[1] > (float) $columns[2]) {
                        $error = 'Enter each subject as Subject | Marks obtained | Maximum marks.';
                        break;
                    }
                    $marks[] = $columns;
                }
            }
        }
        if ($error !== '') {
            return redirect()->to(site_url('mlm/school/certificates/generate'))->withInput()->with('mlm_error', $error);
        }

        if ($type === 'sports') {
            $facts = [
                'Student' => $recipient, 'Class' => $student['class'], 'Section' => $student['section'],
                'Game / sport' => $student['sport'], 'Event' => $student['event'],
                'Event date' => \App\Libraries\MlmOperations::orderDate($student['event_date']),
            ];
            if ($student['achievement'] !== '') {
                $facts['Achievement / position'] = $student['achievement'];
            }
        } else {
            $facts = $isTeacherDocument ? ['Teacher' => $recipient] : [
            'Student' => $recipient, 'Class' => $student['class'],
            'Section' => $student['section'], 'Admission number' => $student['code'],
            ];
        }
        if ($type === 'marksheet') {
            $obtained = array_sum(array_map(static fn ($row) => (float) $row[1], $marks));
            $maximum = array_sum(array_map(static fn ($row) => (float) $row[2], $marks));
            $percentage = $maximum > 0 ? round(($obtained / $maximum) * 100, 2) : 0;
            $passed = count(array_filter($marks, static fn ($row) => (float) $row[1] * 100 < (float) $row[2] * 35)) === 0;
            $grade = match (true) {
                $percentage >= 91 => 'A1', $percentage >= 81 => 'A2', $percentage >= 71 => 'B1',
                $percentage >= 61 => 'B2', $percentage >= 51 => 'C1', $percentage >= 41 => 'C2',
                $percentage >= 35 => 'D', default => 'F',
            };
            $facts += ['Roll number' => $this->field('roll_number'), 'Result' => $passed ? 'PASS' : 'FAIL',
                'Grade' => $grade, 'Percentage' => number_format($percentage, 2) . '%',
                'Academic session' => $this->field('academic_session')];
        }
        if ($detail !== '') {
            $facts[match ($type) {
                'marksheet' => 'Exam', 'sports' => 'Additional recognition',
                'teacher_experience' => 'Employment period / experience', default => 'Recognition',
            }] = $detail;
        }
        $labelNumber = $type === 'marksheet' ? 'Marksheet number' : 'Certificate number';
        $facts = [$labelNumber => $number ?: 'Assigned when saved', 'Issue date' => date('d/m/Y')] + $facts;

        $db = db_connect();
        $resultId = null;
        if ($type === 'marksheet') {
            $session = trim($this->field('academic_session'));
            $roll = trim($this->field('roll_number'));
            $configured = [];
            foreach ($subjectsByClass[$student['class']] ?? [] as $configuredSubject) {
                $configured[$normalizeSubject($configuredSubject['name'])] = $configuredSubject;
            }
            $seen = [];
            foreach ($marks as &$mark) {
                $key = $normalizeSubject($mark[0]);
                if (! isset($configured[$key]) || isset($seen[$key])
                    || abs((float) $mark[2] - (float) $configured[$key]['maximum']) > 0.01) {
                    $error = 'Subject marks must match the selected class subjects and maximum marks in School → Exams.';
                    break;
                }
                $mark[0] = $configured[$key]['name'];
                $seen[$key] = true;
            }
            unset($mark);
            if ($error === '' && (count($marks) !== count($configured) || $configured === [])) {
                $error = $configured === []
                    ? 'Add this class’s subjects in School → Exams before creating its marksheet.'
                    : 'Enter marks for every subject configured for this class.';
            }
            if ($error === '' && ($session === '' || mb_strlen($session) > 32 || ! preg_match('/^\d{1,6}$/D', $roll))) {
                $error = 'Enter the academic session and the student’s roll number.';
            }
            if ($error !== '') {
                return redirect()->to(site_url('mlm/school/certificates/generate'))->withInput()->with('mlm_error', $error);
            }
        }
        $snapshot = [
            'facts' => $facts, 'marks' => $marks, 'document_type' => $type,
            'recipient_name' => $recipient, 'document_title' => $title,
        ];
        $db->transBegin();
        if ($type === 'marksheet') {
            $classId = (int) ($classIdsByName[$student['class']] ?? 0);
            $resultKey = ['company_id' => $account['company_id'], 'student_id' => $student['student_id'],
                'class_id' => $classId, 'exam_name' => $detail, 'academic_session' => trim($this->field('academic_session'))];
            $prior = $db->table('school_exam_results')->where($resultKey)->get()->getRowArray();
            $marksJson = json_encode($marks, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            if ($prior !== null && ! empty($prior['promoted_class_id']) && $prior['marks'] !== $marksJson) {
                $db->transRollback();
                return redirect()->to(site_url('mlm/school/certificates/generate'))->withInput()
                    ->with('mlm_error', 'This result already promoted the student. Its marks cannot be changed here.');
            }
            $resultFields = ['marks' => $marksJson, 'percentage' => $percentage, 'passed' => (int) $passed,
                'roll_number' => trim($this->field('roll_number')), 'section_name' => $student['section'], 'updated_at' => date('Y-m-d H:i:s')];
            if ($prior === null) {
                $db->table('school_exam_results')->insert($resultFields + $resultKey);
                $resultId = (int) $db->insertID();
            } else {
                $db->table('school_exam_results')->where($resultKey)->update($resultFields);
                $resultId = (int) $prior['id'];
            }
            $number = $number !== '' ? $number : 'SCH-MK-' . date('Y') . '-' . str_pad((string) $resultId, 6, '0', STR_PAD_LEFT);
            $facts['Marksheet number'] = $number;
            $snapshot['facts'] = $facts;
        }
        $existing = $type === 'marksheet' && $resultId !== null
            ? $db->table('school_issued_documents')->where(['company_id' => $account['company_id'], 'result_id' => $resultId])->get()->getRowArray()
            : null;
        $numberQuery = $db->table('school_issued_documents')->where([
            'company_id' => $account['company_id'], 'document_number' => $number,
        ]);
        if ($existing !== null) {
            $numberQuery->where('id !=', $existing['id']);
        }
        if ($number !== '' && $numberQuery->countAllResults() > 0) {
            $db->transRollback();
            return redirect()->to(site_url('mlm/school/certificates/generate'))->withInput()
                ->with('mlm_error', 'That document number is already in use. Enter a unique number or leave it blank for automatic numbering.');
        }
        $documentValues = [
            'document_number' => $number !== '' ? $number : null, 'document_type' => $type, 'title' => $title,
            'recipient_name' => $recipient, 'recipient_code' => $student['code'] ?? null,
            'class_name' => $student['class'] ?? null, 'section_name' => $student['section'] ?? null,
            'document_detail' => $detail ?: null,
            'details' => json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'issued_at' => date('Y-m-d H:i:s'),
        ];
        if ($existing !== null) {
            $db->table('school_issued_documents')->where('id', $existing['id'])->update($documentValues);
            $documentId = (int) $existing['id'];
        } else {
            $db->table('school_issued_documents')->insert($documentValues + [
                'company_id' => $account['company_id'], 'result_id' => $resultId,
            ]);
            $documentId = (int) $db->insertID();
        }
        if ($documentId > 0 && $number === '') {
            $number = 'SCH-' . date('Y') . '-' . str_pad((string) $documentId, 6, '0', STR_PAD_LEFT);
            $facts[$labelNumber] = $number;
            $snapshot['facts'] = $facts;
            $db->table('school_issued_documents')->where('id', $documentId)->update([
                'document_number' => $number,
                'details' => json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ]);
        }
        if ($documentId < 1 || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to(site_url('mlm/school/certificates/generate'))->withInput()
                ->with('mlm_error', 'The document could not be saved. Try again.');
        }
        $db->transCommit();
        return redirect()->to(site_url('mlm/school/certificates/print/' . $documentId))->withCookies();
    }

    public function schoolCertificateTemplate()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        return $this->response->download('school-marksheet-template.xlsx', SchoolSpreadsheet::template())
            ->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Cache-Control', 'no-store');
    }

    public function schoolCertificatesBulk()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $back = redirect()->to(site_url('mlm/school/certificates/generate'))->withCookies();
        $file = $this->request->getFile('marksheet_file');
        if ($file === null || ! $file->isValid() || $file->getSize() > 8 * 1024 * 1024) {
            return $back->with('mlm_error', 'Choose a valid .xlsx or .csv file up to 8 MB.');
        }
        try {
            $rows = SchoolSpreadsheet::read($file->getTempName(), $file->getClientExtension());
            if ($rows === []) {
                throw new \DomainException('The spreadsheet has no rows.');
            }
            $normalize = static fn ($value) => mb_strtolower((string) preg_replace('/[^\pL\pN]+/u', '', trim((string) $value)));
            $headerMap = [
                'rollnumber' => ['rollnumber', 'rollno', 'roll'],
                'studentname' => ['studentname', 'name'],
                'admissionnumber' => ['admissionnumber', 'admissionno', 'studentcode', 'admissioncode'],
                'class' => ['class', 'classname'],
                'section' => ['section'],
                'exam' => ['exam', 'examname', 'examination'],
                'academicsession' => ['academicsession', 'session', 'academicyear'],
                'subject' => ['subject', 'subjectname'],
                'marksobtained' => ['marksobtained', 'marks', 'obtainedmarks'],
                'maximummarks' => ['maximummarks', 'maxmarks', 'maximum'],
            ];
            $columns = [];
            foreach (($rows[0] ?? []) as $index => $heading) {
                $heading = $normalize($heading);
                foreach ($headerMap as $field => $aliases) {
                    if (in_array($heading, $aliases, true)) {
                        $columns[$field] = $index;
                    }
                }
            }
            foreach (array_keys($headerMap) as $required) {
                if (! array_key_exists($required, $columns)) {
                    throw new \DomainException('Use the downloaded Excel template. Missing column: ' . ucfirst($required) . '.');
                }
            }

            $classRows = $this->recordsQuery($account, 'lms', 'courses')->select('id, title, school_grade_level')
                ->where('archived', 0)->where('school_grade_level IS NOT NULL', null, false)->get()->getResultArray();
            $classes = array_fill_keys(array_map(static fn ($row) => (string) $row['title'], $classRows), true);
            $classIdsByName = array_column($classRows, 'id', 'title');
            $classByGrade = array_column($classRows, null, 'school_grade_level');
            $examSubjects = [];
            foreach (db_connect()->table('school_exams')->select('field_class, title, field_subject, field_maximum_marks')
                ->where(['company_id' => $account['company_id'], 'archived' => 0])
                ->whereIn('field_class', array_values($classIdsByName ?: [0]))
                ->where('field_subject IS NOT NULL', null, false)->where('field_subject !=', '')
                ->where('field_maximum_marks >', 0)->orderBy('id')->get()->getResultArray() as $examRow) {
                $key = (int) $examRow['field_class'] . '|' . mb_strtolower(trim((string) $examRow['title']));
                $subjectKey = $normalize($examRow['field_subject']);
                $examSubjects[$key][$subjectKey] = [
                    'name' => trim((string) $examRow['field_subject']), 'maximum' => (float) $examRow['field_maximum_marks'],
                ];
            }
            $rosterByAdmission = [];
            foreach ($this->certificateRoster($account, true, array_keys($classes)) as $rosterRow) {
                if (! empty($rosterRow['admission_id']) && ! empty($rosterRow['course'])) {
                    $key = strtoupper(trim((string) $rosterRow['admission_number']));
                    $rosterByAdmission[$key][] = $rosterRow;
                }
            }
            $documents = [];
            $rollKeys = [];
            foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
                if (! array_filter($row, static fn ($value) => trim((string) $value) !== '')) {
                    continue;
                }
                $value = static fn ($field) => trim((string) ($row[$columns[$field]] ?? ''));
                $roll = $value('rollnumber');
                $name = $value('studentname');
                $admission = $value('admissionnumber');
                $class = $value('class');
                $section = strtoupper($value('section'));
                $exam = $value('exam');
                $session = $value('academicsession');
                $subject = $value('subject');
                $scoreText = $value('marksobtained');
                $maximumText = $value('maximummarks');
                $rowNumber = $rowIndex + 1;
                if ($roll === '' || $name === '' || $admission === '' || ! isset($classes[$class]) || ! in_array($section, ['A', 'B', 'C'], true)
                    || $exam === '' || $session === '' || $subject === '' || mb_strlen($name) > 160 || mb_strlen($subject) > 80
                    || mb_strlen($exam) > 160 || mb_strlen($session) > 32 || ! preg_match('/^\d{1,6}$/D', $roll)
                    || ! preg_match('/^\d{1,4}(?:\.\d{1,2})?$/D', $scoreText)
                    || ! preg_match('/^\d{1,4}(?:\.\d{1,2})?$/D', $maximumText)
                    || (float) $maximumText <= 0 || (float) $scoreText > (float) $maximumText) {
                    throw new \DomainException('Check spreadsheet row ' . $rowNumber . ': enter valid roll, student, admission, class, section, exam and subject marks.');
                }
                $examKey = (int) ($classIdsByName[$class] ?? 0) . '|' . mb_strtolower($exam);
                $subjectKey = $normalize($subject);
                $configuredSubject = $examSubjects[$examKey][$subjectKey] ?? null;
                if ($configuredSubject === null) {
                    throw new \DomainException('Row ' . $rowNumber . ': subject and exam must be configured for this class in School → Exams.');
                }
                if (abs((float) $maximumText - $configuredSubject['maximum']) > 0.01) {
                    throw new \DomainException('Row ' . $rowNumber . ': maximum marks for ' . $configuredSubject['name'] . ' must match School → Exams.');
                }
                $candidates = $rosterByAdmission[strtoupper($admission)] ?? [];
                $matches = array_values(array_filter($candidates, static fn ($candidate) =>
                    strcasecmp((string) $candidate['course'], $class) === 0
                    && strcasecmp((string) $candidate['batch'], $section) === 0
                    && strcasecmp(trim((string) $candidate['name']), $name) === 0));
                if (count($matches) !== 1) {
                    throw new \DomainException('Row ' . $rowNumber . ': admission number, name, class and section must match one current School admission.');
                }
                $groupKey = strtoupper($admission) . '|' . mb_strtolower($exam) . '|' . mb_strtolower($session);
                $rollKey = mb_strtolower($class . '|' . $section . '|' . $exam . '|' . $roll);
                if (isset($rollKeys[$rollKey]) && $rollKeys[$rollKey] !== $groupKey) {
                    throw new \DomainException('Row ' . $rowNumber . ': this roll number is already used for another student in the class, section and exam.');
                }
                $rollKeys[$rollKey] = $groupKey;
                $documents[$groupKey] ??= [
                    'student' => $matches[0], 'roll' => $roll, 'exam' => $exam, 'class' => $class,
                    'class_id' => (int) $classIdsByName[$class], 'grade_level' => (int) ($matches[0]['grade_level'] ?? -99),
                    'section' => $section, 'session' => $session, 'marks' => [],
                ];
                if ($documents[$groupKey]['roll'] !== $roll || isset($documents[$groupKey]['marks'][$subjectKey])) {
                    throw new \DomainException('Row ' . $rowNumber . ': repeated student rows must use one roll number and one row per subject.');
                }
                $documents[$groupKey]['marks'][$subjectKey] = [$configuredSubject['name'], (float) $scoreText, $configuredSubject['maximum']];
            }
            if ($documents === []) {
                throw new \DomainException('Add at least one student with one row per subject.');
            }
            if (count($documents) > 500) {
                throw new \DomainException('Upload no more than 500 students at a time.');
            }
            foreach ($documents as $document) {
                $examKey = $document['class_id'] . '|' . mb_strtolower($document['exam']);
                $expectedSubjects = $examSubjects[$examKey] ?? [];
                $missing = array_diff_key($expectedSubjects, $document['marks']);
                if ($expectedSubjects === [] || $missing !== []) {
                    $missingNames = array_column($missing, 'name');
                    throw new \DomainException('Marksheets for ' . $document['student']['name'] . ' are missing configured subjects: ' . implode(', ', $missingNames ?: array_column($expectedSubjects, 'name')) . '.');
                }
            }

            $db = db_connect();
            $db->transBegin();
            foreach ($documents as $document) {
                $marks = array_values($document['marks']);
                $obtained = array_sum(array_column($marks, 1));
                $maximum = array_sum(array_column($marks, 2));
                $percentage = $maximum > 0 ? round(($obtained / $maximum) * 100, 2) : 0;
                $passed = count(array_filter($marks, static fn ($mark) => (float) $mark[1] * 100 < (float) $mark[2] * 35)) === 0;
                $grade = match (true) {
                    $percentage >= 91 => 'A1', $percentage >= 81 => 'A2', $percentage >= 71 => 'B1',
                    $percentage >= 61 => 'B2', $percentage >= 51 => 'C1', $percentage >= 41 => 'C2',
                    $percentage >= 35 => 'D', default => 'F',
                };
                $resultKey = [
                    'company_id' => $account['company_id'], 'student_id' => $document['student']['student_id'],
                    'class_id' => $document['class_id'], 'exam_name' => $document['exam'],
                    'academic_session' => $document['session'],
                ];
                $prior = $db->table('school_exam_results')->where($resultKey)->get()->getRowArray();
                $marksJson = json_encode($marks, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                if ($prior !== null && ! empty($prior['promoted_class_id']) && $prior['marks'] !== $marksJson) {
                    throw new \DomainException('Student ' . $document['roll'] . ' already has a promoted result. Its marks cannot be replaced here.');
                }
                $resultFields = [
                    'marks' => $marksJson, 'percentage' => $percentage, 'passed' => (int) $passed,
                    'roll_number' => $document['roll'], 'section_name' => $document['section'],
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                if ($prior === null) {
                    $db->table('school_exam_results')->insert($resultFields + $resultKey);
                    $resultId = (int) $db->insertID();
                } else {
                    $db->table('school_exam_results')->where($resultKey)->update($resultFields);
                    $resultId = (int) $prior['id'];
                }
                $nextClass = $classByGrade[$document['grade_level'] + 1] ?? null;
                $promotionDate = trim((string) $this->request->getPost('promotion_date'));
                $parsedPromotionDate = $promotionDate === '' ? null : \DateTimeImmutable::createFromFormat('!Y-m-d', $promotionDate);
                if ($promotionDate !== '' && (! $parsedPromotionDate || $parsedPromotionDate->format('Y-m-d') !== $promotionDate)) {
                    throw new \DomainException('Enter a valid promotion date or leave it blank to save exam results only.');
                }
                if ($prior === null || empty($prior['promoted_class_id'])) {
                    if ($passed && $nextClass !== null && $parsedPromotionDate !== null) {
                        $promotedSection = $percentage >= 75 ? 'A' : ($percentage >= 60 ? 'B' : 'C');
                        $admissionCriteria = [
                            'company_id' => $account['company_id'], 'field_student' => (string) $document['student']['code'],
                            'field_course' => $nextClass['title'], 'field_enrolment_date' => $promotionDate, 'archived' => 0,
                        ];
                        if ($db->table('lms_student_courses')->where($admissionCriteria)->countAllResults() === 0) {
                            $db->table('lms_student_courses')->insert($admissionCriteria + [
                                'title' => $document['student']['name'], 'field_batch' => $promotedSection,
                                'field_duration_months' => 12, 'field_end_date' => $parsedPromotionDate->modify('+12 months')->format('Y-m-d'),
                                'record_status' => 'active', 'details' => '[]', 'updated_at' => date('Y-m-d H:i:s'),
                            ]);
                        }
                        $db->table('school_exam_results')->where($resultKey)->update([
                            'promoted_class_id' => $nextClass['id'], 'promoted_section' => $promotedSection,
                        ]);
                    }
                }
                $title = 'Marksheet · ' . $document['student']['name'] . ' · ' . $document['exam'];
                $facts = [
                    'Marksheet number' => 'Assigned when saved', 'Issue date' => date('d/m/Y'),
                    'Student' => $document['student']['name'], 'Admission number' => $document['student']['admission_number'],
                    'Roll number' => $document['roll'], 'Class' => $document['class'], 'Section' => $document['section'],
                    'Exam' => $document['exam'], 'Academic session' => $document['session'],
                    'Result' => $passed ? 'PASS' : 'FAIL', 'Grade' => $grade,
                    'Percentage' => number_format($percentage, 2) . '%',
                ];
                $snapshot = ['facts' => $facts, 'marks' => $marks, 'document_type' => 'marksheet',
                    'recipient_name' => $document['student']['name'], 'roll_number' => $document['roll'],
                    'result' => $passed ? 'PASS' : 'FAIL', 'grade' => $grade, 'percentage' => $percentage,
                    'academic_session' => $document['session']];
                $number = 'SCH-MK-' . (preg_match('/^\d{4}/', $document['session'], $yearMatch) ? $yearMatch[0] : date('Y'))
                    . '-' . str_pad((string) $resultId, 6, '0', STR_PAD_LEFT);
                $issuedDocument = $db->table('school_issued_documents')->where([
                    'company_id' => $account['company_id'], 'result_id' => $resultId,
                ])->get()->getRowArray();
                $documentValues = [
                    'document_number' => $number, 'document_type' => 'marksheet', 'title' => $title,
                    'recipient_name' => $document['student']['name'], 'recipient_code' => $document['student']['admission_number'],
                    'class_name' => $document['class'], 'section_name' => $document['section'],
                    'document_detail' => $document['exam'], 'details' => json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'issued_at' => date('Y-m-d H:i:s'),
                ];
                $snapshot['facts']['Marksheet number'] = $number;
                $documentValues['details'] = json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                if ($issuedDocument === null) {
                    $db->table('school_issued_documents')->insert($documentValues + [
                        'company_id' => $account['company_id'], 'result_id' => $resultId,
                    ]);
                } else {
                    $db->table('school_issued_documents')->where(['id' => $issuedDocument['id'], 'company_id' => $account['company_id']])
                        ->update($documentValues);
                }
                $facts['Marksheet number'] = $number;
            }
            if ($db->transStatus() === false || ! $db->transCommit()) {
                $db->transRollback();
                throw new \DomainException('The marksheets could not be saved. No records were issued.');
            }
            return $back->with('mlm_success', count($documents) . ' individual marksheets generated. Each has its own number, grade and pass/fail result.');
        } catch (\Throwable $error) {
            if (isset($db)) {
                $db->transRollback();
            }
            if ($error instanceof \DomainException) {
                return $back->with('mlm_error', $error->getMessage());
            }
            log_message('error', 'School marksheet import failed: ' . $error->getMessage());
            return $back->with('mlm_error', 'The Excel file could not be processed. Check it against the downloaded template and retry.');
        }
    }

    public function printSchoolCertificate(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $document = db_connect()->table('school_issued_documents')
            ->where(['id' => $id, 'company_id' => $account['company_id']])->get()->getRowArray();
        if ($document === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $snapshot = json_decode($document['details'], true) ?: [];
        $company = $this->documentCompany($account);
        if ($document['document_type'] === 'marksheet' && ! empty($document['result_id'])) {
            $result = db_connect()->table('school_exam_results r')
                ->select('r.*, s.title AS student_name, s.field_student_code, s.field_father_s_name, s.field_phone, s.field_address, s.student_photo, c.title AS class_name, n.title AS next_class')
                ->join('lms_students s', 's.id = r.student_id AND s.company_id = r.company_id')
                ->join('lms_courses c', 'c.id = r.class_id AND c.company_id = r.company_id')
                ->join('lms_courses n', 'n.id = r.promoted_class_id AND n.company_id = r.company_id', 'left')
                ->where(['r.id' => $document['result_id'], 'r.company_id' => $account['company_id']])
                ->get()->getRowArray();
            if ($result === null) {
                throw PageNotFoundException::forPageNotFound();
            }
            $result['section_name'] = $result['section_name'] ?: $document['section_name'];
            $result['roll_number'] = $result['roll_number'] ?: '';
            $result['document_number'] = $document['document_number'];
            $result['overall_grade'] = match (true) {
                (float) $result['percentage'] >= 91 => 'A1', (float) $result['percentage'] >= 81 => 'A2',
                (float) $result['percentage'] >= 71 => 'B1', (float) $result['percentage'] >= 61 => 'B2',
                (float) $result['percentage'] >= 51 => 'C1', (float) $result['percentage'] >= 41 => 'C2',
                (float) $result['percentage'] >= 35 => 'D', default => 'F',
            };
            return $this->response->setHeader('Cache-Control', 'no-store')
                ->setBody(view('mlm/print_school_results', ['company' => $company, 'results' => [$result], 'certificate' => false]));
        }
        $title = $document['title'];
        $facts = $snapshot['facts'] ?? [];
        $marks = $snapshot['marks'] ?? [];
        $documentType = $document['document_type'];
        $documentNumber = $document['document_number'];
        return $this->response->setHeader('Cache-Control', 'no-store')
            ->setBody(view('mlm/print_school_document', compact('company', 'title', 'facts', 'marks', 'documentType', 'documentNumber')));
    }

    private function ensureSchoolResultDocuments(int $companyId): void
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

    public function printReceipt(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $receipt = $this->recordsQuery($account, 'lms', 'receipts')->where('id', $id)->get()->getRowArray();
        if ($receipt === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $company = $this->documentCompany($account);
        $contact = $this->receiptStudent($account, (string) $receipt['field_student']);
        $schoolDetails = $this->receiptSchoolDetails($account, $receipt, $contact);
        $title = 'Fee Receipt';
        $facts = [
            'Receipt number' => $receipt['field_receipt_number'] ?: $receipt['title'],
            'Student' => $contact['title'] ?? $receipt['field_student'],
            'Father name' => $contact['field_father_s_name'] ?? '',
            'Class / Course' => $receipt['field_course'],
            'Section' => $schoolDetails['section'] ?? '',
            'Roll number' => $schoolDetails['roll_number'] ?? '',
            'Amount paid' => '₹' . number_format((float) $receipt['field_amount'], 2),
            'Payment mode' => $receipt['field_payment_mode'],
            'Payment date' => empty($receipt['field_payment_date']) ? '' : MlmOperations::orderDate($receipt['field_payment_date']),
        ];
        return $this->response->setHeader('Cache-Control', 'no-store')
            ->setBody(view('mlm/print_school_document', compact('company', 'title', 'facts')));
    }

    private function receiptSchoolDetails(array $account, array $receipt, ?array $contact): array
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

    private function documentCompany(array $account): array
    {
        return db_connect()->table('companies')->select('name, brand_name, brand_text_color, brand_name_position, brand_marquee, logo_type, logo, certificate_issuer, certificate_registration_line')
            ->where('id', $account['company_id'])->get()->getRowArray();
    }

    private function receiptStudent(array $account, string $student): ?array
    {
        if ($student === '') {
            return null;
        }
        $matches = $this->recordsQuery($account, 'lms', 'students')->select('id, title, field_phone, field_email, field_father_s_name, field_student_code')
            ->where('archived', 0)->groupStart()->where('field_student_code', $student)
            ->orWhere('title', $student)->groupEnd()->limit(2)->get()->getResultArray();
        return count($matches) === 1 ? $matches[0] : null;
    }

    public function certificatePdf(string $id, string $mode = 'download')
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $preview = $mode === 'preview';
        $query = $this->recordsQuery($account, 'lms', 'certificates')->where(['id' => $id, 'archived' => 0, 'record_status' => 'completed']);
        $certificate = $query->get()->getRowArray();
        if ($certificate === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $company = db_connect()->table('companies')->select('name, brand_name, certificate_issuer, certificate_registration_line, certificate_school_number, certificate_images, certificate_artwork_layout, certificate_default_theme, certificate_custom_themes, logo')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $reference = 'CERT-' . $account['company_id'] . '-' . $certificate['id'];
        $verificationUrl = '';
        if ($certificate['record_status'] === 'completed') {
            if (empty($certificate['verification_key'])) {
                $this->recordsQuery($account, 'lms', 'certificates')->where('id', $id)->where('verification_key', null)
                    ->update(['verification_key' => bin2hex(random_bytes(20))]);
                $certificate['verification_key'] = $this->recordsQuery($account, 'lms', 'certificates')
                    ->select('verification_key')->where('id', $id)->get()->getRowArray()['verification_key'];
            }
            $path = 'verify-certificate/' . $certificate['verification_key'];
            $publicBase = rtrim((string) env('certificate.verificationBaseUrl', ''), '/');
            $verificationUrl = filter_var($publicBase, FILTER_VALIDATE_URL)
                && in_array(parse_url($publicBase, PHP_URL_SCHEME), ['http', 'https'], true)
                ? $publicBase . '/' . $path : site_url($path);
        }
        try {
            $design = db_connect()->table('lms_certificate_designs')->where('certificate_id', $id)->get()->getRowArray() ?? [];
            if (! empty($certificate['enrolment_id'])) {
                $admission = $this->certificateAdmission($account, (string) $certificate['enrolment_id']);
                if ($admission !== []) {
                    foreach (['title', 'field_admission_number', 'field_course', 'field_joining_date', 'field_end_date', 'field_duration_months', 'field_batch'] as $column) {
                        if (array_key_exists($column, $admission)) {
                            $certificate[$column] = $admission[$column];
                        }
                    }
                    $certificate['teacher_name'] = $admission['teacher_name'];
                }
            }
            $certificate['father_name'] = $this->certificateFatherName($certificate);
            $certificate['subject'] = implode(', ', array_column($this->recordsQuery($account, 'lms', 'subjects')
                ->select('title')->where('field_course', $certificate['field_course'])->where('archived', 0)
                ->orderBy('title')->get()->getResultArray(), 'title'));
            $pdf = (new \App\Libraries\MlmReportPdf())->certificate($certificate, $company, $reference, $design, $preview, $verificationUrl);
        } catch (\Throwable $error) {
            log_message('error', 'Certificate PDF: ' . $error->getMessage());
            return redirect()->to(site_url('mlm/modules/lms/certificates') . '?view=' . $id)
                ->with('mlm_error', 'Certificate PDF could not be generated. Check the company logo and PDF configuration.');
        }
        if (! $preview) {
            $this->recordsQuery($account, 'lms', 'certificates')->where('id', $id)
                ->set('generation_count', 'generation_count + 1', false)->update();
        }
        $disposition = $preview ? 'inline' : 'attachment';
        return $this->response->setContentType('application/pdf')->setHeader('Cache-Control', 'no-store')
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $reference . ($preview ? '-preview' : '') . '.pdf"')->setBody($pdf);
    }

    public function verifyCertificate(string $key)
    {
        if (! preg_match('/^[a-f0-9]{40}$/D', $key)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $certificate = db_connect()->table('lms_certificates c')->select(
            'c.id, c.company_id, c.title, c.field_admission_number, c.field_course, c.field_joining_date, c.field_end_date, c.field_duration_months, c.generation_count, d.issuer, d.academy_details, d.assessment_grade, d.certificate_type, co.name, co.brand_name, co.certificate_issuer'
        )->join('companies co', 'co.id = c.company_id')
            ->join('lms_certificate_designs d', 'd.certificate_id = c.id', 'left')
            ->where(['c.verification_key' => $key, 'c.record_status' => 'completed', 'c.archived' => 0])
            ->get()->getRowArray();
        if ($certificate === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $certificate['father_name'] = $this->certificateFatherName($certificate);
        return $this->response->setHeader('Cache-Control', 'no-store')
            ->setBody(view('mlm/certificate_verify', compact('certificate')));
    }

    private function certificateFatherName(array $certificate): string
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

    public function certificateScreenshot(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $row = $this->recordsQuery($account, 'lms', 'certificates')
            ->select('lms_certificate_designs.share_screenshot')
            ->join('lms_certificate_designs', 'lms_certificate_designs.certificate_id = lms_certificates.id')
            ->where('lms_certificates.id', $id)->get()->getRowArray();
        if (empty($row['share_screenshot'])) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->response->setContentType('image/webp')->setHeader('Cache-Control', 'no-store')
            ->setHeader('Content-Disposition', 'attachment; filename="certificate-screenshot.webp"')->setBody($row['share_screenshot']);
    }

    public function saveCertificateDesign(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        // Hinglish: certificate stamp/logo branding sirf company owner/admin edit kar sakta hai.
        if ($account['member_id'] !== null) {
            return redirect()->to(site_url('mlm/modules/lms/certificates') . '?view=' . (int) $id)
                ->withCookies()->with('mlm_error', 'Stamp aur mohar branding sirf owner edit kar sakta hai.');
        }
        $db = db_connect();
        $back = redirect()->to(site_url('mlm/modules/lms/certificates') . '?edit=' . $id . '#certificate-office')->withCookies();
        $db->transBegin();
        try {
            $record = $db->query(
                'SELECT id FROM lms_certificates WHERE id = ? AND company_id = ? AND archived = 0 FOR UPDATE',
                [$id, $account['company_id']]
            )->getRowArray();
            if ($record === null) {
                throw PageNotFoundException::forPageNotFound();
            }
            [$design, $message] = $this->certificateOfficeInput($id);
            $saved = $db->table('lms_certificate_designs')->upsert($design + ['certificate_id' => $id])
                && $this->recordsQuery($account, 'lms', 'certificates')->where('id', $id)
                    ->update(['share_message' => $message, 'updated_at' => date('Y-m-d H:i:s')]);
            if (! $saved || ! $db->transStatus() || ! $db->transCommit()) {
                throw new \DomainException('Certificate design could not be saved.');
            }
        } catch (\DomainException $error) {
            $db->transRollback();
            return $back->with('mlm_error', $error->getMessage());
        } catch (\Throwable $error) {
            $db->transRollback();
            throw $error;
        }
        return $back->with('mlm_success', 'Certificate design and artwork saved. Generate a new PDF to see the changes.');
    }

    public function collectFee(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $db = db_connect();
        $back = redirect()->to(site_url('mlm/modules/lms/student-courses') . '?view=' . $id)->withCookies();
        $mode = $this->field('payment_mode');
        $date = $this->field('payment_date');
        $amount = $this->field('payment_amount');
        $dueDate = $mode === 'EMI' ? $this->field('payment_due_date') : '';
        $notes = $this->field('payment_notes');
        $request = $this->field('payment_request');
        if (! in_array($mode, ['Full payment', 'EMI'], true) || $date === '' || ! $this->validValue($date, 'date')
            || ! preg_match('/^[a-f0-9]{32}$/D', $request)
            || ($mode === 'EMI' && ! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount))) {
            return $back->with('mlm_error', 'Choose Full payment or EMI and enter a valid date and EMI amount.');
        }
        if (($dueDate !== '' && ! $this->validValue($dueDate, 'date')) || mb_strlen($notes) > 1000) {
            return $back->with('mlm_error', 'Enter a valid EMI due date and keep notes within 1,000 characters.')->withInput();
        }

        $db->transBegin();
        try {
            $enrolment = $db->query('SELECT * FROM lms_student_courses WHERE id = ? AND company_id = ? AND archived = 0 FOR UPDATE',
                [$id, $account['company_id']])->getRowArray();
            if ($enrolment === null) {
                throw PageNotFoundException::forPageNotFound();
            }
            $duplicate = $db->table('lms_fee_collection')->where([
                'company_id' => $account['company_id'], 'enrolment_id' => $id, 'payment_request' => $request,
            ])->get()->getRowArray();
            if ($duplicate !== null) {
                $receipt = $db->table('lms_receipts')->where(['company_id' => $account['company_id'], 'payment_id' => $duplicate['id']])->get()->getRowArray();
                $db->transRollback();
                return $receipt === null ? $back->with('mlm_error', 'Receipt unavailable.')
                    : redirect()->to(site_url('mlm/modules/lms/receipts') . '?view=' . $receipt['id'])->withCookies();
            }
            $summary = $this->feeSummary($account, $enrolment);
            if (empty($enrolment['field_student']) || empty($enrolment['field_course']) || $summary['total'] <= 0) {
                throw new \DomainException('Set the student, course and total fee before collecting payment.');
            }
            $paid = $mode === 'Full payment' ? $summary['balance'] : (int) round((float) $amount * 100);
            if ($paid <= 0 || $paid > $summary['balance']) {
                throw new \DomainException('Enter a positive amount within the outstanding balance.');
            }
            $number = 'LMS-' . strtoupper(substr($request, 0, 16));
            $value = number_format($paid / 100, 2, '.', '');
            $shared = [
                'company_id' => $account['company_id'], 'field_student' => $enrolment['field_student'],
                'field_course' => $enrolment['field_course'], 'field_amount' => $value,
                'field_payment_date' => $date, 'field_payment_mode' => $mode, 'record_status' => 'completed',
                'details' => '[]', 'updated_at' => date('Y-m-d H:i:s'),
            ];
            $db->table('lms_fee_collection')->insert($shared + [
                'title' => $number, 'enrolment_id' => $id, 'payment_request' => $request,
                'field_due_date' => $dueDate === '' ? null : $dueDate, 'field_notes' => $notes,
            ]);
            $paymentId = $db->insertID();
            $receiptNumber = 'RCPT-' . str_pad((string) $paymentId, 8, '0', STR_PAD_LEFT);
            $db->table('lms_receipts')->insert($shared + ['title' => $receiptNumber, 'field_receipt_number' => $receiptNumber, 'payment_id' => $paymentId]);
            $receiptId = $db->insertID();
            $this->recordsQuery($account, 'lms', 'student-courses')->where('id', $id)
                ->update(['field_total_fee' => number_format($summary['tuition'] / 100, 2, '.', '')]);
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new \DomainException('Payment could not be saved.');
            }
            return redirect()->to(site_url('mlm/modules/lms/receipts') . '?view=' . $receiptId)->withCookies()
                ->with('mlm_success', 'Payment recorded and receipt created.');
        } catch (\DomainException $error) {
            $db->transRollback();
            return $back->with('mlm_error', $error->getMessage());
        } catch (\Throwable $error) {
            $db->transRollback();
            throw $error;
        }
    }

    public function updateFeeNotes(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $records = $this->recordsQuery($account, 'lms', 'fee-collection')->where(['id' => $id, 'archived' => 0]);
        $payment = $records->get(1, 0, false)->getRowArray();
        if ($payment === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $mode = trim($this->field('payment_mode'));
        $course = trim($this->field('payment_course'));
        $date = $mode === 'EMI' ? $this->field('payment_due_date') : '';
        $notes = $this->field('payment_notes');
        $back = redirect()->to(site_url('mlm/modules/lms/fee-collection') . '?view=' . $id)->withCookies();
        if (! in_array($mode, ['Full payment', 'EMI'], true) || $course === '' || mb_strlen($course) > 250
            || ($date !== '' && ! $this->validValue($date, 'date')) || mb_strlen($notes) > 1000) {
            return $back->with('mlm_error', 'Enter a valid due date and keep notes within 1,000 characters.')->withInput();
        }
        $this->recordsQuery($account, 'lms', 'fee-collection')->where(['id' => $id, 'archived' => 0])
            ->update(['field_payment_mode' => $mode, 'field_course' => $course, 'field_notes' => $notes, 'field_due_date' => $date ?: null, 'updated_at' => date('Y-m-d H:i:s')]);
        return $back->with('mlm_success', 'Payment details saved.');
    }

    public function markReceiptSent(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $where = ['id' => $id, 'archived' => 0];
        if ($this->recordsQuery($account, 'lms', 'receipts')->where($where)->countAllResults() !== 1) {
            throw PageNotFoundException::forPageNotFound();
        }
        // Hinglish: pehli baar bhejne par sent_at set hota hai, har baar WhatsApp share par count badhta hai.
        $this->recordsQuery($account, 'lms', 'receipts')->where($where)
            ->set('whatsapp_send_count', 'COALESCE(whatsapp_send_count, 0) + 1', false)
            ->set('sent_at', date('Y-m-d H:i:s'))
            ->update();
        return redirect()->to(site_url('mlm/modules/lms/receipts') . '?view=' . $id)->withCookies()
            ->with('mlm_success', 'Receipt marked as sent.');
    }

    private function feeSummary(array $account, array $enrolment): array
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

    private function monthlyFeeSchedule(string $joining, int $months, int $total, int $paid, int $admissionFee = 0): array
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

    private function schoolClassNames(array $account): array
    {
        return array_column($this->recordsQuery($account, 'lms', 'courses')->select('title')
            ->where('archived', 0)->where('school_grade_level IS NOT NULL', null, false)
            ->orderBy('school_grade_level')->get()->getResultArray(), 'title');
    }

    private function schoolStudentProfileIds(array $account, array $classes): array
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

    private function upcomingStudentFees(array $account, bool $schoolOnly = false): array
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

    private function schoolReferenceOptions(array $account, string $format, bool $includeArchived = false): array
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

    private function schoolTransportAccount(string $action, string $type): ?array
    {
        $account = $this->account(true);
        if ($account !== null && ($account['company_id'] === null || $account['member_id'] !== null
            || ! $this->canDelegated($account, 'School', $type, $action))) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $account;
    }

    private function schoolSectionOptions(array $account, array $admissions): array
    {
        $sections = $this->recordsQuery($account, 'lms', 'batches')->select('title')
            ->where('archived', 0)->get()->getResultArray();
        $names = array_unique(array_filter(array_merge(array_column($admissions, 'batch'), array_column($sections, 'title'))));
        natcasesort($names);
        return array_combine($names, $names);
    }

    private function schoolBusStudents(array $account, array $routes): array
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

    private function schoolBusRoster(array $account, string $route): array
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

    private function schoolDashboard(array $account): array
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
        return view('mlm/company_module', compact('account', 'company', 'module', 'type', 'label', 'types', 'fields', 'rows', 'metrics', 'dashboardBars', 'editing', 'detail', 'filters', 'userSummary', 'formRules', 'feeSummary', 'feeRecordStatuses', 'enrolmentStatuses', 'receiptContact', 'receiptSchoolDetails', 'emiHistory', 'emiSchedule', 'calendarDues', 'calendarTab', 'pageSize', 'page', 'totalRecords')
            + compact('recordActions', 'schoolTeacherSchedule', 'schoolStudentOverview', 'schoolFilterOptions', 'schoolBusRoster', 'schoolBusStudents', 'schoolBusStudentView', 'schoolCanAssign', 'schoolPage', 'schoolOptions', 'schoolLabels', 'schoolSummary', 'statuses', 'availableStatuses', 'statusSettings', 'lmsCourses', 'lmsSubjects', 'lmsStudents', 'certificateStudents', 'studentDetails', 'studentRecords', 'certificateDesign', 'certificateRoster', 'certificatePrefill', 'courseDurations', 'lmsBatches', 'enrolmentStudent', 'topicRoadmap', 'receiptPaymentModes'));
    }

    private function hrmsUserSummary(int $companyId): array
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

    private function saveSchoolClass(array $account, string $id, array $data, int $grade): void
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

    private function certificateGenerationInput(string $defaultTheme, bool $photoRequired, ?string $studentPhoto = null): array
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

    private function validCertificateTheme(string $theme): bool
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

    private function admissionEndDate(string $joiningDate, int $durationMonths): string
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

    private function certificateOfficeInput(string $id): array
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

    private function certificateDesignInput(array $saved): array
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

    private function certificateImage(\CodeIgniter\HTTP\Files\UploadedFile $file, string $label, bool $removeBackground = false): string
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
    private function certificateRoster(array $account, bool $school = false, ?array $schoolClasses = null): array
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
    private function certificateAdmission(array $account, string $id): array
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

    private function recordsQuery(array $account, string $module, string $type)
    {
        return db_connect()->table(config('MlmModules')->recordTable($module, $type))->where('company_id', $account['company_id']);
    }

    private function definition(string $module, ?string $type): array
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

    private function moduleAccount(): ?array
    {
        $account = $this->account();
        if ($account !== null && ($account['company_id'] === null || $account['member_id'] !== null)) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $account;
    }

    private function validValue(string $value, string $format): bool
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
