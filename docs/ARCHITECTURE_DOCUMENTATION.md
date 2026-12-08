# Architecture Documentation

## Overview
The application follows a modular server-rendered PHP architecture with JSON AJAX endpoints for cart and admin modal operations.

## Directory Structure
- `*.php` (root): Storefront pages (`index.php`, `category.php`, `product.php`, `search.php`, `cart_view.php`, `profile.php`, `login.php`, `signup.php`, `about.php`, `contact.php`) and JSON/action handlers (`cart_add.php`, `cart_fetch.php`, `cart_details.php`, `cart_update.php`, `cart_delete.php`, `cart_total.php`, `create_razorpay_order.php`, `verify_razorpay_payment.php`).
- `includes/`: Shared bootstrap (`config.php`, `conn.php`, `security.php`, `session.php`, `razorpay.php`) and layout partials (`header.php`, `navbar.php`, `sidebar.php`, `footer.php`, `scripts.php`, `profile_modal.php`).
- `admin/`: Admin console (`home.php`, `products.php`, `category.php`, `users.php`, `cart.php`, `sales.php`, `sales_print.php`) protected by `admin/includes/session.php`.
- `database/`: Full SQL schema (`ecomm.sql`) and incremental migrations (`database/migrations/`).
- `dist/` & `bower_components/`: AdminLTE/Bootstrap theme assets and custom `dist/css/storefront.css`.

## Request Lifecycle & Security
1. Every storefront request includes `includes/session.php`, which configures strict session cookies (`HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`), enforces CSRF validation on `POST` requests (`require_csrf_for_post()`), and redirects signed-in admins to `admin/home.php` (unless `SKIP_SESSION_REDIRECT` is defined for `logout.php`).
2. Every admin request includes `admin/includes/session.php`, which verifies `$_SESSION['admin']` against `users WHERE id = :id AND type = 1 AND status = 1`.
3. Configuration is loaded through `app_env()` in `includes/config.php` without process-wide `putenv()` mutations, keeping database and API credentials thread-safe under Apache `mpm_winnt`.
