# Sarawakian Roots
Live at : https://sarawakianroots.wuaze.com . A marketplace for Sarawak crafts and local products. Local **sellers** list their products, **buyers** browse and buy them, and the **admin** approves products, sets the commission rate and monitors sales.

TMN3223 Web Application Development – Final Assessment.

## Users

| Role | What they can do |
|---|---|
| **Guest** | Browse, search and filter products, view shops, use the cart. Must log in at checkout. |
| **Buyer** | Everything a guest can do, plus checkout with dummy payment, receipt and email, order history and status, cancel before Processing, edit profile. |
| **Seller** | A buyer who opened a shop (Become a seller). Keeps all buyer rights, plus a Seller Centre for products, stock, orders and earnings. A new shop must be approved by the admin first. |
| **Admin** | Approves or rejects products and shops, edits any product's price and stock, manages categories, users and order status, sets the commission rate, and views the KPI dashboard, reports and audit log. |

There is one login for everyone. `users.user_role` is `buyer`, `seller` or `admin`, and a seller's shop is stored in `seller_profiles`.

## Tech stack

- PHP 8.2, no framework
- MySQL / MariaDB through PDO prepared statements
- HTML, CSS, Bootstrap 5.3 and vanilla JavaScript (`fetch()` for AJAX)
- Chart.js 4.4 for the admin dashboard
- PHPMailer 7.5 with Brevo SMTP for receipt emails
- XAMPP for local development, InfinityFree for the live site

## Project structure

```
SarawakianRoots/
├── index.php                  # Home page: featured products, sellers, "Become a seller"
├── .htaccess                  # Custom 403 / 404 error pages
├── .gitignore                 # Keeps config.php and logs out of Git
├── README.md
│
├── includes/                  # Shared code (not opened directly)
│   ├── .htaccess              # Blocks browser access to config and log files
│   ├── config.example.php     # Template for config.php (database + email settings)
│   ├── db.php                 # Shared PDO connection: db()
│   ├── auth.php               # Secure session, requireLogin(), requireSeller(), requireAdmin()
│   ├── session.php            # Loads the shared session setup
│   ├── security.php           # CSRF tokens, e() output escaping
│   ├── audit.php              # logAudit(): writes to audit_logs
│   ├── orders.php             # Order statuses and changeOrderStatus() state machine
│   ├── guest_cart.php         # Guest cart in the session, merged after login
│   ├── header.php             # Shared site header and menu
│   ├── footer.php             # Shared site footer
│   └── admin_nav.php          # Shared admin menu
│
├── auth/                      # Accounts and roles
│   ├── register.php           # Buyer registration
│   ├── register_seller.php    # New seller: account + shop in one form
│   ├── login.php              # One login for all roles (merges the guest cart)
│   ├── logout.php             # POST + CSRF logout
│   ├── profile.php            # Edit profile and change password
│   ├── become-seller.php      # Buyer opens a shop
│   ├── seller_status.php      # Shop application: pending / rejected
│   ├── validation.php         # Field rules shared by the forms
│   ├── guard.php              # Loads includes/auth.php
│   ├── _bootstrap.php, _layout_top.php, _layout_bottom.php,
│   │   _account_fields.php, _shop_fields.php, _register_tabs.php   # Shared form parts
│   ├── assets/                # auth.css, logo and login backgrounds
│   └── docs/                  # Field rules and wireframes
│
├── catalog/                   # Products
│   ├── index.php              # Product list: search, filters, sort, pagination
│   ├── product.php            # Product details
│   ├── _data.php              # Catalogue queries (approved products only)
│   └── _view.php              # Product and seller cards
│
├── shops/
│   ├── index.php              # List of approved sellers
│   └── shop.php               # One seller's shop page
│
├── cart/
│   ├── index.php              # Cart page with AJAX quantity updates
│   └── cart-action.php        # Add / update / remove (form fallback)
│
├── checkout/
│   ├── index.php              # Shipping details and voucher
│   ├── payment.php            # Dummy payment page
│   ├── process.php            # Runs the checkout transaction
│   ├── receipt.php            # Receipt page
│   ├── failed.php             # Payment failed page
│   ├── cancel.php             # Buyer cancels an order
│   ├── _checkout.php          # Checkout logic: one transaction, stock locks, commission
│   ├── _mailer.php            # Receipt email (PHPMailer)
│   └── assets/                # checkout.css, checkout.js, payment icons
│
├── orders/                    # Buyer orders
│   ├── index.php              # Order history
│   ├── order.php              # Order details and status timeline
│   └── _orders.php            # Shared setup
│
├── seller/                    # Seller Centre
│   ├── index.php              # Dashboard: product counts, low stock, sales, earnings
│   ├── products.php           # My products: filter, deactivate, delete
│   ├── product-form.php       # Add or edit a product, image upload
│   └── orders.php             # Orders with my products and earnings per item
│
├── admin/                     # Admin area
│   ├── index.php              # KPI dashboard with charts and filters
│   ├── approvals.php          # Product approval queue
│   ├── products.php           # Edit any product's price, stock and availability
│   ├── categories.php         # Category management
│   ├── orders.php             # View, filter and update order status
│   ├── users.php              # Buyers and sellers: filter, suspend, approve shops
│   ├── reports.php            # Transactions report
│   ├── settings.php           # Commission rate, delivery and service fees
│   └── audit-log.php          # Audit log viewer
│
├── api/                       # JSON endpoints called with fetch()
│   ├── products.php           # Catalogue search results
│   ├── cart.php               # Cart add / update / remove and totals
│   └── reports.php            # Dashboard KPIs and chart data
│
├── assets/
│   ├── css/                   # style.css, motion.css
│   └── js/                    # catalog.js, motion.js
│
├── uploads/                   # Product images (renamed by the server)
├── errors/                    # 403.php, 404.php
├── lib/PHPMailer/             # PHPMailer 7.5 (LGPL-2.1)
├── docs/                      # M3 wireframes and integration notes
│
├── database/
│   ├── schema.sql             # Table structure (18 tables)
│   ├── seed.sql               # Sample data and test accounts
│   ├── changes/               # Migrations for databases imported earlier (run in order)
│   └── ERD Latest 13_12_2026.drawio
│
└── .github/workflows/
    ├── php-ci.yml             # PHP syntax check on every push and pull request
    └── ftp-deploy.yml         # FTP deployment test to InfinityFree after PHP CI passes on main
```

