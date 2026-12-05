<?php

namespace App\Commands;

use App\Models\Mlm\MlmOperations;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SeedPortalDemo extends BaseCommand
{
    protected $group = 'MLM';
    protected $name = 'mlm:seed-demo';
    protected $description = 'Populate Demo Company with clearly labelled sample records.';

    public function run(array $params)
    {
        $db = db_connect();
        $admin = $db->table('portal_accounts')->where('email', 'admin@mlm-demo.test')
            ->where('disabled', 0)->get()->getRowArray();
        if ($admin === null || $admin['company_id'] === null || $admin['member_id'] !== null || $admin['demo_modules'] !== null) {
            CLI::error('Demo Company admin was not found.');
            return EXIT_ERROR;
        }
        $companyId = (int) $admin['company_id'];
        $config = config('MlmModules');
        $ensure = static function (string $table, array $identity, array $values) use ($db, $companyId) {
            $identity += ['company_id' => $companyId];
            $row = $db->table($table)->select('id')->where($identity)->get()->getRowArray();
            if ($row !== null) {
                return $row['id'];
            }
            if (! $db->table($table)->insert($identity + $values)) {
                throw new \RuntimeException('Could not populate ' . $table);
            }
            return $db->insertID();
        };
        $now = date('Y-m-d H:i:s');
        $active = ['details' => '[]', 'record_status' => 'active', 'updated_at' => $now];
        $tables = 0;
        foreach ($config->sections as $module => [, $types]) {
            foreach ($types as $type => [$label]) {
                if ($module === 'master' && $type === 'clients') {
                    continue;
                }
                $table = $config->recordTable($module, $type);
                for ($n = 1; $n <= 10; $n++) {
                    $fields = [];
                    $details = [];
                    foreach (array_slice($types[$type], 1) as $definition) {
                        [$name, $format] = explode('|', $definition, 2);
                        $value = match ($format) {
                            'number' => (string) ($n * 10), 'date' => date('Y-m-d'),
                            'time' => '09:00', 'email' => "example-$n@example.test",
                            'tel' => '', 'url' => "https://example.test/sample-$n",
                            'textarea' => 'Sample record for testing',
                            default => 'Sample ' . strtolower($name) . ' ' . $n,
                        };
                        $details[] = $value;
                        $fields[$config->fieldColumn($name)] = $value === '' ? null : $value;
                    }
                    $ensure($table, ['title' => "Demo · $label $n"], $fields + ['details' => json_encode($details, JSON_THROW_ON_ERROR)] + $active);
                }
                $tables++;
            }
        }

        $clients = [
            ['Modern School of Languages', 'https://modernsol.in/', 'Website development', 'Payment pending', null],
            ['Prime Times Media', 'https://primetimesmedia.com/', 'Server hosting', 'Payment pending', 'Client server hosted with us. Set the next review date once agreed.'],
            ['Jethubaba', 'https://jethubaba.com/', null, null, null],
        ];
        foreach ($clients as [$name, $url, $service, $payment, $hosting]) {
            $ensure('master_clients', ['field_website' => $url], [
                'title' => $name, 'field_project_or_service' => $service,
                'field_payment_status' => $payment, 'field_hosting_notes' => $hosting,
            ] + $active);
        }

        $business = new MlmOperations($db, $admin);
        for ($n = 1; $n <= 10; $n++) {
            $email = "portal-demo-$n@example.test";
            $member = $ensure('mlm_members', ['email' => $email], ['name' => "Demo member $n"]);
            $product = $ensure('catalog_products', ['name' => "Demo product $n"], ['price' => 10000 * $n]);
            $ensure('crm_leads', ['email' => $email], [
                'name' => "Demo enquiry $n", 'phone' => '', 'notes' => 'Sample CRM lead',
                'status' => 'new', 'lead_source' => 'Demo', 'created_at' => $now,
            ]);
            if ($db->table('sales_orders')->where(['company_id' => $companyId, 'member_id' => $member, 'product_id' => $product])->countAllResults() === 0) {
                $business->save('orders', ['action' => 'create', 'member' => (string) $member,
                    'product' => (string) $product, 'quantity' => '1']);
            }
        }

        CLI::write("Demo samples ready in $tables module tables, CRM, members, products and pending orders. Three client records checked.");
        return EXIT_SUCCESS;
    }
}
