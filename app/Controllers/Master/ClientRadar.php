<?php

namespace App\Controllers\Master;

use App\Controllers\Shared;


use CodeIgniter\Exceptions\PageNotFoundException;
use App\Libraries\CompanyStatuses;
use App\Models\Mlm\MlmOperations;
use App\Libraries\SchoolSpreadsheet;

// Client ke aane wale kaam aur fees ki dates.
class ClientRadar extends Shared
{

    // Client ke agle kaam aur payment date dikhata hai.
    public function clientRadar()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $db = db_connect();
        $company = $db->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $clients = $this->recordsQuery($account, 'master', 'clients')->where('archived', 0)
            ->where('record_status !=', 'cancelled')->orderBy('title')->get()->getResultArray();
        $today = new \DateTimeImmutable('today', new \DateTimeZone('Asia/Kolkata'));
        $cutoff = $today->modify('+30 days')->format('Y-m-d');
        $groups = ['Overdue' => [], 'Next 30 days' => [], 'Needs a date' => []];
        $add = static function (array $client, string $action, ?string $date) use (&$groups, $today, $cutoff): void {
            if ($date !== null && $date > $cutoff) {
                return;
            }
            $group = $date === null ? 'Needs a date' : ($date < $today->format('Y-m-d') ? 'Overdue' : 'Next 30 days');
            $groups[$group][] = ['id' => $client['id'], 'client' => $client['title'], 'action' => $action, 'date' => $date];
        };
        foreach ($clients as $client) {
            if ($client['record_status'] !== 'completed') {
                $add($client, 'Client review', $client['field_next_review']);
            }
            $payment = strtolower(trim($client['field_payment_status'] ?? ''));
            if (in_array($payment, ['paid', 'cancelled', 'on hold'], true)) {
                continue;
            }
            foreach ([50, 30, 20] as $percent) {
                $due = $client['field_' . $percent . '_due_date'];
                if ($client['field_' . $percent . '_received_on'] === null
                    && ($due !== null || $client['field_project_total'] > 0 || in_array($payment, ['pending', 'payment pending', 'partially paid'], true))) {
                    $add($client, $percent . '% instalment', $due);
                }
            }
        }
        foreach ($groups as &$items) {
            usort($items, static fn ($a, $b) => [$a['date'], $a['client']] <=> [$b['date'], $b['client']]);
        }
        unset($items);
        return view('mlm/master/client_radar', compact('account', 'company', 'groups'));
    }
}
