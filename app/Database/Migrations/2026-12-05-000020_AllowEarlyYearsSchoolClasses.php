<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AllowEarlyYearsSchoolClasses extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('lms_courses', [
            'school_grade_level' => ['type' => 'SMALLINT', 'null' => true],
        ]);
    }

    public function down()
    {
        if ($this->db->table('lms_courses')->where('school_grade_level <', 0)->countAllResults()) {
            throw new RuntimeException('Early-years class levels must be removed before reverting this migration.');
        }
        $this->forge->modifyColumn('lms_courses', [
            'school_grade_level' => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
        ]);
    }
}
