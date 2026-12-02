# Laravel HR System

A human-resources management REST API built with **Laravel** and **Laravel Sanctum** — employees, departments, role-based access control, leave requests with balances, attendance tracking, a manager dashboard, and a Vue.js frontend.

This is an original portfolio project demonstrating enterprise HR system development: backend architecture, authentication & authorization, database design, PHPUnit testing, and Docker-based deployment.

![Tests](https://github.com/yousefqaoud/laravel-hr-system/actions/workflows/tests.yml/badge.svg)

## Tech Stack

- **Backend:** PHP 8.3, Laravel 13, REST API
- **Auth:** Laravel Sanctum (API tokens), role-based access — Admin / Manager / Employee
- **Database:** MySQL 8 (Docker) / SQLite (local & tests)
- **Testing:** PHPUnit feature tests
- **DevOps:** Docker (PHP-FPM + Nginx + MySQL + Redis + queue worker), GitHub Actions CI
- **Frontend:** Vue 3 + Vite single-page app (login, dashboard, leave, attendance)
- **Notifications:** queued Laravel Notifications (mail + database)
- **Scheduler:** monthly attendance summary Artisan command, scheduled monthly

## Features

### ✅ Phase 1 (done)
- Sanctum token authentication: register, login, logout, current-user profile
- Roles: **Admin**, **Manager**, **Employee** — write access restricted by role middleware
- **Departments API** — full CRUD, search, employee counts, manager assignment; a department with employees cannot be deleted
- **Employees API** — full CRUD, linked department and optional user account, pagination, search by name/email, filter by department/status
- FormRequest validation and API Resources throughout
- Migrations, factories, and seeders with realistic demo data
- PHPUnit feature tests: auth, role access control, departments CRUD, employees CRUD + search (20 tests)
- Docker Compose stack and GitHub Actions CI running the test suite

### ✅ Phase 2 (done)
- **Leave requests:** employee submits → manager/admin approves or rejects (with a review note); employee can cancel a pending request
- **Leave balance:** 21 calendar days of annual leave per year. Leave length is counted in **calendar days, inclusive** of start and end dates. Approving an annual request that would exceed the remaining balance returns `422`. `GET /api/leave-balance` reports used / pending / remaining
- **Notifications:** queued notifications (`ShouldQueue`, mail + database channels) to managers on submit, and to the employee on approve/reject
- **Attendance:** one record per employee per day — `check-in` / `check-out` (a second check-in, or a check-out without a check-in, returns `422`), list endpoints, and a monthly summary (days present + total hours worked)
- **Dashboard:** `GET /api/dashboard` (Admin/Manager only) — total employees, departments, pending leave requests, employees on leave today, attendance today
- **Scheduler:** `php artisan attendance:monthly-summary {month?}` prints/logs a per-employee monthly summary; scheduled to run on the 1st of each month at 08:00
- **Vue 3 frontend** at `/app`: login (Sanctum token in localStorage), dashboard, leave list + create + approve/reject, attendance check-in/out, leave balance for employees
- PHPUnit feature tests: leave flow, balance rule, attendance flows + summary math, dashboard access (37 tests total)

## Demo Accounts

Seeded for local/demo use only — **password for all accounts: `password`**

| Role | Email |
|---|---|
| Admin | `admin@demo.test` |
| Manager | `manager@demo.test` |
| Employee | `employee@demo.test` |

## Setup

### Option A — Docker

```bash
git clone https://github.com/yousefqaoud/laravel-hr-system.git
cd laravel-hr-system
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

API is then available at http://localhost:8080/api

### Option B — Local (PHP 8.3+ & Composer)

```bash
git clone https://github.com/yousefqaoud/laravel-hr-system.git
cd laravel-hr-system
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # default .env uses SQLite
php artisan migrate --seed
php artisan serve
```

API is then available at http://localhost:8000/api

### Frontend (Vue 3 SPA)

```bash
npm install
npm run dev     # during development, or: npm run build
php artisan serve
```

Then open http://localhost:8000/app and log in with any demo account above.

## API Endpoints

| Method | Endpoint | Access | Description |
|---|---|---|---|
| POST | `/api/register` | Public | Register (creates an Employee account) |
| POST | `/api/login` | Public | Login, returns a Sanctum token |
| POST | `/api/logout` | Authenticated | Revoke the current token |
| GET | `/api/me` | Authenticated | Current user profile |
| GET | `/api/departments` | Authenticated | List departments (`?search=`, `?per_page=`) |
| POST | `/api/departments` | Admin, Manager | Create a department |
| GET | `/api/departments/{id}` | Authenticated | Show a department |
| PUT | `/api/departments/{id}` | Admin, Manager | Update a department |
| DELETE | `/api/departments/{id}` | Admin, Manager | Delete (blocked while it has employees) |
| GET | `/api/employees` | Authenticated | List employees (`?search=`, `?department_id=`, `?status=`, `?per_page=`) |
| POST | `/api/employees` | Admin, Manager | Create an employee |
| GET | `/api/employees/{id}` | Authenticated | Show an employee |
| PUT | `/api/employees/{id}` | Admin, Manager | Update an employee |
| DELETE | `/api/employees/{id}` | Admin, Manager | Delete an employee |
| GET | `/api/dashboard` | Admin, Manager | Totals, pending leave, on-leave today, attendance today |
| GET | `/api/leave-requests` | Authenticated | Managers see all (`?status=`, `?employee_id=`, `?department_id=`); employees see only their own |
| POST | `/api/leave-requests` | Employee | Submit a leave request (types: annual, sick, unpaid, other) |
| POST | `/api/leave-requests/{id}/approve` | Admin, Manager | Approve (blocked with `422` if it exceeds the annual balance) |
| POST | `/api/leave-requests/{id}/reject` | Admin, Manager | Reject, with an optional `review_note` |
| POST | `/api/leave-requests/{id}/cancel` | Employee (own) | Cancel a pending request |
| GET | `/api/leave-balance` | Employee | Annual leave used / pending / remaining (`?year=`) |
| GET | `/api/attendance` | Authenticated | Attendance records (own for employees; filterable for managers) |
| POST | `/api/attendance/check-in` | Employee | Check in for today (`422` if already checked in) |
| POST | `/api/attendance/check-out` | Employee | Check out for today (`422` if not checked in) |
| GET | `/api/attendance/summary` | Authenticated | Per-employee days present + hours for `?month=YYYY-MM` |

Authenticate requests with the header: `Authorization: Bearer <token>`

### Quick example

```bash
# Login as the demo admin
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@demo.test","password":"password"}'

# List employees, searching by name
curl http://localhost:8000/api/employees?search=Layla \
  -H "Authorization: Bearer <token>"
```

## Running the Tests

```bash
php artisan test
# or
vendor/bin/phpunit
```

Tests run against an in-memory SQLite database (see `phpunit.xml`) — no local database setup needed.

## License

MIT
