<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificateIsoBadge extends Migration
{
    public function up()
    {
        $this->forge->addColumn('lms_certificate_designs', [
            'iso_badge' => ['type' => 'MEDIUMBLOB', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('lms_certificate_designs', 'iso_badge');
    }
}
