<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLmsStudentPhoto extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('lms_students') && ! $this->db->fieldExists('student_photo', 'lms_students')) {
            $this->forge->addColumn('lms_students', [
                'student_photo' => ['type' => 'MEDIUMBLOB', 'null' => true],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('lms_students') && $this->db->fieldExists('student_photo', 'lms_students')) {
            $this->forge->dropColumn('lms_students', 'student_photo');
        }
    }
}
