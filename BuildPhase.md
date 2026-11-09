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

Phases 1 and 2 are done and pushed.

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
- UI: Bootstrap 5.3 via CDN. No build step.

Session keys: `user_id`, `user_name`, `role`.

## Setup / verify

```bash
composer install                 # still pending, see Known issues
php spark migrate
php spark db:seed InitialSystemSeeder
php spark serve
```

Verify login: `admin@salon.test` / `ChangeMe123!` -> `/dashboard`.

## Next - Phase 3: availability and booking

Build against the rules in `README.md`:

1. Models: `ServiceModel`, `StylistSkillModel`, `StylistScheduleModel`, `AppointmentModel`, `TransactionModel`.
2. `App\Services\BookingService`:
   - candidate stylists from `stylist_skills`
   - filter by weekday schedule, approved time off, existing appointments
   - slot length = `services.duration_minutes`, zero buffer
   - overlap rule: `candidate.start < existing.end AND candidate.end > existing.start`
   - recheck inside a transaction with `SELECT ... FOR UPDATE`
3. Customer booking controller + views (service list, stylist/date picker, confirm).
4. Tests for slot generation, overlap, and double-booking race.

Do not build payment or email yet. Phase 4 is PayMongo, phase 5 Gmail.

## Remaining phases (from README)

4. PayMongo intents, verified webhooks, 15-minute expiry command, refund lifecycle.
5. Gmail API notifications.
6. Staff/manager/receptionist workflows and reports.
7. Integration tests: booking races, time-off coverage, webhook replay, cancellation/refund boundaries.

## Known issues / risks

- `composer install` failed: packagist connection timeout. No `vendor/` and no `composer.lock`. App still boots and `php spark` works. Run composer when network is available, then commit `composer.lock`.
- Local MariaDB is 10.4.32; README targets 10.5+.
- Default admin password is a placeholder. Change before any deployment.
- `app.baseURL` defaults to `http://localhost:8080/`; redirects include `index.php`. Adjust `.env` for the real host.
- CSRF is global. Any future API/webhook route must be added to `$globals['before']['csrf']['except']`.
- `LICENSE` is GPL-3.0 (came from the remote repo); `composer.json` was updated to `GPL-3.0-only`.
- `welcome_message.php` was deleted; `/` now shows the README.
- No automated tests yet.
