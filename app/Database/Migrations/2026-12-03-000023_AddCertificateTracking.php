<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificateTracking extends Migration
{
    public function up()
    {
        foreach (['lms_student_courses', 'lms_certificates'] as $table) {
            if (! $this->db->fieldExists('field_batch', $table)) {
                $this->forge->addColumn($table, ['field_batch' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true]]);
            }
        }
        $this->forge->addColumn('lms_certificates', [
            'generation_count' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'share_message' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addColumn('lms_certificate_designs', ['share_screenshot' => ['type' => 'MEDIUMBLOB', 'null' => true]]);
        if (! $this->db->fieldExists('field_duration_months', 'lms_courses')) {
            $this->forge->addColumn('lms_courses', ['field_duration_months' => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true]]);
        }
    }

    public function down()
    {
        throw new \RuntimeException('Restore a backup to remove certificate tracking.');
    }
}
