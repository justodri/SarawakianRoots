# M2 – Login / Register (Buyer, Seller, Admin)

Owner: M2 · Database: `sarawakian_roots` · Depends on: M1 (`db.php`, tables), M3 (header/footer), M6 (approve sellers), M8 (CSRF helpers)

## 1. Flow

```
                       +-------------------+
   "I want to buy" --> | register.php      | --> users (user_role='buyer')
                       +-------------------+                     |
                       +-------------------+                     v
  "I want to sell" --> | register_seller   | --> users (user_role='seller')
                       |   .php            |     + seller_profiles (verification_status='pending')
                       +-------------------+     (one transaction)
                                                                 |
                                                                 v
                 +-----------------------------------------------------+
                 | login.php  (ONE page for everybody)                 |
                 | email + password -> check users.user_status         |
                 | -> read users.user_role (+ seller_profiles status)  |
                 +-----------------------------------------------------+
                    |               |                      |
                 admin            seller                 buyer
                    |        approved? ----no----> auth/seller_status.php
                    |           | yes                 (Pending / Not approved)
                    v           v                         v
           admin/index.php  seller/dashboard.php   index.php or ?redirect (e.g. cart)
```

- Admins are **never** created by a public form. They come from `seed.sql` (M1) or the admin panel (M6).
- Sellers can log in while `pending`, but every seller page uses `require_approved_seller()`, so they only see the status page until M6 sets `verification_status = 'approved'`.
- Suspended users (`user_status = 'suspended'`) see "Your account is suspended. Please contact support." Deleted users see the generic "Invalid email or password."
- 5 wrong passwords → login locked for 5 minutes.

## 2. Task description vs database check

| Task field (M2 Week 1) | DB column (`users`) | Status |
|---|---|---|
| name | `full_name` VARCHAR(100) | ✅ match |
| email | `user_email` VARCHAR(120) UNIQUE | ✅ match (limit set to 120) |
| phone | `user_phone` VARCHAR(20) | ✅ match |
| address | `user_address` VARCHAR(255) | ✅ match |
| postcode | `address_postcode` VARCHAR(10) | ✅ match |
| state | `address_state` VARCHAR(60) | ✅ match |
| password | `password_hash` VARCHAR(255) | ✅ match (stored hashed) |
| — (not in task) | `address_city` VARCHAR(60) | ⚠️ in DB but missing from task list → **added City to the form** |
| — | `user_role` ENUM('buyer','seller','admin') | ✅ set by code, not by the user |
| — | `user_status` ENUM('active','suspended','deleted') | ✅ checked at login |

| Seller field | DB column (`seller_profiles`) | Status |
|---|---|---|
| Shop name | `shop_name` VARCHAR(100) | ✅ match. ⚠️ no UNIQUE key in DB → checked in code; **M1: please add `UNIQUE (shop_name)`** |
| Shop description | `description` TEXT | ✅ match |
| — | `verification_status` ENUM('pending','approved','rejected') | ✅ set to 'pending' on register; M6 approves |
| — | `verification_fee`, `shop_verified` | ⚠️ not used by M2. Group to decide: is the fee charged at sign-up? |
| — | (no column) reject reason | ⚠️ rejected sellers can't be told why. Optional: M1 adds `reject_reason VARCHAR(255)` |

## 3. Field rules

Each rule is checked in PHP (`auth/validation.php`). HTML attributes give quick hints only. Inputs are trimmed first.

### Account fields (buyer AND seller)
| Field | Rule | Error message |
|---|---|---|
| Full name | 2–100 chars; letters, spaces, `. ' - @ /` | Name must be 2–100 letters (spaces . ' - @ / allowed). |
| Email | valid format, max 120, saved lowercase, unique | Please enter a valid email. / This email is already registered. |
| Phone | Malaysian mobile `01` + 8–9 digits; `+60`, spaces, dashes allowed; saved as digits | Enter a Malaysian mobile number, e.g. 012-3456789. |
| Address | 10–255 chars (buyer: delivery address; seller: pickup/business address) | Address must be 10–255 characters. |
| Postcode | exactly 5 digits | Postcode must be 5 digits. |
| City | 2–60 chars; letters, spaces, `. ' -` | City must be 2–60 letters. |
| State | one of 13 states + 3 federal territories (default Sarawak) | Please choose a state. |
| Password | 8–72 chars, upper + lower + digit + symbol; `password_hash()` | Password needs 8+ chars with upper, lower, number and symbol. |
| Confirm password | must match | Passwords do not match. |

### Seller-only fields
| Field | Rule | Error message |
|---|---|---|
| Shop name | 3–100 chars; letters, numbers, spaces, `. , ' & ( ) -`; unique (case-insensitive) | Shop name must be 3–100 characters… / This shop name is already taken. |
| Shop description | 20–1000 chars | Shop description must be 20–1000 characters. |
| Agree to seller terms | checkbox required | You must agree to the seller terms. |

### Login
- Email + password required. Same message for wrong email or wrong password.
- On success: `session_regenerate_id(true)`, then `$_SESSION['user']` = `user_id`, `full_name`, `user_role`, `seller_id`, `shop_name`, `seller_status`.
- Buyers can be sent back to the page they came from (`?redirect=/…`, own site only).

## 4. Files

| File | Purpose |
|---|---|
| `auth/login.php` | One login for all roles, routes by role |
| `auth/register.php` | Buyer sign-up |
| `auth/register_seller.php` | Seller sign-up (account + shop, one transaction) |
| `auth/seller_status.php` | Pending / rejected seller screen |
| `auth/logout.php` | Log out (POST + CSRF) |
| `auth/guard.php` | **For all teammates:** `require_login()`, `require_role('admin')`, `require_approved_seller()`, `current_user()` |
| `auth/validation.php` | All field rules |
| `auth/_account_fields.php`, `_register_tabs.php` | Shared form parts |
| `auth/_bootstrap.php`, `_layout_top.php`, `_layout_bottom.php` | Page setup; uses M3's header/footer when they exist |
| `auth/_temp_security.php` | Temporary `e()`, `csrf_token()`, `csrf_check()` until M8's file is ready |

### How teammates protect their pages
```php
require_once __DIR__ . '/../auth/guard.php';
require_role('admin');          // M6 admin pages, M7 dashboard
require_role('buyer');          // M4 cart, M5 checkout
require_approved_seller();      // seller product pages
$user = current_user();         // e.g. $user['user_id'], $user['seller_id']
```

## 5. Test accounts M1 should put in seed.sql
| Role | Email | Password | Notes |
|---|---|---|---|
| admin | admin@sarawakianroots.test | Admin@123 | `user_role='admin'` |
| buyer | buyer@sarawakianroots.test | Buyer@123 | `user_role='buyer'` |
| seller (approved) | seller@sarawakianroots.test | Seller@123 | + `seller_profiles` row, `verification_status='approved'` |
| seller (pending) | pending@sarawakianroots.test | Seller@123 | + `seller_profiles` row, `verification_status='pending'` |

Passwords in `seed.sql` must be hashes: `php -r "echo password_hash('Admin@123', PASSWORD_DEFAULT);"`
