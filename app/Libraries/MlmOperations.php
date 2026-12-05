<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use DomainException;
use Throwable;

class MlmOperations
{
    public const BRAND_NAME_POSITIONS = [
        'logo' => 'Left · beside logo',
        'center' => 'Center · above marquee',
        'right' => 'Right · beside profile',
        'hidden' => 'Hidden',
    ];

    public static function brandNamePosition(array $company): string
    {
        $position = $company['brand_name_position'] ?? '';
        return isset(self::BRAND_NAME_POSITIONS[$position]) ? $position : 'logo';
    }

    public const CERTIFICATE_IMAGES = [
        'logo' => 'Certificate logo', 'msme_logo' => 'MSME logo', 'iso_badge' => 'ISO badge', 'achievement_logo' => 'Achievement badge',
        'seal' => 'Mohar', 'stamp' => 'Stamp', 'school_stamp' => 'School stamp', 'director_signature' => 'Director signature', 'teacher_signature' => 'Training Head signature',
    ];
    private int $companyId;
    private ?int $memberId;
    private array $company;

    public function __construct(private BaseConnection $db, private array $account)
    {
        $this->companyId = (int) $account['company_id'];
        $this->memberId = $account['member_id'] === null ? null : (int) $account['member_id'];
    }

    public function data(string $screen, array $filters = [], bool $setupAccounts = false, string $accountRecords = 'current'): array
    {
        $company = $this->db->table('companies')
            ->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, certificate_issuer, brand_color, sale_rate, sponsor_rate, sponsor_levels, rank_name, rank_target, rank_rate, logo_type')
            ->where('id', $this->companyId)->get()->getRowArray();
        if ($screen === 'settings') {
            $defaults = $this->db->table('companies')->select('certificate_registration_line, certificate_school_number, certificate_images, certificate_artwork_layout, certificate_default_theme, certificate_custom_themes, company_default_permissions')
                ->where('id', $this->companyId)->get()->getRowArray();
            $company['certificate_registration_line'] = $defaults['certificate_registration_line'];
            $company['certificate_school_number'] = $defaults['certificate_school_number'];
            $company['certificate_default_theme'] = $defaults['certificate_default_theme'] ?: 'classic';
            $company['certificate_images'] = json_decode($defaults['certificate_images'] ?? '{}', true) ?? [];
            $company['certificate_image_keys'] = array_keys($company['certificate_images']);
            $company['certificate_custom_themes'] = json_decode($defaults['certificate_custom_themes'] ?? '{}', true) ?? [];
            $company['certificate_artwork_layout'] = json_decode($defaults['certificate_artwork_layout'] ?? '{}', true) ?? [];
            $company['company_default_permissions'] = json_decode($defaults['company_default_permissions'] ?? '{}', true) ?? [];
        }
        $data = match ($screen) {
            'overview' => [
                'sales' => $this->confirmedSales($this->memberId),
                'earned' => $this->earned($this->memberId),
                'available' => $this->balance($this->memberId),
                'reservedPayouts' => $this->payoutTotal($this->memberId, ['requested', 'approved']),
                'paidPayouts' => $this->payoutTotal($this->memberId, ['paid']),
                'recentOrders' => $this->orders([], 6, 'DESC')['rows'],
                'orderStatusTotals' => $this->orderStatusTotals(),
                'rank' => $company['rank_target'] > 0 && $this->confirmedSales($this->memberId) >= $company['rank_target']
                    ? $company['rank_name'] : 'No rank yet',
            ],
            'accounts' => ['rows' => $setupAccounts ? $this->setupLogins($accountRecords) : $this->db->table('mlm_members m')
                ->select('m.id, m.name, m.email, a.id AS login_id')
                ->join('portal_accounts a', 'a.company_id = m.company_id AND a.member_id = m.id', 'left')
                ->where('m.company_id', $this->companyId)->orderBy('m.name')->get()->getResultArray()],
            'placement' => ['rows' => $this->db->table('mlm_members m')
                ->select('m.id, m.name, m.placement_side, p.name AS parent_name')
                ->join('mlm_members p', 'p.company_id = m.company_id AND p.id = m.placement_id', 'left')
                ->where('m.company_id', $this->companyId)->orderBy('m.id')->get()->getResultArray()],
            'team' => ['rows' => $this->team()],
            'products' => ['rows' => $this->products($filters)],
            'orders' => $this->orders($filters),
            'earnings' => ['rows' => $this->filterReport($this->commissionQuery($this->memberId)->select('c.amount, c.level, c.order_id, o.status, m.name')
                ->join('mlm_members m', 'm.company_id = c.company_id AND m.id = c.member_id'), $screen, $filters)
                ->orderBy('c.order_id', 'DESC')->limit(200)->get()->getResultArray()],
            'payouts' => ['rows' => $this->filterReport($this->payoutQuery($this->memberId)
                ->select('p.*, m.name')->join('mlm_members m', 'm.company_id = p.company_id AND m.id = p.member_id'), $screen, $filters)
                ->orderBy('p.id', 'DESC')->limit(200)->get()->getResultArray(),
                'available' => $this->balance($this->memberId)],
            'activity' => ['rows' => $this->filterReport($this->db->table('company_activity h')->select('h.action, h.created_at, a.email')
                ->join('portal_accounts a', 'a.id = h.actor_id')->where('h.company_id', $this->companyId), $screen, $filters)
                ->orderBy('h.id', 'DESC')->limit(200)->get()->getResultArray()],
            default => [],
        };

        return ['company' => $company] + $data;
    }

