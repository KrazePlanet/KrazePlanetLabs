# Nexus Corporate Management Portal

An internal HR and workforce management portal for Nexus Corporate Systems, Inc.
Employees manage their profile, request leave, and view payslips; managers approve
team leave and view reports; administrators manage the directory, payroll, roles,
and company settings.

Built with plain **PHP 8.2+ + MySQL + Apache** — no Node.js, npm, or build steps.

## Setup

1. Enable Apache `mod_rewrite` with `AllowOverride All` so `.htaccess` routes to `index.php`.
2. Run MySQL (`127.0.0.1`, user `root`, empty password).
3. Open the portal in a browser. On first request the schema is created and the
   corporate directory, departments, leave requests, payroll, and announcements are seeded.

## Accounts

Create an account from the **Create account** page and choose an account type
(Employee, Manager, Administrator, or Instructor), or sign in with an existing one.

## Modules

- **Dashboard** — personal leave, notifications, and company announcements.
- **Leave** — submit and track time-off; managers/admins review their queue.
- **Directory / Team / Departments** — staff directory and org structure.
- **Payroll & Reports** — compensation cycles and workforce reporting.
- **Admin & Roles** — directory management, role assignment, settings, audit log.
- **Profile** — personal contact details and password.

The portal exposes a JSON REST API under `/api/*` used by the admin and manager views.
