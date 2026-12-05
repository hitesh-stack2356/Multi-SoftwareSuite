<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCompanyCertificateCustomThemes extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', [
            'certificate_custom_themes' => ['type' => 'LONGTEXT', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('companies', 'certificate_custom_themes');
    }
}