## Team and folder ownership

Group 9, TMN3223 (G01).

| Member | Name | Matric No. | Module | Files |
|---|---|---|---|---|
| M1 | Audrey Chan Hui Jing | 103447 | Database, architecture, business rules | `database/`, `includes/db.php` |
| M2 | Darryl Anak Staban Lanjang | 103794 | Accounts, roles, become-a-seller, user management | `auth/`, `orders/`, `admin/users.php`, `includes/auth.php` |
| M3 | Mohammad Aeman bin Muzaldi | 105045 | Home, catalogue, shops, main AJAX | `index.php`, `catalog/`, `shops/`, `api/products.php`, `includes/header.php`, `includes/footer.php`, `assets/` |
| M4 | Jill Albright Gabriel | 104554 | Cart, categories, commission setting | `cart/`, `api/cart.php`, `includes/guest_cart.php`, `admin/categories.php`, `admin/settings.php` |
| M5 | Muhammad Haziq bin Lukman | 102743 | Checkout, payment, orders, email | `checkout/`, `admin/orders.php`, `includes/orders.php`, `lib/PHPMailer/` |
| M6 | Muhammad Kamal Hazman bin Mohd Othman | 102756 | Seller Centre | `seller/` |
| M7 | Danish Adreean bin Azree | 103778 | Approvals, admin product control, KPI dashboard | `admin/index.php`, `admin/approvals.php`, `admin/products.php`, `admin/reports.php`, `api/reports.php`, `includes/admin_nav.php` |
| M8 | Muhammad Izz bin Mohd Dzulfikhar | 102752 | Security, audit log, deployment | `includes/security.php`, `includes/session.php`, `includes/audit.php`, `admin/audit-log.php`, `errors/`, `.htaccess`, `.github/` |

