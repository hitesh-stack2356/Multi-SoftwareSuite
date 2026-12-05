<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Keep the root application focused on the MLM portal.
$routes->get('website-api/(:num)/content', 'Website\\Api::content/$1');
$routes->get('website-pages/(:alphanum)', 'Website\\ManagedWebsites::feed/$1');
$routes->get('website-media/(:segment)', 'Website\\ManagedWebsites::media/$1');
$routes->get('verify-certificate/(:alphanum)', 'Lms\\Certificates::verifyCertificate/$1');
$routes->post('website-api/(:num)/enquiries', 'Website\\Api::enquiry/$1');

$routes->get('/', 'Mlm\\Mlm::index');

$routes->group('mlm', static function (RouteCollection $routes): void {
    $routes->get('/', 'Mlm\\Mlm::index');
    $routes->group('', ['filter' => 'csrf'], static function (RouteCollection $routes): void {
        $routes->get('login', 'Mlm\\Mlm::login');
        $routes->post('login', 'Mlm\\Mlm::authenticate');
        $routes->post('logout', 'Mlm\\Mlm::logout');
        $routes->get('profile', 'Mlm\\Mlm::profile');
        $routes->get('guide', 'Mlm\\Mlm::guide');
        $routes->post('profile/password', 'Mlm\\Mlm::changePassword');
        $routes->get('companies', 'Mlm\\Mlm::companies');
        $routes->post('companies', 'Mlm\\Mlm::createCompany');
        $routes->get('companies/(:num)', 'Mlm\\Mlm::companies/$1');
        $routes->post('companies/(:num)', 'Mlm\\Mlm::updateCompany/$1');
        $routes->post('companies/(:num)/password', 'Mlm\\Mlm::resetCompanyPassword/$1');
        $routes->post('companies/(:num)/accounts/(:num)', 'Mlm\\Mlm::changeLoginAccess/$1/$2');
        $routes->get('members', 'Mlm\\Mlm::members');
        $routes->post('members', 'Mlm\\Mlm::createMember');
        $routes->get('network', 'Mlm\\Mlm::members/network');
        $routes->get('members/(:num)', 'Mlm\\Mlm::members/members/$1');
        $routes->post('members/(:num)', 'Mlm\\Mlm::updateMember/$1');
        $routes->get('setup/company', 'Mlm\\MlmBusiness::setupCompany');
        $routes->get('setup/member-logins', 'Mlm\\MlmBusiness::setupMemberLogins');
        $routes->get('business/(:segment)', 'Mlm\\MlmBusiness::page/$1');
        $routes->get('home', 'Mlm\\MlmBusiness::home');
        $routes->get('client-radar', 'Master\\ClientRadar::clientRadar');
        $routes->get('status-settings', 'Setup\\Settings::statusSettings');
        $routes->post('status-settings', 'Setup\\Settings::saveStatusSettings');
        $routes->get('form-fields', 'Setup\\Settings::formFields');
        $routes->post('form-fields', 'Setup\\Settings::saveFormFields');
        $routes->get('websites', 'Website\\ManagedWebsites::manage');
        $routes->post('websites', 'Website\\ManagedWebsites::saveSite');
        $routes->post('websites/(:num)/pages', 'Website\\ManagedWebsites::savePage/$1');
        $routes->match(['get', 'post'], 'school/settings', 'School\\School::schoolSettings');
        $routes->get('school/exports', 'School\\School::schoolExports');
        $routes->get('school/exports/(:segment)', 'School\\School::schoolExports/$1');
        $routes->match(['get', 'post'], 'school/results', 'School\\Results::index');
        $routes->get('school/results/print', 'School\\Results::printResults');
        $routes->match(['get', 'post'], 'school/documents', 'School\\Documents::files');
        $routes->get('school/documents/(:num)/download', 'School\\Documents::downloadFile/$1');
        $routes->match(['get', 'post'], 'school/certificates/generate', 'School\\Certificates::schoolCertificates');
        $routes->get('school/certificates/template', 'School\\Certificates::schoolCertificateTemplate');
        $routes->post('school/certificates/bulk', 'School\\Certificates::schoolCertificatesBulk');
        $routes->get('school/certificates/print/(:num)', 'School\\Certificates::printSchoolCertificate/$1');
        $routes->match(['get', 'post'], 'school/records/(:segment)', 'School\\School::schoolRecords/$1');
        $routes->get('receipts/(:num)/print', 'School\\Fees::printReceipt/$1');
        $routes->get('certificates/(:num)/pdf', 'Lms\\Certificates::certificatePdf/$1');
        $routes->get('certificates/(:num)/preview', 'Lms\\Certificates::certificatePdf/$1/preview');
        $routes->post('fees/(:num)/collect', 'School\\Fees::collectFee/$1');
        $routes->post('fees/(:num)/notes', 'School\\Fees::updateFeeNotes/$1');
        $routes->post('receipts/(:num)/sent', 'School\\Fees::markReceiptSent/$1');
        $routes->post('certificates/(:num)/design', 'Lms\\Certificates::saveCertificateDesign/$1');
        $routes->get('certificates/(:num)/screenshot', 'Lms\\Certificates::certificateScreenshot/$1');
        $routes->get('access', 'Setup\\Access::manage');
        $routes->post('access', 'Setup\\Access::save');
        $routes->get('roles', 'Setup\\Access::roles');
        $routes->post('roles', 'Setup\\Access::createRole');
        $routes->post('roles/defaults', 'Setup\\Access::saveCompanyDefaults');
        $routes->get('demo', 'Setup\\Access::preview');
        $routes->get('demo/(:segment)', 'Setup\\Access::preview/$1');
        $routes->get('demo/(:segment)/(:segment)', 'Setup\\Access::preview/$1/$2');
        $moduleTabs = [
            'visit' => 'Visit\\Visit',
            'api' => 'Api\\Api',
            'inventory' => 'Inventory\\Inventory',
            'hrms' => 'Hrms\\Hrms',
            'website' => 'Website\\Website',
            'lms' => 'Lms\\Lms',
            'school' => 'School\\School',
            'ecom' => 'Ecom\\Ecom',
            'master' => 'Master\\Master',
            'setup' => 'Setup\\Setup',
        ];
        foreach ($moduleTabs as $module => $controller) {
            $routes->get('modules/' . $module, $controller . '::tabDashboard');
            $routes->get('modules/' . $module . '/(:segment)', $controller . '::tabRecords/$1');
            $routes->post('modules/' . $module . '/(:segment)', $controller . '::saveTabRecord/$1');
        }
        $routes->post('setup/company', 'Mlm\\MlmBusiness::saveSetupCompany');
        $routes->post('setup/member-logins', 'Mlm\\MlmBusiness::saveSetupMemberLogins');
        $routes->post('business/(:segment)', 'Mlm\\MlmBusiness::save/$1');
        $routes->get('business/(:segment)/csv', 'Mlm\\MlmBusiness::report/$1');
        $routes->post('business/(:segment)/csv', 'Mlm\\MlmBusiness::report/$1');
        $routes->get('business/(:segment)/csv/options', 'Mlm\\MlmBusiness::exportOptions/$1/csv');
        $routes->get('business/(:segment)/pdf', 'Mlm\\MlmBusiness::exportOptions/$1/pdf');
        $routes->post('business/(:segment)/pdf', 'Mlm\\MlmBusiness::report/$1/pdf');
        $routes->get('company-logo', 'Mlm\\MlmBusiness::logo');
        $routes->get('crm', 'Crm\\Crm::leads');
        $routes->get('crm/dashboard', 'Crm\\Crm::dashboard');
        $routes->post('crm', 'Crm\\Crm::saveLead');
        $routes->get('crm/(:num)', 'Crm\\Crm::leads/$1');
        $routes->post('crm/(:num)', 'Crm\\Crm::saveLead/$1');
    });
});
