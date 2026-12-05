# CodeIgniter 4 Workspace

The existing software in this folder is being kept as-is. Its School, LMS, and other modules, routes, and database setup are unchanged by the separate-project setup described here.

## Separate Marksheet project

`marksheet-project/` is an independent copy of the legacy Marksheet app. It has its own CodeIgniter runtime, configuration, session cookie, and MySQL database (`marksheet_data`). Keeping this directory separate allows it to be published as its own project. Its setup and optional data-copy instructions are in [marksheet-project/README.md](marksheet-project/README.md).

The optional SQL copy script copies the legacy `students` and `users` rows from the existing `ci4` database into `marksheet_data`; it does not delete or alter the source rows. Review the source database and username uniqueness before running it.

## GitHub

Publish the existing software and `marksheet-project/` to separate repositories. The root `.gitignore` excludes the nested project, local `.env` files, and runtime data. Do not commit credentials, student exports, database dumps, or files from `writable/`.
