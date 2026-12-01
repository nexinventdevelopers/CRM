# Nexinvent CRM

A lightweight CRM for small businesses, built with **plain PHP, MySQL and vanilla JavaScript**. It has no framework, no CSS library and no build step, and it deploys to standard cPanel shared hosting.

![Dashboard](docs/screenshots/dashboard.png)

| Pipeline (drag & drop) | Invoice (print / PDF) |
|---|---|
| ![Pipeline](docs/screenshots/pipeline.png) | ![Invoice](docs/screenshots/invoice.png) |
| **Custom date picker** | **Dark mode** |
| ![Date picker](docs/screenshots/date-picker.png) | ![Dark mode](docs/screenshots/dashboard-dark.png) |

## Features

- **Contacts & companies:** search, filters, sorting, pagination, and detail pages with tabs (activity, people, deals, documents).
- **Leads pipeline:** New → Contacted → Proposal → Won / Lost.
  - Drag and drop with SortableJS.
  - Keyboard moves: focus a card and press ← / →.
  - Asks for a reason when a deal is marked Lost.
  - Updates the screen immediately and rolls back if the server refuses.
- **Interaction log:** calls, meetings, emails and notes on a timeline, logged from a modal on any record.
- **Tasks & reminders:** grouped as Overdue / Today / Tomorrow / This week. Ticking a task saves without a page reload.
- **Quotes & invoices:**
  - Line-item editor with live totals; the server recalculates the totals on save.
  - VAT, automatic numbering (`QT-2026-0001`).
  - Convert a quote to an invoice in one click.
  - Print-ready layout; save as PDF from the browser.
- **Dashboard:** open pipeline, won this month (with trend), win rate, money collected, charts, my follow-ups, recent activity.
- **Automation:** an hourly job that
  - emails each assignee one digest of their overdue tasks,
  - flags unpaid invoices that are past their due date,
  - never sends a reminder twice.

  It also has a dry-run mode, a "Run now" button, an email log and an in-app email preview.
- **Users & roles:**
  - **Admin:** everything.
  - **Staff:** can view all records but edit only their own.
- **Global search** with `Ctrl K` / `/`.
- **Dark mode**, with the OS preference detected automatically.
- **Custom design system:** every select, radio, checkbox, switch, dropdown, date picker, modal and toast is hand-built. The `/styleguide` page shows all of them.

## Tech stack

| Layer | Choice |
|---|---|
| Backend | PHP 8.1+, small custom MVC (router, controllers, models, views) |
| Database | MySQL 5.7+ / MariaDB 10.3+ (InnoDB, utf8mb4, foreign keys) |
| Frontend | Vanilla JS (ES modules), custom CSS with design tokens |
| Libraries | SortableJS (drag & drop), Chart.js (charts), PHPMailer (SMTP). All are stored in the repo, so nothing is loaded from a CDN. |

## Quick start (local)

**Requirements:** PHP 8.1+ and MySQL/MariaDB. No `composer install` or `npm` is needed, because every dependency is already in the repo.

### Laravel Herd (Windows / macOS)

1. Put the project in your Herd sites folder, or run `herd link crm` inside the project. It's then served at **http://crm.test**.
2. Make sure MySQL is running: Herd → **Services** → MySQL (Herd Pro), or use **DBngin**.
3. Open **http://crm.test**. The app creates the `crm` database for you and shows a setup screen. Click **Install sample data**.
4. Sign in with `admin@nexinvent.test` / `demo1234`.

No config file is needed. The defaults are MySQL on `127.0.0.1:3306`, user `root`, empty password, database `crm`, which is what Herd and DBngin use.

If your MySQL uses a different user or password, create `app/config/config.php` with **only** the values that differ:

```php
<?php
return ['db' => ['pass' => 'your-password']];
```

### XAMPP / Laragon / WAMP

Put the project in `htdocs` (or `www`), start Apache and MySQL, then open `http://localhost/crm/public`. The same setup screen appears.

### PHP's built-in server

```bash
php -S localhost:8000 -t public public/router.php
```

Then open http://localhost:8000.

### Command-line alternative

`php cron/reset_demo.php --force` creates the tables and reloads the sample data at any time. **This wipes existing data.**

### Demo accounts

The password for all three is `demo1234`.

| Email | Role |
|---|---|
| admin@nexinvent.test | Admin |
| brian@nexinvent.test | Staff |
| grace@nexinvent.test | Staff |

## Your logo

The logo appears on quotes, invoices (including print/PDF) and reminder emails. There are two ways to add it:

1. **Upload it:** Admin → **Settings** → **Logo**. Drag in a PNG, JPG or WebP file of up to 512 KB. The file is saved to `public/uploads/`.
2. **Ship it with the code:** put the file at `public/assets/img/logo.png`. This version survives the nightly demo reset, and it's the way to set the logo on the public demo, where uploads are disabled.

