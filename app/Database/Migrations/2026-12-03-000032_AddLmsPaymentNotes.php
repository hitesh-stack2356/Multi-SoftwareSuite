<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLmsPaymentNotes extends Migration
{
    public function up()
    {
        $this->forge->addColumn('lms_fee_collection', [
            'field_due_date' => ['type' => 'DATE', 'null' => true],
            'field_notes' => ['type' => 'TEXT', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('lms_fee_collection', ['field_due_date', 'field_notes']);
    }
}
