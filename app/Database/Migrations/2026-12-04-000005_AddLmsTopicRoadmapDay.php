<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLmsTopicRoadmapDay extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('field_day_number', 'lms_topics')) {
            $this->forge->addColumn('lms_topics', [
                'field_day_number' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('field_day_number', 'lms_topics')) {
            $this->forge->dropColumn('lms_topics', 'field_day_number');
        }
    }
}
