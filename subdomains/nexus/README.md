# Nexus Corporate Portal

An internal HR portal for Nexus Corporate Systems, Inc. with three access roles:
**Administrator**, **Manager**, and **Employee**.

Built with plain **PHP 8.2+ + MySQL + Apache** — no Node.js, npm, or build steps.

## Setup

1. Enable Apache `mod_rewrite` with `AllowOverride All` so `.htaccess` routes to `index.php`.
2. Run MySQL (`127.0.0.1`, user `root`, empty password).
3. Open the portal in a browser. On first request the schema is created and the staff
   roster, leave requests, and settings are seeded.

## Accounts

Create an account from the **Create account** page. Self-service sign-up creates an
Employee account; Manager and Administrator accounts are provisioned by IT.

## Intended permission matrix

| Functionality          | Admin | Manager | Employee |
|------------------------|:-----:|:-------:|:--------:|
| Admin Dashboard        |  ✔    |         |          |
| Employee Management    |  ✔    |         |          |
| Team Management        |  ✔    |   ✔     |          |
| Leave Approval         |  ✔    |   ✔     |          |
| Submit Leave           |  ✔    |   ✔     |    ✔     |
| Payroll Management     |  ✔    |         |          |
| Role Management        |  ✔    |         |          |
| Application Settings   |  ✔    |         |          |
| Own Profile            |  ✔    |   ✔     |    ✔     |

The sidebar shows each role only the functions it is allowed. The pages are reached at
`/admin`, `/employees`, `/team`, `/approvals`, `/leave`, `/payroll`, `/roles`,
`/settings`, and `/profile`.
