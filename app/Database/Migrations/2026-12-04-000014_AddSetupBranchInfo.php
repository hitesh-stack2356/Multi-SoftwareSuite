<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSetupBranchInfo extends Migration
{
    public function up()
    {
        $columns = [
            'field_branch_in_charge' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true, 'after' => 'field_branch_code'],
            'field_city' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true, 'after' => 'field_address'],
            'field_assigned_tab_module' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true, 'after' => 'field_city'],
        ];

        foreach ($columns as $name => $definition) {
            if (! $this->db->fieldExists($name, 'setup_branches')) {
                $this->forge->addColumn('setup_branches', [$name => $definition]);
            }
        }
    }

    public function down()
    {
        foreach (['field_assigned_tab_module', 'field_city', 'field_branch_in_charge'] as $name) {
            if ($this->db->fieldExists($name, 'setup_branches')) {
                $this->forge->dropColumn('setup_branches', $name);
            }
        }
    }
}
