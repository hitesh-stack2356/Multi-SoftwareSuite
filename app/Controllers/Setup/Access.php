<?php

namespace App\Controllers\Setup;

use App\Controllers\Mlm\Mlm;


use CodeIgniter\Exceptions\PageNotFoundException;

class Access extends Mlm
{
    public function manage()
    {
        $account = $this->admin();
        if ($account === null) {
            return $this->index();
        }

        $db = db_connect();
        $company = $db->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type, company_default_permissions')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $accounts = $this->demoAccounts($account)->select('id, email, demo_modules, delegated_permissions, disabled')
            ->orderBy('email')->get()->getResultArray();
        $edit = $this->request->getGet('edit');
        $selected = is_string($edit) && ctype_digit($edit) ? (array_column($accounts, null, 'id')[$edit] ?? null) : null;
        $modules = config('MlmModules')->demoNavigation();
        $defaultAccess = json_decode($company['company_default_permissions'] ?? '{}', true) ?: [];
        $selectedPermissions = $selected === null ? ($defaultAccess['permissions'] ?? []) : $this->delegatedPermissions($selected);

        $roles = $this->normalizedRoles($this->roleTable($account)->orderBy('name')->get()->getResultArray());
        return view('mlm/setup/access', compact('account', 'company', 'accounts', 'selected', 'modules', 'roles', 'selectedPermissions', 'defaultAccess'));
    }

    public function roles()
    {
        $account = $this->admin();
        if ($account === null) {
            return $this->index();
        }
        $company = db_connect()->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type, company_default_permissions')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $roles = $this->normalizedRoles($this->roleTable($account)->orderBy('name')->get()->getResultArray());
        $modules = config('MlmModules')->demoNavigation();
        $defaultAccess = json_decode($company['company_default_permissions'] ?? '{}', true) ?: [];
        return view('mlm/setup/roles', compact('account', 'company', 'roles', 'modules', 'defaultAccess'));
    }

    public function saveCompanyDefaults()
    {
        $account = $this->admin();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $modules = $this->selectedModules($this->request->getPost('modules'));
        $permissions = $this->postedPermissions($this->request->getPost('permissions'), $modules);
        foreach ($modules as $module) {
            if (! $this->hasViewPermission([$module => $permissions[$module] ?? []], [$module])) {
                $modules = array_values(array_diff($modules, [$module]));
                unset($permissions[$module]);
            }
        }
        $saved = db_connect()->table('companies')->where('id', $account['company_id'])->update([
            'company_default_permissions' => json_encode(['modules' => $modules, 'permissions' => $permissions], JSON_THROW_ON_ERROR),
        ]);
        $back = redirect()->to(site_url('mlm/roles'))->withCookies();
        return $saved
            ? $back->with('mlm_success', 'Default access for new logins saved under Roles.')
            : $back->with('mlm_error', 'Default access could not be saved.');
    }

    public function createRole()
    {
        $account = $this->admin();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $back = redirect()->to(site_url('mlm/roles'))->withCookies();
        $name = $this->field('name');
        $modules = $this->selectedModules($this->request->getPost('modules'));
        $permissions = $this->postedPermissions($this->request->getPost('permissions'), $modules);
        if ($name === '' || ! mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 80 || $modules === [] || ! $this->hasViewPermission($permissions, $modules)) {
            return $back->with('mlm_error', 'Role name, module, and at least one page view permission are required.');
        }
        $db = db_connect();
        $db->transStart();
        $db->table('portal_demo_roles')->insert([
            'company_id' => $account['company_id'], 'name' => $name,
            'modules' => json_encode($modules, JSON_THROW_ON_ERROR),
            'permissions' => json_encode($permissions, JSON_THROW_ON_ERROR),
        ]);
        return $db->transComplete()
            ? $back->with('mlm_success', 'Role created. Select it when setting up demo access.')
            : $back->with('mlm_error', 'Role could not be saved. Use a unique name.');
    }

