<?php

namespace App\Controllers\Setup;

use App\Controllers\Shared;
use App\Models\Setup\SetupModel;


use CodeIgniter\Exceptions\PageNotFoundException;
use App\Libraries\CompanyStatuses;
use App\Models\Mlm\MlmOperations;
use App\Libraries\SchoolSpreadsheet;

// Company ke status aur form setting.
class Settings extends Shared
{

    // Status ke naam aur rang dikhata hai.
    public function statusSettings()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $company = (new SetupModel())->companySettings((int) $account['company_id'], [
            'name', 'brand_name', 'brand_text_color', 'brand_marquee', 'brand_name_position', 'logo_type', 'status_settings',
        ]);
        if ($company === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $settings = CompanyStatuses::load($company['status_settings']);
        $group = $this->request->getGet('group');
        $key = $this->request->getGet('edit');
        $form = null;
        if (is_string($group) && isset($settings[$group]) && is_string($key)) {
            if ($key !== 'new' && ! isset($settings[$group][$key])) {
                throw PageNotFoundException::forPageNotFound();
            }
            $form = ['group' => $group, 'key' => $key, 'choice' => $settings[$group][$key]
                ?? ['label' => '', 'color' => '#214a8f', 'enabled' => true, 'base' => 'active']];
        }
        return view('mlm/setup/status_settings', compact('account', 'company', 'settings', 'form'));
    }

    // Status ki badli hui jaankari save karta hai.
    public function saveStatusSettings()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $back = redirect()->to(site_url('mlm/status-settings'))->withCookies();
        $model = new SetupModel();
        $row = $model->companySettings((int) $account['company_id'], ['status_settings']);
        if ($row === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $settings = CompanyStatuses::load($row['status_settings']);
        $group = $this->field('group');
        $key = $this->field('key');
        if (! isset($settings[$group]) || ($key !== 'new' && ! isset($settings[$group][$key]))) {
            throw PageNotFoundException::forPageNotFound();
        }
        $invalid = redirect()->to(site_url('mlm/status-settings') . '?' . http_build_query(['group' => $group, 'edit' => $key]))->withCookies();
        $name = $this->field('label');
        $color = $group === 'roles' ? '#6335b4' : $this->field('color');
        if ($name === '' || ! mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 40
            || ($group !== 'roles' && ! preg_match('/^#[a-fA-F0-9]{6}$/D', $color))) {
            return $invalid->with('mlm_error', $group === 'roles' ? 'Enter a valid role name.' : 'Enter a valid name and color.');
        }
        foreach ($settings[$group] as $existingKey => $choice) {
            if ($existingKey !== $key && mb_strtolower($choice['label']) === mb_strtolower($name)) {
                return $invalid->with('mlm_error', 'A status with that name already exists.');
            }
        }
        $key = $key === 'new' ? 'custom_' . bin2hex(random_bytes(8)) : $key;
        $availability = $this->field('availability');
        if ($group === 'records' && ! in_array($availability, ['yes', 'default', 'no'], true)) {
            return $invalid->with('mlm_error', 'Choose Yes, Default, or No.');
        }
        $isDefault = $group === 'records' ? $availability === 'default' : ($group === 'payments' && $this->field('default') === '1');
        $enabled = $group === 'records' ? $availability !== 'no' : $this->field('enabled') === '1';
        $choice = ['label' => $name, 'color' => $color, 'enabled' => $enabled, 'default' => $isDefault];
        if ($isDefault && ! $choice['enabled']) {
            return $invalid->with('mlm_error', 'Set Available in forms to Yes before making this status the default.');
        }
        if ($group === 'records' && str_starts_with($key, 'custom_')) {
            $base = $this->field('base');
            if (! in_array($base, ['active', 'inactive', 'completed'], true)) {
                return $invalid->with('mlm_error', 'Choose how the status should behave.');
            }
            $choice['base'] = $settings[$group][$key]['base'] ?? $base;
        }
        if ($isDefault) {
            foreach (array_keys($settings[$group]) as $existingKey) {
                $settings[$group][$existingKey]['default'] = false;
            }
        }
        $settings[$group][$key] = $choice;
        if (! array_filter(array_diff_key($settings['records'], ['cancelled' => true]), static fn ($choice) => $choice['enabled'])) {
            return $invalid->with('mlm_error', 'Keep at least one shared record status enabled.');
        }
        $updated = $model->saveStatusSettings((int) $account['company_id'], (string) ($row['status_settings'] ?? ''), $settings);
        return $updated ? $back->with('mlm_success', $group === 'roles' ? 'Company role saved.' : 'Status saved.')
            : $invalid->with('mlm_error', 'No changes saved. Refresh if settings were updated elsewhere.');
    }

    // Form me dikhne wale fields dikhata hai.
    public function formFields()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $company = (new SetupModel())->companySettings((int) $account['company_id'], [
            'name', 'brand_name', 'brand_text_color', 'brand_marquee', 'brand_name_position', 'logo_type', 'form_field_settings',
        ]);
        if ($company === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $sections = config('MlmModules')->sections;
        $module = $this->request->getGet('module') ?? 'master';
        $type = is_string($module) && isset($sections[$module])
            ? ($this->request->getGet('type') ?? array_key_first($sections[$module][1])) : null;
        if (! is_string($module) || ! is_string($type)) {
            throw PageNotFoundException::forPageNotFound();
        }
        [$label, $types, $fields] = $this->definition($module, $type);
        if ($module === 'lms' && $type === 'certificates') {
            $fields[] = ['Student photo', 'image', 'certificate_student_photo'];
        }
        $rules = $this->formRules($company, $module, $type);
        return view('mlm/setup/form_fields', compact('account', 'company', 'sections', 'module', 'type', 'fields', 'rules'));
    }

    // Form fields ki setting save karta hai.
    public function saveFormFields()
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $module = $this->field('module');
        $type = $this->field('type');
        [, , $fields] = $this->definition($module, $type);
        if ($module === 'lms' && $type === 'certificates') {
            $fields[] = ['Student photo', 'image', 'certificate_student_photo'];
        }
        $submitted = $this->request->getPost('fields');
        $rules = [];
        foreach ($fields as [, , $column]) {
            $choice = is_array($submitted) ? ($submitted[$column] ?? null) : null;
            if (in_array($choice, ['required', 'hidden'], true)) {
                $rules[$column] = $choice;
            }
        }
        $saved = (new SetupModel())->saveFormFieldRules((int) $account['company_id'], $module, $type, $rules);
        return redirect()->to(site_url('mlm/form-fields') . '?' . http_build_query(compact('module', 'type')))->withCookies()
            ->with($saved ? 'mlm_success' : 'mlm_error', $saved ? 'Form fields saved.' : 'Form fields could not be saved.');
    }
}
