<?php

namespace App\Controllers\Website;

use App\Controllers\BaseController;


use App\Libraries\CrmLeadWebhook;

class Api extends BaseController
{
    public function content(string $companyId)
    {
        $db = db_connect();
        if ($db->table('companies')->where('id', $companyId)->countAllResults() === 0) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Company not found.']);
        }
        $records = [
            'courses' => ['lms_courses', 'id, title AS name, field_course_code AS code, field_category AS category, field_fee AS fee_inr', 'title'],
            'batches' => ['lms_batches', 'id, title AS name, field_course AS course, field_start_date AS start_date, field_end_date AS end_date', 'field_start_date'],
            'banners' => ['website_banners', 'id, title AS name, field_image_url AS image_url, field_link_url AS link_url, field_display_order AS display_order', 'field_display_order'],
        ];
        $content = [];
        foreach ($records as $key => [$table, $columns, $order]) {
            $content[$key] = $db->table($table)->select($columns)->where([
                'company_id' => $companyId, 'website_published' => 1, 'archived' => 0, 'record_status' => 'active',
            ])->orderBy($order)->orderBy('id')->get()->getResultArray();
        }
        $content['products'] = $db->table('catalog_products')->select('id, name, price AS price_paise')
            ->where(['company_id' => $companyId, 'website_published' => 1, 'archived' => 0])
            ->orderBy('name')->orderBy('id')->get()->getResultArray();

        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON($content);
    }

    public function enquiry(string $companyId)
    {
        if (! preg_match('/^[1-9][0-9]{0,9}$/D', $companyId)) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Invalid website key.']);
        }
        $key = (string) env('website.key_' . $companyId, '');
        if (strlen($key) < 32 || ! hash_equals($key, $this->request->getHeaderLine('X-Website-Key'))) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Invalid website key.']);
        }
        if (! service('throttler')->check('website-enquiry-' . $companyId, 30, MINUTE)) {
            return $this->response->setStatusCode(429)->setJSON(['error' => 'Try again in a minute.']);
        }
        $db = db_connect();
        if ($db->table('companies')->where('id', $companyId)->countAllResults() === 0) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Company not found.']);
        }
        $input = json_decode($this->request->getBody(), true);
        $data = [];
        foreach (['name' => 120, 'email' => 190, 'phone' => 30, 'notes' => 1000, 'product_interest' => 120] as $field => $limit) {
            $value = $input[$field] ?? '';
            if (! is_string($value) || mb_strlen($value) > $limit) {
                return $this->response->setStatusCode(422)->setJSON(['error' => 'Invalid ' . $field . '.']);
            }
            $data[$field] = trim($value);
        }
        if ($data['name'] === '' || ($data['email'] === '' && $data['phone'] === '')
            || ($data['email'] !== '' && ! filter_var($data['email'], FILTER_VALIDATE_EMAIL))) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Enter a name and an email or phone.']);
        }
        $created = $db->table('crm_leads')->insert($data + [
            'company_id' => $companyId, 'status' => 'new', 'lead_source' => 'Website',
            'created_at' => (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s'),
        ]);
        if (! $created) {
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Enquiry could not be saved.']);
        }
        $leadId = (int) $db->insertID();
        (new CrmLeadWebhook())->send((int) $companyId, $leadId);

        return $this->response->setStatusCode(201)->setJSON(['id' => $leadId]);
    }
}
