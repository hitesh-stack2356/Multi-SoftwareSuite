<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificateArtwork extends Migration
{
    public function up()
    {
        $this->forge->addColumn('lms_certificate_designs', [
            'logo_position' => ['type' => 'VARCHAR', 'constraint' => 8, 'default' => 'center'],
            'background' => ['type' => 'MEDIUMBLOB', 'null' => true],
        ]);
    }

    public function down()
    {
        throw new \RuntimeException('Restore a backup to remove certificate artwork.');
    }
}
