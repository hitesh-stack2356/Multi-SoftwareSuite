<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTimetablePeriodNumber extends Migration
{
    public function up()
    {
        $this->forge->addColumn('school_timetable', [
            'field_period_number' => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true, 'after' => 'field_weekday'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('school_timetable', 'field_period_number');
    }
}
