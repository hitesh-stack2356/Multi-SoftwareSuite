<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCrmReportingFields extends Migration
{
    public function up()
    {
        $this->forge->addColumn('mlm_crm_leads', [
            'lead_source' => ['type' => 'VARCHAR', 'constraint' => 120, 'default' => ''],
            'product_interest' => ['type' => 'VARCHAR', 'constraint' => 120, 'default' => ''],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->db->query('CREATE INDEX crm_lead_year ON mlm_crm_leads (company_id, archived, created_at)');
    }

    public function down()
    {
        $this->db->query('DROP INDEX crm_lead_year ON mlm_crm_leads');
        $this->forge->dropColumn('mlm_crm_leads', ['lead_source', 'product_interest', 'created_at']);
    }
}
