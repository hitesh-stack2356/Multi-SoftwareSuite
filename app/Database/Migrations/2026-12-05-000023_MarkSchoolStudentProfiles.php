<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class MarkSchoolStudentProfiles extends Migration
{
    public function up()
    {
        $this->forge->addColumn('lms_students', [
            'school_student' => ['type' => 'BOOLEAN', 'default' => false],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('lms_students', 'school_student');
    }
}
