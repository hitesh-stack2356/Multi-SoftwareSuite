<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCompanyStatusSettings extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', ['status_settings' => ['type' => 'TEXT', 'null' => true]]);
    }

    public function down()
    {
        $this->forge->dropColumn('companies', 'status_settings');
    }
}
