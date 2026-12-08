# Database Documentation

## Schema Overview (`ecomm`)
- `users`: Stores customer (`type = 0`) and admin (`type = 1`) accounts, bcrypt password hashes, activation codes, and 1-hour expiring password reset tokens (`reset_expires_at`).
- `category`: Product categories (`id`, `name`, `cat_slug`).
- `products`: Product catalog with `category_id`, `name`, `description`, `slug`, `price`, `photo`, `date_view`, and `counter`.
- `cart`: Persistent cart items (`user_id`, `product_id`, `quantity`) synchronized from `$_SESSION['cart']` upon login.
- `sales`: Completed orders (`user_id`, `pay_id`, `sales_date`).
- `details`: Order line items (`sales_id`, `product_id`, `quantity`, plus immutable `product_name` and `unit_price` snapshots).
- `payment_orders` & `payment_order_items`: Server-side Razorpay order tracking and item price snapshots created prior to checkout and locked `FOR UPDATE` during payment verification.

## Migrations
- `database/migrations/001_razorpay_orders.sql`: Adds `details.product_name`, `details.unit_price`, wider token columns on `users`, and creates `payment_orders` and `payment_order_items`.
- `database/migrations/002_password_reset_expiry.sql`: Adds `users.reset_expires_at`.
- `database/migrations/003_category_slug_and_indexes.sql`: Populates the missing `smart-phones` category slug on existing installations.
