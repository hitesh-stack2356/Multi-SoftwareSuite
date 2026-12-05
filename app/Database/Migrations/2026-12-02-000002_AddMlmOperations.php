<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMlmOperations extends Migration
{
    public function up()
    {
        $sql = [
            'ALTER TABLE mlm_accounts ADD member_id INT UNSIGNED NULL UNIQUE,
                ADD CONSTRAINT mlm_account_member_fk FOREIGN KEY (company_id, member_id) REFERENCES mlm_members (company_id, id)',
            "ALTER TABLE mlm_companies ADD brand_color CHAR(7) NOT NULL DEFAULT '#673ab7',
                ADD brand_name VARCHAR(120) NULL, ADD sale_rate INT UNSIGNED NOT NULL DEFAULT 0,
                ADD sponsor_rate INT UNSIGNED NOT NULL DEFAULT 0, ADD sponsor_levels TINYINT UNSIGNED NOT NULL DEFAULT 0,
                ADD rank_name VARCHAR(60) NULL, ADD rank_target BIGINT UNSIGNED NOT NULL DEFAULT 0,
                ADD rank_rate INT UNSIGNED NOT NULL DEFAULT 0",
            "ALTER TABLE mlm_members ADD placement_id INT UNSIGNED NULL,
                ADD placement_side ENUM('left','right') NULL,
                ADD UNIQUE KEY (company_id, placement_id, placement_side),
                ADD CONSTRAINT mlm_placement_fk FOREIGN KEY (company_id, placement_id) REFERENCES mlm_members (company_id, id)",
            'CREATE TABLE mlm_products (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id INT UNSIGNED NOT NULL,
                name VARCHAR(120) NOT NULL, price BIGINT UNSIGNED NOT NULL,
                UNIQUE (company_id, id), UNIQUE (company_id, name),
                FOREIGN KEY (company_id) REFERENCES mlm_companies(id)) ENGINE=InnoDB',
            "CREATE TABLE mlm_orders (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id INT UNSIGNED NOT NULL,
                member_id INT UNSIGNED NOT NULL, product_id INT UNSIGNED NOT NULL,
                quantity INT UNSIGNED NOT NULL, total BIGINT UNSIGNED NOT NULL,
                commission_plan VARCHAR(500) NOT NULL, status ENUM('pending','confirmed','returned') NOT NULL,
                created_at DATETIME NOT NULL, UNIQUE (company_id, id),
                FOREIGN KEY (company_id, member_id) REFERENCES mlm_members(company_id, id),
                FOREIGN KEY (company_id, product_id) REFERENCES mlm_products(company_id, id)) ENGINE=InnoDB",
            'CREATE TABLE mlm_commissions (
                company_id INT UNSIGNED NOT NULL, order_id INT UNSIGNED NOT NULL,
                member_id INT UNSIGNED NOT NULL, level INT UNSIGNED NOT NULL, amount BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY (company_id, order_id, member_id),
                FOREIGN KEY (company_id, order_id) REFERENCES mlm_orders(company_id, id),
                FOREIGN KEY (company_id, member_id) REFERENCES mlm_members(company_id, id)) ENGINE=InnoDB',
            "CREATE TABLE mlm_payouts (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id INT UNSIGNED NOT NULL,
                member_id INT UNSIGNED NOT NULL, amount BIGINT UNSIGNED NOT NULL,
                status ENUM('requested','approved','paid','rejected') NOT NULL,
                payment_reference VARCHAR(120) NULL, created_at DATETIME NOT NULL,
                UNIQUE (company_id, payment_reference),
                FOREIGN KEY (company_id, member_id) REFERENCES mlm_members(company_id, id)) ENGINE=InnoDB",
            'CREATE TABLE mlm_activity (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id INT UNSIGNED NOT NULL,
                actor_id INT UNSIGNED NOT NULL, action VARCHAR(180) NOT NULL, created_at DATETIME NOT NULL,
                FOREIGN KEY (company_id) REFERENCES mlm_companies(id),
                FOREIGN KEY (actor_id) REFERENCES mlm_accounts(id)) ENGINE=InnoDB',
        ];
        foreach ($sql as $statement) {
            $this->db->query($statement);
        }
    }

    public function down()
    {
        foreach (['mlm_activity', 'mlm_payouts', 'mlm_commissions', 'mlm_orders', 'mlm_products'] as $table) {
            $this->forge->dropTable($table);
        }
        $this->db->query('ALTER TABLE mlm_accounts DROP FOREIGN KEY mlm_account_member_fk, DROP COLUMN member_id');
        $this->db->query('ALTER TABLE mlm_members DROP FOREIGN KEY mlm_placement_fk, DROP COLUMN placement_id, DROP COLUMN placement_side');
        $this->db->query('ALTER TABLE mlm_companies DROP COLUMN brand_color, DROP COLUMN brand_name,
            DROP COLUMN sale_rate, DROP COLUMN sponsor_rate, DROP COLUMN sponsor_levels,
            DROP COLUMN rank_name, DROP COLUMN rank_target, DROP COLUMN rank_rate');
    }
}
