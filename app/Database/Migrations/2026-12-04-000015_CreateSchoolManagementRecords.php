<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSchoolManagementRecords extends Migration
{
    public function up()
    {
        $tables = [
            'school_bus_routes' => [
                'field_bus_number' => 'VARCHAR(250)',
                'field_stops' => 'TEXT',
                'field_driver_name' => 'VARCHAR(250)',
                'field_driver_phone' => 'VARCHAR(250)',
                'field_capacity' => 'DECIMAL(16,4)',
            ],
            'school_transport_assignments' => [
                'field_student' => 'VARCHAR(250)',
                'field_bus_route' => 'VARCHAR(250)',
                'field_pickup_stop' => 'VARCHAR(250)',
                'field_drop_stop' => 'VARCHAR(250)',
            ],
            'school_teacher_salaries' => [
                'field_teacher' => 'VARCHAR(250)',
                'field_salary_month' => 'DATE',
                'field_salary_due' => 'DECIMAL(16,4)',
                'field_salary_paid' => 'DECIMAL(16,4)',
                'field_payment_date' => 'DATE',
            ],
        ];
        foreach ($tables as $table => $fields) {
            $columns = [];
            foreach ($fields as $field => $type) {
                $columns[] = "`$field` $type NULL";
            }
            $this->db->query("CREATE TABLE IF NOT EXISTS `$table` (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                company_id INT UNSIGNED NOT NULL,
                title VARCHAR(160) NOT NULL,
                record_status ENUM('active','inactive','completed') NOT NULL DEFAULT 'active',
                custom_status VARCHAR(32) NULL,
                details TEXT NOT NULL,
                archived BOOLEAN NOT NULL DEFAULT FALSE,
                updated_at DATETIME NOT NULL,
                INDEX (company_id, archived, id),
                FOREIGN KEY (company_id) REFERENCES companies(id),
                " . implode(', ', $columns) . "
            ) ENGINE=InnoDB");
        }
    }

    public function down()
    {
        foreach (['school_teacher_salaries', 'school_transport_assignments', 'school_bus_routes'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
