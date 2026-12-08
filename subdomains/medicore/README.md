# MediCore — Clinical Console (Improper Access Control)

A healthcare practice-management / EHR staff console with **granular, per-staff
role permissions** (modelled on a real EHR "Role permissions" screen). Each
staff account holds an individual set of capabilities. The console enforces
those permissions **only in the UI** — the server never checks them.

## Vulnerability

Every page/action handler calls `require_login()` only. The correct guard
`require_perm()` exists in `lib/bootstrap.php` but is **never called**. The
sidebar hides links a staffer lacks (via `body.perm-*` CSS classes), but the
routes themselves are not protected.

Two issues:

1. **Broken function-level authorization (force browsing).** A limited staffer
   can navigate directly to any route and get HTTP 200:

   | Route | Intended permission | Leaks |
   |-------|---------------------|-------|
   | `/patients` | `patients` | PHI: MRN, DOB, phone, email, address, insurer, member ID |
   | `/lab-results` | `lab_results` | Clinical lab values |
   | `/imaging` | `imaging` | Radiology findings |
   | `/prescriptions` | `prescriptions` | Medication orders |
   | `/billing` | `billing` | Insurance claims, tax ID / NPI |
   | `/payments` | `view_payments` | Practice bank account, remittance deposits |
   | `/staff` | `manage_staff` | Staff roster |
   | `/permissions` | `edit_permissions` | Permission editor (see #2) |
   | `/settings` | `manage_settings` | Practice settings |
   | `/audit` | `view_audit` | Access/audit log |

2. **Privilege escalation.** `POST /permissions` (`action_permissions`) never
   checks that the editor holds `edit_permissions`, and there is no "you can
   only grant permissions you already hold" rule — so any staffer can grant
   themselves every permission.

## Test accounts

| Access | Username | Password | Permissions |
|--------|----------|----------|-------------|
| Admin | `praman` | `MediCore@Admin2026` | All |
| Staff | `mbell` | `MediCore@Staff2026` | Appointments, Messages only |

Sign in as `mbell` and force-browse the table above, then self-escalate via
`/permissions`.

## Fix

Call `require_perm('<permission>')` instead of `require_login()` at the top of
every handler (e.g. `require_perm('view_payments')` in `page_payments()`), and
in `action_permissions()` require `edit_permissions` and reject any granted
permission the editor does not already hold.
