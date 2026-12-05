<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddModuleFieldColumns extends Migration
{
    public function up()
    {
        $config = config('MlmModules');
        foreach ($config->sections as $module => [, $types]) {
            foreach ($types as $type => $definition) {
                $table = $config->recordTable($module, $type);
                $columns = [];
                foreach (array_slice($definition, 1) as $index => $field) {
                    [$label, $format] = explode('|', $field, 2);
                    $name = $config->fieldColumn($label);
                    [$columnType, $length] = match ($format) {
                        'number' => ['DECIMAL', '16,4'],
                        'date' => ['DATE', null],
                        'time' => ['TIME', null],
                        'textarea' => ['TEXT', null],
                        default => ['VARCHAR', 250],
                    };
                    $columns[$index] = $name;
                    if (! $this->db->fieldExists($name, $table)) {
                        $attributes = ['type' => $columnType, 'null' => true];
                        if ($length !== null) {
                            $attributes['constraint'] = $length;
                        }
                        $this->forge->addColumn($table, [$name => $attributes]);
                    }
                }
                if ($columns === []) {
                    continue;
                }
                foreach ($this->db->table($table)->select('id, details')->get()->getResultArray() as $row) {
                    $details = json_decode($row['details'], true, flags: JSON_THROW_ON_ERROR);
                    $values = [];
                    foreach ($columns as $index => $name) {
                        $values[$name] = ($details[$index] ?? '') === '' ? null : $details[$index];
                    }
                    $this->db->table($table)->where('id', $row['id'])->update($values);
                }
            }
        }
    }

    public function down()
    {
        $config = config('MlmModules');
        foreach ($config->sections as $module => [, $types]) {
            foreach ($types as $type => $definition) {
                foreach (array_slice($definition, 1) as $field) {
                    [$label] = explode('|', $field, 2);
                    $this->forge->dropColumn($config->recordTable($module, $type), $config->fieldColumn($label));
                }
            }
        }
    }
}
