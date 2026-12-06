<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class MlmModules extends BaseConfig
{
    public const WEBSITE_RECORDS = ['lms_courses', 'lms_subjects', 'lms_topics', 'lms_batches', 'website_banners'];
    public const CLIENT_SERVICES = ['Web', 'GMB', 'SEO', 'App', 'Server Hosting'];

    public const SCHOOL_CLASS_LEVELS = [
        -2 => 'Nursery', -1 => 'LKG', 0 => 'UKG',
        1 => 'Class 1', 2 => 'Class 2', 3 => 'Class 3', 4 => 'Class 4',
        5 => 'Class 5', 6 => 'Class 6', 7 => 'Class 7', 8 => 'Class 8',
        9 => 'Class 9', 10 => 'Class 10', 11 => 'Class 11', 12 => 'Class 12',
    ];

    public const SCHOOL_SHARED_PAGES = [
        'students' => ['Students', 'lms', 'students'],
        'certificates' => ['Certificates', 'lms', 'certificates'],
        'classes' => ['Classes', 'lms', 'courses'],
        'sections' => ['Sections', 'lms', 'batches'],
        'admissions' => ['Admissions', 'lms', 'student-courses'],
        'fees' => ['Fees & dues', 'lms', 'fee-calendar'],
        'payments' => ['Fee collection', 'lms', 'fee-collection'],
        'receipts' => ['Receipts', 'lms', 'receipts'],
        'teachers' => ['Teachers', 'hrms', 'employees'],
    ];

    public static function schoolFeeStatus(int $total, int $paid, ?string $due): array
    {
        return match (true) {
            $total <= 0 => ['No fee', 'neutral'],
            $paid >= $total => ['Paid', 'paid'],
            $due !== null && $due !== '' && $due < date('Y-m-d') => ['Overdue', 'overdue'],
            default => ['Pending', 'pending'],
        };
    }

    public static function schoolFieldLabel(string $column, string $fallback): string
    {
        return match ($column) {
            'field_course' => 'Class',
            'field_batch' => 'Section',
            'field_enrolment_date' => 'Admission date',
            'field_total_fee', 'field_fee' => 'School fees (₹)',
            default => $fallback,
        };
    }

    public function recordTable(string $module, string $type): string
    {
        return str_replace('-', '_', $module . '_' . $type);
    }

    public function fieldColumn(string $label): string
    {
        if ($label === 'City / area') {
            return 'field_city';
        }

        return 'field_' . trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($label)), '_');
    }

    public function colors(): array
    {
        return [
            'Home' => '#603ab2', 'MLM' => '#6335b4', 'CRM' => '#74379e',
            'Visit' => '#166953', 'API' => '#335a9b', 'Inventory' => '#a74221',
            'HRMS' => '#0b6776', 'Website' => '#326f35', 'LMS' => '#3448aa',
            'School' => '#38519b', 'ECom' => '#a93453', 'Master' => '#315d66', 'Setup' => '#595173',
        ];
    }

    // Hinglish: har module field ka label aur input type yahan define hota hai.
    public array $sections = [
        'visit' => ['Visit', [
            'location-types' => ['Location types'],
            'location-categories' => ['Location categories'],
            'locations' => ['Locations', 'Address|textarea', 'Latitude|number', 'Longitude|number'],
            'mobile-activity' => ['Mobile activity', 'User|text', 'Activity date|date', 'Activity details|textarea'],
            'map-activity' => ['Map activity', 'Activity date|date', 'Latitude|number', 'Longitude|number'],
            'map-routes' => ['Map routes', 'Start location|text', 'End location|text', 'Distance (km)|number'],
            'visits' => ['Visits', 'Customer|text', 'Location|text', 'Visit date|date', 'Outcome|textarea'],
            'vehicles' => ['Vehicles', 'Registration number|text', 'Driver|text'],
            'setup' => ['Visit setup', 'Setting value|text'],
        ]],
        'api' => ['API', [
            'endpoints' => ['Endpoint directory', 'HTTP method|text', 'Endpoint path|text', 'Description|textarea'],
        ]],
        'inventory' => ['Inventory', [
            'godown-categories' => ['Godown categories'],
            'godowns' => ['Godowns', 'Category|text', 'Location|textarea'],
            'item-categories' => ['Item categories'], 'item-units' => ['Item units', 'Symbol|text'],
            'items' => ['Items', 'SKU|text', 'Category|text', 'Unit|text'],
            'item-variants' => ['Item variants', 'Item|text', 'Variant code|text'],
            'transaction-types' => ['Transaction types', 'Movement direction|text'],
            'item-stock' => ['Item stock', 'Item|text', 'Godown|text', 'Quantity|number'],
            'challans' => ['Challans', 'Challan date|date', 'From godown|text', 'To location|text', 'Quantity|number'],
            'inventory-log' => ['Inventory log', 'Item|text', 'Transaction date|date', 'Movement quantity|number'],
            'stock' => ['Stock summary records', 'Godown|text', 'Quantity|number', 'Snapshot date|date'],
        ]],
        'hrms' => ['HRMS', [
            'employees' => ['Employees', 'Employee code|text', 'Email|email', 'Department|text', 'Joining date|date', 'Phone|tel', 'Monthly salary|number'],
            'attendance' => ['Attendance', 'Employee|text', 'Date|date', 'Check-in|time', 'Check-out|time'],
            'daily-attendance' => ['Daily attendance summaries', 'Date|date', 'Present count|number', 'Absent count|number'],
            'leave-types' => ['Leave types', 'Annual allowance|number'],
            'leave-requests' => ['Leave requests', 'Employee|text', 'From date|date', 'To date|date', 'Reason|textarea'],
        ]],
        'website' => ['Website', [
            'featured-courses' => ['Courses on home page', 'Course|text', 'Display order|number'],
            'banners' => ['Banners', 'Image URL|url', 'Link URL|url', 'Display order|number'],
            'page-categories' => ['Page categories', 'Slug|text'],
            'metadata' => ['Page metadata', 'Page path|text', 'Meta description|textarea'],
        ]],
        'lms' => ['LMS', [
            'course-categories' => ['Course categories'],
            'courses' => ['Courses', 'Course code|text', 'Category|text', 'Fee (₹)|number', 'Duration (months)|number'],
            'course-content' => ['Course content', 'Course|text', 'Content link|url', 'Content notes|textarea'],
            'subjects' => ['Subjects', 'Course|text'], 'topics' => ['Topics', 'Subject|text', 'Course|text', 'Day number|number'],
            'students' => ['Students', 'Student code|text', 'Email|email', 'Phone|tel', "Father's name|text", "Address|textarea"],
            'student-courses' => ['Student courses', 'Student|text', 'Course|text', 'Enrolment date|date', 'Batch|text', 'Total fee (₹)|number', 'End date|date', 'Duration (months)|number', 'Teacher|text'],
            'fee-collection' => ['Fee collection', 'Student|text', 'Amount (₹)|number', 'Payment date|date', 'Course|text', 'Payment mode|text', 'Due date|date', 'Notes|textarea'],
            'receipts' => ['Receipts', 'Student|text', 'Receipt number|text', 'Amount (₹)|number', 'Course|text', 'Payment mode|text', 'Payment date|date'],
            'fee-calendar' => ['Student fee calendar', 'Student|text', 'Due date|date', 'Amount (₹)|number'],
            'batches' => ['Batches', 'Course|text', 'Start date|date', 'End date|date'],
            'certificates' => ['Certificates', 'Admission number|text', 'Course|text', 'Joining date|date', 'End date|date', 'Duration (months)|number', 'Batch|text'],
        ]],
        'school' => ['School', [
            'attendance' => ['Teacher attendance', 'Teacher|school-teacher', 'Attendance date|date', 'Attendance status|school-attendance', 'Notes|textarea'],
            'timetable' => ['Timetable', 'Season|school-season', 'Period type|school-period-type', 'Class|school-class', 'Section|text', 'Subject|text', 'Teacher|school-teacher', 'Weekday|school-weekday', 'Period number|number', 'Start time|time', 'End time|time'],
            'exams' => ['Exams', 'Class|school-class', 'Subject|text', 'Exam date|date', 'Maximum marks|number'],
            'bus-routes' => ['Bus routes', 'Bus number|text', 'Stops|textarea', 'Driver name|text', 'Driver phone|tel', 'Capacity|number', 'Driver email|email'],
            'transport-assignments' => ['Student transport', 'Student|school-student', 'Bus route|school-route', 'Pickup stop|text', 'Drop stop|text', 'Bus fee|number', 'Bus fee paid|number', 'Bus fee due date|date'],
            'teacher-salaries' => ['Teacher salaries', 'Teacher|school-teacher', 'Salary month|date', 'Salary due|number', 'Salary paid|number', 'Payment date|date'],
            'games' => ['Games & sports', 'Student|school-student', 'Class|school-class', 'Section|school-section', 'Game / sport|text', 'Event date|date', 'Achievement / position|text', 'Participation status|school-game-status'],
        ]],
        'ecom' => ['ECom', [
            'product-categories' => ['Product categories', 'Slug|text'],
            'product-features' => ['Product features', 'Product|text', 'Feature value|text'],
            'product-options' => ['Product options', 'Product|text', 'Option value|text'],
        ]],
        'master' => ['Master', [
            'clients' => ['Clients', 'Contact name|text', 'Email|email', 'Phone|tel', 'Address|textarea',
                'Website|url', 'Project or service|text', 'Payment status|text', 'Project total (₹)|number',
                '50% due date|date', '50% received on|date', '30% due date|date', '30% received on|date',
                '20% due date|date', '20% received on|date', 'Next review|date', 'Review notes|textarea',
                'Hosting notes|textarea', 'City|text', 'State|text', 'Pincode|pin'],
        ]],
        'setup' => ['Setup', [
            'branches' => ['Branches', 'Branch code|text', 'Branch in-charge|text', 'Email|email', 'Address|textarea', 'City / area|text', 'Assigned tab / module|branchtab'],
        ]],
    ];

    public array $links = [
        'MLM' => [
            'overview' => ['Dashboard', 'mlm/business/overview'],
            'members' => ['Members', 'mlm/members'],
            'network' => ['Sponsor network', 'mlm/network'],
            'accounts' => ['Member logins', 'mlm/business/accounts'],
            'placement' => ['Binary placement', 'mlm/business/placement'],
            'products' => ['Products', 'mlm/business/products'],
            'orders' => ['Orders', 'mlm/business/orders'],
            'earnings' => ['Commission', 'mlm/business/earnings'],
            'payouts' => ['Payouts', 'mlm/business/payouts'],
            'activity' => ['Activity report', 'mlm/business/activity'],
        ],
        'CRM' => [
            'crm-dashboard' => ['Dashboard', 'mlm/crm/dashboard'],
            'crm' => ['Leads and follow-ups', 'mlm/crm'],
        ],
    ];

    public function navigation(): array
    {
        $modules = [];
        foreach ($this->sections as $slug => [$label, $types]) {
            $modules[$label] = ['dashboard' => ['Dashboard', 'mlm/modules/' . $slug]];
            foreach ($types as $key => [$name]) {
                $modules[$label][$key] = [$name, 'mlm/modules/' . $slug . '/' . $key];
            }
        }

        foreach (self::SCHOOL_SHARED_PAGES as $page => [$name]) {
            $route = $page === 'certificates'
                ? 'mlm/school/certificates/generate'
                : 'mlm/school/records/' . $page;
            $modules['School']['school-' . $page] = [$name, $route];
        }
        $modules['School']['school-exports'] = ['CSV Downloads', 'mlm/school/exports'];
        $modules['School']['school-documents'] = ['Documents', 'mlm/school/documents'];
        $modules['School']['school-settings'] = ['Settings', 'mlm/school/settings'];

        $modules['ECom']['products'] = ['Products', 'mlm/business/products'];
        $modules['Website']['websites'] = ['Connected sites & pages', 'mlm/websites'];
        $modules['ECom']['orders'] = ['Orders', 'mlm/business/orders'];
        $modules['Setup']['company'] = ['My Company', 'mlm/setup/company'];
        $modules['Setup']['users'] = ['Member logins', 'mlm/setup/member-logins'];
        $modules['Setup']['demo-access'] = ['Demo access', 'mlm/access'];
        $modules['Setup']['status-settings'] = ['Status settings', 'mlm/status-settings'];
        $modules['Setup']['form-fields'] = ['Form fields', 'mlm/form-fields'];
        $navigation = $this->links + $modules;
        unset($navigation['API']);
        $navigation['Master']['client-radar'] = ['Client Radar', 'mlm/client-radar'];
        $navigation['CRM']['products'] = ['Products', 'mlm/business/products'];
        $navigation['CRM']['lead-status'] = ['Lead status', 'mlm/crm/dashboard#lead-status'];

        return $navigation;
    }

    public function pageUrl(string $path): string
    {
        [$route, $fragment] = array_pad(explode('#', $path, 2), 2, '');

        return site_url($route) . ($fragment === '' ? '' : '#' . rawurlencode($fragment));
    }

    public function demoNavigation(): array
    {
        $navigation = $this->navigation();
        unset($navigation['Setup'], $navigation['API']);
        $navigation['School'] = array_intersect_key($navigation['School'], array_flip([
            'attendance', 'timetable', 'exams', 'games', 'school-students', 'school-classes', 'school-sections',
            'bus-routes', 'transport-assignments',
        ]));
        unset($navigation['Master']['client-radar']);
        unset($navigation['Website']['websites']);
        // Hinglish: Website access demo login mein bhi connected-site editor tak jayega.
        $navigation['Website']['websites'] = ['Connected sites & pages', 'mlm/demo/Website/websites'];
        unset($navigation['MLM']['accounts'], $navigation['MLM']['settings'], $navigation['MLM']['activity']);

        return $navigation;
    }
}
