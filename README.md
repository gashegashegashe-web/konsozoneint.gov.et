# Konso Zone Innovation and Technology Office

This is a native PHP portal for the Office. It uses PHP 8+, MySQL/MariaDB through PDO, Bootstrap 5, CSS, and vanilla JavaScript. npm is optional and is only used to launch the PHP development server; there is no JavaScript build step.

## Requirements

- PHP 8.0 or later with `pdo_mysql`, `fileinfo`, and `mbstring` enabled; PHP sessions and file uploads must be available. PHP CLI is needed to create the first administrator.
- MySQL 5.7+ or MariaDB 10.3+.
- Apache or LiteSpeed with `.htaccess`, `AllowOverride` for this directory, and `mod_rewrite`. `mod_headers` supplies configured security and cache headers; `mod_expires`, `mod_deflate`, and `mod_filter` enable optional expiry and compression rules.
- An internet connection for CDN-hosted Bootstrap, icons, fonts, and dashboard charts.
- No Composer install, Node runtime, or JavaScript build is required; `package.json` only provides the optional local PHP development-server command.

## Run locally with XAMPP

1. Copy the project into XAMPP's web root. The current workspace path is:

   ```text
   C:\xampp\htdocs\konso-karat-zurya-innovation-&-technology-portal
   ```

2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open `http://localhost/phpmyadmin/`. Create the database `konso_karat_innovation_db` with `utf8mb4_unicode_ci`, or let `database\database.sql` create it.
4. Select the database in phpMyAdmin and import these files in order:
   - `database\database.sql`
   - `database\seed.sql`

   Import the seed file once into a new, empty database. It supplies initial portal content and roles; it does not create an administrator with a default password.
5. Check the database settings in `includes\config.php`. For a default local XAMPP install, the configured database name, `root` username, and blank password match the defaults. These defaults are for local development only.
6. Create an administrator from PowerShell:

   ```powershell
   Set-Location -LiteralPath 'C:\xampp\htdocs\konso-karat-zurya-innovation-&-technology-portal'
   & 'C:\xampp\php\php.exe' '.\scripts\create_admin.php'
   ```

   Follow the prompts. The password must be at least 12 characters. The script runs only from the command line.
7. Open the portal and sign in:
   - Public site: `http://localhost/konso-karat-zurya-innovation-&-technology-portal/`
   - Admin login: `http://localhost/konso-karat-zurya-innovation-&-technology-portal/admin/login.php`

### Optional PHP development server

With PHP on your `PATH`, open PowerShell in the project root and run:

```powershell
npm run dev
```

Then open `http://localhost:8000/`; the admin login is at `http://localhost:8000/admin/login.php`. MySQL must still be running. `dev-router.php` is for local development only; do not use PHP's built-in server to host the live site. Stop it with `Ctrl+C`. `npm start` is an alias for the same command.

### Existing database upgrades

Back up the database before any upgrade. The current schema already includes the gallery-author, vacancy-post, and news-video fields. For an older installation, inspect `database\migrations` and apply only the migrations that have not already been applied, in date order; do not rerun structural migrations that add columns already present. The expert position-term feature requires `20261126_add_expert_position_terms.sql`; the Head of Office name update and â€œMr.â€ honorific require `20261127_update_office_head_expert_name.sql` followed by `20261127_update_office_head_expert_name_mr_prefix.sql`. Database-backed contact reply history requires `20261203_add_contact_message_replies.sql`; structured vacancy details and PDF attachments require `20261203_add_vacancy_details.sql`; News video uploads require `20261203_add_news_video_media.sql`; Research and Development submission-button controls require `20261203_add_rd_submission_controls.sql`; manuscript research-section fields, submitter contact details, initiative help requests, and the site visitor counter require `20261203_add_rd_paper_submission_sections.sql`, `20261203_add_rd_paper_submitter_contact.sql`, `20261203_add_initiative_help_requests.sql`, and `20261203_add_site_visitor_counter.sql`, respectively. Before deploying the longer service-request tracking codes and temporary login lockout, apply `20261204_add_service_request_tracking_entropy.sql` and `20261204_add_temporary_login_lockout.sql` to existing databases. The application does not maintain an automatic migration history table. Do not import `seed.sql` over an existing production database.