    public function save()
    {
        $account = $this->admin();
        if ($account === null) {
            return $this->index()->withCookies();
        }

        $path = site_url('mlm/access');
        $id = $this->field('id');
        $action = $this->field('action');
        $accounts = $this->demoAccounts($account);
        $existing = ctype_digit($id) ? (clone $accounts)->where('id', $id)->get()->getRowArray() : null;
        if ($id !== '' && $existing === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $back = redirect()->to($id === '' ? $path . '?mode=add' : $path . '?edit=' . $id)->withCookies();
        if ($existing !== null && in_array($action, ['disable', 'enable'], true)) {
            if ((int) $existing['disabled'] === self::OWNER_REVOKED) {
                return $back->with('mlm_error', 'Only the platform owner can restore this login.');
            }
            $disabled = $action === 'disable';
            $updated = $accounts->where('id', $id)->where('disabled !=', self::OWNER_REVOKED)->update([
                'disabled' => $disabled,
                // Hinglish: disable karte waqt purane sessions bhi invalidate kar do.
                'password_hash' => $disabled ? password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT) : $existing['password_hash'],
            ]);
            return $updated
                ? $back->with('mlm_success', $disabled ? 'Demo access revoked. Set a new password before sharing this login again.' : 'Demo access enabled.')
                : $back->with('mlm_error', 'Demo access could not be updated.');
        }
        $selected = $this->selectedModules($this->request->getPost('modules'));
        $roleId = $this->field('role_id');
        $permissions = $this->postedPermissions($this->request->getPost('permissions'), $selected);
        if ($roleId !== '') {
            $role = ctype_digit($roleId) ? $this->roleTable($account)->where('id', $roleId)->get()->getRowArray() : null;
            if ($role === null) {
                return $back->with('mlm_error', 'Choose a role from your company.');
            }
            // Role selection pre-fills the editor; submitted tabs can still be tailored per login.
            if ($selected === [] && ! is_array($this->request->getPost('permissions'))) {
                $selected = $this->selectedModules(json_decode($role['modules'], true));
                $permissions = $this->rolePermissions($role, $selected);
            }
        }
        if ($selected === [] || ! $this->hasViewPermission($permissions, $selected)) {
            return $back->with('mlm_error', 'Select a module and at least one page to show.');
        }
        $password = $this->field('password', false);
        if (($existing === null || $password !== '') && ! $this->validPassword($password)) {
            return $back->with('mlm_error', 'Choose a password of at least 12 characters and at most 72 bytes.');
        }
        $changes = [
            'demo_modules' => json_encode($selected, JSON_THROW_ON_ERROR),
            'delegated_permissions' => json_encode($permissions, JSON_THROW_ON_ERROR),
        ];
        if ($password !== '') {
            $changes['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        if ($existing !== null) {
            $saved = $accounts->where('id', $id)->update($changes);
        } else {
            $email = strtolower($this->field('email'));
            $allAccounts = db_connect()->table('portal_accounts');
            if (strlen($email) > 190 || ! filter_var($email, FILTER_VALIDATE_EMAIL)
                || $allAccounts->where('email', $email)->countAllResults() > 0) {
                return $back->with('mlm_error', 'Use a valid email that has no portal account.');
            }
            $saved = $allAccounts->insert($changes + ['company_id' => $account['company_id'], 'email' => $email]);
        }
        return $saved
            ? redirect()->to($path)->withCookies()->with('mlm_success', 'Demo access saved.')
            : $back->with('mlm_error', 'The demo account could not be saved.');
    }

    public function preview(?string $module = null, ?string $page = null)
    {
        $account = $this->account(true);
        if ($account === null) {
            return $this->index();
        }
        if ($account['demo_modules'] === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $navigation = $this->delegatedNavigation($account);
        if ($navigation === []) {
            throw PageNotFoundException::forPageNotFound();
        }
        // Hinglish: sirf ek module mila ho to login ke baad uska pehla assigned page khol do.
        if ($module === null && count($navigation) === 1) {
            $onlyModule = array_key_first($navigation);
            $firstPage = (string) array_key_first($navigation[$onlyModule]);
            return redirect()->to(site_url('mlm/demo/' . rawurlencode($onlyModule) . '/' . rawurlencode($firstPage)))->withCookies();
        }
        if ($module !== null && ! isset($navigation[$module])) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($module !== null) {
            $pages = $navigation[$module];
            $page ??= array_key_first($pages);
            if (! isset($pages[$page])) {
                throw PageNotFoundException::forPageNotFound();
            }
            // Hinglish: delegated Website access ko sample preview nahi, real company website editor kholna hai.
            if ($module === 'School' && in_array($page, ['bus-routes', 'transport-assignments'], true)) {
                return redirect()->to(site_url('mlm/modules/school/' . $page))->withCookies();
            }
            if ($module === 'Website' && $page === 'websites') {
                return redirect()->to(site_url('mlm/websites'))->withCookies();
            }
        }
        $company = $account['company_id'] === null
            ? ['name' => 'Owner workspace', 'brand_name' => null, 'logo_type' => 'icon']
            : db_connect()->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type')
                ->where('id', $account['company_id'])->get()->getRowArray();
        $liveRecords = null;
        $liveFields = [];
        if ($module !== null && $page !== null && $page !== 'dashboard') {
            $modulesConfig = config('MlmModules');
            foreach ($modulesConfig->sections as $moduleSlug => [$moduleName, $types]) {
                if ($moduleName !== $module || ! isset($types[$page])) {
                    continue;
                }
                $table = $modulesConfig->recordTable($moduleSlug, $page);
                $db = db_connect();
                if ($db->tableExists($table)) {
                    $liveFields = [['title', 'Name'], ['record_status', 'Status']];
                    foreach (array_slice($types[$page], 1) as $fieldDefinition) {
                        [$label] = explode('|', $fieldDefinition, 2);
                        $column = $modulesConfig->fieldColumn($label);
                        if ($db->fieldExists($column, $table)) {
                            $liveFields[] = [$column, $label];
                        }
                    }
                    $liveRecords = $db->table($table)->select(implode(', ', array_column($liveFields, 0)))
                        ->where('company_id', $account['company_id'])->where('archived', 0)
                        ->orderBy('updated_at', 'DESC')->limit(500)->get()->getResultArray();
                }
                break;
            }
        }
        return view('mlm/setup/preview', compact('account', 'company', 'navigation', 'module', 'page', 'liveRecords', 'liveFields'));
    }

    private function demoAccounts(array $account)
    {
        return db_connect()->table('portal_accounts')->where('company_id', $account['company_id'])
            ->where('demo_modules IS NOT NULL', null, false);
    }

    private function roleTable(array $account)
    {
        return db_connect()->table('portal_demo_roles')->where('company_id', $account['company_id']);
    }

    private function selectedModules(mixed $submitted): array
    {
        $selected = is_array($submitted) ? array_filter($submitted, 'is_string') : [];
        return array_values(array_intersect(array_keys(config('MlmModules')->demoNavigation()), $selected));
    }

    private function postedPermissions(mixed $submitted, array $modules): array
    {
        $submitted = is_array($submitted) ? $submitted : [];
        $navigation = config('MlmModules')->demoNavigation();
        $permissions = [];
        foreach ($modules as $module) {
            foreach ($navigation[$module] ?? [] as $page => $_definition) {
                $actions = $submitted[$module][$page] ?? [];
                $view = ! empty($actions['view']);
                $permissions[$module][$page] = [
                    'view' => $view || ! empty($actions['add']) || ! empty($actions['edit']) || ! empty($actions['delete']),
                    'add' => ! empty($actions['add']),
                    'edit' => ! empty($actions['edit']),
                    'delete' => ! empty($actions['delete']),
                ];
            }
        }
        return $permissions;
    }

    private function hasViewPermission(array $permissions, array $modules): bool
    {
        foreach ($modules as $module) {
            foreach ($permissions[$module] ?? [] as $pagePermissions) {
                if (! empty($pagePermissions['view'])) {
                    return true;
                }
            }
        }
        return false;
    }

    private function rolePermissions(array $role, array $modules): array
    {
        $saved = json_decode((string) ($role['permissions'] ?? ''), true);
        if (is_array($saved)) {
            return $this->postedPermissions($saved, $modules);
        }
        // Legacy roles had module-only grants, so retain their previous full access.
        $all = [];
        foreach ($modules as $module) {
            foreach (config('MlmModules')->demoNavigation()[$module] ?? [] as $page => $_definition) {
                $all[$module][$page] = ['view' => true, 'add' => true, 'edit' => true, 'delete' => true];
            }
        }
        return $all;
    }

    private function normalizedRoles(array $roles): array
    {
        foreach ($roles as &$role) {
            $role['module_list'] = $this->selectedModules(json_decode($role['modules'] ?? '', true));
            $role['permission_map'] = $this->rolePermissions($role, $role['module_list']);
        }
        unset($role);
        return $roles;
    }

    private function admin(): ?array
    {
        $account = $this->account();
        if ($account !== null && ($account['company_id'] === null || $account['member_id'] !== null)) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $account;
    }
}
