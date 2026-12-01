# Nexinvent CRM — Technical Specification

A demo CRM showing contacts, companies, a drag-and-drop leads pipeline, an interaction log, tasks with email reminders, quotes and invoices, a dashboard, and role-based login.

- **Stack:** PHP 8.1+, MySQL 5.7+ / MariaDB 10.3+, vanilla JavaScript (ES modules), and a custom CSS design system.
- **Constraints:** no build step, no Composer needed on the server, runs on cPanel shared hosting, and runs fully offline on a local machine.

---

## 1. Key decisions

| # | Decision | Why |
|---|---|---|
| 1 | Plain PHP with no framework | Runs anywhere and shows our own architecture |
| 2 | A front controller (`public/index.php`) with a small router | Clean URLs (`/contacts/12`) and one place for auth and CSRF |
| 3 | App code sits outside the web root | Config and credentials can't be reached over HTTP |
| 4 | PDO prepared statements, `password_hash()`, CSRF tokens, output escaping | The security basics an interviewer will check |
| 5 | **A custom design system with no Bootstrap or Tailwind** | Every component is ours (see §4) |
| 6 | Third-party JS is limited to SortableJS (pipeline) and Chart.js (dashboard), **self-hosted** in `assets/vendor/` | Works offline locally, with no CDN dependency |
| 7 | PHPMailer is committed in `vendor/` | No Composer needed on shared hosting |
| 8 | Quotes and invoices are print-ready HTML; the user saves them as PDF from the browser | No PDF library needed; dompdf is an optional later upgrade |
| 9 | Automation is a CLI script run by a scheduler (local OS scheduler or cPanel cron), plus a "Run now" button | Same code in every environment (see §5) |
| 10 | Mail driver switch: `log` (local default) or `smtp` (production) | Reminders can be tested locally without sending real email |

---

## 2. Database design

InnoDB, `utf8mb4_unicode_ci`, and `created_at` / `updated_at` DATETIME on every main table.

### Relationships
```
users ─┬─< companies ─< contacts
       │       │            │
       ├─< leads >──────────┘   (lead → contact, company, stage)
       │     │
       │     └── pipeline_stages
       ├─< interactions   (linked to contact / company / lead)
       ├─< tasks          (linked to contact / lead; assigned to a user)
       └─< documents ─< document_items   (quote / invoice)
activity_log, email_log, settings, login_attempts
```

### Tables

**users**
| column | type | notes |
|---|---|---|
| id | INT UNSIGNED PK AI | |
| name | VARCHAR(100) | |
| email | VARCHAR(150) UNIQUE | |
| password_hash | VARCHAR(255) | |
| role | ENUM('admin','staff') | |
| is_active | TINYINT(1) DEFAULT 1 | |
| last_login_at | DATETIME NULL | |

**companies**: id, name (indexed), industry, website, phone, email, address, city, country, owner_id → users

**contacts**: id, company_id → companies NULL (ON DELETE SET NULL), first_name, last_name, email (indexed), phone, job_title, owner_id → users

**pipeline_stages**: id, name, position, color (hex), is_closed, is_won
Seed rows: New, Contacted, Proposal, Won (closed, won) and Lost (closed).

**leads**
| column | type | notes |
|---|---|---|
| id | PK | |
| title | VARCHAR(150) | |
| contact_id, company_id | FK NULL | |
| stage_id | FK → pipeline_stages | |
| value | DECIMAL(12,2) | |
| source | ENUM('website','referral','social','cold_call','event','other') | |
| expected_close_date | DATE NULL | |
| position | INT | card order inside a column |
| lost_reason | VARCHAR(255) NULL | |
| closed_at | DATETIME NULL | set when the lead moves to Won or Lost |
| owner_id | FK → users | |
Index: (stage_id, position).

**interactions**: id, type ENUM('call','meeting','email','note'), subject, body TEXT, occurred_at, duration_minutes NULL, contact_id / company_id / lead_id (each a nullable FK), user_id
These are explicit nullable FKs rather than a polymorphic pair, so the database enforces integrity.

**tasks**
| column | type | notes |
|---|---|---|
| id | PK | |
| title, description | | |
| due_at | DATETIME | indexed |
| priority | ENUM('low','medium','high') | |
| status | ENUM('open','done') | |
| assigned_to, created_by | FK → users | |
| contact_id, lead_id | FK NULL | |
| completed_at | DATETIME NULL | |
| reminder_sent_at | DATETIME NULL | stops a task being reminded twice |
Index: (status, due_at, reminder_sent_at), which covers the reminder query.

