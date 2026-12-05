<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWebsitePublishing extends Migration
{
    private const TABLES = ['lms_courses', 'lms_batches', 'website_banners', 'catalog_products'];

    public function up()
    {
        foreach (self::TABLES as $table) {
            $this->forge->addColumn($table, ['website_published' => ['type' => 'BOOLEAN', 'default' => false]]);
        }
    }

    public function down()
    {
        foreach (self::TABLES as $table) {
            $this->forge->dropColumn($table, 'website_published');
        }
    }
}
