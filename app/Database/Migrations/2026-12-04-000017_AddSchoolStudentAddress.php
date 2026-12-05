<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSchoolStudentAddress extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('field_address', 'lms_students')) {
            $this->forge->addColumn('lms_students', ['field_address' => ['type' => 'TEXT', 'null' => true]]);
        }
    }

    public function down()
    {
        $this->forge->dropColumn('lms_students', 'field_address');
    }
}
