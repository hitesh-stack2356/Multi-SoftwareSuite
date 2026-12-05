<?php
// Hinglish controller guide: ye controller login, logout, dashboard aur company/member
// management ke main request flows handle karta hai. Views sirf display karti hain;
// authentication aur redirect decisions yahin liye jaate hain.

namespace App\Controllers\Mlm;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class Mlm extends BaseController
{
    // Hinglish: revoked owner/member access ke liye common internal status code.
    protected const OWNER_REVOKED = 2;
    protected $helpers = ['url', 'form'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')->setHeader('Expires', '0');
    }

    public function index()
    {
        // Hinglish: logged-in account ko uske landing page par bhejta hai; bina login login page par.
        $account = $this->account(true);

        return redirect()->to(site_url($account === null ? 'mlm/login' : $this->landingPage($account)));
    }

    public function login()
    {
        // Hinglish: already logged-in user ko wapas dashboard bhejkar login form avoid karta hai.
        $loginPreview = $this->request->getGet('preview') === '1';
        if ($this->account(true) !== null && ! $loginPreview) {
            return $this->index();
        }

        $loginBrand = null;
        $companyId = $this->request->getGet('company');
        if (is_string($companyId) && ctype_digit($companyId)) {
            $company = db_connect()->table('companies')->select('brand_name, brand_text_color, logo, logo_type')
                ->where('id', $companyId)->get()->getRowArray();
            if ($company !== null) {
                $imageType = in_array($company['logo_type'], ['image/png', 'image/jpeg', 'image/webp'], true)
                    ? $company['logo_type'] : null;
                $loginBrand = [
                    'name' => str_replace(chr(92), '', trim((string) ($company['brand_name'] ?? ''))),
                    'text_color' => preg_match('/^#[a-fA-F0-9]{6}$/D', (string) ($company['brand_text_color'] ?? ''))
                        ? $company['brand_text_color'] : '#293348',
                    'logo' => $imageType !== null && $company['logo'] !== null
                        ? 'data:' . $imageType . ';base64,' . base64_encode($company['logo']) : null,
                    'company_id' => (int) $companyId,
                ];
            }
        }

        return view('mlm/mlm/portal/workspace', ['screen' => 'login', 'loginBrand' => $loginBrand, 'loginPreview' => $loginPreview]);
    }

    public function authenticate()
    {
        // Hinglish: email/password validate, rate-limit check aur session establish karta hai.
        $loginCompany = $this->field('company', false);
        $loginContext = ctype_digit($loginCompany) ? '?company=' . rawurlencode($loginCompany) : '';
        $retry = redirect()->to(site_url('mlm/login') . $loginContext)->withCookies();
        $email = strtolower($this->field('email'));
        $password = $this->field('password', false);

        if (! service('throttler')->check('mlm-login-' . hash('sha256', $this->request->getIPAddress()), 12, MINUTE)) {
            return $retry->with('mlm_error', 'Too many attempts. Try again in a minute.');
        }

        $account = db_connect()->table('portal_accounts')->where('email', $email)->get()->getRowArray();
        $hash = $account['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        if (! password_verify($password, $hash) || $account === null || $account['disabled']) {
            return $retry->with('mlm_error', 'Email or password is incorrect.');
        }

        session()->regenerate(true);
        session()->set([
            'mlm_account_id' => $account['id'],
            'mlm_password_version' => hash('sha256', $account['password_hash']),
        ]);

        return redirect()->to(site_url($this->landingPage($account)))->withCookies();
    }

    public function logout()
    {
        // Hinglish: session credentials remove karke secure logout karta hai.
        session()->remove(['mlm_account_id', 'mlm_password_version']);
        session()->regenerate(true);

        return redirect()->to(site_url('mlm/login'))->withCookies();
    }

