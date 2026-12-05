<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStudentFatherName extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('field_father_s_name', 'lms_students')) {
            $this->forge->addColumn('lms_students', ['field_father_s_name' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true]]);
        }
    }

    public function down()
    {
        $this->forge->dropColumn('lms_students', 'field_father_s_name');
    }
}
