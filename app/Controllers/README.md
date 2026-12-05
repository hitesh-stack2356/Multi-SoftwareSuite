# Controller aur view folders

Har module ka controller us module ke folder me hai. Shared login, list aur save code root me rehta hai, kyunki wahi code kai tabs ke kaam aata hai.

```text
Controllers/
├── Api/Api.php                    API tab
├── Crm/Crm.php                    CRM dashboard aur leads
├── Ecom/Ecom.php                  ECom tab
├── Hrms/Hrms.php                  HRMS tab
├── Inventory/Inventory.php        Inventory tab
├── Lms/Lms.php                    LMS tab
├── Lms/Certificates.php           LMS ke course certificates
├── Mlm/Mlm.php                    MLM login, companies aur members
├── Mlm/MlmBusiness.php            MLM products, orders aur reports
├── Master/Master.php              Master tab
├── Master/ClientRadar.php         Client follow-up dates
├── School/School.php              School tab, settings aur lists
├── School/Results.php             School results aur marksheets
├── School/Certificates.php        School certificates aur awards
├── School/Documents.php           Student documents
├── School/Fees.php                School fees aur receipts
├── Setup/Setup.php                Setup tab
├── Setup/Access.php               Roles aur demo access
├── Setup/Settings.php             Status aur form settings
├── Visit/Visit.php                Visit tab
├── Website/Website.php            Website tab
├── Website/ManagedWebsites.php    Website pages
├── Website/Api.php                Published website data aur enquiries
├── CompanyRecords.php             Tabs ka shared list aur form kaam
├── ModuleTab.php                  Tab ko shared list se jodta hai
└── Shared.php                     Kai modules ka common kaam

Models/
├── Mlm/MlmOperations.php          MLM records aur business operations
├── School/SchoolModel.php         School classes aur marksheet data
└── Setup/SetupModel.php           Company settings save aur load

Views/mlm/
├── mlm/                            MLM portal, home aur profile screens
├── school/                        School ke pages aur print forms
├── setup/                         Setup ke pages
├── crm/                           CRM ke pages
├── lms/                           LMS certificate aur student pages
├── master/                        Master pages
├── website/                       Website pages
├── home/                           Module home screen
├── account/                        Profile screen
├── portal/                         Login, company aur member screens
├── guide/                          Software guide aur uske notes
└── shared/                         Kai tabs me use hone wale pages aur parts
    ├── navigation/                 Upar ke tab aur side navigation
    └── icons/                      Shared icons
```

Kuch files pehle root me thi kyunki kai tabs unhe use karte hain. Ab wo `shared/` me hain. School aur Setup ki apni screens unke folders me hain. `demo_*` naam wale views ab `setup/` ke andar unke page naam se hain. URL aur saved records wahi rahte hain; folder badalne se link nahi badalta.