    private function team(): array
    {
        $members = $this->table('members')->select('id, name, sponsor_id')->orderBy('name')->get()->getResultArray();
        $bySponsor = [];
        foreach ($members as $member) {
            if ($member['sponsor_id'] !== null) {
                $bySponsor[$member['sponsor_id']][] = $member;
            }
        }
        $frontier = [$this->memberId];
        $seen = [$this->memberId => true];
        $rows = [];
        for ($level = 1; $frontier !== []; $level++) {
            $next = [];
            foreach ($frontier as $sponsor) {
                foreach ($bySponsor[$sponsor] ?? [] as $member) {
                    if (! isset($seen[$member['id']])) {
                        $seen[$member['id']] = true;
                        $rows[] = $member + ['level' => $level];
                        $next[] = $member['id'];
                    }
                }
            }
            $frontier = $next;
        }
        return $rows;
    }

    public static function orderDate(string $timestamp): string
    {
        return implode('/', array_reverse(explode('-', substr($timestamp, 0, 10))));
    }

    public function reportHeadings(string $screen): array
    {
        return match ($screen) {
            'products' => ['Product', 'Price (INR)', 'Status'],
            'orders' => ['Order number', 'Seller', 'Product', 'Quantity', 'Total (INR)', 'Status', 'Date'],
            'earnings' => ['Order ID', 'Member', 'Sponsor level (0 = seller)', 'Amount (INR)', 'Status'],
            'payouts' => ['Payout ID', 'Member', 'Amount (INR)', 'Status', 'Payment reference', 'Requested at'],
            'activity' => ['Time', 'Account', 'Action'],
        };
    }

    public function reportRows(string $screen, array $filters = [], array $orderIds = []): iterable
    {
        if ($screen === 'products') {
            foreach ($this->products($filters) as $product) {
                yield [$product['name'], number_format((int) $product['price'] / 100, 2, '.', ''), $product['archived'] ? 'Archived' : 'Active'];
            }
            return;
        }
        $query = match ($screen) {
            'orders' => $this->db->table('sales_orders o')
                ->select('o.id, m.name AS seller, p.name AS product, o.quantity, o.total, o.status, o.created_at')
                ->join('mlm_members m', 'm.company_id = o.company_id AND m.id = o.member_id')
                ->join('catalog_products p', 'p.company_id = o.company_id AND p.id = o.product_id')
                ->where('o.company_id', $this->companyId)->orderBy('o.id', 'ASC'),
            'earnings' => $this->commissionQuery(null)->select('c.order_id, m.name, c.level, c.amount, o.status')
                ->join('mlm_members m', 'm.company_id = c.company_id AND m.id = c.member_id')
                ->orderBy('c.order_id', 'DESC')->orderBy('c.level'),
            'payouts' => $this->payoutQuery(null)->select('p.id, m.name, p.amount, p.status, p.payment_reference, p.created_at')
                ->join('mlm_members m', 'm.company_id = p.company_id AND m.id = p.member_id')->orderBy('p.id', 'DESC'),
            'activity' => $this->db->table('company_activity h')->select('h.created_at, a.email, h.action')
                ->join('portal_accounts a', 'a.id = h.actor_id')->where('h.company_id', $this->companyId)->orderBy('h.id', 'DESC'),
        };
        if ($screen === 'orders' && $orderIds !== []) {
            $query->whereIn('o.id', $orderIds);
        }
        $result = $this->filterReport($query, $screen, $filters)->get();
        while ($row = $result->getUnbufferedRow('array')) {
            foreach (['amount', 'total'] as $money) {
                if (isset($row[$money])) {
                    $row[$money] = number_format((int) $row[$money] / 100, 2, '.', '');
                }
            }
            if ($screen === 'orders') {
                $row['created_at'] = self::orderDate($row['created_at']);
            }
            if ($screen === 'earnings') {
                $row['status'] = $row['status'] === 'confirmed' ? 'earned' : 'reversed';
            }
            yield $row;
        }
        $result->freeResult();
    }

