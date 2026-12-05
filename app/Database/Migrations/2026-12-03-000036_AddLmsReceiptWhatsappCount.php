<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLmsReceiptWhatsappCount extends Migration
{
    public function up()
    {
        // Hinglish: WhatsApp par receipt kitni baar share hui, uska counter save hota hai.
        if (! $this->db->fieldExists('whatsapp_send_count', 'lms_receipts')) {
            $this->forge->addColumn('lms_receipts', [
                'whatsapp_send_count' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('whatsapp_send_count', 'lms_receipts')) {
            $this->forge->dropColumn('lms_receipts', 'whatsapp_send_count');
        }
    }
}
