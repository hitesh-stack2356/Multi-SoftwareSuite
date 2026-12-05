<?php

namespace App\Controllers\School;

use App\Controllers\Shared;
use App\Libraries\SchoolSpreadsheet;
use App\Models\Mlm\MlmOperations;
use CodeIgniter\Exceptions\PageNotFoundException;

// School ke certificates aur marksheet.
class Certificates extends Shared
{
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
            return view('mlm/school/certificates', compact('account', 'company', 'classes', 'types', 'students', 'sportsParticipants', 'teachers', 'selectedStudent', 'issuedDocuments', 'subjectsByClass'));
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
                'Event date' => \App\Models\Mlm\MlmOperations::orderDate($student['event_date']),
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
                ->setBody(view('mlm/school/print_results', ['company' => $company, 'results' => [$result], 'certificate' => false]));
        }
        $title = $document['title'];
        $facts = $snapshot['facts'] ?? [];
        $marks = $snapshot['marks'] ?? [];
        $documentType = $document['document_type'];
        $documentNumber = $document['document_number'];
        return $this->response->setHeader('Cache-Control', 'no-store')
            ->setBody(view('mlm/school/print_document', compact('company', 'title', 'facts', 'marks', 'documentType', 'documentNumber')));
    }

}
