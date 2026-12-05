<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLmsFeePayments extends Migration
{
    public function up()
    {
        foreach ([
            'lms_student_courses' => ['field_total_fee' => 'DECIMAL(16,4) NULL'],
            'lms_fee_collection' => ['enrolment_id' => 'INT UNSIGNED NULL', 'payment_request' => 'CHAR(32) NULL', 'field_course' => 'VARCHAR(250) NULL', 'field_payment_mode' => 'VARCHAR(250) NULL'],
            'lms_receipts' => ['payment_id' => 'INT UNSIGNED NULL', 'field_course' => 'VARCHAR(250) NULL', 'field_payment_mode' => 'VARCHAR(250) NULL', 'field_payment_date' => 'DATE NULL'],
        ] as $table => $columns) {
            foreach ($columns as $column => $sql) {
                if (! $this->db->fieldExists($column, $table)) {
                    $this->db->query("ALTER TABLE `$table` ADD COLUMN `$column` $sql");
                }
            }
        }
        $this->db->query('ALTER TABLE lms_fee_collection ADD UNIQUE KEY lms_fee_request_unique (payment_request), ADD KEY lms_enrolment_payments (company_id, enrolment_id)');
        $this->db->query('ALTER TABLE lms_receipts ADD UNIQUE KEY lms_receipt_payment_unique (payment_id)');
    }

    public function down()
    {
        throw new \RuntimeException('Restore a backup to remove recorded fee payments.');
    }
}
