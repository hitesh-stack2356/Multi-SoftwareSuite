<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMlmTables extends Migration
{
    public function up()
    {
        $id = ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
        $reference = ['type' => 'INT', 'unsigned' => true];
        $name = ['type' => 'VARCHAR', 'constraint' => 120];
        $email = ['type' => 'VARCHAR', 'constraint' => 190];
        $options = ['ENGINE' => 'InnoDB'];

        $this->forge->addField(['id' => $id, 'name' => $name]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('mlm_companies', true, $options);

        $this->forge->addField([
            'id' => $id,
            'company_id' => $reference + ['null' => true],
            'email' => $email,
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addForeignKey('company_id', 'mlm_companies', 'id');
        $this->forge->createTable('mlm_accounts', true, $options);

        $this->forge->addField([
            'id' => $id,
            'company_id' => $reference,
            'sponsor_id' => $reference + ['null' => true],
            'name' => $name,
            'email' => $email,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'id']);
        $this->forge->addUniqueKey(['company_id', 'email']);
        $this->forge->addForeignKey('company_id', 'mlm_companies', 'id');
        $this->forge->addForeignKey(['company_id', 'sponsor_id'], 'mlm_members', ['company_id', 'id']);
        $this->forge->createTable('mlm_members', true, $options);
    }

    public function down()
    {
        $this->forge->dropTable('mlm_members', true);
        $this->forge->dropTable('mlm_accounts', true);
        $this->forge->dropTable('mlm_companies', true);
    }
}
