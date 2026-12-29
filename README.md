# IT Support and Help Desk System

A Laravel 12 web application where employees report IT problems, technicians fix them,
and the administrator manages users, tickets, service targets and reports.

## Features

- Three roles: **admin**, **technician** and **requester** (employee), with role middleware and policies
- Tickets: create, search, filter, with numbers such as `IT-2026-00001`
- Workflow with a state machine: assign, claim, start, resolve, close, reopen, cancel (row locking, history on every step)
- Work logs, comments, internal notes (hidden from requesters) and private attachments
- **SLA**: response and resolution targets per priority, due dates, at-risk and breached states, scheduled escalation
- **Re-triage**: staff can change a ticket's priority and category (the SLA deadlines follow)
- Queues are ordered by urgency: escalated first, then priority, then deadline
- Tickets of a technician who is deactivated or demoted go back to the queue
- Audit log and a ticket activity timeline
- Dashboards, Chart.js reports (including SLA compliance), technician workload and CSV export
- In-app notifications (bell) and e-mails
- Help desk: public panel on the login page and an admin knowledge base
- "Raise a Ticket" pop-up for visitors without an account (hidden trap field, 10 tickets per device per day)

## Requirements

PHP 8.2+, Composer, Node.js 20+, MySQL 8 (or MariaDB 11).

## Set up

    composer install
    npm install
    copy .env.example .env        (Linux/Mac: cp .env.example .env)
    php artisan key:generate

Create two empty MySQL databases: `it_support_db` (the app) and `it_support_test` (the tests).
Set `DB_USERNAME` and `DB_PASSWORD` in `.env` if your MySQL needs them. Then:

    php artisan migrate --seed
    npm run build
    php artisan serve

Open http://127.0.0.1:8000. For development, run `npm run dev` in a second terminal instead of `npm run build`.

## Scheduled SLA check (needed for warnings and escalation)

Warnings and escalation are done by `php artisan tickets:check-sla`, which the scheduler runs **every 5 minutes**.
Nothing is escalated unless the scheduler is running.

- During development, keep this running in a separate terminal: `php artisan schedule:work`
- On a server, run `php artisan schedule:run` every minute. On Linux add this cron line:
  `* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1`.
  On Windows, create a Task Scheduler task that runs `php artisan schedule:run` every minute.
- To give tickets that already exist their due dates, run once: `php artisan tickets:check-sla --backfill`
- If e-mail is queued in your setup (`QUEUE_CONNECTION=database`), also run `php artisan queue:work`.

## SLA rules

| Priority | First response within | Resolve within |
|---|---|---|
| Critical | 30 minutes | 4 hours |
| High | 1 hour | 8 hours |
| Medium | 4 hours | 24 hours |
| Low | 8 hours | 72 hours |

The admin can change these under **Admin, SLA**. New tickets get their deadlines from these numbers.

- Time is counted in calendar time (nights and weekends count). Business hours are not used.
- The first response is recorded when a technician claims or starts the ticket, or when staff write the first public comment.
  Only assigning a ticket is not a response.
- A ticket is **at risk** once 75% of its time has been used, and **breached** once a deadline passes.
- The scheduler warns about at-risk tickets once. It escalates a breached ticket once: the history says so,
  the admins and the technician are notified, and the ticket moves to the top of the queue.
- Changing a ticket's priority recalculates its deadlines from the time it was created.
- Reports show SLA compliance (finished tickets resolved on time), overdue tickets and escalated tickets.

## Demo logins (password: `password`)

| Role | Email |
|---|---|
| Admin | admin@example.com |
| Technician | tech@example.com |
| Requester | employee@example.com |

Change these passwords before using the system for real.

## Tests

    php artisan test

The tests use the separate `it_support_test` database and refuse to run on any other.
The same tests run on every push with GitHub Actions (MySQL, tests, code style, security audit).

## E-mail

E-mail uses the `log` driver by default (see `storage/logs/laravel.log`). To send real e-mail, set the `MAIL_*`
values in your own `.env` (for Gmail: `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587` and a Google app password).
Never put real passwords in `.env.example`.

## Known limitations

- The SLA clock uses calendar time, not business hours.
- A guest's e-mail address is not verified.
- The temporary password for a new account is sent by e-mail, and the user must change it at the first login.

## Notes

- The time zone is Asia/Kathmandu (`APP_TIMEZONE`).
- Public registration is disabled. The administrator creates accounts under Users.

- A requester or guest only **asks** for an urgency. A Critical request is handled as High until staff confirm the
  priority in the Re-triage box. The ticket list and the ticket page show "needs triage" until then.
- Changing a ticket's priority restarts its SLA clock from that moment. A breach that was already recorded is never erased:
  a ticket that breached is counted as **missed** for good, even if the deadline moves later.
- A reopened ticket gets a **new resolution window** from the moment it is reopened, so it is not escalated at once.
  If the ticket had been finished late before, it still counts as missed.