If neither exists, the default "N" mark is shown. When emails are sent over SMTP, the logo is embedded as an inline attachment, so Gmail and Outlook show it without asking to load images. SVG is rejected on purpose, because SVG files can carry scripts.

## Automation: running the cron jobs locally

The reminder job is `cron/send_reminders.php`. The Automation page's **Run now** button calls the same `ReminderService` class.

### Email while developing
`'mail' => ['driver' => 'log']` is the default. Every email is written to `storage/logs/mail/*.html` and recorded in the email log, and nothing is actually sent.

To see the emails in an inbox instead, run [Mailpit](https://mailpit.axllent.org/) and set `driver` to `smtp` with host `127.0.0.1` and port `1025`. Then open http://localhost:8025.

### Three ways to run it

**1. Manually**
```bash
php cron/send_reminders.php --dry-run   # shows what would happen; sends and changes nothing
php cron/send_reminders.php             # real run
```
On Windows with XAMPP, if `php` isn't on your PATH:
```bat
C:\xampp\php\php.exe cron\send_reminders.php
```

**2. In the app:** Admin → **Automation** → **Run now** (or **Dry run**).

**3. On a schedule, like production cron**
- **Windows:** right-click `scripts\schedule-windows.bat` → **Run as administrator**. It finds PHP and registers an hourly Task Scheduler job. Pass `demo` to also add the nightly reset, or `remove` to delete the jobs.
- **macOS / Linux:** `scripts/schedule-unix.sh` prints the crontab line with your real paths. `--install` adds it to your crontab and `--remove` takes it out again.
  ```cron
  0 * * * * /usr/bin/php /path/to/crm/cron/send_reminders.php --quiet >> /path/to/crm/storage/logs/cron.log 2>&1
  ```

The seed data includes overdue tasks, so the first run always has emails to send. Running it a second time sends nothing, because each task is reminded only once.

## Deploying to cPanel

1. **Database.** cPanel → **MySQL Databases**: create a database and a user, then give the user all privileges on the database. In **phpMyAdmin**, import `database/schema.sql` and then `database/seed.sql`.
2. **Upload.** The app code stays outside the web root:
   ```
   /home/USERNAME/crm/            ← app/, cron/, database/, storage/, vendor/, scripts/
   /home/USERNAME/public_html/    ← the *contents* of public/  (or a subdomain folder)
   ```
   `public/index.php` finds `../crm/app` automatically.
3. **Config.** Create `crm/app/config/config.php`. It only needs the values that differ from the defaults. Set:
   - the database credentials,
   - `'env' => 'production'`, `'debug' => false`,
   - `'url' => 'https://crm.yourdomain.co.ke'`,
   - `mail.driver` = `smtp`, using your cPanel mailbox (`mail.yourdomain.co.ke`, port 465, `ssl`).
4. **Permissions.** `storage/logs`, `storage/cache` and `public/uploads` must be writable (755 is usually enough on cPanel).
5. **Cron.** cPanel → **Cron Jobs**:
   ```
   Once per hour:
   /usr/local/bin/php /home/USERNAME/crm/cron/send_reminders.php --quiet >> /home/USERNAME/crm/storage/logs/cron.log 2>&1
   Daily 03:00 (public demo only):
   0 3 * * * /usr/local/bin/php /home/USERNAME/crm/cron/reset_demo.php
   ```
6. **HTTPS.** Uncomment the HTTPS redirect in `public/.htaccess`.

If your host only allows a single folder, upload the whole project into `public_html`. The root `.htaccess` routes requests into `public/` and blocks the private folders.

## Project structure

```
app/
  bootstrap.php        autoloader, config, error handling
  routes.php           every URL in one place
  core/                Router, Database (PDO), Auth, Csrf, Session, Validator, View, helpers
  controllers/         one per module
  models/              queries and validation rules
  services/            Mailer, ReminderService, ActivityLogger
  views/               layouts, partials, components (input, select, date, radio-group…), pages
public/                web root: index.php, .htaccess, assets (css tokens + components, js modules, fonts, icons)
cron/                  send_reminders.php, reset_demo.php (CLI only)
database/              schema.sql, seed.sql
scripts/               schedule-windows.bat, schedule-unix.sh
docs/SPEC.md           database design, design-system and automation spec
```

## Security notes

- Every query uses prepared statements, through `App\Core\Database`.
- Passwords are stored with `password_hash()`. Hashes are upgraded on login if the algorithm changes.
- Every POST is CSRF-checked: by form token, or by the `X-CSRF-Token` header for AJAX.
- Login is rate-limited: 5 failures lock that email + IP for 15 minutes.
- Output is escaped with `e()` throughout, and security headers are sent on every response.
- Role and ownership checks happen on the server; hiding buttons in the UI is only a convenience.
- Config and app code live outside the web root, and private folders contain a `Require all denied` `.htaccess`.
- In demo mode, the seeded accounts can't have their password or email changed and can't be deactivated, so visitors can always sign in.

---
Built by [Nexinvent Solutions](https://nexinvent.co.ke).
