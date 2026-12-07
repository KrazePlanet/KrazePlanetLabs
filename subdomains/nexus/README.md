# Nexus Corporate Portal

A small internal staff portal for Nexus Corporate Systems, Inc. Employees sign in to
see their own details and the company staff directory. Administrators have an **Admin
Console** with the full HR records — compensation and personal contact details.

Built with plain **PHP 8.2+ + MySQL + Apache** — no Node.js, npm, or build steps.

## Setup

1. Enable Apache `mod_rewrite` with `AllowOverride All` so `.htaccess` routes to `index.php`.
2. Run MySQL (`127.0.0.1`, user `root`, empty password).
3. Open the portal in a browser. On first request the schema is created and the staff
   roster is seeded.

## Accounts

Create an account from the **Create account** page. Self-service sign-up creates an
Employee account; administrator accounts are provisioned by IT.

## Pages

- **Dashboard** — your own details and the shared staff directory (names and titles).
- **Admin Console** (`/admin`) — full employee records: email, phone, department, role,
  and salary. Linked in the sidebar for administrators only.
