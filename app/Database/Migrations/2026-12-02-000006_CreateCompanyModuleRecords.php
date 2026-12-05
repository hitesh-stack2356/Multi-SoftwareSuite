<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCompanyModuleRecords extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE company_module_records (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            company_id INT UNSIGNED NOT NULL,
            module VARCHAR(24) NOT NULL,
            record_type VARCHAR(32) NOT NULL,
            title VARCHAR(160) NOT NULL,
            record_status ENUM('active','inactive','completed') NOT NULL DEFAULT 'active',
            details TEXT NOT NULL,
            archived BOOLEAN NOT NULL DEFAULT FALSE,
            updated_at DATETIME NOT NULL,
            INDEX company_module_type (company_id, module, record_type, archived, id),
            FOREIGN KEY (company_id) REFERENCES mlm_companies(id)
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        $this->forge->dropTable('company_module_records', true);
    }
}
