<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCompanyCertificateDefaults extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', [
            'certificate_registration_line' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true],
            'certificate_images' => ['type' => 'MEDIUMTEXT', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('companies', ['certificate_registration_line', 'certificate_images']);
    }
}
