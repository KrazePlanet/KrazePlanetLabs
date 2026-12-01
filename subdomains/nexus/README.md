# Nexus Corporate Management Portal — RBAC Training Lab

A pure **PHP 8.2+ + MySQL + Apache** Improper Role-Based Access Control (RBAC) training lab accessible at `/subdomains/nexus` (or on a `nexus.*` virtual host). Built with zero Node.js, npm, or frontend build steps for fast Git deployment onto XAMPP/LAMP lab servers.

---

## Quick Setup (XAMPP / Apache + MySQL)

1. Ensure Apache has `mod_rewrite` enabled and `AllowOverride All` set on the document root so `.htaccess` routes cleanly to `index.php`.
2. Ensure MySQL (`127.0.0.1`, user `root`, empty password — matching `/setup.sh`) is running.
3. Visit `http://localhost/subdomains/nexus` in a browser. On first request, `lib/bootstrap.php` automatically creates database `nexus_rbac`, creates all tables, and seeds departments, employees, leave requests, payroll cycles, and notifications.

> Note: Keep file count minimal — the entire lab lives in ~11 PHP/CSS/JS/config files with no `node_modules` or build artifacts.

---

## Lab Accounts

| Username | Password | Role | Intended Scope |
|---|---|---|---|
| `admin` | `AdminLab@123` | `admin` | Full HR, department, role, payroll, reporting, and settings control |
| `manager` | `ManagerLab@123` | `manager` | Direct team directory, team leave approval/rejection, team reports |
| `employee1` | `EmployeeLab@123` | `employee` | Personal profile, personal leave submission/history, notifications |
| `employee2` | `EmployeeLab@123` | `employee` | Personal profile, personal leave submission/history, notifications |
| `instructor` | `InstructorLab@123` | `instructor` | Lab Mode A/B toggle, database reset, RBAC solutions (`/instructor`) |

---

## Vulnerability Scope & Lab Modes

**Strict Scope:** Only **Improper Role-Based Access Control (RBAC)** is present. Parameterized SQL queries, HTML output escaping, `httpOnly` + `SameSite=Lax` session cookies, `session_regenerate_id(true)`, object ownership/team scoping, and CSRF tokens (`_csrf` / `X-CSRF-Token`) are enforced across all workflows.

- **Mode A (`vulnerable`, default):** Demonstrates 5 intentional RBAC misconfigurations:
  1. **Incorrect Role Validation** (`GET /api/admin/dashboard`, `GET /api/admin/employees`)
  2. **Missing Role Verification** (`POST /api/admin/employees`, `PUT /api/admin/settings`)
  3. **Incorrect Permission Mapping** (`GET/POST /api/admin/payroll*` permits `manager`; `POST /api/manager/leave/approve|reject` permits `employee` on own request)
  4. **Inconsistent Authorization** (`DELETE /api/admin/employees/{id}`, `POST /api/admin/departments`, `GET /api/admin/settings` require `admin`, whereas `PUT /api/admin/roles/{id}` permits `manager` and `PUT /api/admin/settings` omits role verification)
  5. **Incorrect Role-Based API Authorization** (`GET /api/manager/team` requires `['admin', 'manager']`, whereas `GET /api/manager/reports` permits `employee`)
- **Mode B (`secure`):** Enforces `INTENDED_MATRIX` server-side across all UI and `/api/*` endpoints, returning HTTP `403` to unauthorized roles.

---

## Testing REST APIs with Burp Suite Community Edition

1. Sign in via the portal login page (`/subdomains/nexus/login`) or `POST /subdomains/nexus/api/auth/login` with JSON `{"username":"employee1","password":"EmployeeLab@123"}`.
2. Copy the `nx_session` cookie and fetch `GET /subdomains/nexus/api/auth/session` to read the active `csrfToken`.
3. For `POST`, `PUT`, and `DELETE` requests in Burp Repeater, include header `X-CSRF-Token: <csrfToken>` alongside `Cookie: nx_session=<id>` and `Content-Type: application/json`.
4. Compare API responses across `employee1`, `manager`, and `admin` in Mode A, then ask an instructor to switch to Mode B at `/subdomains/nexus/instructor` to verify proper HTTP `403` enforcement.
