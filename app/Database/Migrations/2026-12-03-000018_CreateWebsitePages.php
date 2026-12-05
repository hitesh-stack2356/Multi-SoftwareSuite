<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWebsitePages extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE managed_sites (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            company_id INT UNSIGNED NOT NULL,
            name VARCHAR(120) NOT NULL,
            base_url VARCHAR(250) NOT NULL,
            public_key CHAR(32) NOT NULL UNIQUE,
            UNIQUE (company_id, base_url),
            FOREIGN KEY (company_id) REFERENCES companies(id)
        ) ENGINE=InnoDB");
        $this->db->query("CREATE TABLE managed_site_pages (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            site_id INT UNSIGNED NOT NULL,
            slug VARCHAR(100) NOT NULL,
            title VARCHAR(160) NOT NULL,
            summary VARCHAR(250) NOT NULL DEFAULT '',
            body TEXT NOT NULL,
            image_url VARCHAR(250) NOT NULL DEFAULT '',
            layout VARCHAR(20) NOT NULL,
            published TINYINT(1) NOT NULL DEFAULT 0,
            show_in_menu TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE (site_id, slug),
            FOREIGN KEY (site_id) REFERENCES managed_sites(id)
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        $this->forge->dropTable('managed_site_pages');
        $this->forge->dropTable('managed_sites');
    }
}
