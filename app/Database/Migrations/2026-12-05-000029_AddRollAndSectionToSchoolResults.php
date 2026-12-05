<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRollAndSectionToSchoolResults extends Migration
{
    public function up()
    {
        foreach ([
            'roll_number' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'section_name' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
        ] as $column => $definition) {
            if (! $this->db->fieldExists($column, 'school_exam_results')) {
                $this->forge->addColumn('school_exam_results', [$column => $definition]);
            }
        }
    }

    public function down()
    {
        $columns = array_filter(['roll_number', 'section_name'], fn ($column) => $this->db->fieldExists($column, 'school_exam_results'));
        if ($columns !== []) {
            $this->forge->dropColumn('school_exam_results', $columns);
        }
    }
}
