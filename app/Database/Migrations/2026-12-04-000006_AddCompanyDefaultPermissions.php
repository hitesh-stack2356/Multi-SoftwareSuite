<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCompanyDefaultPermissions extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', [
            'company_default_permissions' => ['type' => 'TEXT', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('companies', 'company_default_permissions');
    }
}