The Woreda office coordination portal requires `20261207_add_woreda_office_portal.sql` on existing installations, followed by `20261207_extend_woreda_office_profiles.sql` for Amharic names and public office descriptions and `20261207_update_woreda_office_links.sql` for optional website, Telegram, and Facebook links. Apply `20261208_allow_custom_woreda_message_types.sql` to existing databases so administrators can enter custom message types (up to 100 characters) when sending guidance, `20261208_expand_woreda_submission_types.sql` to enable letter and checklist submissions, and `20261208_add_woreda_help_requests.sql` to support in-portal office help requests and administrator responses. Admins create public office profiles and manage login accounts separately. Editing either an office or its account opens one combined form that saves the public profile and linked account details together; profile names and account-holder names remain separate fields. Account rows have a direct Edit button, with usernames and email addresses shown in separate columns. Newly generated Woreda usernames use `kzwInT` followed by four random lowercase letters or digits (10 characters total); existing usernames remain valid when left unchanged. Temporary passwords contain eight characters, and credentials are shown once after creation or reset. The Woreda Sectors Login link opens the Woreda-specific login form, and successful office-user sign-in routes to that account's office portal. The office workspace provides separate links/views for submissions, guidance, submission history, and in-portal help requests. A Woreda user can switch to administrator sign-in from the 403 guidance or the Administrator Login link; the office session is ended first, and administrator modules still require an administrator account. Directorate assignment controls show only current public directorates; Manage Experts retains its existing department and position history. Admins can also permanently delete an office together with its portal account, submissions, messages, help requests, and uploaded files; deletion is blocked if the account has other assigned roles or protected related records. The public Woreda directory follows the current office list and displays each office's English name, Amharic name, description, and any supplied links. The portal accepts private reports, plans, letters, checklists, and other resources, and supports office-specific guidance, letters, plans, and feedback. Keep `uploads\woreda-private` protected by its included `.htaccess` file when deploying.

On each submission-type link, a Woreda user can see the form and that type's sent submissions, status, and administrator feedback. Received guidance remains available in the separate Guidance view.
Administrator accounts that follow a Woreda workspace link are routed to the corresponding Woreda administration view instead of receiving an office-role 403.
In the Report view, Woreda users can print a report with any zonal response and edit or delete their own report while it is still awaiting review; zonal responses remain read-only.

## Admin portal

The admin dashboard summarizes current technology, expert, service, project, request, and unread-message counts. The available administration modules are:

- Service-request review, assignment, status updates, and feedback.
- Contact message inbox, read/unread tracking, deletion, and database-backed response history.
- Technology catalogue management.
- Manage Experts provides separate linked views for expert position history and adding an expert. Add a successor as a new record for the same position; the previous term is automatically closed the day before the successor's start date and retained as history. Terms may not overlap, and expert records are not deleted.
- Latest-post publishing with image or video News media, text or image announcements, and structured vacancy details, Responsibilities, and PDF attachments.
- Gallery post publishing with JPG/PNG photos capped at 2 MB.
- Research and development submissions and file review.
- Woreda office accounts, private report/plan/resource submissions, submission reviews, and office-specific guidance and attachments.
- Public Research and Development submission button availability.
- Submitter contact details and click-to-call links for research submissions.
- Initiative help requests, registrant contact details, and status updates.
- Reports and organization profile settings.

The dashboard and administrative modules require an authenticated account with an authorized role. Create the first `super_admin` with `scripts\create_admin.php`; there is no shared/default administrator password. Keep the `database`, `includes`, `scripts`, `info`, and `paragraph` directories protected from direct web access.

## Host on Apache shared hosting (cPanel or Plesk)

1. Choose PHP hosting with PHP 8.0+, `pdo_mysql`, `fileinfo`, `mbstring`, sessions, MySQL 5.7+ or MariaDB 10.3+, TLS, and Apache/LiteSpeed `.htaccess` support. Enable `mod_rewrite` and `mod_headers`; enable `mod_expires`, `mod_deflate`, and `mod_filter` for the optional performance rules. Set `file_uploads=On`, `upload_max_filesize` to at least `10M`, `post_max_size` to at least `32M`, and `max_file_uploads` to at least `10` (the gallery accepts up to ten JPG/PNG files at 2 MB each; other secure uploads allow up to 10 MB per file). Point the domain's DNS or nameservers to the host.
2. Point the domain's document root to the project root: usually `public_html` in cPanel or `httpdocs` in Plesk. Upload the project files, including the root and upload-directory `.htaccess` files. The root `index.html` is a fallback redirect to the PHP homepage for hosts that prioritize HTML directory indexes; PHP support is still required. Do not upload a development database dump containing private data.
3. Create a production database and a dedicated database user in the hosting control panel. Do not use the MySQL `root` account.
4. Import `database\database.sql`, then `database\seed.sql` into the new database. Some hosts prefix database names with the hosting account name. If so, update the `CREATE DATABASE` and `USE` statements at the start of both SQL files to use the exact database name created by the host before importing.
5. Set `APP_ENV=production` and configure `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` in the hosting environment. `includes\config.php` reads process environment variables with `getenv()` and does not load a `.env` file. Production requests reject the local `root`/blank-password defaults. If the host does not provide environment variables, enter the production values in the `$databaseConfig` array in `includes\config.php` on the server, set `$appEnvironment` to `production`, and keep that credential-bearing copy out of source control and backups shared publicly.
6. From a hosting terminal, run the administrator setup script from the project root using the host's PHP CLI, for example:

   ```sh
   php scripts/create_admin.php
   ```

   If CLI access is unavailable, ask the host or administrator to create the account securely. Do not make a public web installer or expose the setup script.
