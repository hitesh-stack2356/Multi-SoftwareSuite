<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCompanyBrandTextColor extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', [
            'brand_text_color' => ['type' => 'CHAR', 'constraint' => 7, 'default' => '#293348'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('companies', 'brand_text_color');
    }
}
