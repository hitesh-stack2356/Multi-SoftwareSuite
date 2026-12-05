<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSchoolAcademicProgression extends Migration
{
    private const COLUMNS = [
        'lms_courses' => ['school_grade_level' => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true]],
        'hrms_employees' => [
            'field_phone' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true],
            'field_monthly_salary' => ['type' => 'DECIMAL', 'constraint' => '16,4', 'null' => true],
        ],
        'school_bus_routes' => ['field_driver_email' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true]],
    ];

    public function up()
    {
        foreach (self::COLUMNS as $table => $fields) {
            foreach ($fields as $field => $definition) {
                if (!$this->db->fieldExists($field, $table)) {
                    $this->forge->addColumn($table, [$field => $definition]);
                }
            }
        }
        $this->db->query("CREATE TABLE IF NOT EXISTS school_exam_results (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            company_id INT UNSIGNED NOT NULL,
            student_id INT UNSIGNED NOT NULL,
            class_id INT UNSIGNED NOT NULL,
            exam_name VARCHAR(160) NOT NULL,
            academic_session VARCHAR(32) NOT NULL,
            marks TEXT NOT NULL,
            percentage DECIMAL(6,2) NOT NULL,
            passed BOOLEAN NOT NULL,
            promoted_class_id INT UNSIGNED NULL,
            promoted_section VARCHAR(250) NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE KEY school_result_identity (company_id, student_id, class_id, exam_name, academic_session),
            INDEX school_result_filter (company_id, class_id, academic_session),
            FOREIGN KEY (company_id) REFERENCES companies(id)
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        $this->forge->dropTable('school_exam_results', true);
        foreach (self::COLUMNS as $table => $fields) {
            $this->forge->dropColumn($table, array_keys($fields));
        }
    }
}
