<?php
// Hinglish controller guide: CRM dashboard, leads aur lead-status save/update flow yahan handle hota hai.

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

class MlmCrm extends Mlm
{
    private const STATUSES = [
        'new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified',
        'won' => 'Won', 'lost' => 'Lost',
    ];

    public function dashboard()
    {
        $account = $this->crmAccount();
        if ($account === null) {
            return $this->index();
        }

        $db = db_connect();
        $company = $db->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $leads = $db->table('crm_leads')->where(['company_id' => $account['company_id'], 'archived' => 0]);
        $statusTotals = array_column((clone $leads)->select('status, COUNT(*) AS total')
            ->groupBy('status')->get()->getResultArray(), 'total', 'status');
        $followUps = (clone $leads)->whereNotIn('status', ['won', 'lost'])->where('follow_up IS NOT NULL', null, false);
        $today = new \DateTimeImmutable('today', new \DateTimeZone('Asia/Kolkata'));
        $currentYear = (int) $today->format('Y');
        $requestedYear = $this->request->getGet('year');
        $year = is_string($requestedYear) && ctype_digit($requestedYear)
            && (int) $requestedYear >= 2000 && (int) $requestedYear <= $currentYear + 1 ? (int) $requestedYear : $currentYear;
        $start = $year . '-01-01';
        $end = ($year + 1) . '-01-01';
        $yearLeads = (clone $leads)->where('created_at >=', $start)->where('created_at <', $end);
        $leadDays = $this->dailyTotals($yearLeads, 'created_at');
        $followUpDays = $this->dailyTotals((clone $followUps)->where('follow_up >=', $start)->where('follow_up <', $end), 'follow_up');
        $sources = $this->monthlyGroups($yearLeads, 'lead_source');
        $products = $this->monthlyGroups($yearLeads, 'product_interest');
        $currentMonth = $today->modify('first day of this month');
        $monthCount = (clone $leads)->where('created_at >=', $currentMonth->format('Y-m-d'))
            ->where('created_at <', $currentMonth->modify('+1 month')->format('Y-m-d'))->countAllResults();
        $todayCount = (clone $leads)->where('created_at >=', $today->format('Y-m-d'))
            ->where('created_at <', $today->modify('+1 day')->format('Y-m-d'))->countAllResults();
        $yesterdayCount = (clone $leads)->where('created_at >=', $today->modify('-1 day')->format('Y-m-d'))
            ->where('created_at <', $today->format('Y-m-d'))->countAllResults();
        $metrics = [
            'Total leads' => (clone $leads)->countAllResults(),
            'Leads in ' . $year => array_sum(array_map('array_sum', $leadDays)),
            'Leads in ' . $today->format('M Y') => $monthCount,
            'Yesterday / today' => $yesterdayCount . ' / ' . $todayCount,
        ];
        $upcoming = $followUps->orderBy('follow_up')->orderBy('id')->limit(10)->get()->getResultArray();

        return view('mlm/crm_dashboard', compact('account', 'company', 'metrics', 'upcoming', 'year', 'currentYear',
            'leadDays', 'followUpDays', 'sources', 'products', 'statusTotals') + ['statuses' => self::STATUSES]);
    }

    private function dailyTotals($base, string $field): array
    {
        $rows = (clone $base)->select("MONTH($field) AS month_no, DAY($field) AS day_no, COUNT(*) AS total", false)
            ->groupBy(['month_no', 'day_no'])->get()->getResultArray();
        $counts = array_fill(1, 12, []);
        foreach ($rows as $row) {
            $counts[$row['month_no']][$row['day_no']] = (int) $row['total'];
        }
        return $counts;
    }

    private function monthlyGroups($base, string $field): array
    {
        $rows = (clone $base)->select("$field AS label, MONTH(created_at) AS month_no, COUNT(*) AS total", false)
            ->groupBy([$field, 'month_no'])->orderBy($field)->get()->getResultArray();
        $counts = [];
        foreach ($rows as $row) {
            $label = $row['label'] === '' ? 'Not specified' : $row['label'];
            $counts[$label][$row['month_no']] = ($counts[$label][$row['month_no']] ?? 0) + (int) $row['total'];
        }
        return $counts;
    }

