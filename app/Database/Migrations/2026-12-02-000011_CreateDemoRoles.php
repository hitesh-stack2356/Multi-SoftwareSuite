<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDemoRoles extends Migration
{
    public function up()
    {
        $this->db->query('CREATE TABLE portal_demo_roles (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            company_id INT UNSIGNED NOT NULL,
            name VARCHAR(80) NOT NULL,
            modules TEXT NOT NULL,
            UNIQUE (company_id, name),
            FOREIGN KEY (company_id) REFERENCES companies(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public function down()
    {
        $this->forge->dropTable('portal_demo_roles');
    }
}
