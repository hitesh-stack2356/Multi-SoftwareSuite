<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFormFieldSettings extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', ['form_field_settings' => ['type' => 'TEXT', 'null' => true]]);
        $this->forge->addColumn('master_clients', [
            'field_city' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true],
            'field_state' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true],
            'field_pincode' => ['type' => 'VARCHAR', 'constraint' => 6, 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('master_clients', ['field_city', 'field_state', 'field_pincode']);
        $this->forge->dropColumn('companies', 'form_field_settings');
    }
}
