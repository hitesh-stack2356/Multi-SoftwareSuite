<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCompanyBrandNamePosition extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', [
            'brand_name_position' => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'marquee', 'after' => 'brand_marquee'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('companies', 'brand_name_position');
    }
}
