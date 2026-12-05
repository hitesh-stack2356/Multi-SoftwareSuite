<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

class SchoolResults extends Mlm
{
    private const PASS_MARK = 35;
    private const ROUTE = 'mlm/school/results';

    public function index()
    {
        $account = $this->schoolAdmin();
        if ($account === null) {
            return $this->indexLogin();
        }
        $companyId = (int) $account['company_id'];
        $company = $this->company($companyId);
        $classes = $this->classes($companyId);
        if (strtolower($this->request->getMethod()) !== 'post') {
            return redirect()->to(site_url('mlm/school/certificates/generate#school-results'));
        }
        $back = redirect()->to(site_url('mlm/school/certificates/generate#school-results'))->withCookies();
        try {
            $this->import($companyId, $classes);
            return $back->with('mlm_success', 'Results saved. Eligible students were enrolled in the next class and assigned a section.');
        } catch (DomainException $error) {
            return $back->withInput()->with('mlm_error', $error->getMessage());
        }
    }

    public function printResults()
    {
        $account = $this->schoolAdmin();
        if ($account === null) {
            return $this->indexLogin();
        }
        $companyId = (int) $account['company_id'];
        $query = $this->results($companyId);
        $id = $this->request->getGet('id');
        if (is_string($id) && ctype_digit($id)) {
            $query->where('r.id', $id);
        } else {
            $class = $this->request->getGet('class');
            $exam = $this->request->getGet('exam');
            $session = $this->request->getGet('session');
            if (!is_string($class) || !ctype_digit($class) || !is_string($exam) || !is_string($session)) {
                throw PageNotFoundException::forPageNotFound();
            }
            $query->where(['r.class_id' => $class, 'r.exam_name' => $exam, 'r.academic_session' => $session]);
        }
        $certificate = $this->request->getGet('format') === 'certificate';
        if ($certificate) {
            $query->where('r.passed', 1);
        }
        $results = $query->orderBy('student_name')->get()->getResultArray();
        if ($results === []) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($certificate && array_filter($results, static fn ($result) => in_array((int) $result['class_grade_level'], [10, 12], true)) !== []) {
            throw PageNotFoundException::forPageNotFound();
        }
        $classNames = array_column($this->classes($companyId), 'title', 'id');
        $admissionRows = db_connect()->table('lms_student_courses')
            ->select('field_student, field_course, field_batch')
            ->where(['company_id' => $companyId, 'archived' => 0])
            ->whereIn('field_student', array_values(array_unique(array_column($results, 'field_student_code'))))
            ->whereIn('field_course', array_values($classNames ?: ['']))
            ->orderBy('id', 'DESC')->get()->getResultArray();
        $sections = [];
        foreach ($admissionRows as $admission) {
            $key = $admission['field_student'] . '|' . $admission['field_course'];
            $sections[$key] ??= (string) ($admission['field_batch'] ?? '');
        }
        $year = preg_match('/^\d{4}/', (string) $results[0]['academic_session'], $yearMatch) ? $yearMatch[0] : date('Y');
        foreach ($results as &$result) {
            $result['section_name'] = ($result['section_name'] ?? '') ?: ($sections[$result['field_student_code'] . '|' . $result['class_name']] ?? '');
            $result['roll_number'] = $result['roll_number'] ?? '';
            $result['document_number'] = 'SCH-MK-' . $year . '-' . str_pad((string) $result['id'], 6, '0', STR_PAD_LEFT);
            $result['overall_grade'] = match (true) {
                (float) $result['percentage'] >= 91 => 'A1',
                (float) $result['percentage'] >= 81 => 'A2',
                (float) $result['percentage'] >= 71 => 'B1',
                (float) $result['percentage'] >= 61 => 'B2',
                (float) $result['percentage'] >= 51 => 'C1',
                (float) $result['percentage'] >= 41 => 'C2',
                (float) $result['percentage'] >= 35 => 'D',
                default => 'F',
            };
        }
        unset($result);
        $company = $this->company($companyId);
        return $this->response->setHeader('Cache-Control', 'no-store')
            ->setBody(view('mlm/print_school_results', compact('company', 'results', 'certificate')));
    }