    public function guide()
    {
        // Hinglish: software ke bilingual guide/workflow pages render karta hai.
        $account = $this->account(true);
        if ($account === null) {
            return $this->index();
        }
        $demo = $account['demo_modules'] !== null;
        $company = $account['company_id'] === null ? ['name' => 'Owner workspace', 'brand_name' => null]
            : db_connect()->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type')
                ->where('id', $account['company_id'])->get()->getRowArray();
        $config = config('MlmModules');
        $navigation = $config->navigation();
        if ($demo) {
            $navigation = $this->delegatedNavigation($account);
        } elseif ($account['member_id'] !== null) {
            $navigation = ['Member' => ['overview' => ['My dashboard', 'mlm/business/overview']]];
        } elseif ($account['company_id'] === null) {
            $navigation = ['Owner' => ['companies' => ['Companies', 'mlm/companies']]];
        }
        return view('mlm/guide/software', compact('account', 'company', 'demo', 'navigation'));
    }

    public function profile()
    {
        // Hinglish: current user ka profile/settings page kholta hai.
        $account = $this->account();
        if ($account === null) {
            return $this->index();
        }
        $company = $account['company_id'] === null ? ['name' => 'Owner workspace', 'brand_name' => null]
            : db_connect()->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type')
                ->where('id', $account['company_id'])->get()->getRowArray();
        return view('mlm/mlm/account/profile', compact('account', 'company'));
    }

