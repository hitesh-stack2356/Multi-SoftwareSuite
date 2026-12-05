<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSchoolStudentDocuments extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS school_student_documents (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            company_id INT UNSIGNED NOT NULL,
            student_id INT UNSIGNED NOT NULL,
            title VARCHAR(160) NOT NULL,
            filename VARCHAR(180) NOT NULL,
            mime_type VARCHAR(50) NOT NULL,
            uploaded_at DATETIME NOT NULL,
            file_data MEDIUMBLOB NOT NULL,
            INDEX school_document_student (company_id, student_id, id),
            FOREIGN KEY (company_id) REFERENCES companies(id),
            FOREIGN KEY (student_id) REFERENCES lms_students(id)
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        $this->forge->dropTable('school_student_documents', true);
    }
}
