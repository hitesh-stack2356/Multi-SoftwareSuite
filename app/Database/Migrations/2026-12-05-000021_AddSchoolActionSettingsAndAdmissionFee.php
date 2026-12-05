<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSchoolActionSettingsAndAdmissionFee extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', ['school_action_settings' => ['type' => 'TEXT', 'null' => true]]);
        $this->forge->addColumn('lms_student_courses', [
            'field_admission_fee' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('lms_student_courses', 'field_admission_fee');
        $this->forge->dropColumn('companies', 'school_action_settings');
    }
}
