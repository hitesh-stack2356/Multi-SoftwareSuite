<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCancelledClientStatus extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE master_clients MODIFY record_status ENUM('active','inactive','completed','cancelled') NOT NULL DEFAULT 'active'");
    }

    public function down()
    {
        if ($this->db->table('master_clients')->where('record_status', 'cancelled')->countAllResults() > 0) {
            throw new \RuntimeException('Resolve cancelled client statuses before rolling back.');
        }
        $this->db->query("ALTER TABLE master_clients MODIFY record_status ENUM('active','inactive','completed') NOT NULL DEFAULT 'active'");
    }
}