    public function leads(?string $id = null)
    {
        $account = $this->crmAccount();
        if ($account === null) {
            return $this->index();
        }

        $db = db_connect();
        $company = $db->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $filters = [];
        foreach (['q', 'status', 'records'] as $key) {
            $value = $this->request->getGet($key);
            $filters[$key] = is_string($value) && mb_check_encoding($value, 'UTF-8') ? mb_substr(trim($value), 0, 120) : '';
        }
        $query = $db->table('crm_leads')->where('company_id', $account['company_id']);
        if ($filters['records'] !== 'all') {
            $query->where('archived', $filters['records'] === 'archived' ? 1 : 0);
        }
        if (isset(self::STATUSES[$filters['status']])) {
            $query->where('status', $filters['status']);
        }
        if ($filters['q'] !== '') {
            $query->groupStart()->like('name', $filters['q'])->orLike('email', $filters['q'])->orLike('phone', $filters['q'])->groupEnd();
        }
        $leads = $query->orderBy('id', 'DESC')->get()->getResultArray();
        $selected = $id === null ? null : $db->table('crm_leads')
            ->where(['company_id' => $account['company_id'], 'id' => $id])->get()->getRowArray();
        if ($id !== null && $selected === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('mlm/crm', compact('account', 'company', 'leads', 'selected', 'filters') + ['statuses' => self::STATUSES]);
    }

    public function saveLead(?string $id = null)
    {
        $account = $this->crmAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }

        $db = db_connect();
        $leads = $db->table('crm_leads');
        if ($id !== null && $leads->where(['id' => $id, 'company_id' => $account['company_id']])->countAllResults() === 0) {
            throw PageNotFoundException::forPageNotFound();
        }
        $back = redirect()->to(site_url($id === null ? 'mlm/crm' : 'mlm/crm/' . $id))->withCookies();
        $actionType = $this->field('action');
        if ($id !== null && in_array($actionType, ['archive', 'restore', 'delete'], true)) {
            $back = redirect()->to(site_url('mlm/crm') . '?records=archived')->withCookies();
            if ($actionType === 'delete') {
                if ($this->request->getPost('records') !== 'archived') {
                    return $back->with('mlm_error', 'Move this lead to the bin before deleting it permanently.');
                }
                $db->transStart();
                $deleted = $leads->where(['id' => $id, 'company_id' => $account['company_id'], 'archived' => 1])->delete();
                if ($deleted) {
                    $db->table('company_activity')->insert([
                        'company_id' => $account['company_id'], 'actor_id' => $account['id'],
                        'action' => 'CRM lead #' . $id . ' permanently deleted.', 'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
                return $db->transComplete() && $deleted ? $back->with('mlm_success', 'Lead permanently deleted.')
                    : $back->with('mlm_error', 'Only leads in the bin can be permanently deleted.');
            }
            $archived = $actionType === 'archive';
            $db->transStart();
            $leads->where(['id' => $id, 'company_id' => $account['company_id']])->update(['archived' => $archived]);
            $action = 'CRM lead #' . $id . ($archived ? ' archived.' : ' restored.');
            if ($db->transStatus()) {
                $db->table('company_activity')->insert([
                    'company_id' => $account['company_id'], 'actor_id' => $account['id'],
                    'action' => $action, 'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
            return $db->transComplete() ? $back->with('mlm_success', $action) : $back->with('mlm_error', 'Lead could not be updated.');
        }
        $data = [
            'name' => $this->field('name'), 'email' => $this->field('email'), 'phone' => $this->field('phone'),
            'status' => $this->field('status'), 'follow_up' => $this->field('follow_up'), 'notes' => $this->field('notes'),
            'lead_source' => $this->field('lead_source'), 'product_interest' => $this->field('product_interest'),
        ];
        $invalid = $id === null ? redirect()->to(site_url('mlm/crm') . '?mode=add')->withCookies() : $back;
        $limits = ['name' => 120, 'email' => 190, 'phone' => 30, 'notes' => 1000, 'lead_source' => 120, 'product_interest' => 120];
        foreach ($limits as $field => $limit) {
            if (! mb_check_encoding($data[$field], 'UTF-8') || mb_strlen($data[$field]) > $limit) {
                return $invalid->with('mlm_error', 'Check the length of the ' . $field . '.');
            }
        }
        if ($data['name'] === '' || ($data['phone'] === '' && $data['email'] === '')
            || ($data['email'] !== '' && ! filter_var($data['email'], FILTER_VALIDATE_EMAIL))
            || ! isset(self::STATUSES[$data['status']])) {
            return $invalid->with('mlm_error', 'Enter a name, a valid email or phone number, and a lead status.');
        }
        if ($data['follow_up'] !== '') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $data['follow_up']);
            if ($date === false || $date->format('Y-m-d') !== $data['follow_up'] || $date->format('Y') < 1000) {
                return $invalid->with('mlm_error', 'Choose a valid follow-up date.');
            }
        }
        $data['follow_up'] = $data['follow_up'] ?: null;

        $db->transStart();
        if ($id === null) {
            $leads->insert($data + ['company_id' => $account['company_id'],
                'created_at' => (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s')]);
            $newLeadId = (int) $db->insertID();
            $action = 'CRM lead #' . $newLeadId . ' added.';
        } else {
            $leads->where(['id' => $id, 'company_id' => $account['company_id']])->update($data);
            $action = 'CRM lead #' . $id . ' updated.';
        }
        if ($db->transStatus()) {
            $db->table('company_activity')->insert([
                'company_id' => $account['company_id'], 'actor_id' => $account['id'],
                'action' => $action, 'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        if (! $db->transComplete()) {
            return $invalid->with('mlm_error', 'Lead could not be saved.');
        }
        if (isset($newLeadId)) {
            (new \App\Libraries\CrmLeadWebhook())->send((int) $account['company_id'], $newLeadId);
        }
        return $back->with('mlm_success', $action);
    }

    private function crmAccount(): ?array
    {
        $account = $this->account();
        if ($account !== null && ($account['company_id'] === null || $account['member_id'] !== null)) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $account;
    }
}
