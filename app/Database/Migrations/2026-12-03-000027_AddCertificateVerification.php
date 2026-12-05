<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificateVerification extends Migration
{
    public function up()
    {
        $this->forge->addColumn('lms_certificates', ['verification_key' => ['type' => 'CHAR', 'constraint' => 40, 'null' => true]]);
        $this->db->query('ALTER TABLE lms_certificates ADD UNIQUE KEY lms_certificate_verify_unique (verification_key)');
        $this->forge->addColumn('lms_certificate_designs', ['academy_details' => ['type' => 'VARCHAR', 'constraint' => 250, 'default' => '']]);
    }

    public function down()
    {
        throw new \RuntimeException('Restore a backup to remove certificate verification.');
    }
}
