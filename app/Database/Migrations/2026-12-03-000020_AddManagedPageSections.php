<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddManagedPageSections extends Migration
{
    public function up()
    {
        $this->forge->addColumn('managed_site_pages', [
            'sections' => ['type' => 'TEXT', 'null' => true],
            'hidden_sections' => ['type' => 'TEXT', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('managed_site_pages', ['sections', 'hidden_sections']);
    }
}
