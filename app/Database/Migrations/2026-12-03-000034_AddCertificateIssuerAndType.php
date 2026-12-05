<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificateIssuerAndType extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', ['certificate_issuer' => ['type' => 'VARCHAR', 'constraint' => 160, 'default' => '']]);
        $this->forge->addColumn('lms_certificate_designs', ['certificate_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'completion']]);
    }

    public function down()
    {
        $this->forge->dropColumn('lms_certificate_designs', 'certificate_type');
        $this->forge->dropColumn('companies', 'certificate_issuer');
    }
}
