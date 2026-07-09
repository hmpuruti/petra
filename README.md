# Petra Donor & Centre Management System

Central donor, pledge, payment, reconciliation and NGO-operations system for
Petra Elderly Centre — replacing manual tracking across donation forms, M-Pesa
records and CRDB bank statements with structured donor records, unique payment
references, pledge follow-up, automatic receipts, reconciliation, reporting and
a clean audit trail.

## Stack

- **Laravel 11** (PHP 8.3), **Inertia 2** + **Vue 3**, **Jetstream** (Fortify auth, 2FA)
- **Tailwind CSS 3** (Jetstream component kit)
- **Ziggy** (named routes in Vue), **spatie/laravel-activitylog** (audit trail)
- Local dev on **SQLite**; production targets **MySQL/PostgreSQL**

## Getting started

```bash
cp .env.example .env
# set DB_DATABASE to the absolute path of database/database.sqlite
touch database/database.sqlite
php artisan key:generate
php artisan migrate --seed
npm install && npm run build      # or: npm run dev
php artisan serve
```

Seeded logins (password: `password`): `admin@petra.or.tz` (System Admin),
`director@`, `finance@`, `fundraising@`, `dataentry@`, `auditor@`,
`projects@petra.or.tz`.

## Conventions

- **Enums** live in `app/Enum` and are backed by **integers** (never strings, and
  never DB `enum()` columns — integer columns cast to the PHP enum). Roles and
  permissions use a composable **hex bitmask** (`app/Enum/Role.php`): each
  capability is a bit, each role is a bit-combination — this powers the
  roles × permissions matrix directly. Status/type enums use sequential ints with
  `label()` / `color()` helpers (see `app/Enum/BaseEnum.php`).
- **Authorization** is capability-based: `$user->hasCapability(Role::CAP_*)` on the
  server, `usePermissions().can('...')` in Vue (fed by `HandleInertiaRequests`).
- **References** (`PETRA-YYYY-NNNNNN`, donor/pledge/receipt codes) are allocated
  atomically by `app/Services/ReferenceGenerator.php`.
- Controllers are resourceful, render via `Inertia::render`, validate inline with
  array syntax, and delegate multi-step logic to `app/Services`.

## MVP roadmap

Donor CRM → digital donation form → pledge tracker → donation ledger →
CRDB/M-Pesa import → reconciliation queue → receipts → dashboards, with roles and
audit logging throughout. Later phases: grants, in-kind inventory, volunteers,
events, project expenses, and (separately access-controlled) elderly-centre
operations.
