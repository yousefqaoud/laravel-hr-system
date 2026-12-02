# Laravel HR System

A human-resources management REST API built with **Laravel** and **Laravel Sanctum** — employees, departments, role-based access control, and (in Phase 2) leave requests and attendance, with a Vue.js frontend to follow.

This is an original portfolio project demonstrating enterprise HR system development: backend architecture, authentication & authorization, database design, PHPUnit testing, and Docker-based deployment.

![Tests](https://github.com/yousefqaoud/laravel-hr-system/actions/workflows/tests.yml/badge.svg)

## Tech Stack

- **Backend:** PHP 8.3, Laravel 13, REST API
- **Auth:** Laravel Sanctum (API tokens), role-based access — Admin / Manager / Employee
- **Database:** MySQL 8 (Docker) / SQLite (local & tests)
- **Testing:** PHPUnit feature tests
- **DevOps:** Docker (PHP-FPM + Nginx + MySQL + Redis + queue worker), GitHub Actions CI
- **Planned:** Vue.js frontend, queues & notifications, Laravel Scheduler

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

### 🔜 Phase 2 (planned)
- Leave requests: submit → manager approve/reject, leave balances, queued mail notifications
- Attendance: daily check-in/check-out and monthly summaries
- Dashboard endpoints: headcount, pending leaves, attendance overview
- Vue.js frontend consuming the API
- Monthly report job via Laravel Scheduler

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
