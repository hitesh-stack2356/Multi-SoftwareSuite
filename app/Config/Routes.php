<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Default route — show login page
$routes->get('website-api/(:num)/content', 'WebsiteApi::content/$1');
$routes->get('website-pages/(:alphanum)', 'ManagedWebsites::feed/$1');
$routes->get('website-media/(:segment)', 'ManagedWebsites::media/$1');
$routes->get('verify-certificate/(:alphanum)', 'CompanyModules::verifyCertificate/$1');
$routes->post('website-api/(:num)/enquiries', 'WebsiteApi::enquiry/$1');

// Default route — show login page
$routes->get('/', 'Auth::index');

// Login form submission (POST)
$routes->post('auth/login', 'Auth::login');

$routes->get('marksheet', 'Marksheet::index');
$routes->get('marksheet/form/(:any)', 'Marksheet::form/$1');
$routes->get('marksheet/form', 'Marksheet::form');
$routes->post('marksheet/save', 'Marksheet::save');
$routes->get('marksheet/delete/(:any)', 'Marksheet::delete/$1');

$routes->group('mlm', static function (RouteCollection $routes): void {
    $routes->get('/', 'Mlm::index');
    $routes->group('', ['filter' => 'csrf'], static function (RouteCollection $routes): void {
        $routes->get('login', 'Mlm::login');
        $routes->post('login', 'Mlm::authenticate');
        $routes->post('logout', 'Mlm::logout');
        $routes->get('profile', 'Mlm::profile');
        $routes->get('guide', 'Mlm::guide');
        $routes->post('profile/password', 'Mlm::changePassword');
        $routes->get('companies', 'Mlm::companies');
        $routes->post('companies', 'Mlm::createCompany');
        $routes->get('companies/(:num)', 'Mlm::companies/$1');
        $routes->post('companies/(:num)', 'Mlm::updateCompany/$1');
        $routes->post('companies/(:num)/password', 'Mlm::resetCompanyPassword/$1');
        $routes->post('companies/(:num)/accounts/(:num)', 'Mlm::changeLoginAccess/$1/$2');
        $routes->get('members', 'Mlm::members');
        $routes->post('members', 'Mlm::createMember');
        $routes->get('network', 'Mlm::members/network');
        $routes->get('members/(:num)', 'Mlm::members/members/$1');
        $routes->post('members/(:num)', 'Mlm::updateMember/$1');
        $routes->get('setup/company', 'MlmBusiness::setupCompany');
        $routes->get('setup/member-logins', 'MlmBusiness::setupMemberLogins');
        $routes->get('business/(:segment)', 'MlmBusiness::page/$1');
        $routes->get('home', 'MlmBusiness::home');
        $routes->get('client-radar', 'CompanyModules::clientRadar');
        $routes->get('status-settings', 'CompanyModules::statusSettings');
        $routes->post('status-settings', 'CompanyModules::saveStatusSettings');
        $routes->get('form-fields', 'CompanyModules::formFields');
        $routes->post('form-fields', 'CompanyModules::saveFormFields');
        $routes->get('websites', 'ManagedWebsites::manage');
        $routes->post('websites', 'ManagedWebsites::saveSite');
        $routes->post('websites/(:num)/pages', 'ManagedWebsites::savePage/$1');
        $routes->match(['get', 'post'], 'school/settings', 'CompanyModules::schoolSettings');
        $routes->get('school/exports', 'CompanyModules::schoolExports');
        $routes->get('school/exports/(:segment)', 'CompanyModules::schoolExports/$1');
        $routes->match(['get', 'post'], 'school/results', 'SchoolResults::index');
        $routes->get('school/results/print', 'SchoolResults::printResults');
        $routes->match(['get', 'post'], 'school/documents', 'SchoolDocuments::files');
        $routes->get('school/documents/(:num)/download', 'SchoolDocuments::downloadFile/$1');
        $routes->match(['get', 'post'], 'school/certificates/generate', 'CompanyModules::schoolCertificates');
        $routes->get('school/certificates/template', 'CompanyModules::schoolCertificateTemplate');
        $routes->post('school/certificates/bulk', 'CompanyModules::schoolCertificatesBulk');
        $routes->get('school/certificates/print/(:num)', 'CompanyModules::printSchoolCertificate/$1');
        $routes->match(['get', 'post'], 'school/records/(:segment)', 'CompanyModules::schoolRecords/$1');
        $routes->get('receipts/(:num)/print', 'CompanyModules::printReceipt/$1');
        $routes->get('certificates/(:num)/pdf', 'CompanyModules::certificatePdf/$1');
        $routes->get('certificates/(:num)/preview', 'CompanyModules::certificatePdf/$1/preview');
        $routes->post('fees/(:num)/collect', 'CompanyModules::collectFee/$1');
        $routes->post('fees/(:num)/notes', 'CompanyModules::updateFeeNotes/$1');
        $routes->post('receipts/(:num)/sent', 'CompanyModules::markReceiptSent/$1');
        $routes->post('certificates/(:num)/design', 'CompanyModules::saveCertificateDesign/$1');
        $routes->get('certificates/(:num)/screenshot', 'CompanyModules::certificateScreenshot/$1');
        $routes->get('access', 'DemoAccess::manage');
        $routes->post('access', 'DemoAccess::save');
        $routes->get('roles', 'DemoAccess::roles');
        $routes->post('roles', 'DemoAccess::createRole');
        $routes->post('roles/defaults', 'DemoAccess::saveCompanyDefaults');
        $routes->get('demo', 'DemoAccess::preview');
        $routes->get('demo/(:segment)', 'DemoAccess::preview/$1');
        $routes->get('demo/(:segment)/(:segment)', 'DemoAccess::preview/$1/$2');
        $routes->get('modules/(:segment)', 'CompanyModules::dashboard/$1');
        $routes->get('modules/(:segment)/(:segment)', 'CompanyModules::records/$1/$2');
        $routes->post('modules/(:segment)/(:segment)', 'CompanyModules::save/$1/$2');
        $routes->post('setup/company', 'MlmBusiness::saveSetupCompany');
        $routes->post('setup/member-logins', 'MlmBusiness::saveSetupMemberLogins');
        $routes->post('business/(:segment)', 'MlmBusiness::save/$1');
        $routes->get('business/(:segment)/csv', 'MlmBusiness::report/$1');
        $routes->post('business/(:segment)/csv', 'MlmBusiness::report/$1');
        $routes->get('business/(:segment)/csv/options', 'MlmBusiness::exportOptions/$1/csv');
        $routes->get('business/(:segment)/pdf', 'MlmBusiness::exportOptions/$1/pdf');
        $routes->post('business/(:segment)/pdf', 'MlmBusiness::report/$1/pdf');
        $routes->get('company-logo', 'MlmBusiness::logo');
        $routes->get('crm', 'MlmCrm::leads');
        $routes->get('crm/dashboard', 'MlmCrm::dashboard');
        $routes->post('crm', 'MlmCrm::saveLead');
        $routes->get('crm/(:num)', 'MlmCrm::leads/$1');
        $routes->post('crm/(:num)', 'MlmCrm::saveLead/$1');
    });
});
