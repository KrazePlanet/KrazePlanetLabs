# Vendly — Store Admin (Improper Access Control)

A Shopify-style commerce admin where each staff member holds a **granular set of
permissions** (Orders, Products, Customers, Payouts, Billing, Staff, Permissions,
Settings, …). The sidebar hides the sections a staffer isn't allowed to use.

## The vulnerability

Access control is enforced **only in the browser**. The sidebar shows the body's
`perm-*` classes and CSS hides the links a staffer lacks — but every route handler
in `lib/pages_portal.php` calls `require_login()` and **never checks the matching
permission**. The correct guard `require_perm()` exists in `lib/bootstrap.php` but is
intentionally never called.

So any authenticated staff member can:

1. **Force-browse** to functions they have no permission for — `/payouts`, `/billing`,
   `/customers`, `/staff`, `/settings` — and read confidential data (bank payouts,
   invoices, customer PII).
2. **Self-escalate** via `/permissions`: the handler neither checks that the editor
   holds `edit_permissions`, nor enforces Shopify's *"you can only give permissions you
   already have"* rule. A basic staffer opens Edit permissions, ticks every box for
   their own account, saves, and gains full access.

## Intended permission model

| Function | Route | Permission required |
|---|---|---|
| Home / dashboard | `/` | any staff |
| Orders | `/orders` | `orders` |
| Products | `/products` | `products` |
| Customers (PII) | `/customers` | `customers` |
| Discounts | `/discounts` | `discounts` |
| Reports | `/reports` | `reports` |
| Payouts (bank deposits) | `/payouts` | `view_payouts` |
| Billing (invoices, card) | `/billing` | `view_billing` |
| Apps & channels (install / approve charges) | `/apps` | `manage_apps` / `approve_charges` |
| Staff (add / remove) | `/staff` | `manage_staff` |
| Edit permissions | `/permissions` | `edit_permissions` |
| Store settings | `/settings` | `manage_settings` |
| My account | `/profile` | any staff |

## Seed accounts

| Access | Username | Password | Permissions |
|---|---|---|---|
| Owner | `hokafor` | `Vendly@Owner2026` | all |
| Staff | `dprice` | `Vendly@Staff2026` | Orders, Products, Customers |
| Staff | `rlindqvist` | `Vendly@Staff2026` | Orders, Draft orders, Products, Customers, Discounts, Reports, Marketing |
| Staff | `therrera` | `Vendly@Staff2026` | Orders, Products, Customers, Themes, Blog, Navigation, Domains |

Self-registration creates a staff account with only `orders` + `products`.

## Fix

Call `require_perm('<key>')` at the top of every page and action handler per the table
above, deny by default, and enforce "can only grant permissions you already have" in
`action_permissions()`.

## Stack

PHP 8.2 · MySQL (PDO) · Apache. Database `vendly_perms` is created and seeded on first
request. Served at `vendly.<domain>` (dev: `http://vendly.pwnedbox.localhost:8080/`).
