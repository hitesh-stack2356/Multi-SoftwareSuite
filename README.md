# CodeIgniter 4 MLM Portal

The root application is the MLM portal, including its CRM, LMS, School, HRMS, Website, Inventory, and other workspace modules. Opening the project root goes to the MLM login or the signed-in workspace.

## Separate Marksheet project

`marksheet-project/` is an independent copy of the legacy Marksheet app. It has its own CodeIgniter runtime, configuration, session cookie, and MySQL database (`marksheet_data`). Its legacy username/password login and CRUD screens are not routed from the MLM portal. Open that folder's app directly to use or publish the standalone project; setup and optional data-copy instructions are in [marksheet-project/README.md](marksheet-project/README.md).

The optional SQL copy script copies the legacy `students` and `users` rows from the existing `ci4` database into `marksheet_data`; it does not delete or alter the source rows. Review the source database and username uniqueness before running it.

## GitHub

Publish the MLM portal and `marksheet-project/` to separate repositories. The root `.gitignore` excludes the nested project, local `.env` files, and runtime data. Do not commit credentials, student exports, database dumps, or files from `writable/`.
