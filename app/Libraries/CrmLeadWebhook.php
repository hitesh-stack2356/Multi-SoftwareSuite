<?php

namespace App\Libraries;

use Throwable;

class CrmLeadWebhook
{
    public function send(int $companyId, int $leadId): void
    {
        $url = (string) env('n8n.crmLeadWebhook', '');
        $token = (string) env('n8n.crmLeadToken', '');
        if ($companyId !== (int) env('n8n.crmCompanyId', 0) || $url === '' || $token === '') {
            return;
        }

        $parts = parse_url($url);
        $scheme = $parts['scheme'] ?? '';
        $host = $parts['host'] ?? '';
        $local = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
        if (! filter_var($url, FILTER_VALIDATE_URL) || isset($parts['user']) || isset($parts['pass'])
            || ($scheme !== 'https' && ! ($scheme === 'http' && $local))) {
            log_message('warning', 'CRM automation webhook URL is invalid.');
            return;
        }

        try {
            $response = service('curlrequest')->post($url, [
                'headers' => ['X-Portal-Webhook-Token' => $token],
                'json' => ['event' => 'crm.lead.created', 'company_id' => $companyId, 'lead_id' => $leadId],
                'allow_redirects' => false,
                'connect_timeout' => 1,
                'timeout' => 2,
                'http_errors' => false,
            ]);
            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                return;
            }
        } catch (Throwable) {
            // The lead is already committed. A workflow outage must not undo it.
        }
        log_message('warning', 'CRM automation could not deliver lead #{id}.', ['id' => $leadId]);
    }
}
