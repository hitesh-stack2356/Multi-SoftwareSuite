<?php
$screen = 'guide';
$english = service('request')->getGet('lang') === 'en';
$en = require __DIR__ . '/english.php';
$workflows = require __DIR__ . '/workflows.php';
$say = static fn (string $hinglish, string $translation): string => $english ? $translation : $hinglish;
$guide = [
    'MLM' => ['Members, sponsor network, binary placement, products, orders, commission aur payouts manage karein.', 'Member aur product add karein → order confirm karein → commission dekhein → payout approve karke payment reference save karein. Return record karne par commission adjust hota hai.'],
    'CRM' => ['Leads, follow-up dates, source, interested product aur yearly reports dekhein.', 'Lead add karein → status update karein → next follow-up set karein → dashboard se progress dekhein.'],
    'Visit' => ['Locations, visits, vehicles, routes aur field activity records.', 'Location add karein → visit record banayein → date aur outcome save karein.'],
    'Inventory' => ['Godowns, item categories, stock entries, movements aur challans.', 'Godown aur item add karein → opening stock record karein → movements aur challans maintain karein.'],
    'HRMS' => ['Employee records, attendance, leave aur login summary.', 'Employee add karein → attendance ya leave request record karein → dashboard par user counts dekhein.'],
    'Website' => ['Banners, featured courses, page categories aur metadata.', 'Banner ya content add karein → order set karein → connected site ke liye publish karein.'],
    'LMS' => ['Courses, content, students, batches, fees aur receipts.', 'Course aur batch banayein → student add karein → enrolment aur fees record karein.'],
    'ECom' => ['Product categories, options, features, catalog aur orders.', 'Category banayein → product add karein → options set karein → order record karein.'],
    'Master' => ['Client records, project payments aur review follow-ups.', 'Client add karein → services select karein → 50%, 30% aur 20% instalment dates set karein → Client Radar dekhein.'],
    'Setup' => ['Company branding, demo access, roles, branches aur common statuses.', 'Company settings save karein → demo role banayein → client login ko required modules dein.'],
    'Owner' => ['Companies aur unke admin, member aur demo logins manage karein.', 'Company banayein → admin login dein → zarurat par access revoke ya restore karein.'],
    'Member' => ['Apni team, sales, commission aur payout history dekhein.', 'My dashboard se earnings dekhein → available balance se payout request karein.'],
];
$moduleConfig = config('MlmModules');
$colors = $moduleConfig->colors();
$tabs = $navigation;
if (! $demo) {
    $tabs['Common features'] = [];
    if ($account['member_id'] === null) {
        $tabs['Code reference'] = [];
    }
}
$requestedTab = service('request')->getGet('module');
$activeTab = is_string($requestedTab) && isset($tabs[$requestedTab]) ? $requestedTab : array_key_first($tabs);
$guideUrl = site_url('mlm/guide');
$codeNotes = require __DIR__ . '/code_notes.php';
$details = [
    'MLM' => [
        'overview' => 'Confirmed sales, earned commission aur paid ya pending payouts ka total dekhein.',
        'members' => 'Sales network mein har member ka naam, contact aur sponsor record rakhein.',
        'network' => 'Sponsor woh member hai jisne kisi ko invite kiya. Yahan direct referrals aur unka relation dekhein.',
        'accounts' => 'Member ke liye login password set karein taaki use apna dashboard mil sake.',
        'placement' => 'Member ko kisi parent ke Left ya Right slot mein rakhein. Sponsor relation commission ke liye alag record hota hai.',
        'products' => 'Sale ke liye product name aur price set karein. Archived product ko zarurat par restore karein.',
        'orders' => 'Seller, product aur quantity select karke sale save karein. Confirm se commission record hota hai. Pending order cancel ya edit kar sakte hain, aur confirmed order ka return record kar sakte hain.',
        'earnings' => 'Commission sale par member ya sponsor ki kamai hai. Order ke hisaab se earned aur reversed amount dekhein.',
        'payouts' => 'Payout member ki kamai ka payment hai. Request review karein, approve karein aur payment complete hone par reference save karein.',
        'settings' => 'Branding, seller commission, sponsor levels aur rank bonus set karein.',
        'activity' => 'Kis account ne kaunsa change kab kiya, uski entry dekhein.',
    ],
    'CRM' => [
        'dashboard' => 'Lead counts, follow-up aur status ke hisaab se sales progress dekhein.',
        'crm' => 'Lead ek enquiry ya potential customer hai. Contact, source, interested product aur agli follow-up date save karein.',
        'products' => 'Enquiry kis product ke liye hai, use product catalog se identify karein.',
        'lead-status' => 'Lead kis stage par hai, uska breakdown dekhein aur follow-up ki priority decide karein.',
    ],
    'Visit' => [
        'location-types' => 'Location ka type define karein, jaise office ya customer site.',
        'location-categories' => 'Locations ko reporting ya team use ke liye group karein.',
        'locations' => 'Visit ki jagah ka address aur latitude/longitude, yaani map coordinates, save karein.',
        'mobile-activity' => 'Field user, activity date aur mobile activity ka detail record karein.',
        'map-activity' => 'Date aur coordinates ke saath map activity ki entry rakhein.',
        'map-routes' => 'Route ka start, end aur distance record karein.',
        'visits' => 'Customer se meeting ki jagah, date aur outcome save karein.',
        'vehicles' => 'Field visits mein use hone wale vehicle ka registration number aur driver record karein.',
        'setup' => 'Visit workflow ke liye setting names aur unki values record karein.',
    ],
    'Inventory' => [
        'godown-categories' => 'Storage locations ko type ya purpose ke hisaab se group karein.',
        'godowns' => 'Godown stock rakhne ki jagah hai. Har location ka naam aur address save karein.',
        'item-categories' => 'Items ko group karein, jaise raw material ya finished goods.',
        'item-units' => 'Quantity ki measurement define karein, jaise Piece, Box ya Kg.',
        'items' => 'Item ka naam, category, unit aur SKU, yaani item pehchaan code, save karein.',
        'item-variants' => 'Ek item ke size, colour ya model jaise variants aur unke codes record karein.',
        'transaction-types' => 'Stock aane, jaane ya transfer hone ki movement type record karein.',
        'item-stock' => 'Kis item ki kitni quantity kis godown mein hai, uski entry rakhein.',
        'challans' => 'Challan maal bhejne ka record hai. Dispatch date, source, destination aur quantity save karein.',
        'inventory-log' => 'Item movement ki date aur quantity ka history record rakhein.',
        'stock' => 'Kisi date par godown ka stock total snapshot ke roop mein save karein.',
    ],
    'HRMS' => [
        'employees' => 'Employee code, email, department aur joining date record karein.',
        'attendance' => 'Employee ki date-wise check-in aur check-out timings save karein.',
        'daily-attendance' => 'Kisi din ke present aur absent employee counts record karein.',
        'leave-types' => 'Sick leave, casual leave jaise types aur annual allowance set karein.',
        'leave-requests' => 'Employee ki leave dates aur reason save karein.',
    ],
    'Website' => [
        'websites' => 'Har site ka URL register karein. About, Courses, Faculty ya custom page mein title, text, formatting aur image set karein. Publish ke baad connected site apne layout mein content render karti hai.',
        'featured-courses' => 'Home page par dikhane ke liye course aur display order record karein.',
        'banners' => 'Banner image, click karne par khulne wala link aur display order set karein.',
        'page-categories' => 'Website pages ke groups banayein. Slug URL mein use hone wala chhota naam hai.',
        'metadata' => 'Page path aur meta description record karein. Meta description page ka chhota search summary hai.',
    ],
    'LMS' => [
        'certificates' => 'Student name, admission number, course, joining date, end date aur duration in months ek certificate record mein rakhein.',
        'course-categories' => 'Courses ko topic ya program type ke hisaab se group karein.',
        'courses' => 'Course ka naam, code, category aur fee record karein.',
        'course-content' => 'Course ke study links aur notes save karein.',
        'subjects' => 'Course ke andar padhaye jaane wale subjects add karein.',
        'topics' => 'Subject ko individual lessons ya topics mein divide karein.',
        'students' => 'Student code, email aur phone save karein.',
        'student-courses' => 'Enrolment, yaani student ka course registration, course aur date ke saath record karein.',
        'fee-collection' => 'Student se mili fee, amount aur payment date save karein.',
        'receipts' => 'Fee payment ka receipt number aur amount record karein.',
        'fee-calendar' => 'Student ki upcoming fee due date aur payable amount dekhein.',
        'batches' => 'Batch, yaani course chalne wala group, uski start aur end dates ke saath save karein.',
    ],
    'ECom' => [
        'product-categories' => 'Catalog ke products ko group karein aur har group ka URL slug save karein.',
        'product-features' => 'Product ki specifications record karein, jaise material ya capacity.',
        'product-options' => 'Product ke selectable choices record karein, jaise size ya add-on.',
        'products' => 'Shared Products list se catalog ka name, price aur status manage karein.',
        'orders' => 'Shared Orders list se product ki sale, quantity aur order status track karein.',
    ],
    'Master' => [
        'clients' => 'Client ka contact, website, selected services, project total aur payment status save karein. Due date paisa milne ki expected date hai. Received on actual payment date hai. Review aur hosting details bhi isi record mein rakhein.',
        'client-radar' => 'Upcoming aur overdue payments, reviews aur missing dates dekhein. Client name par click karke uski instalment details kholein.',
    ],
    'Setup' => [
        'branches' => 'Office ya operating location ka branch code, email aur address save karein.',
        'company' => 'Company ka display name, logo, colour aur MLM commission settings manage karein.',
        'roles' => 'Role permissions ka reusable group hai. Demo users ko dikhne wale modules select karein.',
        'users' => 'Members ke login credentials manage karein.',
        'demo-access' => 'Client ko read-only demo login dein aur uske liye modules select karein.',
        'status-settings' => 'Status ka label aur colour set karein. Available in forms se option selection control hota hai. Default naye record mein pehle se select hota hai.',
    ],
    'Owner' => ['companies' => 'Companies add karein aur authorised users ka access manage karein. Access revoke karne se us login ka istemal rukta hai.'],
    'Member' => ['overview' => 'My Dashboard se apni sales aur earnings dekhein. My Team par sponsor network, My Sales par recorded orders aur My Payouts par available balance aur request history milegi.'],
];
?>
<!doctype html>
<html lang="<?= $english ? 'en' : 'hi-Latn' ?>">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Software Guide</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
    <?php if ($demo): ?><style>
        .guide-assigned .nav-container,.guide-assigned .mobile-topbar-header,.guide-assigned .toggle-btn { display:none!important; visibility:hidden!important; }
        .guide-assigned .page-wrapper,.guide-assigned:has(.syndash-modules) .page-wrapper { width:100%; margin:0!important; padding:0; }
        .guide-assigned .page-content { width:100%; max-width:none; margin:0; padding:26px 30px; }
        .guide-assigned .guide-document { width:100%; max-width:none; }
        .guide-assigned .guide-section { padding:22px; margin-bottom:16px; border:1px solid #e6def2; border-radius:16px; background:#fff; box-shadow:0 3px 14px #182a440a; }
        .guide-assigned .guide-section h2 { font-size:1.3rem; }
        .guide-assigned .guide-section dl { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr)); gap:10px; margin:0 0 18px; }
        .guide-assigned .guide-topic { min-width:0; padding:13px 15px; border:1px solid #e0e5ef; border-radius:11px; background:#fff; }
        .guide-assigned .guide-topic dt { margin:0 0 5px; }
        .guide-assigned .guide-topic dd { margin:0; color:#53627d; }
        .guide-assigned .guide-module-tabs { display:flex; flex-wrap:nowrap; gap:6px; overflow-x:auto; padding:6px; border:1px solid #d9e2ee; border-radius:12px; background:#fff; }
        .guide-assigned .guide-module-tabs .nav-link { flex:none; white-space:nowrap; color:#315d66; border:1px solid transparent; border-radius:9px; font-weight:650; }
        .guide-assigned .guide-module-tabs .nav-link[aria-current="page"] { color:#fff; background:#265782; }
        .guide-assigned .page-heading { align-items:center; }
        .guide-assigned .guide-language { display:flex; align-items:flex-end; gap:8px; margin:0; }
        .guide-assigned .guide-language label { margin:0; }
        .guide-assigned .guide-language select { min-width:150px; }
        @media(max-width:700px) { .guide-assigned .page-content { padding:18px 16px; } .guide-assigned .page-heading { align-items:flex-start; flex-direction:column; } .guide-assigned .guide-language { width:100%; } }
    </style><?php endif ?>
</head>
<body>
<div class="wrapper syndash-workspace<?= $demo ? ' guide-assigned' : '' ?>">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company', 'screen')) ?>
    <div class="page-wrapper"><main class="page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account') + ['screen' => $screen, 'moduleLabel' => $demo ? 'Guide' : null]) ?>
        <div class="page-heading">
            <h1 class="mb-0">Software Guide</h1>
            <form method="get" action="<?= esc(site_url('mlm/guide'), 'attr') ?>" class="guide-language">
                <?php if ($activeTab !== null): ?><input type="hidden" name="module" value="<?= esc($activeTab, 'attr') ?>"><?php endif ?>
                <label class="m-0"><?= $say('Guide ki language', 'Guide language') ?>
                    <select name="lang">
                        <option value="hi" <?= $english ? '' : 'selected' ?>>Hinglish</option>
                        <option value="en" <?= $english ? 'selected' : '' ?>>English</option>
                    </select>
                </label>
                <button class="btn btn-outline-primary" type="submit"><?= $say('Apply karein', 'Apply') ?></button>
            </form>
        </div>
        <p class="muted mb-4"><?= $demo
            ? $say('Aapke demo mein enabled modules ki summary aur sample workflows.', 'Summary and sample workflows for your enabled demo modules.')
            : $say('Software ke modules, features aur codes ka reference.', 'A reference for the software’s modules, features and codes.') ?></p>
        <nav class="nav nav-tabs flex-wrap mb-4 guide-module-tabs" aria-label="Guide modules">
            <?php foreach ($tabs as $module => $pages): ?>
                <a class="nav-link<?= $activeTab === $module ? ' active' : '' ?>" <?= $activeTab === $module ? 'aria-current="page"' : '' ?>
                    href="<?= esc($guideUrl . '?' . http_build_query(['module' => $module, 'lang' => $english ? 'en' : 'hi']), 'attr') ?>"><?= esc($module) ?></a>
            <?php endforeach ?>
        </nav>
        <article class="guide-document">
            <?php foreach (array_intersect_key($navigation, [$activeTab => true]) as $module => $pages): ?>
                <?php
                $dashboard = reset($pages);
                $destination = $demo ? 'mlm/demo/' . $module : $dashboard[1];
                $steps = $demo ? $say('Demo kholkar module ke tabs aur sample records dekhein.', 'Open the demo to explore its tabs and sample records.')
                    : $say($guide[$module][1], $en[$module]['steps']);
                ?>
                <section class="guide-section" id="guide-<?= esc(strtolower($module), 'attr') ?>" style="--guide-color:<?= $colors[$module] ?? '#265782' ?>">
                    <h2 class="mb-2"><?= view('mlm/shared/icons/workspace_icon', ['iconName' => $module]) ?> <?= esc(match ($module) {
                        'MLM' => 'MLM · Multi-Level Marketing', 'CRM' => 'CRM · Customer Relationship Management',
                        'HRMS' => 'HRMS · Human Resources Management System', 'LMS' => 'LMS · Learning Management System',
                        'ECom' => 'ECom · E-Commerce', default => $module,
                    }) ?></h2>
                    <p><?= esc($say($guide[$module][0], $en[$module]['summary'])) ?></p>
                    <h3><?= $say('Screens aur unka kaam', 'Screens and what they do') ?></h3>
                    <dl>
                        <?php foreach ($pages as $key => [$name, $path]): ?>
                            <div class="guide-topic"><dt><a href="<?= esc($demo
                                ? site_url('mlm/demo/' . rawurlencode($module) . '/' . rawurlencode($key))
                                : $moduleConfig->pageUrl($path), 'attr') ?>"><?= esc($name) ?></a></dt>
                            <dd><?= esc($say(
                                $details[$module][$key] ?? 'Is module ka overview aur available record lists yahan milti hain.',
                                $en[$module][$key] ?? 'See this module’s overview and available record lists.'
                            )) ?></dd></div>
                        <?php endforeach ?>
                    </dl>
                    <?php if (! $demo): ?>
                        <h3><?= $say('Client se requirements kya poochhein', 'Client requirements to confirm') ?></h3>
                        <ul>
                            <li><?= $say('Kaun record add, edit, approve ya export karega? Kaun se buttons har user ke daily workflow mein chahiye?', 'Who adds, edits, approves or exports records? Which buttons does each user need in their daily workflow?') ?></li>
                            <li><?= $say('Har field ke liye decide karein ki woh optional, required ya hidden hogi. Dropdown ke choices aur default value client se confirm karein.', 'Decide whether each field is optional, required or hidden. Confirm dropdown choices and defaults with the client.') ?></li>
                            <li><?= esc($say(...match ($module) {
                                'MLM', 'ECom' => ['Product, seller, quantity, commission approval aur order export ke columns confirm karein.', 'Confirm product, seller, quantity, commission approval and export columns.'],
                                'CRM' => ['Lead source, interested product, status stages aur follow-up dates decide karein.', 'Agree on lead sources, products of interest, pipeline stages and follow-up dates.'],
                                'Master' => ['Contact details, Address, City, State, Pincode, services aur payment due dates mein kaun se fields chahiye?', 'Which contact details, Address, City, State, Pincode, services and payment due dates are needed?'],
                                'Inventory' => ['SKU, stock units, warehouse, quantity aur dispatch information confirm karein.', 'Confirm the SKU, stock units, warehouses, quantities and dispatch details.'],
                                'HRMS' => ['Employee code, department, leave rules aur attendance time fields confirm karein.', 'Confirm employee codes, departments, leave rules and attendance time fields.'],
                                'Visit' => ['Customer location, visit date, outcome, coordinates aur route fields confirm karein.', 'Confirm customer locations, visit dates, outcomes, coordinates and route fields.'],
                                'Website' => ['Banner image, target link, display order aur publish control decide karein.', 'Decide on banner images, destination links, display order and publishing controls.'],
                                'LMS' => ['Course aur student codes, batch dates, fee due dates aur receipts ke fields confirm karein.', 'Confirm course and student codes, batch dates, fee due dates and receipt fields.'],
                                default => ['Login access, form responsibility aur status changes ka approval confirm karein.', 'Confirm sign-in access, form ownership and approval for status changes.'],
                            })) ?></li>
                        </ul>
                    <?php endif ?>
                    <?php if ($demo || ! isset($workflows[$module])): ?>
                        <h3><?= $say('Kaise shuru karein', 'How to get started') ?></h3>
                        <p><?= esc($steps) ?></p>
                    <?php else: ?>
                        <?php foreach ($workflows[$module] as [[$hiTitle, $enTitle], $instructions]): ?>
                            <h3><?= esc($say($hiTitle, $enTitle)) ?></h3>
                            <ol class="guide-steps">
                                <?php foreach ($instructions as [$hiStep, $enStep]): ?>
                                    <li><?= esc($say($hiStep, $enStep)) ?></li>
                                <?php endforeach ?>
                            </ol>
                        <?php endforeach ?>
                    <?php endif ?>
                    <?php if (! $demo && isset($codeNotes[$module])): ?>
                        <h3><?= $say('Code mein kya hota hai', 'What happens in the code') ?></h3>
                        <ol class="guide-steps">
                            <?php foreach ($codeNotes[$module] as [$symbol, $hiNote, $enNote]): ?>
                                <li><code><?= esc($symbol) ?></code><br><?= esc($say($hiNote, $enNote)) ?></li>
                            <?php endforeach ?>
                        </ol>
                    <?php endif ?>
                    <a href="<?= esc(site_url($destination), 'attr') ?>"><?= $demo ? $say('Demo kholein', 'Open demo') : $say('Module kholein', 'Open module') ?> <span aria-hidden="true">→</span></a>
                </section>
            <?php endforeach ?>
            <?php if ($activeTab === 'Common features'): ?>
                <section class="guide-section" id="guide-common">
                    <h2><?= $say('Common features', 'Common features') ?></h2>
                    <dl>
                    <?php if ($english): ?>
                        <dt>Search and filters</dt><dd>Find a name or reference. Use status and date filters to narrow results. Clear resets the filters.</dd>
                        <dt>Details, Edit and Add</dt><dd>Read a saved entry, make changes or create a new record.</dd>
                        <dt>Current, Bin and All Records</dt><dd>Where available, Current shows regular entries, Bin shows archived entries and All Records shows both. Restore returns an archived record to the current list.</dd>
                        <dt>CSV, PDF and watermark</dt><dd>CSV means comma-separated values and opens in spreadsheets. PDF means Portable Document Format and preserves the page layout. Choose columns in the download dialog. The PDF can include text or an uploaded logo as a faint watermark.</dd>
                        <dt>Project services</dt><dd>Web covers website work. GMB is the previous name for Google Business Profile. SEO means Search Engine Optimisation. App covers application development. Hosting keeps the site or app available online.</dd>
                        <dt>Project and payment status</dt><dd>Working means in progress. Completed means finished. Cancelled means stopped. Pending means payment is due, Hold means temporarily paused and Rejected means the entry was declined. Your company’s configured labels appear in forms.</dd>
                        <dt>Profile and sign out</dt><dd>Open the profile menu to view your account and role, change your password or sign out.</dd>
                    <?php else: ?>
                        <dt>Search aur filters</dt><dd>Search se naam ya reference dhoondhein. Status aur date filters se list chhoti karein. Clear se filters reset karein.</dd>
                        <dt>Details, Edit aur Add</dt><dd>Details mein saved entry padhein, Edit se use update karein aur Add se naya record banayein.</dd>
                        <dt>Current, Bin aur All Records</dt><dd>Current mein regular entries, Bin mein archived entries aur All Records mein dono dikhte hain, jahan ye tabs available hain. Restore se archived entry wapas laayein.</dd>
                        <dt>CSV, PDF aur watermark</dt><dd>MLM reports mein CSV spreadsheet ke liye hai aur PDF sharing ke liye. PDF options mein Yes se apna logo upload karein ya No se bina logo download karein. Watermark page par dikhne wala halka text ya logo hai.</dd>
                        <dt>Project services</dt><dd>Web website ka kaam hai. GMB Google Business Profile management hai. SEO search results mein site ki visibility par kaam hai. App application development hai. Server Hosting website ya app ko online chalane ke liye server service hai.</dd>
                        <dt>Project aur payment status</dt><dd>Working ka matlab kaam chal raha hai, Completed ka matlab kaam poora hai, aur Cancelled ka matlab kaam band ho gaya. Pending payment baaki hai, Hold par payment temporarily roka gaya hai, aur Rejected entry accept nahi hui. Company ke configured labels screen par dikhte hain.</dd>
                        <dt>Profile aur sign out</dt><dd>Header mein profile se apna account aur role dekhein, password badlein ya sign out karein.</dd>
                    <?php endif ?>
                    </dl>
                </section>
            <?php endif ?>
            <?php if ($activeTab === 'Code reference'): ?>
                <section class="guide-section" id="guide-code">
                    <h2><?= $say('Codes ka matlab', 'Code reference') ?></h2>
                    <h3><?= $say('Record codes', 'Record codes') ?></h3>
                    <dl>
                        <dt><code>Order number</code></dt><dd><?= $say('Sale save hone par milne wala unique reference. Isse order dhoondh ya export kar sakte hain.', 'The unique reference generated when a sale is saved. Use it to find or export that order.') ?></dd>
                        <dt><code>SKU</code> · Stock Keeping Unit</dt><dd><?= $say('Stock item ya variant ko pehchanne ka code.', 'Identifies a stock item or variant.') ?></dd>
                        <dt><code>Course code</code>, <code>Student code</code>, <code>Employee code</code>, <code>Branch code</code></dt><dd><?= $say('Course, student, employee aur branch record ki apni pehchaan.', 'References used to identify a course, student, employee or branch record.') ?></dd>
                        <dt><code>Receipt number</code>, <code>Payment reference</code>, <code>Variant code</code></dt><dd><?= $say('Fee receipt, payment transaction aur item variant ko pehchanne ke references.', 'Identify a fee receipt, payment transaction or item variant.') ?></dd>
                        <dt><code>HTTP 400 / 403 / 404 / 422 / 429 / 500 / 503</code></dt><dd><?= $say('Invalid request, blocked access, missing page, invalid form data, bahut zyada requests, server error aur temporary service issue.', 'Invalid request, blocked access, missing page, invalid form data, too many requests, server error and temporary service unavailability, respectively.') ?></dd>
                    </dl>
                    <h3><?= $say('Source code map', 'Source code map') ?></h3>
                    <dl>
                        <?php foreach ([
                            'Routes.php' => ['URL ko us controller action se jodta hai jo request handle karta hai.', 'Maps URLs to the controller actions that handle requests.'],
                            'Controllers/Mlm/Mlm.php' => ['Login, profile, members aur guide ke actions handle karta hai.', 'Handles portal sign-in, profiles, members and the guide.'],
                            'Controllers/Mlm/MlmBusiness.php / Models/Mlm/MlmOperations.php' => ['MLM products, orders, commission, payouts aur reports ka workflow handle karte hain.', 'Handle the product, order, commission, payout and report workflows.'],
                            'Crm/Crm.php / CrmLeadWebhook.php' => ['Leads, follow-ups aur connected enquiry submission handle karte hain.', 'Handle leads, follow-ups and enquiries from connected sources.'],
                            'CompanyRecords.php / MlmModules.php' => ['List aur form ka shared kaam chalate hain. Config tab aur field names rakhta hai.', 'Handle shared list and form work. Config stores tab and field names.'],
                            'School/School.php / School/Fees.php / School/Certificates.php' => ['School, fees, receipts aur certificates ke alag pages handle karte hain.', 'Handle separate School, fees, receipt and certificate pages.'],
                            'Setup/Access.php / Setup/SetupModel.php / CompanyStatuses.php' => ['Access roles aur company ke status rules handle karte hain.', 'Handle access roles and company status rules.'],
                            'Website/Api.php' => ['Connected website ko published content deta hai aur enquiries receive karta hai.', 'Supplies published content to a connected website and receives enquiries.'],
                            'MlmReportPdf.php / mlm_report.py' => ['Report rows ko PDF renderer tak bhejte hain aur logo, watermark aur table ke saath PDF banate hain.', 'Pass report rows to the PDF renderer and build the document with its table, logo and watermark.'],
                            'Views / Migrations' => ['Views screen ka HTML banati hain. Migrations database structure ke changes define karti hain.', 'Views render the interface. Migrations define changes to the database structure.'],
                        ] as $file => [$hi, $translation]): ?>
                            <dt><code><?= esc($file) ?></code></dt><dd><?= esc($say($hi, $translation)) ?></dd>
                        <?php endforeach ?>
                    </dl>
                </section>
            <?php endif ?>
        </article>
    </main></div>
</div>
</body>
</html>
