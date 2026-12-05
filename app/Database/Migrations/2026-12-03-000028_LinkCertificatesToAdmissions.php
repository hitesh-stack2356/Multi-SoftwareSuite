<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class LinkCertificatesToAdmissions extends Migration
{
    public function up()
    {
        foreach ([
            'lms_student_courses' => ['field_end_date' => 'DATE NULL', 'field_duration_months' => 'DECIMAL(16,4) NULL', 'field_teacher' => 'VARCHAR(250) NULL'],
            'lms_certificates' => ['enrolment_id' => 'INT UNSIGNED NULL', 'teacher_name' => 'VARCHAR(250) NULL'],
            'lms_certificate_designs' => ['director_name' => 'VARCHAR(160) NULL', 'director_signature' => 'MEDIUMBLOB NULL', 'teacher_signature' => 'MEDIUMBLOB NULL'],
        ] as $table => $columns) {
            foreach ($columns as $column => $sql) {
                if (! $this->db->fieldExists($column, $table)) {
                    $this->db->query("ALTER TABLE `$table` ADD COLUMN `$column` $sql");
                }
            }
        }
    }

    public function down()
    {
        throw new \RuntimeException('Restore a backup to remove admission links and signatures.');
    }
}