**documents** (quotes and invoices)
| column | type | notes |
|---|---|---|
| id | PK | |
| type | ENUM('quote','invoice') | |
| number | VARCHAR(30) UNIQUE | `QT-2026-0007`, `INV-2026-0012` |
| company_id, contact_id, lead_id | FKs | |
| status | ENUM('draft','sent','accepted','declined','paid','overdue','cancelled') | |
| issue_date, due_date | DATE | |
| subtotal, tax_rate, tax_amount, total | DECIMAL | calculated on the server |
| currency | CHAR(3) DEFAULT 'KES' | |
| notes | TEXT | |
| converted_from_id | FK → documents NULL | quote → invoice |
| created_by | FK → users | |

**document_items**: id, document_id (FK, CASCADE), description, quantity DECIMAL(10,2), unit_price DECIMAL(12,2), line_total DECIMAL(12,2), position

**activity_log**: id, user_id, action, entity_type, entity_id, description, created_at

**email_log**: id, task_id NULL, to_email, subject, body MEDIUMTEXT, driver ENUM('log','smtp'), status ENUM('sent','failed','skipped'), error TEXT NULL, created_at
`body` is stored so that admins can **preview** every reminder in the app.

**settings** (key/value): company_name, currency, default_tax_rate (16), invoice_prefix, quote_prefix, reminders_enabled, reminders_last_run_at, reminders_last_run_summary

**login_attempts**: id, email, ip_address, attempted_at. Login locks for 15 minutes after 5 failures.

SMTP credentials go in `app/config/config.php` (gitignored), never in the database.

### Roles
| | Admin | Staff |
|---|---|---|
| Contacts, companies, leads, interactions, tasks | All records | View all; edit or delete only their own |
| Quotes and invoices | Full access | Create and edit; can't delete paid invoices |
| Users, settings, automation, email log | ✅ | ❌ |

### Dashboard
Open leads and pipeline value by stage (bar chart) · win rate over 90 days · invoices paid this month and amount outstanding · my tasks due today and overdue · leads created per month (line chart) · recent activity.

---

## 3. Folder structure

```
crm/
├── app/                              ← outside public_html
│   ├── config/
│   │   ├── config.example.php        ← committed
│   │   └── config.php                ← gitignored
│   ├── core/                         ← Database, Router, Controller, Auth, Csrf, Validator, helpers
│   ├── controllers/                  ← Auth, Dashboard, Company, Contact, Lead, Interaction,
│   │                                   Task, Document, User, Settings, Automation, Styleguide
│   ├── models/                       ← one class per table
│   ├── services/
│   │   ├── Mailer.php                ← 'log' or 'smtp' driver
│   │   ├── ReminderService.php       ← overdue-task logic, used by CLI and "Run now"
│   │   └── ActivityLogger.php
│   ├── views/
│   │   ├── layouts/ (app, auth, print)
│   │   ├── partials/ (sidebar, topbar, flash, pagination)
│   │   ├── components/               ← PHP helpers that print component markup
│   │   │                               (field, select, radio-group, switch, button…)
│   │   ├── emails/task_reminder.php
│   │   └── dashboard/ companies/ contacts/ leads/ tasks/ documents/
│   │       users/ settings/ automation/ styleguide/
│   └── routes.php
├── public/                           ← contents go into public_html
│   ├── index.php
│   ├── router.php                    ← only for PHP's built-in dev server
│   ├── .htaccess
│   └── assets/
│       ├── css/
│       │   ├── tokens.css            ← colours, spacing, radii, shadows, type scale
│       │   ├── base.css              ← reset, typography, layout
│       │   ├── components/           ← button, field, select, choice, switch, dropdown,
│       │   │                           datepicker, modal, toast, table, badge, tabs,
│       │   │                           card, kanban, empty-state, pagination
│       │   └── app.css               ← imports everything above, in order
│       ├── js/
│       │   ├── app.js                ← boots the components, fetch helper with CSRF
│       │   ├── components/           ← select.js, dropdown.js, datepicker.js,
│       │   │                           modal.js, toast.js, tabs.js
│       │   └── pages/                ← pipeline.js, dashboard.js, document-editor.js
│       ├── vendor/                   ← sortable.min.js, chart.umd.min.js (self-hosted)
│       ├── fonts/                    ← Inter (self-hosted woff2)
│       └── icons/sprite.svg          ← inline SVG icon sprite
├── database/
│   ├── schema.sql
│   └── seed.sql                      ← sample data with dates relative to NOW()
├── cron/
│   ├── send_reminders.php            ← CLI: --dry-run, --verbose
│   └── reset_demo.php                ← CLI: rebuilds the schema and seed
├── scripts/
│   ├── schedule-windows.bat          ← registers Windows Task Scheduler jobs
│   └── schedule-unix.sh              ← prints / installs crontab lines (macOS, Linux)
├── storage/
│   └── logs/  (app.log, cron.log, mail/*.html)   ← blocked from the web
├── vendor/phpmailer/
├── docs/SPEC.md
└── README.md
```

