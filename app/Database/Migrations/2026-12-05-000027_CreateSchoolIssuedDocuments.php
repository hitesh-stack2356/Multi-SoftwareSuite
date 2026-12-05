<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSchoolIssuedDocuments extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS school_issued_documents (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            company_id INT UNSIGNED NOT NULL,
            document_number VARCHAR(60) NULL,
            document_type VARCHAR(24) NOT NULL,
            title VARCHAR(160) NOT NULL,
            recipient_name VARCHAR(160) NOT NULL,
            recipient_code VARCHAR(100) NULL,
            class_name VARCHAR(100) NULL,
            section_name VARCHAR(20) NULL,
            document_detail TEXT NULL,
            details LONGTEXT NOT NULL,
            issued_at DATETIME NOT NULL,
            INDEX school_documents_issued (company_id, issued_at, id),
            UNIQUE KEY school_document_number (company_id, document_number),
            FOREIGN KEY (company_id) REFERENCES companies(id)
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        $this->forge->dropTable('school_issued_documents', true);
    }
}
