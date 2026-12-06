<?php
// Hinglish controller guide: company admin ke business screens, settings, reports aur exports handle karta hai.

namespace App\Controllers\Mlm;

use App\Models\Mlm\MlmOperations;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

class MlmBusiness extends Mlm
{
    private const REPORTS = ['products', 'orders', 'earnings', 'payouts', 'activity'];
    private const ADMIN = [
        'overview' => 'MLM dashboard', 'accounts' => 'Member logins', 'placement' => 'Binary placement',
        'products' => 'Products', 'orders' => 'Orders', 'earnings' => 'Commission',
        'payouts' => 'Payouts', 'settings' => 'Company settings', 'activity' => 'Activity report',
    ];
    private const MEMBER = [
        'overview' => 'My dashboard', 'team' => 'My team', 'orders' => 'My sales',
        'earnings' => 'My earnings', 'payouts' => 'My payouts',
    ];

    public function home()
    {
        $account = $this->businessAccount();
        if ($account === null) {
            return $this->index();
        }
        if ($account['member_id'] !== null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $company = db_connect()->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type')
            ->where('id', $account['company_id'])->get()->getRowArray();
        return view('mlm/mlm/home/module_home', compact('account', 'company'));
    }

    public function setupCompany()
    {
        return $this->page('settings', 'Setup', 'company');
    }

    public function setupMemberLogins()
    {
        return $this->page('accounts', 'Setup', 'users');
    }

    public function page(string $screen, ?string $navModule = null, ?string $navScreen = null)
    {
        $account = $this->businessAccount();
        if ($account === null) {
            return $this->index();
        }

        $admin = $account['member_id'] === null;
        $companySection = 'branding';
        if ($navModule === 'Setup' && $screen === 'settings') {
            $requestedSection = $this->request->getGet('section');
            $companySection = is_string($requestedSection) && in_array($requestedSection, ['branding', 'commission', 'certificate'], true)
                ? $requestedSection : 'branding';
        }
        $menu = $admin ? self::ADMIN : self::MEMBER;
        if (! isset($menu[$screen])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $business = new MlmOperations(db_connect(), $account);
        $setupAccounts = $navModule === 'Setup' && $screen === 'accounts';
        $accountRecords = $this->request->getGet('records');
        $accountRecords = $setupAccounts && in_array($accountRecords, ['bin', 'all'], true) ? $accountRecords : 'current';
        $filters = $this->reportFilters();
        $edit = $this->request->getGet('edit');
        $editing = null;
        $productDetail = null;
        $view = $this->request->getGet('view');
        if ($admin && $screen === 'products' && is_string($view) && ctype_digit($view)) {
            $productDetail = $business->editableRecord('products', $view);
            if ($productDetail === null) {
                throw PageNotFoundException::forPageNotFound();
            }
        }
        if ($admin && is_string($edit) && ctype_digit($edit) && ($setupAccounts || in_array($screen, ['products', 'orders'], true))) {
            $editing = $setupAccounts ? $business->setupLogin($edit) : $business->editableRecord($screen, $edit);
            if ($editing === null) {
                throw PageNotFoundException::forPageNotFound();
            }
        }

        $headings = $admin && in_array($screen, self::REPORTS, true) ? $business->reportHeadings($screen) : [];
        return view('mlm/shared/business', compact('screen', 'account', 'admin', 'menu', 'filters', 'editing', 'productDetail', 'headings', 'navModule', 'navScreen', 'setupAccounts', 'accountRecords', 'companySection') + $business->data($screen, $filters, $setupAccounts, $accountRecords));
    }

    public function saveSetupCompany()
    {
        return $this->save('settings', 'mlm/setup/company');
    }

    public function saveSetupMemberLogins()
    {
        return $this->save('accounts', 'mlm/setup/member-logins');
    }

    public function save(string $screen, ?string $redirectPath = null)
    {
        $account = $this->businessAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }

        $admin = $account['member_id'] === null;
        $allowed = $admin
            ? ['accounts', 'placement', 'products', 'orders', 'payouts', 'settings']
            : ['payouts'];
        if (! in_array($screen, $allowed, true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $redirectPath ??= 'mlm/business/' . $screen;
        $input = $this->request->getPost();
        $setupCompany = $redirectPath === 'mlm/setup/company';
        $companySection = $setupCompany && in_array($input['settings_section'] ?? '', ['branding', 'commission', 'certificate'], true)
            ? $input['settings_section'] : 'branding';
        $editorAction = $input['action'] ?? 'create';
        $setupAccounts = $redirectPath === 'mlm/setup/member-logins';
        $accountRecords = $setupAccounts && in_array($input['records'] ?? '', ['bin', 'all'], true) ? $input['records'] : 'current';
        $productBin = $screen === 'products' && ($input['action'] ?? '') === 'delete' && ($input['status'] ?? '') === 'archived';
        $backUrl = site_url($redirectPath) . ($productBin
            ? '?status=archived'
            : ($setupAccounts && $accountRecords !== 'current'
            ? '?records=' . rawurlencode($accountRecords)
            : ($setupCompany ? '?section=' . rawurlencode($companySection) : '')));
        $back = redirect()->to($backUrl)->withCookies();
        $editorId = $input[$screen === 'products' ? 'product' : 'order'] ?? '';
        $editorQuery = match (true) {
            $setupCompany => '?section=' . rawurlencode($companySection) . '&mode=edit',
            $setupAccounts && $editorAction === 'edit_login' && isset($input['login_id']) && ctype_digit((string) $input['login_id']) => ($accountRecords === 'current' ? '?edit=' : '?records=' . rawurlencode($accountRecords) . '&edit=') . rawurlencode((string) $input['login_id']),
            $setupAccounts => '',
            in_array($screen, ['accounts', 'placement'], true) => '?mode=add',
            in_array($screen, ['products', 'orders'], true) && $editorAction === 'create' => '?mode=add',
            in_array($screen, ['products', 'orders'], true) && $editorAction === 'edit'
                && is_string($editorId) && ctype_digit($editorId) => '?edit=' . $editorId,
            default => '',
        };
        $invalid = $editorQuery === '' ? $back : redirect()->to(site_url($redirectPath) . $editorQuery)->withCookies();
        if ($screen === 'accounts' && (! $setupAccounts && ! $this->validPassword($this->field('password', false))
            || $setupAccounts && $editorAction === 'edit_login' && $this->field('password', false) !== '' && ! $this->validPassword($this->field('password', false)))) {
            return $invalid->with('mlm_error', 'Use at least 12 characters and at most 72 bytes.');
        }

        try {
            $logo = $this->request->getFile('logo');
            if ($screen === 'settings' && $logo !== null && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
                if (! $logo->isValid() || $logo->getSize() > 512 * 1024) {
                    throw new DomainException('The logo must be a PNG, JPEG or WebP image under 512 KB.');
                }
                $image = @getimagesize($logo->getTempName());
                if ($image === false || ! in_array($image['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)
                    || $image[0] > 1600 || $image[1] > 1600) {
                    throw new DomainException('Choose a PNG, JPEG or WebP logo up to 1600 × 1600 pixels.');
                }
                $input['logo_upload'] = ['logo' => file_get_contents($logo->getTempName()), 'logo_type' => $image['mime']];
            } else {
                unset($input['logo_upload']);
            }

            unset($input['certificate_image_changes']);
            if ($screen === 'settings') {
                foreach (MlmOperations::CERTIFICATE_IMAGES as $key => $label) {
                    $file = $this->request->getFile('certificate_default_' . $key);
                    if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                        $removeBackground = ($input['certificate_default_remove_bg_' . $key] ?? '') === '1';
                        $input['certificate_image_changes'][$key] = base64_encode(\App\Libraries\WebpImage::upload($file, 512 * 1024, 1600, null, $removeBackground));
                    } elseif (($input['remove_certificate_default_' . $key] ?? '') === '1') {
                        $input['certificate_image_changes'][$key] = null;
                    }
                }
                $template = $this->request->getFile('certificate_theme_upload');
                if ($template !== null && $template->getError() !== UPLOAD_ERR_NO_FILE) {
                    $input['certificate_theme_upload'] = base64_encode(\App\Libraries\WebpImage::upload($template, 8 * 1024 * 1024, 6000));
                } else {
                    unset($input['certificate_theme_upload']);
                }
            }
            $business = new MlmOperations(db_connect(), $account);
            $message = $setupAccounts ? $business->saveSetupLogin($input) : $business->save($screen, $input);
        } catch (DomainException $error) {
            return $invalid->with('mlm_error', $error->getMessage());
        }

        return $back->with('mlm_success', $message);
    }

    public function logo()
    {
        // Assigned logins need the same company logo as the regular workspace header.
        $account = $this->account(true);
        if ($account === null || $account['company_id'] === null) {
            return $this->index();
        }
        $logo = db_connect()->table('companies')->select('logo, logo_type')
            ->where('id', $account['company_id'])->get()->getRowArray();
        if ($logo === null || $logo['logo'] === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->setHeader('Content-Type', $logo['logo_type'])
            ->setHeader('X-Content-Type-Options', 'nosniff')->setBody($logo['logo']);
    }

    public function exportOptions(string $screen, string $format)
    {
        $account = $this->businessAccount();
        if ($account === null) {
            return $this->index();
        }
        if ($account['member_id'] !== null || ! in_array($screen, self::REPORTS, true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $company = db_connect()->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, brand_color, logo_type')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $filters = $this->reportFilters();
        $label = self::ADMIN[$screen];
        $headings = (new MlmOperations(db_connect(), $account))->reportHeadings($screen);
        return view('mlm/shared/export_options', compact('screen', 'account', 'company', 'filters', 'label', 'format', 'headings'));
    }

    public function report(string $screen, string $format = 'csv')
    {
        $account = $this->businessAccount();
        if ($account === null) {
            return $this->index();
        }
        if ($account['member_id'] !== null || ! in_array($screen, self::REPORTS, true)
            || ! in_array($format, ['csv', 'pdf'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $business = new MlmOperations(db_connect(), $account);
        $fromPost = strtolower($this->request->getMethod()) === 'post';
        $input = $fromPost ? $this->request->getPost() : $this->request->getGet();
        $filters = $this->reportFilters($fromPost);
        $headings = $business->reportHeadings($screen);
        $selection = $input['columns'] ?? null;
        $chooseColumns = $selection !== null || ($input['choose_columns'] ?? null) === '1';
        $selected = $chooseColumns ? array_filter(array_keys($headings), static fn ($index) =>
            is_array($selection) && in_array((string) $index, $selection, true)) : array_keys($headings);
        $inline = ($input['inline_export'] ?? null) === '1';
        $optionsPath = 'mlm/business/' . $screen . ($inline ? '' : ($format === 'pdf' ? '/pdf' : '/csv/options'));
        $back = redirect()->to(site_url($optionsPath) . '?' . http_build_query(array_filter($filters)))->withCookies();
        if ($selected === []) {
            return $back->with('mlm_error', 'Select at least one column to download.');
        }
        $orderIds = [];
        if ($screen === 'orders' && ($input['order_scope'] ?? null) === 'selected') {
            $requested = $input['order_ids'] ?? [];
            $orderIds = is_array($requested) ? array_values(array_unique(array_filter($requested, static fn ($id) =>
                is_string($id) && preg_match('/^[1-9][0-9]{0,9}$/D', $id)))) : [];
            if ($orderIds === [] || count($orderIds) > 200) {
                return $back->with('mlm_error', 'Select between 1 and 200 orders to download.');
            }
        }
        $selectedKeys = array_flip($selected);
        $headings = array_intersect_key($headings, $selectedKeys);
        $rows = (static function () use ($business, $screen, $filters, $selectedKeys, $orderIds) {
            foreach ($business->reportRows($screen, $filters, $orderIds) as $row) {
                yield array_values(array_intersect_key(array_values($row), $selectedKeys));
            }
        })();
        if ($format === 'pdf') {
            $company = db_connect()->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type')
                ->where('id', $account['company_id'])->get()->getRowArray();
            $choice = $this->request->getPost('include_logo');
            if (! in_array($choice, ['yes', 'no'], true)) {
                return $back->with('mlm_error', 'Choose whether to add a logo.');
            }
            $company['logo'] = null;
            if ($choice === 'yes') {
                $logo = $this->request->getFile('logo');
                $image = $logo !== null && $logo->isValid() && $logo->getSize() <= 512 * 1024
                    ? @getimagesize($logo->getTempName()) : false;
                if ($image === false || ! in_array($image['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)
                    || $image[0] > 1600 || $image[1] > 1600) {
                    return $back->with('mlm_error', 'Choose a PNG, JPEG or WebP logo up to 512 KB and 1600 × 1600 pixels.');
                }
                $company['logo'] = file_get_contents($logo->getTempName());
            }
            $watermark = $this->request->getPost('watermark');
            $watermark = is_string($watermark) && mb_check_encoding($watermark, 'UTF-8') ? mb_substr(trim($watermark), 0, 60) : '';
            try {
                $body = (new \App\Libraries\MlmReportPdf())->generate(
                    self::ADMIN[$screen], $company, $watermark, $headings, $rows
                );
            } catch (DomainException $error) {
                log_message('error', $error->getMessage());
                return $back->with('mlm_error', $error->getMessage());
            } catch (\Throwable $error) {
                log_message('error', $error->getMessage());
                return $back->with('mlm_error', 'An unexpected error interrupted PDF generation. Contact your administrator or download CSV.');
            }
            return $this->response->setContentType('application/pdf')->setHeader('Cache-Control', 'no-store')
                ->setHeader(csrf_header(), csrf_hash())
                ->setHeader('Content-Disposition', 'attachment; filename="mlm-' . $screen . '.pdf"')->setBody($body);
        }
        $csv = fopen('php://temp', 'w+');
        fputcsv($csv, $headings, escape: '');
        foreach ($rows as $row) {
            // Prevent names and payment references from being evaluated as spreadsheet formulas.
            $safe = array_map(static function ($value) {
                return is_string($value) && preg_match('/^[\s]*[=+@-]|^[\t\r\n]/', $value)
                    ? "'" . $value : $value;
            }, $row);
            fputcsv($csv, $safe, escape: '');
        }
        rewind($csv);
        $body = stream_get_contents($csv);
        fclose($csv);

        return $this->response
            ->setContentType('text/csv', 'UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="mlm-' . $screen . '.csv"')
            ->setBody($body);
    }

    private function reportFilters(bool $fromPost = false): array
    {
        $filters = [];
        foreach (['q', 'status', 'from', 'to'] as $key) {
            $value = $fromPost ? $this->request->getPost($key) : $this->request->getGet($key);
            $filters[$key] = is_string($value) && mb_check_encoding($value, 'UTF-8') ? mb_substr(trim($value), 0, 120) : '';
        }
        return $filters;
    }

    private function businessAccount(): ?array
    {
        $account = $this->account();
        if ($account !== null && $account['company_id'] === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $account;
    }
}
