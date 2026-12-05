<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddClientProjectFields extends Migration
{
    public function up()
    {
        $columns = [
            'field_website' => ['type' => 'VARCHAR', 'constraint' => 250],
            'field_project_or_service' => ['type' => 'VARCHAR', 'constraint' => 250],
            'field_payment_status' => ['type' => 'VARCHAR', 'constraint' => 250],
            'field_project_total' => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'field_next_review' => ['type' => 'DATE'],
            'field_review_notes' => ['type' => 'TEXT'],
            'field_hosting_notes' => ['type' => 'TEXT'],
        ];
        foreach ([50, 30, 20] as $percent) {
            $columns["field_{$percent}_due_date"] = ['type' => 'DATE'];
            $columns["field_{$percent}_received_on"] = ['type' => 'DATE'];
        }
        foreach ($columns as $name => $definition) {
            if (! $this->db->fieldExists($name, 'master_clients')) {
                $this->forge->addColumn('master_clients', [$name => $definition + ['null' => true]]);
            }
        }
    }

    public function down()
    {
        throw new \RuntimeException('Restore a database backup to remove client payment and review fields.');
    }
}
