<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCrmLeads extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE mlm_crm_leads (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            company_id INT UNSIGNED NOT NULL,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            status ENUM('new','contacted','qualified','won','lost') NOT NULL DEFAULT 'new',
            follow_up DATE NULL,
            notes VARCHAR(1000) NOT NULL,
            INDEX (company_id, status, follow_up),
            FOREIGN KEY (company_id) REFERENCES mlm_companies(id)
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        $this->forge->dropTable('mlm_crm_leads', true);
    }
}
