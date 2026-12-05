<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLmsReceiptSentDate extends Migration
{
    public function up()
    {
        $this->forge->addColumn('lms_receipts', ['sent_at' => ['type' => 'DATETIME', 'null' => true]]);
    }

    public function down()
    {
        $this->forge->dropColumn('lms_receipts', 'sent_at');
    }
}
