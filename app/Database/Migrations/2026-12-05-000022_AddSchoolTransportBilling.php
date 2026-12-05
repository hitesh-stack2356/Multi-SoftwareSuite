<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSchoolTransportBilling extends Migration
{
    public function up()
    {
        $this->forge->addColumn('school_transport_assignments', [
            'field_bus_fee' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'field_bus_fee_paid' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'field_bus_fee_due_date' => ['type' => 'DATE', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('school_transport_assignments', ['field_bus_fee', 'field_bus_fee_paid', 'field_bus_fee_due_date']);
    }
}
