# Build Phase Log

Running implementation notes for the Salon Reservation & Management System.
Read this first when resuming work. The blueprint is `README.md`.

## Repo

- Remote: https://github.com/kopyolmao/Salon-Reservation-System (private, branch `main`)
- Framework: CodeIgniter 4.7.4, PHP 8.2.12
- Local DB: MariaDB 10.4.32 (XAMPP), database `salon_db`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`
- Local MySQL: `C:\xampp\mysql\bin\mysqld.exe --standalone` (not a Windows service)
- App URL under `php spark serve`: `http://localhost:8080/`

## Current status

Phases 1-3 are done and pushed. The LUMÉ UI redesign is done and uncommitted (see below).

### Phase 1 - database (done)

Migrations in `app/Database/Migrations/`:

| File | Table |
| --- | --- |
| `2026-11-09-000001_CreateUsers.php` | `users` |
| `2026-11-09-000002_CreateServices.php` | `services` |
| `2026-11-09-000003_CreateStylistSkills.php` | `stylist_skills` (composite PK) |
| `2026-11-09-000004_CreateStylistSchedules.php` | `stylist_schedules` |
| `2026-11-09-000005_CreateTimeOffRequests.php` | `time_off_requests` |
| `2026-11-09-000006_CreateAppointments.php` | `appointments` |
| `2026-11-09-000007_CreateTransactions.php` | `transactions` |

Seeder: `app/Database/Seeds/InitialSystemSeeder.php`.

- Admin: `admin@salon.test` / `ChangeMe123!` (override with `seed.adminEmail` / `seed.adminPassword` in `.env`).
- `app/Config/Database.php` collation changed to `utf8mb4_unicode_ci`.

### Phase 2 - auth and RBAC (done)

- `app/Models/UserModel.php`
- `app/Controllers/Auth/LoginController.php` - login, logout, session regenerate
- `app/Controllers/Auth/RegisterController.php` - customer self-registration only
- `app/Filters/AuthFilter.php` - requires `session('user_id')`
- `app/Filters/RoleFilter.php` - usage: `['filter' => 'role:superadmin,manager']`
- `app/Controllers/Dashboard.php`
- `app/Controllers/Home.php` - renders `README.md` in `<pre>` at `/`
- Views: `app/Views/layouts/main.php`, `home.php`, `auth/login.php`, `auth/register.php`, `dashboard.php`
- `app/Config/Routes.php` - login, register, logout, dashboard
- `app/Config/Filters.php` - `auth` / `role` aliases, CSRF enabled globally
- `app/Controllers/BaseController.php` - loads `form` and `url` helpers
- UI: Bootstrap 5.3 via CDN. No build step. (Replaced by the custom stylesheet in the UI redesign below.)

Session keys: `user_id`, `user_name`, `role`.

### Phase 3 - availability and booking (done)

- Models: `ServiceModel`, `StylistSkillModel`, `StylistScheduleModel`, `AppointmentModel`, `TransactionModel`
- `app/Services/BookingService.php`:
  - `getAvailableSlots()` filters active service, stylist skill, weekday schedule, approved leave, active appointments
  - zero-buffer slots, overlap rule `start < existing.end AND end > existing.start`
  - `book()` locks the stylist schedule row and appointment rows with `FOR UPDATE`, rechecks, then inserts `pending_payment` appointment + `unpaid` transaction hold (20% deposit)
- `app/Controllers/Customer/BookingController.php` - service list, slot view, create, confirmation
- Views: `app/Views/booking/index.php`, `show.php`, `confirmation.php`
- Routes: `GET /book`, `GET /book/{id}`, `POST /book`, `GET /book/confirmation/{id}` with `auth` + `role:customer`
- Tests: `tests/database/BookingServiceTest.php` (written, not run)
- Past dates and past times on today are rejected.

## UI redesign (LUMÉ reference, done)

Reference: `C:\Users\Xeno\Downloads\Sky\Salon` (fake demo). Only the visual language was reused; every number, list and status now comes from the database. Fluid-cursor JS/CSS and the fake "No Show"/grace-period states were dropped.

