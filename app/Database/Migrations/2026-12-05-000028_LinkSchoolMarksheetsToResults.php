<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class LinkSchoolMarksheetsToResults extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('result_id', 'school_issued_documents')) {
            $this->db->query('ALTER TABLE school_issued_documents ADD COLUMN result_id INT UNSIGNED NULL AFTER company_id');
        }
        foreach ([
            'roll_number' => 'VARCHAR(60) NULL',
            'section_name' => 'VARCHAR(20) NULL',
        ] as $column => $definition) {
            if (! $this->db->fieldExists($column, 'school_exam_results')) {
                $this->db->query('ALTER TABLE school_exam_results ADD COLUMN ' . $column . ' ' . $definition);
            }
        }
        $index = $this->db->query("SHOW INDEX FROM school_issued_documents WHERE Key_name = 'school_result_document'")->getNumRows();
        if ($index === 0) {
            $this->db->query('ALTER TABLE school_issued_documents ADD UNIQUE KEY school_result_document (company_id, result_id)');
        }
    }

    public function down()
    {
        $index = $this->db->query("SHOW INDEX FROM school_issued_documents WHERE Key_name = 'school_result_document'")->getNumRows();
        if ($index > 0) {
            $this->db->query('ALTER TABLE school_issued_documents DROP INDEX school_result_document');
        }
        if ($this->db->fieldExists('result_id', 'school_issued_documents')) {
            $this->forge->dropColumn('school_issued_documents', 'result_id');
        }
    }
}
