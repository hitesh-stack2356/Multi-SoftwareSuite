<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificateDesigns extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE lms_certificate_designs (
            certificate_id INT UNSIGNED PRIMARY KEY,
            theme VARCHAR(20) NOT NULL DEFAULT 'classic',
            issuer VARCHAR(160) NOT NULL DEFAULT '',
            stamp_side VARCHAR(5) NOT NULL DEFAULT 'right',
            logo MEDIUMBLOB NULL,
            stamp MEDIUMBLOB NULL,
            FOREIGN KEY (certificate_id) REFERENCES lms_certificates(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        $this->forge->dropTable('lms_certificate_designs');
    }
}
