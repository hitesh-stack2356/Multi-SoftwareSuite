<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificateDefaultTheme extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', [
            'certificate_default_theme' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'classic'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('companies', 'certificate_default_theme');
    }
}
