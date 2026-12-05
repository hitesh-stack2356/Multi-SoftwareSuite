<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificateBranding extends Migration
{
    public function up()
    {
        $this->forge->addColumn('lms_certificate_designs', [
            'registration_line' => ['type' => 'VARCHAR', 'constraint' => 250, 'default' => ''],
            'grade_scale' => ['type' => 'VARCHAR', 'constraint' => 250, 'default' => ''],
            'msme_logo' => ['type' => 'MEDIUMBLOB', 'null' => true],
            'achievement_logo' => ['type' => 'MEDIUMBLOB', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('lms_certificate_designs', ['registration_line', 'grade_scale', 'msme_logo', 'achievement_logo']);
    }
}
