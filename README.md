# 🛒 AcademiaHub E-Commerce Storefront & Admin Platform

> **Full-Stack PHP & MySQL Storefront with Session/DB Cart Synchronization, Server-Verified Razorpay Checkout, and Protected Admin Analytics Dashboard**

**AcademiaHub E-Commerce** is a full-stack online electronics storefront and administration suite built with **PHP (PDO)**, **MySQL/MariaDB**, **Bootstrap/AdminLTE**, and **TCPDF**. It supports category browsing, product search, dual guest-session and persistent database carts, email-activated customer accounts, server-verified **Razorpay** checkout, and an isolated **Admin Dashboard** for catalog, user, cart, and sales management.

---

## 🚀 Key Features

* **Customer Storefront & Discovery**:
  * **Dynamic Catalog**: Browse featured products, monthly top sellers, category listings (`Laptops`, `Desktop PC`, `Tablets`, `Smart Phones`), and trending **Most Viewed Today** items.
  * **Bookmarkable Search**: `GET`-based product search (`search.php?keyword=...`) with sanitized queries and empty-state handling.
  * **Interactive Product View**: Product detail pages with image zoom (`magnify`), fallback image handling, sanitized rich HTML descriptions (`DOMDocument` allowlist), and quantity controls (`1`–`99`).
* **Dual-Mode Shopping Cart & Checkout**:
  * **Guest & Authenticated Sync**: Stores guest items in PHP sessions (`$_SESSION['cart']`) and merges them into the MySQL `cart` table once signed in.
  * **Server-Verified Razorpay Flow**: Creates orders via the Razorpay Orders API (`create_razorpay_order.php`), records immutable `payment_orders` & `payment_order_items` snapshots, verifies HMAC-SHA256 signatures, and confirms payment capture (`verify_razorpay_payment.php`) before creating `sales` records.
* **Account Lifecycle & Security Hardening**:
  * **Security Controls**: `PDO` prepared statements (`ATTR_EMULATE_PREPARES => false`), `password_hash()`/`password_verify()`, `HttpOnly` + `SameSite=Lax` session cookies, `session_regenerate_id(true)`, and CSRF token validation (`csrf_field()` + AJAX setup).
  * **Account Flows**: Customer registration with Google reCAPTCHA & PHPMailer activation links, 1-hour expiring password reset tokens, and profile/avatar editing (`finfo` MIME + `getimagesize` validation).
* **Admin Management Console**:
  * **Sales Analytics & PDF Reports**: Interactive yearly sales bar chart (`Chart.js`), KPI summary cards, order detail inspection modal, and **TCPDF** PDF sales report export.
  * **Catalog & User Operations**: Full CRUD for products, categories, customer accounts, and customer carts with strict admin session verification.

---

## 🏗️ Architecture Overview

* **Application Layer (`*.php`, `includes/`)**: Procedural PHP 7+ endpoints sharing [includes/session.php](includes/session.php), [includes/security.php](includes/security.php), [includes/config.php](includes/config.php), and [includes/conn.php](includes/conn.php).
* **Thread-Safe Configuration**: `app_env()` reads environment variables first and falls back to the gitignored `includes/config.local.php` array without calling `putenv()`.
* **Admin Panel (`admin/`)**: Isolated session guard ([admin/includes/session.php](admin/includes/session.php)) enforcing `type = 1 AND status = 1`, with dedicated CRUD endpoints and `TCPDF` reporting.
* **Database Layer (`database/`)**: MySQL/MariaDB `ecomm` schema (`users`, `category`, `products`, `cart`, `sales`, `details`, `payment_orders`, `payment_order_items`) plus incremental SQL migrations in `database/migrations/`.
* **Server Protection (`.htaccess`)**: Disables directory listing and blocks direct HTTP access to `.sql`, `.log`, `.ini`, `.env`, `.runtime/`, and `includes/config.local.php`.

---

## 🛠️ Quick Start & Installation

### Prerequisites
* **PHP 7.3+** with `pdo_mysql`, `openssl`, `curl`, `dom`, `fileinfo`, and `mbstring` extensions enabled
* **MySQL / MariaDB** (e.g., XAMPP)
* **Apache** (or PHP built-in/XAMPP stack)

### 1. Database Setup
```sql
# Create the database and import database/ecomm.sql via phpMyAdmin or MySQL CLI
CREATE DATABASE IF NOT EXISTS ecomm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Local Configuration
```powershell
# Copy the example configuration and update DB/API settings
Copy-Item includes/config.example.php includes/config.local.php
```

| Variable | Purpose | Local Default |
| :--- | :--- | :--- |
| `DB_HOST` | MySQL / MariaDB host | `localhost` |
| `DB_PORT` | Database port | `3306` |
| `DB_NAME` | Database schema name | `ecomm` |
| `DB_USER` | Database username | `root` |
| `DB_PASSWORD` | Database password | *(empty)* |
| `APP_URL` | Base URL for activation & reset links | `http://localhost/ecommerce` |
| `SMTP_HOST` / `SMTP_PORT` | SMTP mail relay for PHPMailer | `smtp.gmail.com` / `587` |
| `RECAPTCHA_SITE_KEY` / `SECRET_KEY` | Google reCAPTCHA v2 keys for signup | *(optional)* |
| `RAZORPAY_KEY_ID` / `KEY_SECRET` | Razorpay test-mode keys for checkout | *(optional)* |

### 3. Run Locally
```powershell
# Place the project in XAMPP htdocs and start Apache + MySQL, or run via PHP dev server:
php -S 127.0.0.1:8000
```

---

## 🔐 Demo Accounts & Security Notes

The sample dump (`database/ecomm.sql`) uses anonymized placeholder password hashes with no default plaintext credentials. Generate a local password hash before signing in:

```bash
php -r "echo password_hash('YourLocalDemoPass123!', PASSWORD_DEFAULT), PHP_EOL;"
```

| Role | Email | Notes |
| :--- | :--- | :--- |
| **Store Admin** | `admin@example.com` | Set a local password hash in `users` (`type = 1, status = 1`) before login |
| **Customer** | `customer@example.com` | Set a local password hash in `users` (`type = 0, status = 1`) before login |
| **Customer 2** | `customer2@example.com` | Sample secondary customer record (`type = 0, status = 1`) |

---

## 📚 Documentation Sitemap

1. [Architecture Documentation](./docs/ARCHITECTURE_DOCUMENTATION.md)
2. [Database Documentation](./docs/DATABASE_DOCUMENTATION.md)
3. [Installation Guide](./docs/INSTALLATION_GUIDE.md)
4. [Testing & Verification Report](./docs/TESTING_REPORT.md)

---

## 📸 Live Screenshots

### Storefront Home
![Storefront Home](assets/storefront_home.png)

---

### Category Catalog
![Category Catalog](assets/category_catalog.png)

---

### Product Detail & Add to Cart
![Product Detail](assets/product_detail.png)

---

### Shopping Cart
![Shopping Cart](assets/shopping_cart.png)

---

### Customer Profile & Transaction History
![Customer Profile](assets/customer_profile.png)

---

### Admin Dashboard & Monthly Sales Chart
![Admin Dashboard](assets/admin_dashboard.png)

---

### Admin Product Management
![Admin Products](assets/admin_products.png)

---

### Admin Sales History & Reporting
![Admin Sales](assets/admin_sales.png)
