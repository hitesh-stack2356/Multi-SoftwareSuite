<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UseTeacherAttendanceAndSeasonalTimetables extends Migration
{
    public function up()
    {
        $this->forge->addColumn('school_attendance', [
            'field_teacher' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true, 'after' => 'field_student'],
        ]);
        $this->forge->addColumn('school_timetable', [
            'field_season' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'field_class'],
            'field_period_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'field_season'],
        ]);

        // Student attendance entries no longer belong in the teacher attendance register.
        // Keep them recoverable in the archive instead of deleting historical records.
        $this->db->query("UPDATE school_attendance SET archived = 1, updated_at = NOW() WHERE field_teacher IS NULL AND archived = 0");
    }

    public function down()
    {
        $this->forge->dropColumn('school_attendance', 'field_teacher');
        $this->forge->dropColumn('school_timetable', ['field_season', 'field_period_type']);
    }
}
