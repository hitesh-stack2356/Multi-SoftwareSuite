<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCompanyMarquee extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', [
            'brand_marquee' => ['type' => 'VARCHAR', 'constraint' => 240, 'null' => true, 'after' => 'brand_text_color'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('companies', 'brand_marquee');
    }
}
