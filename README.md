# IT Support Ticket Management System

A web-based help desk for an organization. Employees report IT problems as tickets, technicians claim and solve them, and the admin assigns, reviews, closes and reports on them. A small public Help Desk panel and a Knowledge Base give users quick answers before they raise a ticket.

Built as a Master's (MCA) web development project at Gomendra Multiple Campus, Purbanchal University, by **Ashim Rai**.

## Features

### Requester (employee)
- Create a ticket with title, category, priority and description
- Automatic ticket number, for example `IT-2026-00001`
- See only their own tickets, with search and filters
- Comment on the ticket and upload files (screenshots, PDF)
- Cancel their own ticket while it is still Open
- Notifications and e-mails when the ticket changes
- Search the Knowledge Base before creating a ticket

### Technician
- See the ticket queue and claim an Open ticket
- Start work, add work logs (what was done, minutes spent)
- Write comments and internal notes (hidden from the requester)
- Resolve a ticket with required resolution notes

### Admin
- Dashboard with stat cards and charts (status, category, monthly trend)
- Assign and reassign tickets, close, reopen or cancel them
- Manage users (add, edit, activate or deactivate), branches and categories
- Reports with date filter and CSV export
- Audit log of everything that changes in the system
- Knowledge Base: add, edit and delete help articles, and set the Help Desk contact details

### Login page
- Help Desk panel beside the sign-in form with contact details and public articles
- Articles marked "show on the login page" are readable without signing in; all other articles need a login

## Ticket workflow

```
Open -> Assigned -> In Progress -> Resolved -> Closed
 |         |                          |           |
 +-> Cancelled                        +-> reopen -+-> back to the technician
```

A state machine blocks steps that are not allowed (for example Open cannot jump to Closed). Every change is saved in the status history.

## Technology

| Part | Used |
|---|---|
| Backend | PHP 8.2+, Laravel 12 |
| Database | MySQL (XAMPP) |
| Frontend | Blade, Bootstrap 5, Bootstrap Icons, Chart.js, Vite |
| Auth | laravel/ui (login only) |
| E-mail | Laravel Mail with Gmail SMTP (or the log driver) |
| Tests | PHPUnit (about 70 tests) |

## Requirements

- PHP 8.2 or newer
- Composer
- Node.js 20 or newer and npm
- MySQL (XAMPP is fine)
- Git

## Installation

```bash
git clone https://github.com/ashimrai999-stack/it-support-system.git
cd it-support-system

composer install
npm install

copy .env.example .env
php artisan key:generate
```

1. Start **Apache** and **MySQL** in XAMPP.
2. In phpMyAdmin create an empty database named `it_support_db` (collation `utf8mb4_unicode_ci`).
3. Open `.env` and check these lines:

```
DB_DATABASE=it_support_db
DB_USERNAME=root
DB_PASSWORD=
```

Then:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

Open http://127.0.0.1:8000

### Demo accounts

The seeder (`UserSeeder`) creates one admin, one technician and one requester. Look in `database/seeders/UserSeeder.php` for their e-mail addresses, and **change the passwords** in Admin, Users, Edit before showing or sharing the project.

| Role | Where to sign in |
|---|---|
| Admin | /login, lands on the admin dashboard |
| Technician | /login, lands on the technician dashboard |
| Requester | /login, lands on the requester dashboard |

Public registration is switched off. Only the admin creates accounts.

## E-mail setup (optional)

Without any setup, use the log driver. E-mails are written to `storage/logs/laravel.log`:

```
MAIL_MAILER=log
```

To send real e-mails with Gmail:

1. Turn on 2-Step Verification in your Google Account.
2. Create an app password at https://myaccount.google.com/apppasswords
3. Put it in `.env` (never commit this file):

```
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-address@gmail.com
MAIL_PASSWORD=your16letterapppassword
MAIL_FROM_ADDRESS="your-address@gmail.com"
MAIL_FROM_NAME="${APP_NAME}"
QUEUE_CONNECTION=sync
```

4. Run `php artisan config:clear`.

`MAIL_FROM_ADDRESS` must be the same Gmail address as `MAIL_USERNAME`.

## Running the tests

The tests wipe their database before each run, so they use a separate one.

1. Create an empty database named `it_support_test` in phpMyAdmin.
2. Run:

```bash
php artisan test
```

`phpunit.xml` points the tests at `it_support_test`, and `tests/TestCase.php` refuses to run on any database whose name does not end in `_test`, so your real data is safe.

Useful variations:

```bash
php artisan test --filter=WorkflowTest
php artisan test --testsuite=Unit
```

## Security

| Risk | Protection |
|---|---|
| Anyone creating accounts | Registration disabled; only the admin creates users |
| Password guessing | Hashed passwords (bcrypt); login limited to 5 tries per minute |
| Deactivated user still working | Middleware logs them out on the next request |
| Seeing or doing what a role may not | Role middleware on routes and a policy on every ticket action |
| SQL injection | Eloquent with bound parameters |
| XSS | Blade escaping; articles and tickets are plain text |
| CSRF | `@csrf` on every form |
| Dangerous uploads | Allowed types only, 5 MB limit, stored privately, permission-checked downloads |
| Spam | Rate limits on ticket creation, comments and uploads |
| Two technicians claiming one ticket | Row locking inside a transaction |
| Tampering with the audit log | The model refuses update and delete |
| CSV formula injection | Cells starting with `=`, `+`, `-` or `@` are prefixed |
| Secrets in Git | `.env` is in `.gitignore` |

Before a demo or deployment, set `APP_DEBUG=false` in `.env` and run `php artisan config:clear`.

## Project structure (main parts)

```
app/Http/Controllers/        controllers (Admin/ holds the admin area)
app/Http/Middleware/         RoleMiddleware, EnsureUserIsActive
app/Models/                  Ticket, User, Branch, Category, HelpArticle, ...
app/Enums/                   Role, TicketStatus, TicketPriority
app/Policies/                TicketPolicy
database/migrations/         table definitions
database/seeders/            demo data
resources/views/             Blade pages (auth, tickets, admin, help, emails)
routes/web.php               all routes
tests/                       Unit and Feature tests
```

## Author

Ashim Rai, MCA, Gomendra Multiple Campus, affiliated with Purbanchal University.