---

## 4. Design system (custom components)

The UI is **hand-built**, with no CSS framework. There's no build step: plain CSS uses custom properties, and plain JS uses ES modules.

### Foundations (`tokens.css`)
- **Colour:** a neutral slate scale, one brand accent, and semantic colours (success, warning, danger, info). Stage colours come from `pipeline_stages.color`.
- **Light and dark themes.** Tokens are redefined under `[data-theme="dark"]` and `prefers-color-scheme`, and a toggle in the user menu switches between them.
- **Type:** Inter (self-hosted) on a 12 / 13 / 14 / 16 / 20 / 24 / 32 px scale, with tabular numbers for money.
- **Spacing:** a 4 px base scale. Radii are 6 / 10 / 14 px, with three shadow levels.
- **Focus:** one visible focus ring for every interactive element, using `:focus-visible`.

### Components
Each component works without JavaScript (native form controls underneath) and gets enhanced when JS loads. Each one supports the keyboard and has ARIA roles.

| Component | Implementation |
|---|---|
| **Text input / textarea** | Custom border, focus ring, leading and trailing icon slots, helper text, error state (`aria-invalid` + message), character counter |
| **Select** | The native `<select>` stays in the DOM for form submission and is enhanced into a custom listbox popover: arrow keys, Enter, Esc and type-ahead, plus an optional **search box** (`data-searchable`) for long lists such as companies and contacts, and option groups |
| **Multi-select / tags** | Same base as Select, with removable chips |
| **Radio** | `appearance: none` with a custom dot animation, in two variants: a standard list and a **segmented control** (interaction type, task priority) |
| **Radio cards** | Large selectable cards, e.g. quote vs invoice and the lead source |
| **Checkbox** | Custom box with a check and an indeterminate state (table "select all") |
| **Switch** | Toggle for settings (reminders enabled, dark mode) |
| **Dropdown menu** | Row actions (⋯), user menu and "New" menu; closes on outside click, focus is trapped, arrow-key navigation |
| **Date / datetime picker** | Custom calendar popover with keyboard navigation and "Today" / "Tomorrow" / "Next week" shortcuts. Falls back to the native input without JS |
| **Buttons** | Primary, secondary, ghost, danger, icon-only and loading state; sizes sm / md / lg |
| **Modal / drawer** | `<dialog>`-based; quick-add a contact, log an interaction, confirm a delete |
| **Toast** | Stacked notifications for success and error after AJAX actions (e.g. a lead moved) |
| **Table** | Sticky header, sortable columns, row hover, row actions, responsive collapse to cards on mobile |
| **Badge / pill** | Status and stage pills with tinted backgrounds |
| **Tabs** | Contact and company detail pages (Overview, Interactions, Tasks, Documents) |
| **Kanban** | Pipeline columns with value totals, drag handle, drop placeholder, and WIP count |
| **Stat card** | Dashboard metric with a change indicator compared with the previous period |
| **Empty state, skeleton loader, pagination, breadcrumb, avatar** | |

### Styleguide page
`/styleguide` (admin only) renders every component in every state. You can show it in an interview as proof of the design system.

---

## 5. Automation: running the cron jobs

### 5.1 What runs

| Job | Script | Schedule | What it does |
|---|---|---|---|
| Task reminders | `cron/send_reminders.php` | Every hour | Finds tasks where `status='open'`, `due_at < NOW()` and `reminder_sent_at IS NULL`, emails the assignee, writes `email_log`, sets `reminder_sent_at`, and updates the `reminders_last_run_*` settings |
| Demo reset | `cron/reset_demo.php` | Nightly, only when `demo_mode=true` | Rebuilds the database from `schema.sql` + `seed.sql` |

