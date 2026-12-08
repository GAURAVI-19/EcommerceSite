-- Apply once to an existing ecomm database. Fresh installs already receive
-- these tables from database/ecomm.sql.
ALTER TABLE `details`
  ADD COLUMN `product_name` varchar(255) DEFAULT NULL,
  ADD COLUMN `unit_price` decimal(10,2) DEFAULT NULL;

ALTER TABLE `users`
  MODIFY COLUMN `activate_code` varchar(64) NOT NULL,
  MODIFY COLUMN `reset_code` varchar(64) NOT NULL;

CREATE TABLE IF NOT EXISTS `payment_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `provider_order_id` varchar(64) NOT NULL,
  `amount_paise` bigint(20) NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `status` varchar(20) NOT NULL DEFAULT 'created',
  `payment_id` varchar(64) DEFAULT NULL,
  `sales_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `paid_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `provider_order_id` (`provider_order_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `payment_order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `payment_order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `payment_order_id` (`payment_order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
