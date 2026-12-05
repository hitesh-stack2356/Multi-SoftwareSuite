<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificateArtworkLayout extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', [
            'certificate_artwork_layout' => ['type' => 'MEDIUMTEXT', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('companies', 'certificate_artwork_layout');
    }
}
