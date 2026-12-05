<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificateSchoolNumber extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', [
            'certificate_school_number' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'after' => 'brand_marquee'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('companies', 'certificate_school_number');
    }
}
