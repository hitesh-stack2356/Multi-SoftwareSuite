<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMlmRecordLifecycle extends Migration
{
    public function up()
    {
        $flag = ['archived' => ['type' => 'BOOLEAN', 'default' => false]];
        $this->forge->addColumn('mlm_products', $flag);
        $this->forge->addColumn('mlm_crm_leads', $flag);
        $this->db->query("ALTER TABLE mlm_orders MODIFY status ENUM('pending','confirmed','returned','cancelled') NOT NULL");
    }

    public function down()
    {
        $this->forge->dropColumn('mlm_products', 'archived');
        $this->forge->dropColumn('mlm_crm_leads', 'archived');
        $this->db->table('mlm_orders')->where('status', 'cancelled')->update(['status' => 'returned']);
        $this->db->query("ALTER TABLE mlm_orders MODIFY status ENUM('pending','confirmed','returned') NOT NULL");
    }
}
