<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificateMarkGroups extends Migration
{
    public function up()
    {
        $this->forge->addColumn('lms_certificate_designs', [
            'seals' => ['type' => 'MEDIUMTEXT', 'null' => true],
            'stamps' => ['type' => 'MEDIUMTEXT', 'null' => true],
            'student_photo' => ['type' => 'MEDIUMBLOB', 'null' => true],
            'show_student_photo' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
    }

    public function down()
    {
        throw new \RuntimeException('Restore a backup to remove certificate mark groups.');
    }
}
