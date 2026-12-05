<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificatesAndPageFormat extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS lms_certificates (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id INT UNSIGNED NOT NULL,
            title VARCHAR(160) NOT NULL, record_status ENUM('active','inactive','completed') NOT NULL DEFAULT 'active',
            custom_status VARCHAR(32) NULL, details TEXT NOT NULL, archived BOOLEAN NOT NULL DEFAULT FALSE,
            updated_at DATETIME NOT NULL, INDEX (company_id, archived, id),
            FOREIGN KEY (company_id) REFERENCES companies(id)
        ) ENGINE=InnoDB");
        $columns = [
            'field_admission_number' => ['type' => 'VARCHAR', 'constraint' => 100],
            'field_course' => ['type' => 'VARCHAR', 'constraint' => 160],
            'field_joining_date' => ['type' => 'DATE'],
            'field_end_date' => ['type' => 'DATE'],
            'field_duration_months' => ['type' => 'SMALLINT', 'unsigned' => true],
        ];
        foreach ($columns as $column => $definition) {
            if (! $this->db->fieldExists($column, 'lms_certificates')) {
                $this->forge->addColumn('lms_certificates', [$column => $definition + ['null' => true]]);
            }
        }
        $this->forge->addColumn('managed_site_pages', ['body_format' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'text']]);
    }

    public function down()
    {
        throw new \RuntimeException('Restore a backup to remove the certificate records and page format.');
    }
}
