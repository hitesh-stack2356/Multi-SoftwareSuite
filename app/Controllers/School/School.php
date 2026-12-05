<?php

namespace App\Controllers\School;

use App\Controllers\ModuleTab;


use CodeIgniter\Exceptions\PageNotFoundException;
use App\Libraries\CompanyStatuses;
use App\Models\Mlm\MlmOperations;
use App\Libraries\SchoolSpreadsheet;

// School ke khaas pages aur student lists.
class School extends ModuleTab
{
    protected string $moduleName = 'school';

    // School tab ki setting dikhata aur save karta hai.
    public function schoolSettings()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $company = $this->documentCompany($account);
        $registers = array_map(static fn ($page) => $page[0], \Config\MlmModules::SCHOOL_SHARED_PAGES)
            + array_map(static fn ($page) => $page[0], config('MlmModules')->sections['school'][1]);
        $disabled = $this->schoolDisabledActions($account);
        if (strtolower($this->request->getMethod()) === 'post') {
            $posted = $this->request->getPost('disabled');
            $posted = is_array($posted) ? $posted : [];
            $disabled = [];
            foreach ($registers as $key => $_) {
                foreach (['edit', 'delete'] as $action) {
                    if (is_array($posted[$key] ?? null) && ($posted[$key][$action] ?? null) === '1') {
                        $disabled[$key][$action] = true;
                    }
                }
            }
            $saved = db_connect()->table('companies')->where('id', $account['company_id'])
                ->update(['school_action_settings' => json_encode($disabled, JSON_THROW_ON_ERROR)]);
            return redirect()->to(site_url('mlm/school/settings'))->withCookies()
                ->with($saved ? 'mlm_success' : 'mlm_error', $saved ? 'School action settings saved.' : 'School settings could not be saved.');
        }
        return view('mlm/school/settings', compact('account', 'company', 'registers', 'disabled'));
    }

    // School ki list ko CSV file me download karta hai.
    public function schoolExports(?string $register = null)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }

        $company = $this->documentCompany($account);
        $schoolName = ($company['certificate_issuer'] ?? '') ?: (($company['brand_name'] ?? '') ?: $company['name']);
        $registers = \Config\MlmModules::SCHOOL_SHARED_PAGES;
        foreach (config('MlmModules')->sections['school'][1] as $key => [$label]) {
            $registers[$key] = [$label, 'school', $key];
        }
        $registers['fee-balances'] = ['Fee balances', null, null];
        $registers['results'] = ['Exam results', null, null];
        $registers['marks'] = ['Subject marks', null, null];
        $registers['documents'] = ['Student document register', null, null];
        if ($register === null) {
            return view('mlm/school/exports', compact('account', 'company', 'schoolName', 'registers'));
        }
        if ($register !== 'all' && !isset($registers[$register])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $csv = fopen('php://temp', 'w+');
        fwrite($csv, "\xEF\xBB\xBF");
        if ($register === 'all') {
            $this->writeSchoolCsvRow($csv, ['School', 'Register', 'Record ID', 'Field', 'Value']);
            foreach ($registers as $key => [$label]) {
                [$headings, $rows] = $this->schoolExportData($account, $key, $registers[$key]);
                foreach ($rows as $row) {
                    foreach (array_slice($headings, 1, null, true) as $index => $heading) {
                        $this->writeSchoolCsvRow($csv, [$schoolName, $label, $row[0], $heading, $row[$index]]);
                    }
                }
            }
        } else {
            [$headings, $rows] = $this->schoolExportData($account, $register, $registers[$register]);
            $this->writeSchoolCsvRow($csv, ['School', ...$headings]);
            foreach ($rows as $row) {
                $this->writeSchoolCsvRow($csv, [$schoolName, ...$row]);
            }
        }
        rewind($csv);
        $body = stream_get_contents($csv);
        fclose($csv);

        return $this->response->setContentType('text/csv', 'UTF-8')
            ->setHeader('Cache-Control', 'no-store')->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', 'attachment; filename="school-' . $register . '.csv"')->setBody($body);
    }

    // School ke khaas record page dikhata hai.
    public function schoolRecords(string $page)
    {
        if ($page === 'certificates') {
            return redirect()->to(site_url('mlm/school/certificates/generate'));
        }
        $definition = \Config\MlmModules::SCHOOL_SHARED_PAGES[$page] ?? null;
        if ($definition === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->schoolPage = $page;
        [, $module, $type] = $definition;
        try {
            return strtolower($this->request->getMethod()) === 'post'
                ? $this->save($module, $type)
                : $this->records($module, $type);
        } finally {
            $this->schoolPage = null;
        }
    }
}