Both scripts:
- Refuse to run from the web (`PHP_SAPI !== 'cli'` → exit).
- Support `--dry-run`, which lists what would happen without sending or writing.
- Write to `storage/logs/cron.log`.
- Use a lock file, so two overlapping runs can't send duplicate emails.

### 5.2 Email on a local machine
`config.php` → `'mail' => ['driver' => 'log']` (default for local)
- **`log` driver:** each email is saved as `storage/logs/mail/2026-11-30_1405_task-12.html` and recorded in `email_log`. Nothing is actually sent.
- **Optional: Mailpit** (a local fake SMTP server, free). Run it, then set the driver to `smtp` with host `127.0.0.1`, port `1025`. Open `http://localhost:8025` to see the emails in an inbox UI.
- **Production:** driver `smtp` with your cPanel mailbox (e.g. `crm@nexinvent.co.ke`).

### 5.3 Three ways to run it locally

**A. Manually from the terminal**, for testing:
```bash
cd path/to/crm
php cron/send_reminders.php --dry-run   # preview, sends nothing
php cron/send_reminders.php             # real run
```
On Windows with XAMPP, if `php` isn't on your PATH:
```bat
C:\xampp\php\php.exe C:\xampp\htdocs\crm\cron\send_reminders.php
```

**B. "Run now" button in the app**, best for interviews:
Admin → Automation page. It shows the last run time and result, the overdue tasks waiting, and a preview of recent emails. "Run now" calls the same `ReminderService` the CLI uses.

**C. A real scheduler on your machine**, to imitate cPanel cron:

*Windows (Task Scheduler).* Run `scripts\schedule-windows.bat` as Administrator. It does the equivalent of:
```bat
schtasks /create /tn "NexinventCRM\SendReminders" /sc hourly /f ^
  /tr "\"C:\xampp\php\php.exe\" \"C:\xampp\htdocs\crm\cron\send_reminders.php\""
```
Check it with `schtasks /query /tn "NexinventCRM\SendReminders"`. Remove it with `schtasks /delete /tn "NexinventCRM\SendReminders" /f`.

*macOS / Linux (crontab).* Run `crontab -e` and add:
```cron
0 * * * * /usr/bin/php /path/to/crm/cron/send_reminders.php >> /path/to/crm/storage/logs/cron.log 2>&1
```
(Use `which php` to find the PHP path. `scripts/schedule-unix.sh` prints this line with your real paths filled in.)

### 5.4 Production (cPanel), later
cPanel → **Cron Jobs** → Once Per Hour:
```
/usr/local/bin/php /home/USERNAME/crm/cron/send_reminders.php >> /home/USERNAME/crm/storage/logs/cron.log 2>&1
```
Demo reset, once per day at 03:00:
```
0 3 * * * /usr/local/bin/php /home/USERNAME/crm/cron/reset_demo.php
```

### 5.5 Seed data supports the demo
The seed includes several **already-overdue** tasks assigned to the demo users, so the first reminder run always has something to send.

---

## 6. Running locally

**Option 1: PHP's built-in server.** No Apache needed.
```bash
php -S localhost:8000 -t public public/router.php
```
**Option 2: XAMPP / Laragon / WAMP.** Put the project in `htdocs`, point a virtual host (or `localhost/crm`) at `public/`, and keep `.htaccess` turned on.

Setup:
1. Copy `app/config/config.example.php` → `config.php` and set the DB credentials.
2. Create the database, then import `database/schema.sql` and `database/seed.sql` (phpMyAdmin or `mysql -u root crm < database/schema.sql`).
3. Open the app and log in with a demo account (listed on the login page).

`base_url` is detected automatically, so the same code works at `localhost:8000`, `localhost/crm`, and later on a subdomain.

---

## 7. Sample data
3 users (1 admin, 2 staff) · about 15 companies · about 40 contacts · about 30 leads across all stages (KES) · about 60 interactions · about 25 tasks (some overdue) · 8 quotes and invoices. Kenyan-style names, made-up businesses, +254 numbers. All dates are relative to `NOW()`.

---

## 8. Build order
1. Schema and seed data
2. Core (router, DB, auth, CSRF) and login
3. **Design system and styleguide page**
4. Companies and contacts
5. Pipeline board
6. Interactions and tasks
7. Quotes and invoices
8. Dashboard
9. Automation (CLI, scheduler scripts, Automation page)
10. README and deploy guide
