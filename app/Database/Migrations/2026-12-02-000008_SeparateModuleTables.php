<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class SeparateModuleTables extends Migration
{
    private const RENAMES = [
        'mlm_companies' => 'companies',
        'mlm_accounts' => 'portal_accounts',
        'mlm_activity' => 'company_activity',
        'mlm_crm_leads' => 'crm_leads',
        'mlm_products' => 'catalog_products',
        'mlm_orders' => 'sales_orders',
    ];

    public function up()
    {
        $config = config('MlmModules');
        $knownCount = 0;
        foreach ($config->sections as $module => [, $types]) {
            foreach (array_keys($types) as $type) {
                $table = $config->recordTable($module, $type);
                $this->db->query("CREATE TABLE IF NOT EXISTS `$table` (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    company_id INT UNSIGNED NOT NULL,
                    title VARCHAR(160) NOT NULL,
                    record_status ENUM('active','inactive','completed') NOT NULL DEFAULT 'active',
                    details TEXT NOT NULL,
                    archived BOOLEAN NOT NULL DEFAULT FALSE,
                    updated_at DATETIME NOT NULL,
                    INDEX (company_id, archived, id),
                    FOREIGN KEY (company_id) REFERENCES mlm_companies(id)
                ) ENGINE=InnoDB");
                $columns = 'id, company_id, title, record_status, details, archived, updated_at';
                $this->db->query("INSERT INTO `$table` ($columns)
                    SELECT $columns FROM company_module_records WHERE module = ? AND record_type = ?
                    ON DUPLICATE KEY UPDATE id = VALUES(id)", [$module, $type]);
                $knownCount += $this->db->table($table)->countAllResults();
            }
        }
        if ($knownCount !== $this->db->table('company_module_records')->countAllResults()) {
            throw new RuntimeException('Module record counts differ. The original records remain available.');
        }

        $renames = self::RENAMES + ['company_module_records' => 'legacy_module_records'];
        $pairs = [];
        foreach ($renames as $from => $to) {
            $pairs[] = "`$from` TO `$to`";
        }
        $this->db->query('RENAME TABLE ' . implode(', ', $pairs));
    }

    public function down()
    {
        throw new RuntimeException('This migration separates module IDs. Restore a database backup to roll it back.');
    }
}
