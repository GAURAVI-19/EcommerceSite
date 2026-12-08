# Installation Guide

## Requirements
- PHP 7.3+ (`pdo_mysql`, `openssl`, `curl`, `dom`, `fileinfo`, `mbstring`)
- MySQL or MariaDB
- Apache HTTP Server (XAMPP recommended on Windows)

## Steps
1. Place the repository inside your web server document root (e.g. `C:\xampp\htdocs\Academiahub\intern\ecommerce`).
2. Create the `ecomm` database and import `database/ecomm.sql`.
3. If upgrading an older `ecomm` database, run the SQL files in `database/migrations/` in numeric order (`001`, `002`, `003`).
4. Copy `includes/config.example.php` to `includes/config.local.php` and set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, and `APP_URL`.
5. Optionally set `SMTP_*`, `RECAPTCHA_*`, and test-mode `RAZORPAY_*` keys in `includes/config.local.php` or server environment variables.
6. Set local password hashes for `admin@example.com` and `customer@example.com` before signing in.