    private function schoolAdmin(): ?array
    {
        $account = $this->account();
        if ($account !== null && ($account['company_id'] === null || $account['member_id'] !== null)) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $account;
    }

    private function indexLogin()
    {
        return redirect()->to(site_url('mlm/login'));
    }

    private function company(int $company): array
    {
        return db_connect()->table('companies')
            ->select('name, brand_name, logo, logo_type, brand_name_position, brand_text_color, brand_marquee, certificate_issuer, certificate_registration_line, certificate_school_number')
            ->where('id', $company)->get()->getRowArray();
    }

    private function classes(int $company): array
    {
        return array_column(db_connect()->table('lms_courses')->select('id, title, school_grade_level')
            ->where(['company_id' => $company, 'archived' => 0])->where('school_grade_level IS NOT NULL', null, false)
            ->orderBy('school_grade_level')->get()->getResultArray(), null, 'id');
    }

    private function results(int $company)
    {
        return db_connect()->table('school_exam_results r')
            ->select('r.*, s.title AS student_name, s.field_student_code, s.field_father_s_name, s.field_phone, s.field_address, s.student_photo, c.title AS class_name, c.school_grade_level AS class_grade_level, n.title AS next_class')
            ->join('lms_students s', 's.id = r.student_id AND s.company_id = r.company_id')
            ->join('lms_courses c', 'c.id = r.class_id AND c.company_id = r.company_id')
            ->join('lms_courses n', 'n.id = r.promoted_class_id AND n.company_id = r.company_id', 'left')
            ->where('r.company_id', $company);
    }

