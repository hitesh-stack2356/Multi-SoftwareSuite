<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSchoolAcademicRecords extends Migration
{
    private const TABLES = [
        'school_attendance' => [
            'field_student VARCHAR(250)', 'field_attendance_date DATE',
            'field_attendance_status VARCHAR(250)', 'field_notes TEXT',
        ],
        'school_timetable' => [
            'field_class VARCHAR(250)', 'field_section VARCHAR(250)', 'field_subject VARCHAR(250)',
            'field_teacher VARCHAR(250)', 'field_weekday VARCHAR(250)',
            'field_start_time TIME', 'field_end_time TIME',
        ],
        'school_exams' => [
            'field_class VARCHAR(250)', 'field_subject VARCHAR(250)', 'field_exam_date DATE',
            'field_maximum_marks DECIMAL(16,4)',
        ],
    ];

    public function up()
    {
        foreach (self::TABLES as $table => $fields) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `$table` (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                company_id INT UNSIGNED NOT NULL,
                title VARCHAR(160) NOT NULL,
                record_status ENUM('active','inactive','completed') NOT NULL DEFAULT 'active',
                custom_status VARCHAR(32) NULL,
                details TEXT NOT NULL,
                archived BOOLEAN NOT NULL DEFAULT FALSE,
                updated_at DATETIME NOT NULL,
                INDEX (company_id, archived, id),
                FOREIGN KEY (company_id) REFERENCES companies(id),
                " . implode(' NULL, ', $fields) . " NULL
            ) ENGINE=InnoDB");
        }
    }

    public function down()
    {
        foreach (array_keys(self::TABLES) as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
