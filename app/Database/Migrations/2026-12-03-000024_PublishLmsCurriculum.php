<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class PublishLmsCurriculum extends Migration
{
    public function up()
    {
        foreach (['lms_subjects', 'lms_topics'] as $table) {
            $this->forge->addColumn($table, ['website_published' => ['type' => 'BOOLEAN', 'default' => false]]);
        }
        if (! $this->db->fieldExists('field_course', 'lms_topics')) {
            $this->forge->addColumn('lms_topics', ['field_course' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true]]);
        }
    }

    public function down()
    {
        foreach (['lms_subjects', 'lms_topics'] as $table) {
            $this->forge->dropColumn($table, 'website_published');
        }
    }
}
