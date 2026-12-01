#SarawakianRoots
## Project Structure

```
sarawakianroots/
├── index.php                  # Home page
├── .htaccess                  # Security rules
├── .gitignore                 # Ignores config.php and uploads/
├── README.md
│
├── includes/                  # Shared code (not opened directly)
│   ├── config.example.php     # Template for config.php
│   ├── db.php                 # PDO database connection
│   ├── auth.php               # requireLogin(), requireSeller(), requireAdmin()
│   ├── security.php           # CSRF token, output escaping, headers
│   ├── audit.php              # logAction()
│   ├── orders.php             # changeOrderStatus()
│   ├── header.php             # Shared header and menu
│   └── footer.php             # Shared footer
│
├── auth/                      # Accounts and roles
│   ├── register.php
│   ├── login.php
│   ├── logout.php
│   ├── profile.php
│   └── become-seller.php
│
├── catalog/                   # Products
│   ├── index.php              # Product list, search and filters
│   └── product.php            # Product details
│
├── shops/                     # Seller shops
│   ├── index.php              # List of sellers
│   └── shop.php               # One seller's shop page
│
├── cart/
│   ├── index.php              # Cart page
│   └── cart-action.php        # Add, update, remove
│
├── checkout/
│   ├── index.php              # Checkout page
│   ├── process.php            # Checkout transaction
│   ├── payment.php            # Dummy payment
│   └── receipt.php
│
├── orders/                    # Buyer orders
│   ├── index.php              # Order history
│   └── order.php              # Order details and status
│
├── seller/                    # Seller Centre
│   ├── index.php              # Seller dashboard
│   ├── products.php           # My products
│   ├── product-form.php       # Add or edit product
│   └── orders.php             # Orders and earnings
│
├── admin/                     # Admin area
│   ├── index.php              # KPI dashboard
│   ├── approvals.php          # Product approval queue
│   ├── products.php           # Price, stock, deactivate
│   ├── reports.php            # Transactions report
│   ├── users.php              # Buyers and sellers
│   ├── categories.php         # Category management
│   ├── settings.php           # Commission rate
│   ├── orders.php             # Order status
│   └── audit-log.php          # Audit log viewer
│
├── api/                       # JSON endpoints for fetch()
│   ├── products.php           # Catalogue data
│   ├── cart.php               # Cart totals
│   └── reports.php            # Dashboard chart data
│
├── assets/
│   ├── css/                   # style.css
│   ├── js/                    # catalog.js, cart.js, dashboard.js, ...
│   └── images/                # Logo, banners, seed product images
│
├── uploads/                   # Seller product images (not in GitHub)
│   └── .htaccess              # Blocks PHP execution
│
├── errors/
│   ├── 404.php
│   └── 500.php
│
├── database/
│   ├── schema.sql             # All 12 tables
│   ├── seed.sql               # Sample data and test accounts
│   └── changes/               # Database changes, run in order
│
└── .github/workflows/
    └── deploy.yml             # Auto-deploy to InfinityFree
```

## Folder Ownership

| Folder | Owner |
|---|---|
| `database/`, `includes/db.php` | Member 1 |
| `auth/`, `orders/`, `admin/users.php`, `includes/auth.php` | Member 2 |
| `index.php`, `catalog/`, `shops/`, `api/products.php`, `includes/header.php`, `includes/footer.php` | Member 3 |
| `cart/`, `api/cart.php`, `admin/categories.php`, `admin/settings.php` | Member 4 |
| `checkout/`, `admin/orders.php`, `includes/orders.php` | Member 5 |
| `seller/` | Member 6 |
| `admin/index.php`, `admin/approvals.php`, `admin/products.php`, `admin/reports.php`, `api/reports.php` | Member 7 |
| `includes/security.php`, `includes/audit.php`, `admin/audit-log.php`, `errors/`, `.github/` | Member 8 |

## Business Rules (Draft -Audrey)

1. **Commission:** The platform charges an 8% commission on order items in Food & Snacks and 10% on other categories, `commission_rate` and `commission_amount` per row in `order_items` are stored to remain unaffected by rate changes.
2. **Seller Verification:** Sellers must verify their profiles under reviewing by admin where `verification_status` in `seller_profiles` : `pending`, `approved`, or `rejected` and `verification_fee` seller need pay the fees before listing available products.
3. **Fees & Vouchers:** Orders calculate `subtotal`, `delivery_fee`, `service_fee`, `discount_amount`, and `total` on checkout. Vouchers (`vouchers`) apply only when `voucher_status = 'active'`, `expiry_date` has not passed, `min_spend` is met, and `first_purchase_only` conditions are satisfied, with at most one voucher per order.
4. **Order Flow:** Order status moves through `pending -> paid -> processing -> shipped -> delivered` (with `cancelled` and `refunded` states where applicable), logging transitions in `order_status_history` and tracking per-seller fulfillment in `deliveries`.
5. **Reviews, Loyalty & Payouts:** Buyers can leave one rating (`1` to `5`) per product in `reviews` after purchase/delivery, earn or redeem points recorded in `loyalty_transactions`, and settle seller earnings (`gross_amount`, `commission_amount`, `net_amount`, `payout_status`) in `seller_payouts`.
