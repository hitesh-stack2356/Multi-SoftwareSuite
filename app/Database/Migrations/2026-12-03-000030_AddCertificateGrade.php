<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificateGrade extends Migration
{
    public function up()
    {
        $this->forge->addColumn('lms_certificate_designs', ['assessment_grade' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => '']]);
    }

    public function down()
    {
        $this->forge->dropColumn('lms_certificate_designs', 'assessment_grade');
    }
}