    private function import(int $company, array $classes): void
    {
        $class = $classes[$this->field('class_id')] ?? null;
        $exam = $this->field('exam');
        $session = $this->field('academic_session');
        $promotionDate = $this->field('promotion_date');
        $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $promotionDate);
        if ($class === null || $exam === '' || mb_strlen($exam) > 160 || $session === '' || mb_strlen($session) > 32
            || ($promotionDate !== '' && (!$parsedDate || $parsedDate->format('Y-m-d') !== $promotionDate))) {
            throw new DomainException('Choose the class, exam, academic session and a valid promotion date.');
        }
        $db = db_connect();
        $subjects = array_column($db->table('school_exams')->select('field_subject, field_maximum_marks')
            ->where(['company_id' => $company, 'field_class' => $class['id'], 'title' => $exam, 'archived' => 0])
            ->where('field_maximum_marks >', 0)->get()->getResultArray(), 'field_maximum_marks', 'field_subject');
        if ($subjects === []) {
            throw new DomainException('In School ? Exams, add each subject with this class and the same exam name first.');
        }
        $marks = $this->parseMarks($this->field('marks_csv'), $subjects);
        $db->transBegin();
        try {
            $db->query('SELECT id FROM companies WHERE id = ? FOR UPDATE', [$company]);
            $students = $db->table('lms_students')->select('id, title, field_student_code')
                ->where(['company_id' => $company, 'archived' => 0])->whereIn('field_student_code', array_keys($marks))
                ->get()->getResultArray();
            $counts = array_count_values(array_column($students, 'field_student_code'));
            $students = array_column($students, null, 'field_student_code');
            $next = array_column($classes, null, 'school_grade_level')[(int) $class['school_grade_level'] + 1] ?? null;
            foreach ($marks as $code => $scores) {
                if (($counts[$code] ?? 0) !== 1) {
                    throw new DomainException('Use a unique, active student code: ' . $code);
                }
                $student = $students[$code];
                $registered = $db->table('lms_student_courses')->where([
                    'company_id' => $company, 'field_course' => $class['title'], 'field_student' => (string) $code, 'archived' => 0,
                ])->countAllResults();
                if (!$registered) {
                    throw new DomainException('Add an admission for student code ' . $code . ' in the selected class first.');
                }
                $rows = [];
                $passed = true;
                foreach ($subjects as $subject => $maximum) {
                    $score = $scores[$subject] ?? null;
                    if ($score === null) {
                        throw new DomainException('Missing ' . $subject . ' for student code ' . $code . '.');
                    }
                    $passed = $passed && $score * 100 >= (float) $maximum * self::PASS_MARK;
                    $rows[] = [(string) $subject, $score, (float) $maximum];
                }
                $percentage = array_sum($scores) * 100 / array_sum($subjects);
                $key = ['company_id' => $company, 'student_id' => $student['id'], 'class_id' => $class['id'],
                    'exam_name' => $exam, 'academic_session' => $session];
                $prior = $db->table('school_exam_results')->where($key)->get()->getRowArray();
                $json = json_encode($rows, JSON_THROW_ON_ERROR);
                if (!empty($prior['promoted_class_id']) && $prior['marks'] !== $json) {
                    throw new DomainException('Student ' . $code . ' already has a promoted result. Its marks cannot be replaced here.');
                }
                $data = ['marks' => $json, 'percentage' => round($percentage, 2), 'passed' => (int) $passed, 'updated_at' => date('Y-m-d H:i:s')];
                if ($passed && $next !== null && $promotionDate !== '' && empty($prior['promoted_class_id'])) {
                    $section = $percentage >= 75 ? 'A' : ($percentage >= 60 ? 'B' : 'C');
                    $criteria = ['company_id' => $company, 'field_student' => (string) $code, 'field_course' => $next['title'],
                        'field_enrolment_date' => $promotionDate, 'archived' => 0];
                    $admission = $db->table('lms_student_courses')->where($criteria)->get()->getRowArray();
                    if ($admission === null) {
                        $endDate = $parsedDate->modify('+12 months')->format('Y-m-d');
                        $db->table('lms_student_courses')->insert($criteria + [
                            'title' => $student['title'], 'field_batch' => $section, 'field_duration_months' => 12,
                            'field_end_date' => $endDate, 'record_status' => 'active', 'details' => '[]', 'updated_at' => $data['updated_at'],
                        ]);
                    } else {
                        $section = $admission['field_batch'] ?: $section;
                        if (empty($admission['field_batch'])) {
                            $db->table('lms_student_courses')->where($criteria)->where('id', $admission['id'])->update(['field_batch' => $section]);
                        }
                    }
                    $data += ['promoted_class_id' => $next['id'], 'promoted_section' => $section];
                }
                if ($prior === null) {
                    $db->table('school_exam_results')->insert($data + $key);
                } else {
                    $db->table('school_exam_results')->where($key)->update($data);
                }
            }
            if (!$db->transStatus() || !$db->transCommit()) {
                throw new DomainException('Results could not be saved.');
            }
        } catch (\Throwable $error) {
            $db->transRollback();
            throw $error;
        }
    }

    private function parseMarks(string $csv, array $subjects): array
    {
        $marks = [];
        $lines = preg_split('/\R/u', $csv);
        if (!$lines || count($lines) > 5001) {
            throw new DomainException('Enter up to 5,000 mark rows per import.');
        }
        foreach ($lines as $index => $line) {
            if (trim($line) === '') {
                continue;
            }
            $values = array_map('trim', str_getcsv($line, ',', '"', ''));
            if ($index === 0 && strtolower($values[0] ?? '') === 'student_code') {
                continue;
            }
            [$code, $subject, $score] = array_pad($values, 3, '');
            if (count($values) !== 3 || $code === '' || !isset($subjects[$subject])
                || !preg_match('/^\d{1,6}(?:\.\d{1,2})?$/D', $score) || (float) $score > (float) $subjects[$subject]
                || isset($marks[$code][$subject])) {
                throw new DomainException('Check row ' . ($index + 1) . ': use student code, exam subject and valid marks without duplicates.');
            }
            $marks[$code][$subject] = (float) $score;
        }
        if ($marks === []) {
            throw new DomainException('Enter student marks before importing.');
        }
        return $marks;
    }
}
