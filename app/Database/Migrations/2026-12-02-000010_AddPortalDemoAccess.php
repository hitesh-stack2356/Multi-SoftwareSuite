<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPortalDemoAccess extends Migration
{
    public function up()
    {
        $this->forge->addColumn('portal_accounts', [
            'demo_modules' => ['type' => 'TEXT', 'null' => true],
            'disabled' => ['type' => 'BOOLEAN', 'default' => false],
        ]);
    }

    public function down()
    {
        throw new \RuntimeException('Restore a backup to remove demo access without changing account permissions.');
    }
}