7. Allow the PHP worker to create and write files under `uploads`. Current upload paths are `documents`, `service_requests`, `latest`, `research`, `gallery`, and `experts`; the secure upload helper creates missing subdirectories. Keep the upload `.htaccess` restrictions in place so uploaded files cannot execute as PHP; direct access to research and service-request uploads is denied, and authorized staff download request attachments through the admin portal. Use owner/group permissions appropriate to the host, never `777`.
   Existing request attachments may still be stored in the shared `uploads/documents` folder alongside public vacancy PDFs. Review and migrate any such legacy request files to `uploads/service_requests` before launch; the new protected download route supports both storage paths for authorized staff but cannot prevent direct access to legacy files left in the shared public folder.
8. Configure DNS records for the chosen hostname, issue a valid TLS certificate for it, and enforce HTTP-to-HTTPS redirection at the host. Change `OFFICE_WEBSITE_URL` in `includes\config.php` and the `Sitemap:` URL in `robots.txt` to the final HTTPS origin. The application derives request URLs from the web-server host and HTTPS indicators; configure those indicators correctly when TLS terminates at a reverse proxy.
9. Test the public pages, contact and service-request forms, admin login, uploads/downloads, and admin workflows over HTTPS. The forms store messages and replies in the database; no SMTP or outbound-email credentials are currently used.

The root `.htaccess` protects application source, database, and working-document directories on Apache. Allow the required `.htaccess` directives; `mod_rewrite` is important because directory-deny rules are implemented there. `.htaccess` rules are ignored by Nginx; if the host uses Nginx, have the hosting administrator configure equivalent deny rules for application source and the `uploads/research` and `uploads/service_requests` directories, HTTPS redirection, asset caching, and compression before going live. The `robots.txt` file points crawlers to `sitemap.php`; verify the official domain and HTTPS redirect before deployment. Do not deploy the local-only `dev-router.php` as a production server.

The expert-contributor login path currently calls `ensureExpertAccountSchema()`, which can execute `CREATE`/`ALTER` operations. Consequently, the application database account may need DDL privileges at runtime on that path, beyond normal CRUD privileges. For a least-privilege deployment, move this schema repair into a controlled deployment migration before restricting the runtime database account.

## Website sections

The public portal includes the home page; institutional background, history, mission and vision; directorates and experts; ICT Technical Services; Digital Development and Innovation; Training and Capacity Building; Specific Digital Support; service requests; project posts; latest posts and vacancies; gallery; contact; and research and development. Super administrators and office administrators can create, edit, publish, and delete image- or video-based project posts from the admin panel.

## Backups

Back up the database and uploaded files separately before migrations and releases, keep backups outside the public web root, restrict access to them, and test restoring them to a staging database and upload directory. The supplied `database\database.sql` is the current fresh-install schema; import it before `database\seed.sql`. Existing installations must be compared with the target schema and upgraded with only the migrations they still need; the project has no automatic migration runner or migration-history table. Apply `database\migrations\20261207_add_project_page_posts.sql` to enable admin-managed project posts on an existing installation. In particular, verify `service_requests.tracking_code` is `VARCHAR(32)` and `users.login_lockout_until` exists before deploying the matching application code. Back up existing databases with a shorter tracking-code column and apply `database\migrations\20261204_add_service_request_tracking_entropy.sql` before using longer tracking codes; do not rerun it on a database already using `VARCHAR(32)`.

# konsozoneint.gov.et

## Static website snapshot

The pre-rendered public website is in `static\`. It contains English pages at the folder root, Amharic pages in `static\am\`, and the public assets referenced by those pages. It can be hosted without PHP or MySQL.

This is a snapshot, not a live application: search, sign-in, and data-submission forms are disabled. Admin pages, database files, and private upload directories are not included. Bootstrap and font resources still load from their public CDNs.

To publish this folder with GitHub Pages, configure a Pages workflow to deploy the contents of `static\` as the Pages artifact.