## Business rules

Enforced on the server, not only in the interface.

1. Only admin-approved products from approved, active sellers are shown and can be bought, even by direct URL. *(M3, M4, M5, M7)*
2. A seller cannot add their own products to the cart or buy them. *(M4, rechecked by M5)*
3. Commission = item total × current rate. It is stored on each order item at checkout, so changing the rate never changes past orders. *(M5, rate set by M4)*
4. Cart quantity must be a whole number from 1 to the available stock. It is rechecked at checkout while the product rows are locked, so two buyers can't both buy the last unit. *(M4, rechecked by M5)*
5. An order can only be cancelled before Processing, and cancelling restores the stock. *(M5)*

Seller Centre rules *(M6)*:

- A product that has past orders can't be deleted, only deactivated or reactivated, so old receipts stay intact.
- Adding or editing a product sets it back to `pending` until the admin approves it.

Order flow: `pending_payment → confirmed → processing → completed`, plus `cancelled` and `failed`. Invalid transitions are rejected by `changeOrderStatus()`.

## Running it locally (XAMPP)

1. Copy the project into `C:\xampp\htdocs\` and start **Apache** and **MySQL** in XAMPP.
2. In phpMyAdmin, create a database named `sarawakian_roots` (collation `utf8mb4_general_ci`).
3. Import `database/schema.sql`, then `database/seed.sql`.
   - Fresh database: these two files are enough.
   - Database imported before 13 Dec 2026: run the files in `database/changes/` in number order instead of dropping it.
4. Copy `includes/config.example.php` to `includes/config.php` and fill in your database settings. For XAMPP the defaults (`root`, empty password) usually work.
5. Open `http://localhost/<project-folder>/`.

**Never commit `includes/config.php`.** It holds passwords and is listed in `.gitignore`. On the live host it can sit above the web root at `sr-config/config.php`, and `includes/db.php` looks there first.

### Receipt emails (Brevo)

Fill in the `smtp_*` and `mail_from` keys in `config.php`:

- `smtp_user`: the Brevo **SMTP login** (`...@smtp-brevo.com`), not your Brevo account email
- `smtp_pass`: a Brevo **SMTP key**, not an API key
- `mail_from`: a sender address verified in Brevo

If these are empty, checkout still works and the email is skipped. Failures are written to the PHP error log.

## Test accounts

Seed accounts from `database/seed.sql`, for testing only:

| Role | Email | Password | Notes |
|---|---|---|---|
| Admin | `admin@sarawakianroots.my` | `admin_pass` | |
| Seller (approved) | `audrey@gmail.com` | `epic_pass1` | Borneo Atelier |
| Buyer | `jilly@gmail.com` | `epic_pass2` | |
| Seller (approved) | `haziq@gmail.com` | `epic_pass3` | Samarahan Coffee Lepak |
| Buyer | `danish@gmail.com` | `epic_pass4` | |
| Seller (pending) | `aeman@gmail.com` | `epic_pass5` | Kuching Foodie |
| Buyer | `darryl@gmail.com` | `epic_pass6` | |
| Seller (rejected) | `izz@gmail.com` | `epic_pass7` | Yolorism |
| Buyer | `mal@gmail.com` | `epic_pass8` | |
| Seller (approved) | `bawi@gmail.com` | `epic_pass9` | Rumah Anyam Sarawak |

## Third-party code

| Library | Version | Licence | Used for |
|---|---|---|---|
| Bootstrap | 5.3 (CDN) | MIT | Layout and components |
| Chart.js | 4.4.1 (CDN) | MIT | Admin dashboard charts |
| PHPMailer | 7.5.0 (`lib/PHPMailer/`) | LGPL-2.1 | Receipt emails |

All of these, and any AI use, must also be declared in the AI and Third-Party Usage Report.
