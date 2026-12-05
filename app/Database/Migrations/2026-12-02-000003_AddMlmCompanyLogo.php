<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMlmCompanyLogo extends Migration
{
    public function up()
    {
        $this->forge->addColumn('mlm_companies', [
            'logo' => ['type' => 'MEDIUMBLOB', 'null' => true],
            'logo_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('mlm_companies', ['logo', 'logo_type']);
    }
}