    private function filterReport($query, string $screen, array $filters)
    {
        [$columns, $statusColumn, $dateColumn, $numberColumn, $statuses] = match ($screen) {
            'orders' => [['p.name', 'm.name'], 'o.status', 'o.created_at', 'o.id', ['pending', 'confirmed', 'returned', 'cancelled']],
            'earnings' => [['m.name'], 'o.status', 'o.created_at', 'c.order_id', ['confirmed', 'returned']],
            'payouts' => [['m.name', 'p.payment_reference'], 'p.status', 'p.created_at', 'p.id', ['requested', 'approved', 'paid', 'rejected']],
            'activity' => [['h.action', 'a.email'], null, 'h.created_at', null, []],
        };
        if (in_array($filters['status'] ?? '', $statuses, true)) {
            $query->where($statusColumn, $filters['status']);
        }
        $search = $filters['q'] ?? '';
        if ($search !== '') {
            $query->groupStart()->like(array_shift($columns), $search);
            foreach ($columns as $column) {
                $query->orLike($column, $search);
            }
            if ($numberColumn !== null && preg_match('/^#?([0-9]{1,10})$/D', $search, $number)) {
                $query->orWhere($numberColumn, $number[1]);
            }
            $query->groupEnd();
        }
        foreach (['from' => '>=', 'to' => '<='] as $field => $operator) {
            $date = $filters[$field] ?? '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
                && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                $query->where($dateColumn . ' ' . $operator, $date . ($field === 'from' ? ' 00:00:00' : ' 23:59:59'));
            }
        }
        return $query;
    }

    public function save(string $screen, array $input): string
    {
        $this->db->transBegin();
        try {
            // Serialize ledger changes within each company, including returns and payout reservations.
            $this->company = $this->db->query(
                'SELECT sale_rate, sponsor_rate, sponsor_levels, rank_target, rank_rate FROM companies WHERE id = ? FOR UPDATE',
                [$this->companyId]
            )->getRowArray();

            $message = match ($screen) {
                'accounts' => $this->saveAccount($input),
                'placement' => $this->savePlacement($input),
                'products' => $this->saveProduct($input),
                'orders' => $this->saveOrder($input),
                'payouts' => $this->savePayout($input),
                'settings' => $this->saveSettings($input),
            };
            $this->table('activity', false)->insert([
                'company_id' => $this->companyId, 'actor_id' => $this->account['id'],
                'action' => $message, 'created_at' => date('Y-m-d H:i:s'),
            ]);
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new DomainException('Could not save. Check for duplicate values and try again.');
            }

            return $message;
        } catch (Throwable $error) {
            $this->db->transRollback();
            if ($error instanceof DatabaseException) {
                log_message('error', 'MLM business update failed: {error}', ['error' => $error->getMessage()]);
                throw new DomainException('Could not save. Check for duplicate values and try again.');
            }

            throw $error;
        }
    }

    private function products(array $filters): array
    {
        $query = $this->table('products');
        if (($filters['status'] ?? '') === 'archived') {
            $query->where('archived', 1);
        } elseif (($filters['status'] ?? '') !== 'all') {
            $query->where('archived', 0);
        }
        if (($filters['q'] ?? '') !== '') {
            $query->like('name', $filters['q']);
        }

        return $query->orderBy('name')->get()->getResultArray();
    }

    public function editableRecord(string $screen, string $id): ?array
    {
        $query = $this->table($screen)->where('id', $id);
        if ($screen === 'orders') {
            $query->where('status', 'pending');
        }

        return $query->get()->getRowArray();
    }

    private function orders(array $filters, int $limit = 200, string $direction = 'ASC'): array
    {
        $query = $this->db->table('sales_orders o')->select('o.*, m.name AS member_name, p.name AS product_name')
            ->join('mlm_members m', 'm.company_id = o.company_id AND m.id = o.member_id')
            ->join('catalog_products p', 'p.company_id = o.company_id AND p.id = o.product_id')
            ->where('o.company_id', $this->companyId);
        if ($this->memberId !== null) {
            $query->where('o.member_id', $this->memberId);
        }
        if (in_array($filters['status'] ?? '', ['pending', 'confirmed', 'returned', 'cancelled'], true)) {
            $query->where('o.status', $filters['status']);
        }
        if (($filters['q'] ?? '') !== '') {
            $query->groupStart()->like('p.name', $filters['q']);
            if ($this->memberId === null) {
                $query->orLike('m.name', $filters['q']);
            }
            if (preg_match('/^#?([0-9]{1,10})$/D', $filters['q'], $orderNumber)) {
                $query->orWhere('o.id', $orderNumber[1]);
            }
            $query->groupEnd();
        }
        foreach (['from' => '>=', 'to' => '<='] as $field => $operator) {
            $date = $filters[$field] ?? '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
                && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                $query->where('o.created_at ' . $operator, $date . ($field === 'from' ? ' 00:00:00' : ' 23:59:59'));
            }
        }

        return [
            'rows' => $query->orderBy('o.id', $direction)->limit($limit)->get()->getResultArray(),
            'members' => $limit === 200 && $this->memberId === null ? $this->table('members')->orderBy('name')->get()->getResultArray() : [],
            'products' => $limit === 200 && $this->memberId === null ? $this->products(['status' => 'all']) : [],
        ];
    }

    public function setupLogin(string $id): ?array
    {
        return $this->db->table('portal_accounts a')->select('a.id, a.email, a.member_id, a.disabled, a.demo_modules, m.name')
            ->join('mlm_members m', 'm.company_id = a.company_id AND m.id = a.member_id', 'left')
            ->where(['a.company_id' => $this->companyId, 'a.id' => $id])
            ->groupStart()->where('a.member_id IS NOT NULL', null, false)->orWhere('a.demo_modules IS NOT NULL', null, false)->groupEnd()
            ->get()->getRowArray();
    }

    public function saveSetupLogin(array $input): string
    {
        $id = (string) ($input['login_id'] ?? '');
        if (! ctype_digit($id)) {
            throw new DomainException('Choose a member login to update.');
        }
        $login = $this->setupLogin($id);
        if ($login === null) {
            throw new DomainException('This member login is no longer available.');
        }
        $action = (string) ($input['action'] ?? 'edit_login');
        if ($action === 'delete') {
            if (empty($login['disabled']) || ($input['records'] ?? '') !== 'bin') {
                throw new DomainException('Only a login in the bin can be permanently deleted.');
            }
            $this->db->table('portal_accounts')->where(['company_id' => $this->companyId, 'id' => $id, 'disabled' => 1])->delete();
            return 'Member login permanently deleted. The member record is unchanged.';
        }
        if (in_array($action, ['archive', 'restore'], true)) {
            $disabled = $action === 'archive';
            $this->db->table('portal_accounts')->where(['company_id' => $this->companyId, 'id' => $id])
                ->update(['disabled' => $disabled]);
            return $disabled ? 'Login moved to the bin. The member record is unchanged.' : 'Login restored from the bin.';
        }
        if ($action !== 'edit_login') {
            throw new DomainException('Choose a valid member login action.');
        }
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        if (strlen($email) > 190 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Enter a valid login email address.');
        }
        if ($this->db->table('portal_accounts')->where('email', $email)->where('id !=', $id)->countAllResults() > 0) {
            throw new DomainException('This email is already used by another login.');
        }
        if ($login['member_id'] !== null && ($name === '' || mb_strlen($name) > 120 || ! mb_check_encoding($name, 'UTF-8'))) {
            throw new DomainException('Enter a valid member name.');
        }
        $changes = ['email' => $email];
        $password = (string) ($input['password'] ?? '');
        if ($password !== '') {
            $changes['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $this->db->transStart();
        $this->db->table('portal_accounts')->where(['company_id' => $this->companyId, 'id' => $id])->update($changes);
        if ($login['member_id'] !== null) {
            $this->db->table('mlm_members')->where(['company_id' => $this->companyId, 'id' => $login['member_id']])
                ->update(['name' => $name, 'email' => $email]);
        }
        if (! $this->db->transComplete()) {
            throw new DomainException('The member login could not be saved.');
        }
        return 'Member login updated.';
    }

    private function setupLogins(string $records): array
    {
        $query = $this->db->table('portal_accounts a')
            ->select("a.id AS login_id, a.id, a.email, a.member_id, a.disabled, a.demo_modules, COALESCE(m.name, a.email) AS name", false)
            ->join('mlm_members m', 'm.company_id = a.company_id AND m.id = a.member_id', 'left')
            ->where('a.company_id', $this->companyId)
            ->groupStart()->where('a.member_id IS NOT NULL', null, false)->orWhere('a.demo_modules IS NOT NULL', null, false)->groupEnd();
        if ($records === 'bin') {
            $query->where('a.disabled', 1);
        } elseif ($records !== 'all') {
            $query->where('a.disabled', 0);
        }
        return $query->orderBy('name')->get()->getResultArray();
    }

    private function saveAccount(array $input): string
    {
        $member = $this->record('members', $input, 'member');
        $accounts = $this->table('accounts');
        $existing = $accounts->where('member_id', $member['id'])->get()->getRowArray();
        $hash = password_hash($input['password'], PASSWORD_DEFAULT);
        if ($existing === null) {
            if ($this->db->table('portal_accounts')->where('email', $member['email'])->countAllResults() > 0) {
                throw new DomainException('This email is already used by another portal login.');
            }
            $this->table('accounts', false)->insert([
                'company_id' => $this->companyId, 'member_id' => $member['id'],
                'email' => $member['email'], 'password_hash' => $hash,
            ]);
        } else {
            $this->table('accounts')->where('id', $existing['id'])->update(['password_hash' => $hash]);
        }

        return 'Login password saved for member #' . $member['id'] . '.';
    }

    private function savePlacement(array $input): string
    {
        $member = $this->record('members', $input, 'member');
        $parent = $this->record('members', $input, 'parent');
        $side = $input['side'] ?? '';
        if ($parent['id'] >= $member['id'] || ! in_array($side, ['left', 'right'], true)) {
            throw new DomainException('Choose a member who joined earlier as the placement parent, then choose left or right.');
        }
        if ($this->table('members')->where('id !=', $member['id'])->where('placement_id', $parent['id'])
            ->where('placement_side', $side)->countAllResults() > 0) {
            throw new DomainException('That side already has a member.');
        }
        $this->table('members')->where('id', $member['id'])->update(['placement_id' => $parent['id'], 'placement_side' => $side]);

        return 'Binary placement updated for member #' . $member['id'] . '.';
    }

    private function saveProduct(array $input): string
    {
        $action = $input['action'] ?? 'create';
        if ($action === 'delete') {
            if (($input['status'] ?? '') !== 'archived') {
                throw new DomainException('Move this product to the bin before deleting it permanently.');
            }
            $product = $this->record('products', $input, 'product');
            if (empty($product['archived'])) {
                throw new DomainException('Only products in the bin can be permanently deleted.');
            }
            $this->table('products')->where(['id' => $product['id'], 'archived' => 1])->delete();
            return 'Product #' . $product['id'] . ' permanently deleted.';
        }
        if (in_array($action, ['archive', 'restore'], true)) {
            $product = $this->record('products', $input, 'product');
            $this->table('products')->where('id', $product['id'])->update(['archived' => $action === 'archive']);
            return 'Product #' . $product['id'] . ($action === 'archive' ? ' archived.' : ' restored.');
        }
        if (! in_array($action, ['create', 'edit'], true)) {
            throw new DomainException('Choose a valid product action.');
        }
        $product = $action === 'edit' ? $this->record('products', $input, 'product') : null;
        $name = $this->text($input, 'name', 120);
        $price = $this->decimal($input, 'price', 1000000000);
        if ($name === '' || $price <= 0) {
            throw new DomainException('Enter a product name and a price above zero.');
        }
        $duplicate = $this->table('products')->where('name', $name);
        if ($product !== null) {
            $duplicate->where('id !=', $product['id']);
        }
        if ($duplicate->countAllResults() > 0) {
            throw new DomainException('A product with that name already exists.');
        }
        $values = ['name' => $name, 'price' => $price];
        if (($input['website_publish_form'] ?? '') === '1') {
            $values['website_published'] = ($input['website_published'] ?? '') === '1';
        }
        if ($product !== null) {
            $this->table('products')->where('id', $product['id'])->update($values);
            return 'Product #' . $product['id'] . ' updated.';
        }
        $this->table('products', false)->insert($values + ['company_id' => $this->companyId]);

        return 'Product #' . $this->db->insertID() . ' added.';
    }

    private function saveSettings(array $input): string
    {
        $color = $this->text($input, 'brand_color', 7);
        if (! preg_match('/^#[a-fA-F0-9]{6}$/D', $color)) {
            throw new DomainException('Choose a valid brand colour.');
        }
        $textColor = $this->text($input, 'brand_text_color', 7);
        if (! preg_match('/^#[a-fA-F0-9]{6}$/D', $textColor)) {
            throw new DomainException('Choose a valid company name text colour.');
        }
        $saleRate = $this->decimal($input, 'sale_rate', 10000);
        $sponsorRate = $this->decimal($input, 'sponsor_rate', 10000);
        $levels = $this->integer($input, 'sponsor_levels', 0, 10);
        $rankRate = $this->decimal($input, 'rank_rate', 10000);
        $rankName = $this->text($input, 'rank_name', 60);
        $rankTarget = $this->decimal($input, 'rank_target', 100000000000);
        if ($saleRate + $sponsorRate * $levels + $rankRate > 10000) {
            throw new DomainException('The combined seller, sponsor and rank rates must be 100% or less.');
        }
        if ($rankRate > 0 && ($rankName === '' || $rankTarget === 0) || $rankTarget > 0 && $rankName === '') {
            throw new DomainException('Enter a rank name and sales target to enable the rank bonus.');
        }
        $settings = [
            'brand_name' => $this->text($input, 'brand_name', 120), 'brand_color' => $color,
            'brand_text_color' => $textColor,
            'sale_rate' => $saleRate, 'sponsor_rate' => $sponsorRate, 'sponsor_levels' => $levels,
            'rank_name' => $rankName, 'rank_target' => $rankTarget, 'rank_rate' => $rankRate,
        ];
        if (array_key_exists('brand_marquee', $input)) {
            $settings['brand_marquee'] = $this->text($input, 'brand_marquee', 240);
        }
        if (array_key_exists('brand_name_position', $input)) {
            $position = (string) $input['brand_name_position'];
            if (! isset(self::BRAND_NAME_POSITIONS[$position]) && ! in_array($position, ['marquee', 'both'], true)) {
                throw new DomainException('Choose a valid company name location.');
            }
            $settings['brand_name_position'] = $position;
        }
        if (isset($input['logo_upload'])) {
            $settings += $input['logo_upload'];
        } elseif (($input['remove_logo'] ?? '') === '1') {
            $settings += ['logo' => null, 'logo_type' => null];
        }
        if (array_key_exists('certificate_issuer', $input)) {
            $settings['certificate_issuer'] = $this->text($input, 'certificate_issuer', 160);
        }
        if (array_key_exists('certificate_registration_line', $input)) {
            $settings['certificate_registration_line'] = $this->text($input, 'certificate_registration_line', 250);
        }
        if (array_key_exists('certificate_school_number', $input)) {
            $settings['certificate_school_number'] = $this->text($input, 'certificate_school_number', 60);
        }
        if (isset($input['certificate_artwork_layout']) && is_array($input['certificate_artwork_layout'])) {
            $layout = [];
            foreach (['logo', 'msme_logo', 'iso_badge', 'achievement_logo', 'seal', 'stamp', 'school_stamp', 'director_signature', 'teacher_signature'] as $key) {
                $item = is_array($input['certificate_artwork_layout'][$key] ?? null) ? $input['certificate_artwork_layout'][$key] : [];
                $position = (string) ($item['position'] ?? '');
                $size = filter_var($item['size'] ?? null, FILTER_VALIDATE_INT);
                if (! in_array($position, ['top_left', 'top_center', 'top_right', 'middle_left', 'middle_right', 'bottom_left', 'bottom_center', 'bottom_right'], true)
                    || $size === false || $size < 4 || $size > 24) {
                    throw new DomainException('Choose a valid certificate image position and size (4–24%).');
                }
                $layout[$key] = ['position' => $position, 'size' => $size];
            }
            $settings['certificate_artwork_layout'] = json_encode($layout, JSON_THROW_ON_ERROR);
        }
        if (array_key_exists('certificate_default_theme', $input)) {
            $theme = $this->text($input, 'certificate_default_theme', 40);
            $customThemes = $this->companyCustomThemes();
            $target = $this->text($input, 'certificate_theme_edit', 40);
            $upload = $input['certificate_theme_upload'] ?? '';
            if ($target !== '' && ! isset($customThemes[$target])) {
                throw new DomainException('Choose a custom template from this company to edit.');
            }
            if ($target !== '' || $upload !== '') {
                $name = trim((string) ($input['certificate_theme_name'] ?? ''));
                if ($name === '' || ! mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 80) {
                    throw new DomainException('Enter a design name up to 80 characters.');
                }
                if ($target === '') {
                    $target = $theme = 'custom_' . bin2hex(random_bytes(8));
                }
                $customThemes[$target] = ['name' => $name, 'image' => $upload !== '' ? $upload : $customThemes[$target]['image']];
                $settings['certificate_custom_themes'] = json_encode($customThemes, JSON_THROW_ON_ERROR);
            }
            if (! isset(\App\Controllers\CompanyModules::CERTIFICATE_THEMES[$theme]) && ! isset($customThemes[$theme])) {
                throw new DomainException('Choose a valid default certificate design.');
            }
            $settings['certificate_default_theme'] = $theme;
        }
        if (($input['save_company_defaults'] ?? '') === '1') {
            $modulePages = config('MlmModules')->demoNavigation();
            $selected = array_values(array_unique(array_filter(
                is_array($input['modules'] ?? null) ? $input['modules'] : [],
                static fn ($module) => is_string($module) && isset($modulePages[$module]),
            )));
            $postedPermissions = is_array($input['permissions'] ?? null) ? $input['permissions'] : [];
            $permissions = [];
            foreach ($selected as $module) {
                foreach ($modulePages[$module] as $page => $_definition) {
                    $actions = is_array($postedPermissions[$module][$page] ?? null) ? $postedPermissions[$module][$page] : [];
                    $allowedActions = array_intersect_key($actions, array_flip(['view', 'add', 'edit', 'delete']));
                    foreach (['view', 'add', 'edit', 'delete'] as $action) {
                        if (! empty($allowedActions[$action])) {
                            $permissions[$module][$page][$action] = true;
                            if ($action !== 'view') $permissions[$module][$page]['view'] = true;
                        }
                    }
                }
            }
            $settings['company_default_permissions'] = json_encode([
                'modules' => $selected, 'permissions' => $permissions,
            ], JSON_THROW_ON_ERROR);
        }
        if (! empty($input['certificate_image_changes'])) {
            $row = $this->db->table('companies')->select('certificate_images')->where('id', $this->companyId)->get()->getRowArray();
            $images = json_decode($row['certificate_images'] ?? '{}', true) ?? [];
            foreach ($input['certificate_image_changes'] as $key => $image) {
                if ($image === null) {
                    unset($images[$key]);
                } else {
                    $images[$key] = $image;
                }
            }
            $settings['certificate_images'] = json_encode($images, JSON_THROW_ON_ERROR);
        }
        if (isset($input['certificate_theme_upload']) && ! array_key_exists('certificate_custom_themes', $settings)) {
            throw new DomainException('Choose a design name and upload its certificate background.');
        }
        $this->db->table('companies')->where('id', $this->companyId)->update($settings);

        return isset($settings['certificate_default_theme'])
            ? 'Certificate settings saved.'
            : 'Company branding and commission plan updated.';
    }

    private function companyCustomThemes(): array
    {
        $row = $this->db->table('companies')->select('certificate_custom_themes')
            ->where('id', $this->companyId)->get()->getRowArray();
        $themes = json_decode($row['certificate_custom_themes'] ?? '{}', true);
        return is_array($themes) ? $themes : [];
    }

    private function saveOrder(array $input): string
    {
        $action = $input['action'] ?? '';
        if ($action === 'create') {
            $member = $this->record('members', $input, 'member');
            $product = $this->record('products', $input, 'product');
            if ($product['archived']) {
                throw new DomainException('Choose an active product.');
            }
            $quantity = $this->integer($input, 'quantity', 1, 1000);
            $plan = array_intersect_key($this->company, array_flip(['sale_rate', 'sponsor_rate', 'sponsor_levels', 'rank_target', 'rank_rate']));
            $this->table('orders', false)->insert([
                'company_id' => $this->companyId, 'member_id' => $member['id'], 'product_id' => $product['id'],
                'quantity' => $quantity, 'total' => (int) $product['price'] * $quantity,
                'status' => 'pending', 'commission_plan' => json_encode($plan, JSON_THROW_ON_ERROR),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            return 'Pending order ' . $this->db->insertID() . ' added.';
        }

        $order = $this->record('orders', $input, 'order');
        if ($action === 'edit' && $order['status'] === 'pending') {
            $quantity = $this->integer($input, 'quantity', 1, 1000);
            $unitPrice = intdiv((int) $order['total'], (int) $order['quantity']);
            $memberId = isset($input['member']) ? $this->record('members', $input, 'member')['id'] : $order['member_id'];
            $productId = $order['product_id'];
            if (isset($input['product'])) {
                $product = $this->record('products', $input, 'product');
                if ((int) $product['id'] !== (int) $productId) {
                    if ($product['archived']) {
                        throw new DomainException('Choose an active product.');
                    }
                    $productId = $product['id'];
                    $unitPrice = (int) $product['price'];
                }
            }
            $this->table('orders')->where('id', $order['id'])->update([
                'member_id' => $memberId, 'product_id' => $productId,
                'quantity' => $quantity, 'total' => $unitPrice * $quantity,
            ]);
            return 'Order ' . $order['id'] . ' updated.';
        }
        if ($action === 'confirm' && $order['status'] === 'pending') {
            $this->recordCommission($order);
            $status = 'confirmed';
        } elseif ($action === 'cancel' && $order['status'] === 'pending') {
            $status = 'cancelled';
        } elseif ($action === 'return' && $order['status'] === 'confirmed') {
            $status = 'returned';
        } else {
            throw new DomainException('This order can no longer be updated in that way.');
        }
        $this->table('orders')->where('id', $order['id'])->update(['status' => $status]);

        return 'Order ' . $order['id'] . ' marked ' . $status . '.';
    }

    private function recordCommission(array $order): void
    {
        $plan = json_decode($order['commission_plan'], true, flags: JSON_THROW_ON_ERROR);
        $seller = (int) $order['member_id'];
        $rate = (int) $plan['sale_rate'];
        $sales = $this->confirmedSales($seller) + (int) $order['total'];
        if ($plan['rank_target'] > 0 && $sales >= $plan['rank_target']) {
            $rate += (int) $plan['rank_rate'];
        }
        $current = $seller;
        for ($level = 0; $level <= $plan['sponsor_levels'] && $current !== null; $level++) {
            $amount = intdiv((int) $order['total'] * ($level === 0 ? $rate : (int) $plan['sponsor_rate']), 10000);
            if ($amount > 0) {
                $this->table('commissions', false)->insert([
                    'company_id' => $this->companyId, 'order_id' => $order['id'],
                    'member_id' => $current, 'level' => $level, 'amount' => $amount,
                ]);
            }
            $member = $this->table('members')->select('sponsor_id')->where('id', $current)->get()->getRowArray();
            $current = $member['sponsor_id'] ?? null;
        }
    }

    private function savePayout(array $input): string
    {
        if ($this->memberId !== null) {
            $amount = $this->decimal($input, 'amount', 100000000000);
            if ($amount <= 0 || $amount > $this->balance($this->memberId)) {
                throw new DomainException('Enter an amount above zero within your available balance.');
            }
            $this->table('payouts', false)->insert([
                'company_id' => $this->companyId, 'member_id' => $this->memberId, 'amount' => $amount,
                'status' => 'requested', 'created_at' => date('Y-m-d H:i:s'),
            ]);

            return 'Payout #' . $this->db->insertID() . ' requested.';
        }

        $payout = $this->record('payouts', $input, 'payout');
        $action = $input['action'] ?? '';
        $changes = match ($action) {
            'approve' => $payout['status'] === 'requested' ? ['status' => 'approved'] : [],
            'pay' => $payout['status'] === 'approved' ? ['status' => 'paid', 'payment_reference' => $this->text($input, 'reference', 120)] : [],
            'reject' => in_array($payout['status'], ['requested', 'approved'], true) ? ['status' => 'rejected'] : [],
            default => [],
        };
        if ($changes === [] || ($changes['payment_reference'] ?? null) === '') {
            throw new DomainException('Choose a valid payout action. A payment reference is required to mark it paid.');
        }
        if ($action !== 'reject' && $this->balance((int) $payout['member_id']) < 0) {
            throw new DomainException('Returned sales reduced the available earnings. Reject the request or wait for more earnings.');
        }
        $this->table('payouts')->where('id', $payout['id'])->update($changes);

        return 'Payout #' . $payout['id'] . ' marked ' . $changes['status'] . '.';
    }

    private function orderStatusTotals(): array
    {
        $query = $this->db->table('sales_orders')->select('status, COUNT(*) AS total')
            ->where('company_id', $this->companyId)->groupBy('status');
        if ($this->memberId !== null) {
            $query->where('member_id', $this->memberId);
        }
        return array_map('intval', array_column($query->get()->getResultArray(), 'total', 'status'));
    }

    private function confirmedSales(?int $member)
    {
        $query = $this->table('orders')->selectSum('total')->where('status', 'confirmed');
        if ($member !== null) {
            $query->where('member_id', $member);
        }

        return (int) $query->get()->getRowArray()['total'];
    }

    private function commissionQuery(?int $member)
    {
        $query = $this->db->table('mlm_commissions c')
            ->join('sales_orders o', 'o.company_id = c.company_id AND o.id = c.order_id')
            ->where('c.company_id', $this->companyId);
        return $member === null ? $query : $query->where('c.member_id', $member);
    }

    private function payoutQuery(?int $member)
    {
        $query = $this->db->table('mlm_payouts p')->where('p.company_id', $this->companyId);
        return $member === null ? $query : $query->where('p.member_id', $member);
    }

    private function earned(?int $member): int
    {
        return (int) $this->commissionQuery($member)->selectSum('c.amount', 'amount')
            ->where('o.status', 'confirmed')->get()->getRowArray()['amount'];
    }

    private function payoutTotal(?int $member, array $statuses): int
    {
        return (int) $this->payoutQuery($member)->selectSum('p.amount', 'amount')
            ->whereIn('p.status', $statuses)->get()->getRowArray()['amount'];
    }

    private function balance(?int $member): int
    {
        return $this->earned($member) - $this->payoutTotal($member, ['requested', 'approved', 'paid']);
    }

    private function table(string $name, bool $scope = true)
    {
        $table = match ($name) {
            'accounts' => 'portal_accounts',
            'activity' => 'company_activity',
            'orders' => 'sales_orders',
            'products' => 'catalog_products',
            default => 'mlm_' . $name,
        };
        $query = $this->db->table($table);
        return $scope ? $query->where('company_id', $this->companyId) : $query;
    }

    private function record(string $table, array $input, string $key): array
    {
        $id = $this->integer($input, $key, 1, 4294967295);
        $row = $this->table($table)->where('id', $id)->get()->getRowArray();
        if ($row === null) {
            throw new DomainException('Choose a valid ' . $key . ' from this company.');
        }

        return $row;
    }

    private function integer(array $input, string $key, int $min, int $max): int
    {
        $value = $this->text($input, $key, 10);
        if (! ctype_digit($value) || (int) $value < $min || (int) $value > $max) {
            throw new DomainException('Enter a valid value for ' . str_replace('_', ' ', $key) . '.');
        }
        return (int) $value;
    }

    private function decimal(array $input, string $key, int $max): int
    {
        $value = $this->text($input, $key, 16);
        if (! preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/D', $value, $match)) {
            throw new DomainException('Enter a number with up to two decimal places for ' . str_replace('_', ' ', $key) . '.');
        }
        $scaled = (int) $match[1] * 100 + (int) str_pad($match[2] ?? '', 2, '0');
        if ($scaled > $max) {
            throw new DomainException('The value for ' . str_replace('_', ' ', $key) . ' is too high.');
        }
        return $scaled;
    }

    private function text(array $input, string $key, int $max): string
    {
        $value = $input[$key] ?? '';
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $max) {
            throw new DomainException('Enter a valid value for ' . str_replace('_', ' ', $key) . '.');
        }
        return trim($value);
    }
}
