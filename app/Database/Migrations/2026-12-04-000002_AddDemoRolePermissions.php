<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDemoRolePermissions extends Migration
{
    public function up()
    {
        $this->forge->addColumn('portal_demo_roles', [
            'permissions' => ['type' => 'TEXT', 'null' => true, 'after' => 'modules'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('portal_demo_roles', 'permissions');
    }
}
