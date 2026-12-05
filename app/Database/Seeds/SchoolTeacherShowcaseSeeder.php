<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SchoolTeacherShowcaseSeeder extends Seeder
{
    public function run()
    {
        $db = $this->db;

$companies = $db->table('companies')->select('id')->orderBy('id')->get()->getResultArray();
if (count($companies) !== 1) {
    throw new RuntimeException('Expected one local company to seed school showcase records.');
}
$companyId = (int) $companies[0]['id'];
$teacherProfiles = [
    1 => ['Aarti Desai', 'EVS', 24000],
    2 => ['Amit Joshi', 'Computer Studies', 28000],
    3 => ['Sanjay Patel', 'Physical Education', 25000],
    4 => ['Ritu Sharma', 'Art & Craft', 23000],
    5 => ['Farah Khan', 'Sanskrit', 24500],
    6 => ['Manoj Rao', 'Physics', 32000],
    7 => ['Sneha Kapoor', 'Chemistry', 31500],
    8 => ['Nitin Verma', 'Biology', 30000],
    9 => ['Pooja Nair', 'Music', 22500],
    10 => ['Rajesh Mehta', 'Primary Studies', 27000],
];
$salaryPaid = [23000, 20000, 25000, 0, 24500, 16000, 31500, 0, 22500, 27000];
$db->transBegin();
foreach ($teacherProfiles as $id => [$name, $department, $salary]) {
    $code = sprintf('TCH-26-%03d', $id + 5);
    $email = strtolower(str_replace(' ', '.', $name)) . '@example.test';
    $phone = sprintf('0000000%03d', $id + 205);
    $details = [$code, $email, $department, '2024-06-01', $phone, (string) $salary];
    $db->table('hrms_employees')->where(['id' => $id, 'company_id' => $companyId])->update([
        'title' => $name, 'field_employee_code' => $code, 'field_email' => $email,
        'field_department' => $department, 'field_joining_date' => '2024-06-01',
        'field_phone' => $phone, 'field_monthly_salary' => $salary,
        'details' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        'updated_at' => date('Y-m-d H:i:s'),
    ]);
    $salaryTitle = $name . ' · Dec 2026';
    if ($db->table('school_teacher_salaries')->where(['company_id' => $companyId, 'title' => $salaryTitle])->countAllResults() === 0) {
        $paid = $salaryPaid[$id - 1];
        $salaryDetails = [$id, '2026-12-01', $salary, $paid, $paid > 0 ? '2026-12-04' : ''];
        $db->table('school_teacher_salaries')->insert([
            'company_id' => $companyId, 'title' => $salaryTitle, 'record_status' => 'active',
            'details' => json_encode($salaryDetails, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'archived' => 0, 'updated_at' => date('Y-m-d H:i:s'), 'field_teacher' => (string) $id,
            'field_salary_month' => '2026-12-01', 'field_salary_due' => $salary,
            'field_salary_paid' => $paid, 'field_payment_date' => $paid > 0 ? '2026-12-04' : null,
        ]);
    }
}

$teachers = $db->table('hrms_employees')->select('id, title, field_department')->where([
    'company_id' => $companyId, 'archived' => 0,
])->orderBy('id')->get()->getResultArray();
$teacherIds = array_column($teachers, 'id');
$teacherIdsForCheck = array_map('intval', $teacherIds);
$teacherNames = array_column($teachers, 'title', 'id');
$attStatuses = ['present', 'late', 'present', 'present', 'absent'];
foreach ($teachers as $index => $teacher) {
    foreach (['2026-12-04', '2026-12-05'] as $dayIndex => $date) {
        $status = $attStatuses[($index + $dayIndex) % count($attStatuses)];
        $title = $teacher['title'] . ' · ' . date('j M Y', strtotime($date));
        if ($db->table('school_attendance')->where(['company_id' => $companyId, 'title' => $title])->countAllResults() > 0) {
            continue;
        }
        $attendanceDetails = [$teacher['id'], $date, $status, 'Staff register'];
        $db->table('school_attendance')->insert([
            'company_id' => $companyId, 'title' => $title, 'record_status' => 'active',
            'details' => json_encode($attendanceDetails, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'archived' => 0, 'updated_at' => date('Y-m-d H:i:s'),
            'field_teacher' => (string) $teacher['id'], 'field_attendance_date' => $date,
            'field_attendance_status' => $status, 'field_notes' => 'Staff register',
        ]);
    }
}

$classes = $db->table('lms_courses')->select('id, title, school_grade_level')
    ->where(['company_id' => $companyId, 'archived' => 0])
    ->where('school_grade_level IS NOT NULL', null, false)->orderBy('school_grade_level')->get()->getResultArray();
if (count($classes) !== count(\Config\MlmModules::SCHOOL_CLASS_LEVELS)) {
    throw new RuntimeException('Create all school classes before seeding weekly timetables.');
}
$teacherFor = static function (int $grade, string $subject): int {
    if ($subject === 'Games & Sports') {
        return $grade <= 0 ? 9 : 3;
    }
    if ($subject === 'Art & Craft') return 4;
    if ($subject === 'EVS') return 1;
    if ($subject === 'Computer Studies') return 2;
    if ($subject === 'Sanskrit') return 5;
    if ($subject === 'Physics') return 6;
    if ($subject === 'Chemistry') return 7;
    if ($subject === 'Biology') return 8;
    if ($subject === 'Music') return 9;
    if ($subject === 'Primary Studies') return 10;
    if ($subject === 'Mathematics') return $grade <= 0 ? 10 : 11;
    if ($subject === 'English') return $grade <= 2 ? 10 : 12;
    if ($subject === 'Hindi') return $grade <= 0 ? 10 : 15;
    if ($subject === 'Science') return 13;
    if ($subject === 'Social Science') return 14;
    return 10;
};
$curriculum = static function (int $grade): array {
    if ($grade <= 0) return ['English', 'Hindi', 'Mathematics', 'EVS', 'Art & Craft', 'Games & Sports'];
    if ($grade <= 2) return ['English', 'Hindi', 'Mathematics', 'EVS', 'Art & Craft', 'Games & Sports'];
    if ($grade <= 5) return ['English', 'Hindi', 'Mathematics', 'Science', 'Social Science', 'Games & Sports'];
    if ($grade <= 10) return ['English', 'Hindi', 'Mathematics', 'Science', 'Social Science', 'Computer Studies', 'Games & Sports'];
    return ['English', 'Physics', 'Chemistry', 'Mathematics', 'Biology', 'Games & Sports'];
};
$weekdays = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
$weekdayNames = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday'];
$periodStart = static function (string $season, int $period): array {
    $minute = ($season === 'summer' ? 8 * 60 : 8 * 60 + 30) + ($period - 1) * 45;
    if ($period > 2) $minute += 10;
    if ($period > 4) $minute += 10;
    $start = sprintf('%02d:%02d:00', intdiv($minute, 60), $minute % 60);
    $endMinute = $minute + 40;
    $end = sprintf('%02d:%02d:00', intdiv($endMinute, 60), $endMinute % 60);
    return [$start, $end];
};
$now = date('Y-m-d H:i:s');
$db->table('school_timetable')->where(['company_id' => $companyId, 'archived' => 0])->update(['archived' => 1, 'updated_at' => $now]);
foreach (['summer', 'winter'] as $season) {
    $usedTeachers = [];
    $usedClasses = [];
    $teacherLoads = [];
    foreach ($classes as $class) {
        $grade = (int) $class['school_grade_level'];
        foreach (['A', 'B', 'C'] as $section) {
            $groupKey = $class['id'] . ':' . $section;
            foreach ($curriculum($grade) as $subjectIndex => $subject) {
                $teacherId = $teacherFor($grade, $subject);
                if (! in_array($teacherId, $teacherIdsForCheck, true)) {
                    throw new RuntimeException('A timetable teacher is not available.');
                }
                $seed = abs($grade * 17 + ord($section) + $subjectIndex * 7);
                $scheduled = false;
                for ($offset = 0; $offset < 42 && ! $scheduled; $offset++) {
                    $slot = ($seed + $offset) % 42;
                    $day = $weekdays[intdiv($slot, 7)];
                    $period = ($slot % 7) + 1;
                    $slotKey = $day . ':' . $period;
                    if (isset($usedTeachers[$teacherId][$slotKey]) || isset($usedClasses[$groupKey][$slotKey])) continue;
                    [$start, $end] = $periodStart($season, $period);
                    $periodType = $subject === 'Games & Sports' ? 'games' : 'class';
                    $title = ucfirst($season) . ' · ' . $class['title'] . ' · ' . $section . ' · ' . $subject . ' · ' . $weekdayNames[$day] . ' P' . $period;
                    if ($db->table('school_timetable')->where(['company_id' => $companyId, 'title' => $title])->countAllResults() > 0) {
                        $scheduled = true;
                        continue;
                    }
                    $values = [$season, $periodType, (string) $class['id'], $section, $subject, (string) $teacherId,
                        $day, (string) $period, $start, $end];
                    $db->table('school_timetable')->insert([
                        'company_id' => $companyId, 'title' => $title, 'record_status' => 'active',
                        'details' => json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                        'archived' => 0, 'updated_at' => $now,
                        'field_class' => (string) $class['id'], 'field_season' => $season,
                        'field_period_type' => $periodType, 'field_section' => $section,
                        'field_subject' => $subject, 'field_teacher' => (string) $teacherId,
                        'field_weekday' => $day, 'field_period_number' => $period,
                        'field_start_time' => $start, 'field_end_time' => $end,
                    ]);
                    $usedTeachers[$teacherId][$slotKey] = true;
                    $usedClasses[$groupKey][$slotKey] = true;
                    $teacherLoads[$teacherId] = ($teacherLoads[$teacherId] ?? 0) + 1;
                    $scheduled = true;
                }
                if (! $scheduled) throw new RuntimeException('Could not find a free weekly timetable slot.');
            }
        }
    }
    foreach ($teacherIds as $teacherId) {
        $freeCount = 0;
        for ($slot = 0; $slot < 42 && $freeCount < 2; $slot++) {
            $day = $weekdays[intdiv($slot, 7)];
            $period = ($slot % 7) + 1;
            $slotKey = $day . ':' . $period;
            if (isset($usedTeachers[$teacherId][$slotKey])) continue;
            [$start, $end] = $periodStart($season, $period);
            $title = ucfirst($season) . ' · Free period · ' . $teacherNames[$teacherId] . ' · ' . $weekdayNames[$day] . ' P' . $period;
            if ($db->table('school_timetable')->where(['company_id' => $companyId, 'title' => $title])->countAllResults() === 0) {
                $values = [$season, 'free', '', '', 'Free period', (string) $teacherId, $day, (string) $period, $start, $end];
                $db->table('school_timetable')->insert([
                    'company_id' => $companyId, 'title' => $title, 'record_status' => 'active',
                    'details' => json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'archived' => 0, 'updated_at' => $now,
                    'field_season' => $season, 'field_period_type' => 'free', 'field_class' => null,
                    'field_section' => null, 'field_subject' => 'Free period', 'field_teacher' => (string) $teacherId,
                    'field_weekday' => $day, 'field_period_number' => $period,
                    'field_start_time' => $start, 'field_end_time' => $end,
                ]);
            }
            $usedTeachers[$teacherId][$slotKey] = true;
            $freeCount++;
        }
    }
}

if ($db->transStatus() === false) {
    $db->transRollback();
    throw new RuntimeException('School showcase records could not be saved.');
}
$db->transCommit();
        echo 'Updated 10 teacher profiles, added salary records, created teacher attendance, and populated summer/winter subject timetables with games and free periods.' . PHP_EOL;
    }
}
