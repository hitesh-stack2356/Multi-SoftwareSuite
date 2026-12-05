<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCustomRecordStatus extends Migration
{
    public function up()
    {
        $config = config('MlmModules');
        foreach ($config->sections as $module => [, $types]) {
            foreach (array_keys($types) as $type) {
                $table = $config->recordTable($module, $type);
                if (! $this->db->fieldExists('custom_status', $table)) {
                    $this->forge->addColumn($table, ['custom_status' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true]]);
                }
            }
        }
    }

    public function down()
    {
        throw new \RuntimeException('Restore a backup to remove custom record statuses.');
    }
}