    public function changePassword()
    {
        // Hinglish: current account ka password validate karke securely update karta hai.
        $account = $this->account();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $back = redirect()->to(site_url('mlm/profile'))->withCookies();
        $password = $this->field('new_password', false);
        if (! $this->validPassword($password) || $password !== $this->field('confirm_password', false)) {
            return $back->with('mlm_error', 'Enter matching new passwords of at least 12 characters and at most 72 bytes.');
        }
        if (! service('throttler')->check('profile-password-' . $account['id'], 8, MINUTE)) {
            return $back->with('mlm_error', 'Too many attempts. Try again in a minute.');
        }
        $db = db_connect();
        $row = $db->table('portal_accounts')->select('password_hash')->where('id', $account['id'])->get()->getRowArray();
        if ($row === null || ! hash_equals(hash('sha256', $row['password_hash']), session()->get('mlm_password_version'))) {
            return $back->with('mlm_error', 'Your session has changed. Sign in again and retry.');
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        if (! $db->table('portal_accounts')->where(['id' => $account['id'], 'disabled' => 0, 'password_hash' => $row['password_hash']])
            ->update(['password_hash' => $hash]) || $db->affectedRows() !== 1) {
            return $back->with('mlm_error', 'Password could not be changed. Sign in again and retry.');
        }
        session()->regenerate(true);
        session()->set('mlm_password_version', hash('sha256', $hash));
        return $back->with('mlm_success', 'Password changed. Other sessions have been signed out.');
    }

    public function companies(?string $companyId = null)
    {
        // Hinglish: platform owner ke liye company list aur selected company detail manage karta hai.
        $account = $this->authorizedAccount(true);
        if ($account === null) {
            return $this->index();
        }

        $db = db_connect();
        $memberCounts = $db->table('mlm_members')->select('company_id, COUNT(*) AS member_count')
            ->groupBy('company_id')->getCompiledSelect();
        $directory = $db->table('companies c')
            ->select('c.id, c.name, a.email, totals.member_count')
            ->join('portal_accounts a', 'a.company_id = c.id AND a.member_id IS NULL AND a.demo_modules IS NULL')
            ->join("($memberCounts) totals", 'totals.company_id = c.id', 'left', false);
        $screen = 'companies';
        if ($companyId !== null) {
            $record = $directory->where('c.id', $companyId)->get()->getRowArray();
            if ($record === null) {
                throw PageNotFoundException::forPageNotFound();
            }

            $companyLogins = $db->table('portal_accounts')->select('id, email, member_id, disabled, demo_modules IS NOT NULL AS is_demo', false)
                ->where('company_id', $companyId)->orderBy('email')->get()->getResultArray();
            return view('mlm/mlm/portal/workspace', compact('screen', 'record', 'account', 'companyLogins'));
        }

        $companies = $directory->orderBy('c.name')->get()->getResultArray();

        return view('mlm/mlm/portal/workspace', compact('screen', 'companies', 'account'));
    }

    public function resetCompanyPassword(string $companyId)
    {
        // Hinglish: selected company admin ke liye temporary/reset password workflow handle karta hai.
        if ($this->authorizedAccount(true) === null) {
            return $this->index()->withCookies();
        }

        $accounts = db_connect()->table('portal_accounts');
        $admin = $accounts->where('company_id', $companyId)->where('member_id', null)->where('demo_modules', null)->get()->getRowArray();
        if ($admin === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $back = redirect()->to(site_url('mlm/companies/' . $companyId))->withCookies();
        $password = $this->field('password', false);
        if (! $this->validPassword($password)) {
            return $back->with('mlm_error', 'Use a password of at least 12 characters and at most 72 bytes.');
        }

        $updated = $accounts->where('id', $admin['id'])->update([
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return $updated
            ? $back->with('mlm_success', 'Admin password updated. Share the new password with your client securely.')
            : $back->with('mlm_error', 'Password could not be updated.');
    }

    public function changeLoginAccess(string $companyId, string $loginId)
    {
        // Hinglish: company login ko enable/disable karke access control maintain karta hai.
        if ($this->authorizedAccount(true) === null) {
            return $this->index()->withCookies();
        }
        $scope = ['company_id' => $companyId, 'id' => $loginId];
        $accounts = db_connect()->table('portal_accounts');
        if ($accounts->where($scope)->countAllResults() === 0) {
            throw PageNotFoundException::forPageNotFound();
        }
        $back = redirect()->to(site_url('mlm/companies/' . $companyId) . '#company-logins')->withCookies();
        $action = $this->field('action');
        $restore = $action === 'restore';
        $password = $this->field('password', false);
        if ((! $restore && $action !== 'revoke') || ($restore && ! $this->validPassword($password))) {
            return $back->with('mlm_error', 'To restore access, enter a new password of at least 12 characters and at most 72 bytes.');
        }
        $updated = $accounts->where($scope)->update([
            'disabled' => $restore ? 0 : self::OWNER_REVOKED,
            'password_hash' => password_hash($restore ? $password : bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
        ]);
        return $updated
            ? $back->with('mlm_success', $restore ? 'Login restored with a new password.' : 'Login revoked and existing sessions invalidated.')
            : $back->with('mlm_error', 'Login access could not be updated.');
    }

    public function updateCompany(string $id)
    {
        // Hinglish: company name, branding aur settings form save karta hai.
        if ($this->authorizedAccount(true) === null) {
            return $this->index()->withCookies();
        }
        $db = db_connect();
        $companies = $db->table('companies');
        if ($companies->where('id', $id)->countAllResults() === 0) {
            throw PageNotFoundException::forPageNotFound();
        }
        $back = redirect()->to(site_url('mlm/companies/' . $id))->withCookies();
        $name = $this->field('name');
        if ($name === '' || ! mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 120) {
            return $back->with('mlm_error', 'Enter a valid company name.');
        }
        return $companies->where('id', $id)->update(['name' => $name])
            ? $back->with('mlm_success', 'Company name updated.')
            : $back->with('mlm_error', 'Company name could not be updated.');
    }

    public function updateMember(string $id)
    {
        // Hinglish: member profile/role details validate karke update karta hai.
        $account = $this->authorizedAccount(false);
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $db = db_connect();
        $scope = ['id' => $id, 'company_id' => $account['company_id']];
        $members = $db->table('mlm_members');
        if ($members->where($scope)->countAllResults() === 0) {
            throw PageNotFoundException::forPageNotFound();
        }
        $back = redirect()->to(site_url('mlm/members/' . $id))->withCookies();
        $name = $this->field('name');
        if ($name === '' || ! mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 120) {
            return $back->with('mlm_error', 'Enter a valid member name.');
        }
        return $members->where($scope)->update(['name' => $name])
            ? $back->with('mlm_success', 'Member name updated.')
            : $back->with('mlm_error', 'Member name could not be updated.');
    }

    public function createCompany()
    {
        // Hinglish: nayi company aur uska initial admin account create karta hai.
        if ($this->authorizedAccount(true) === null) {
            return $this->index()->withCookies();
        }

        $back = redirect()->to(site_url('mlm/companies'))->withCookies();
        $name = $this->field('name');
        $email = strtolower($this->field('email'));
        $password = $this->field('password', false);
        if (! $this->validContact($name, $email) || ! $this->validPassword($password)) {
            return $back->with('mlm_error', 'Enter a valid name and email. Use a password of at least 12 characters and at most 72 bytes.');
        }

        $db = db_connect();
        $accounts = $db->table('portal_accounts');
        if ($accounts->where('email', $email)->countAllResults() > 0) {
            return $back->with('mlm_error', 'This email already has an MLM login.');
        }

        $db->transStart();
        $db->table('companies')->insert(['name' => $name]);
        if ($db->transStatus()) {
            $accounts->insert([
                'company_id' => $db->insertID(),
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        }

        return $db->transComplete()
            ? $back->with('mlm_success', 'Company and admin login created.')
            : $back->with('mlm_error', 'Company could not be created. Check the email and try again.');
    }

    public function members(string $screen = 'members', ?string $memberId = null)
    {
        // Hinglish: member list, detail aur access screens ko route karta hai.
        $account = $this->authorizedAccount(false);
        if ($account === null) {
            return $this->index();
        }

        $db = db_connect();
        $company = $db->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $members = $db->table('mlm_members m')->select('m.id, m.name, m.email, m.sponsor_id, s.name AS sponsor_name')
            ->join('mlm_members s', 's.id = m.sponsor_id AND s.company_id = m.company_id', 'left')
            ->where('m.company_id', $account['company_id'])->orderBy('m.name')->orderBy('m.id')
            ->get()->getResultArray();

        $referrals = [];
        foreach ($members as $member) {
            if ($member['sponsor_id'] !== null) {
                $referrals[$member['sponsor_id']][] = $member['name'];
            }
        }

        if ($memberId !== null) {
            $byId = array_column($members, null, 'id');
            $record = $byId[$memberId] ?? null;
            if ($record === null) {
                throw PageNotFoundException::forPageNotFound();
            }

            $sponsors = [];
            $current = $record;
            while ($current['sponsor_id'] !== null && ! isset($sponsors[$current['sponsor_id']])) {
                $current = $byId[$current['sponsor_id']];
                $sponsors[$current['id']] = $current;
            }
            $invited = array_filter($members, static fn ($member) => $member['sponsor_id'] === $record['id']);

            return view('mlm/mlm/portal/workspace', compact('screen', 'company', 'record', 'sponsors', 'invited', 'account'));
        }

        return view('mlm/mlm/portal/workspace', compact('screen', 'company', 'members', 'account', 'referrals'));
    }

    public function createMember()
    {
        // Hinglish: company ke liye naya member login/profile create karta hai.
        $account = $this->authorizedAccount(false);
        if ($account === null) {
            return $this->index()->withCookies();
        }

        $back = redirect()->to(site_url('mlm/members'))->withCookies();
        $name = $this->field('name');
        $email = strtolower($this->field('email'));
        $sponsor = $this->request->getPost('sponsor_id') ?? '';
        $members = db_connect()->table('mlm_members');
        $companyId = $account['company_id'];

        if (! $this->validContact($name, $email)) {
            return $back->with('mlm_error', 'Enter a valid member name and email.');
        }
        if ($sponsor !== '' && (! is_string($sponsor) || ! ctype_digit($sponsor)
            || $members->where(['company_id' => $companyId, 'id' => $sponsor])->countAllResults() === 0)) {
            return $back->with('mlm_error', 'Choose a sponsor from this company.');
        }
        if ($members->where(['company_id' => $companyId, 'email' => $email])->countAllResults() > 0) {
            return $back->with('mlm_error', 'A member with this email already exists in this company.');
        }

        $db = db_connect();
        $db->transStart();
        $members->insert([
            'company_id' => $companyId,
            'sponsor_id' => $sponsor === '' ? null : $sponsor,
            'name' => $name,
            'email' => $email,
        ]);

        return $db->transComplete()
            ? $back->with('mlm_success', 'Member added.')
            : $back->with('mlm_error', 'Member could not be added. Check the email and sponsor.');
    }

    protected function account(bool $includeDemo = false): ?array
    {
        $id = session()->get('mlm_account_id');

        $version = session()->get('mlm_password_version');
        if ($id === null || ! is_string($version)) {
            return null;
        }

        $account = db_connect()->table('portal_accounts')->where('id', $id)->get()->getRowArray();
        if ($account === null || $account['disabled'] || ! hash_equals(hash('sha256', $account['password_hash']), $version)) {
            return null;
        }
        if ($account['demo_modules'] !== null && ! $includeDemo) {
            throw PageNotFoundException::forPageNotFound();
        }

        unset($account['password_hash']);

        return $account;
    }

    /** Hinglish: legacy assigned logins ko purane full page access ke saath chalata hai. */
    protected function delegatedPermissions(array $account): array
    {
        $modules = json_decode((string) ($account['demo_modules'] ?? '[]'), true) ?: [];
        $saved = json_decode((string) ($account['delegated_permissions'] ?? ''), true);
        $navigation = config('MlmModules')->demoNavigation();
        if (! is_array($saved)) {
            $saved = [];
            foreach ($modules as $module) {
                foreach ($navigation[$module] ?? [] as $page => $_definition) {
                    $saved[$module][$page] = ['view' => true, 'add' => true, 'edit' => true, 'delete' => true];
                }
            }
            return $saved;
        }
        return $saved;
    }

    protected function canDelegated(array $account, string $module, string $page, string $action = 'view'): bool
    {
        if (($account['demo_modules'] ?? null) === null) {
            return true;
        }
        if (! in_array($module, json_decode($account['demo_modules'], true) ?: [], true)) {
            return false;
        }
        $permission = $this->delegatedPermissions($account)[$module][$page][$action] ?? false;
        return $permission === true || $permission === 1 || $permission === '1';
    }

    protected function delegatedNavigation(array $account): array
    {
        $navigation = array_intersect_key(config('MlmModules')->demoNavigation(), array_fill_keys(
            json_decode((string) ($account['demo_modules'] ?? '[]'), true) ?: [], true));
        foreach ($navigation as $module => $pages) {
            foreach ($pages as $page => $_definition) {
                if (! $this->canDelegated($account, $module, (string) $page, 'view')) {
                    unset($navigation[$module][$page]);
                }
            }
            if ($navigation[$module] === []) {
                unset($navigation[$module]);
            }
        }
        return $navigation;
    }

    private function authorizedAccount(bool $owner): ?array
    {
        $account = $this->account();
        if ($account !== null && (($account['company_id'] === null) !== $owner || $account['member_id'] !== null)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $account;
    }

    private function landingPage(array $account): string
    {
        if ($account['demo_modules'] !== null) {
            return 'mlm/demo';
        }
        if ($account['member_id'] !== null) {
            return 'mlm/business/overview';
        }

        return $account['company_id'] === null ? 'mlm/companies' : 'mlm/home';
    }

    protected function field(string $name, bool $trim = true): string
    {
        $value = $this->request->getPost($name);
        if (! is_string($value)) {
            return '';
        }

        return $trim ? trim($value) : $value;
    }

    private function validContact(string $name, string $email): bool
    {
        return $name !== '' && mb_check_encoding($name, 'UTF-8') && mb_strlen($name) <= 120
            && strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    protected function validPassword(string $password): bool
    {
        return mb_check_encoding($password, 'UTF-8') && mb_strlen($password) >= 12
            && strlen($password) <= 72 && ! str_contains($password, "\0");
    }
}
