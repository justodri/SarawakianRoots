# SarawakianRoots 
Project Structure:
sarawakianroots/
│
├── index.php                  # Home page (M3)
├── .htaccess                  # Security rules, blocks /includes and /database (M8)
├── .gitignore                 # Ignores config.php and uploads (M8)
├── README.md                  # Setup steps, live URL, test accounts (M1)
│
├── includes/                  # Shared code – never opened directly in the browser
│   ├── config.example.php     # Template with blank DB details (M1)
│   ├── config.php             # Real DB details – NOT in GitHub (each member)
│   ├── db.php                 # PDO connection (M1)
│   ├── auth.php               # requireLogin(), requireSeller(), requireAdmin() (M2)
│   ├── security.php           # CSRF token, escaping, headers (M8)
│   ├── audit.php              # logAction() (M8)
│   ├── orders.php             # changeOrderStatus() (M5)
│   ├── header.php             # Shared header + menu by role (M3)
│   └── footer.php             # Shared footer (M3)
│
├── auth/                      # M2
│   ├── register.php
│   ├── login.php
│   ├── logout.php
│   ├── profile.php
│   └── become-seller.php
│
├── catalog/                   # M3
│   ├── index.php              # Product list + search/filters
│   └── product.php            # Product details
│
├── shops/                     # M3
│   ├── index.php              # List of sellers
│   └── shop.php               # One seller's shop page
│
├── cart/                      # M4
│   ├── index.php              # Cart page
│   └── cart-action.php        # Add/update/remove (AJAX)
│
├── checkout/                  # M5
│   ├── index.php              # Checkout page
│   ├── process.php            # The database transaction
│   ├── payment.php            # Dummy payment (success/fail)
│   └── receipt.php
│
├── orders/                    # M2 (buyer view) + M5 (status logic)
│   ├── index.php              # My order history
│   └── order.php              # One order + status
│
├── seller/                    # M6 – Seller Centre
│   ├── index.php              # Seller dashboard
│   ├── products.php           # My products
│   ├── product-form.php       # Add/edit product
│   └── orders.php             # Orders with my products + earnings
│
├── admin/
│   ├── index.php              # KPI dashboard (M7)
│   ├── approvals.php          # Product approval queue (M7)
│   ├── products.php           # Edit price/stock, deactivate (M7)
│   ├── reports.php            # Transactions report (M7)
│   ├── users.php              # Buyers + sellers, suspend (M2)
│   ├── categories.php         # Category CRUD (M4)
│   ├── settings.php           # Commission rate (M4)
│   ├── orders.php             # Update order status (M5)
│   └── audit-log.php          # Audit log viewer (M8)
│
├── api/                       # JSON endpoints for fetch()
│   ├── products.php           # Catalogue AJAX (M3)
│   ├── cart.php               # Cart totals AJAX (M4)
│   └── reports.php            # Dashboard chart data (M7)
│
├── assets/
│   ├── css/style.css          # Your own CSS on top of Bootstrap (M3)
│   ├── js/                    # One JS file per module: catalog.js, cart.js, dashboard.js...
│   └── images/                # Logo, banners, seed product images
│
├── uploads/                   # Seller product images (M6) – NOT in GitHub
│   └── .htaccess              # Blocks running PHP in this folder (M8)
│
├── errors/                    # Custom error pages (M8)
│   ├── 404.php
│   └── 500.php
│
├── database/                  # M1
│   ├── schema.sql             # All 12 tables
│   ├── seed.sql               # Categories, sellers, products, test accounts
│   └── changes/               # 001_add_sellers.sql, 002_..., run in order
│
└── .github/workflows/
    └── deploy.yml             # Auto-deploy to InfinityFree (M8)