- `public/assets/css/app.css` - reference stylesheet plus app additions (auth cards, slot grid, detail grid, pagination, alerts)
- `public/assets/js/app.js` - toast auto-hide, mobile sidebar toggle, status-filter auto-submit
- `app/Views/layouts/main.php` - sidebar/topbar, role-aware nav, guest layout
- `app/Views/dashboard.php` - real today counts, deposits, today's schedule, top services
- `app/Views/appointments/index.php` - filterable table, status transition actions
- `app/Controllers/Appointments.php` - list + `updateStatus` (validated transitions, role-scoped)
- `app/Controllers/ServiceCatalog.php`, `Clients.php`, `Staff.php` + views - real catalog/client/team lists
- `app/Views/booking/*`, `auth/*`, `home.php` - restyled on real data
- `app/Config/App.php` - timezone `Asia/Manila`
- Seeder adds demo data: 2 stylists (`maria@`, `ana@salon.test`), 1 customer (`customer@salon.test`), 5 services, schedules, skills, 2 appointments (`BKDEMO0001` confirmed, `BKDEMO0002` pending)
- New routes: `/appointments`, `/appointments/{id}/status` (POST), `/services`, `/clients`, `/staff`, `/readme`

Allowed status transitions: `pending_payment -> cancelled`, `confirmed -> in_progress | cancelled`, `in_progress -> completed`. Stylists may only move their own appointments and cannot cancel. Nothing marks a booking paid yet - PayMongo is still Phase 4.

Appointment list is capped at 50 rows with no pager (query-builder `paginate()` does not exist in CI4 4.7; use the model pager if a pager is needed later).

## Setup / verify

```bash
composer install                 # still pending, see Known issues
php spark migrate
php spark db:seed InitialSystemSeeder
php spark serve
```

Verify login: `admin@salon.test` / `ChangeMe123!` -> `/dashboard`.

## Next - Phase 4: PayMongo payments

1. Add `App\Config\PayMongo.php` and `App\Services\PayMongoService`.
2. Create payment intent for the deposit inside the booking flow; store the intent ID.
3. Webhook `POST /api/webhooks/paymongo`: verify HMAC-SHA256 signature from the raw body, idempotent handling.
4. On `payment.paid`: record payment ID, mark transaction `deposit_paid`, confirm appointment.
5. On `payment.failed`: cancel/release the hold.
6. Add `php spark bookings:expire-pending` command; release holds older than 15 minutes.
7. Refund flow for cancellations before the appointment date.

CSRF is global; add the webhook path to the CSRF `except` list.

Do not build Gmail yet. Phase 5 is notifications.

## Remaining phases (from README)

5. Gmail API notifications.
6. Staff/manager/receptionist workflows and reports.
7. Integration tests: booking races, time-off coverage, webhook replay, cancellation/refund boundaries.

## Known issues / risks

- `composer install` failed: packagist connection timeout. No `vendor/` and no `composer.lock`. App still boots and `php spark` works. Run composer when network is available, then commit `composer.lock`.
- Local MariaDB is 10.4.32; README targets 10.5+.
- Default admin password is a placeholder. Change before any deployment.
- `app.baseURL` is auto-detected from the request in `Config\App::__construct()` (works at `php spark serve` root and in a XAMPP subdirectory). Set `app.baseURL` in `.env` behind a proxy.
- CSRF is global. Any future API/webhook route must be added to `$globals['before']['csrf']['except']`.
- `LICENSE` is GPL-3.0 (came from the remote repo); `composer.json` was updated to `GPL-3.0-only`.
- `welcome_message.php` was deleted; `/` now shows the README.
- No automated tests have run. PHPUnit is unavailable without `vendor/`; `BookingServiceTest` is unexecuted and the test DB (`database.tests.*`) is not configured.
- Demo seed data exists only after `php spark db:seed InitialSystemSeeder`; a fresh database shows empty service/staff lists.
