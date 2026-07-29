-- E-Commerce Web Application Database Schema
-- Compatible with MySQL 5.7+ / 8.0+ & MariaDB

CREATE DATABASE IF NOT EXISTS `ecommerce_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ecommerce_db`;

-- 1. Users Table
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Categories Table
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Products Table
CREATE TABLE `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT DEFAULT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10, 2) NOT NULL,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `image_url` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Orders Table
CREATE TABLE `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `total_amount` DECIMAL(10, 2) NOT NULL,
  `shipping_address` TEXT DEFAULT NULL,
  `status` ENUM('pending', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Order Items Table
CREATE TABLE `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `product_id` INT DEFAULT NULL,
  `quantity` INT NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Data: Users
-- Admin login: admin@example.com / admin123
-- Customer login: customer@example.com / customer123
INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`) VALUES
(1, 'System Administrator', 'admin@example.com', '$2y$10$95ycoqFij/Xhi2PNrCFv2eQVNvf62gIvMeRcubYpgbU/VWGJUG3uW', 'admin'),
(2, 'John Doe', 'customer@example.com', '$2y$10$nThCCSbNr9qK0h8KIynToOirW/VfIGNigT0pYQI6KWWIHrtlVnnOK', 'customer');

-- Seed Data: Categories
INSERT INTO `categories` (`id`, `name`, `slug`) VALUES
(1, 'Electronics', 'electronics'),
(2, 'Fashion & Apparel', 'fashion-apparel'),
(3, 'Home & Living', 'home-living'),
(4, 'Books & Media', 'books-media');

-- Seed Data: Products
INSERT INTO `products` (`id`, `category_id`, `title`, `description`, `price`, `stock_quantity`, `image_url`) VALUES
(1, 1, 'Pro Wireless ANC Headphones', 'High-fidelity active noise canceling Bluetooth headphones with 30-hour battery life and spatial audio features.', 199.99, 25, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&auto=format&fit=crop&q=80'),
(2, 1, 'Ultra HD Smart Watch Series 7', 'Full-touch AMOLED display with heart rate monitoring, GPS tracking, and water resistance up to 50m.', 149.50, 18, 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=600&auto=format&fit=crop&q=80'),
(3, 1, 'Ergonomic Mechanical Keyboard', 'RGB backlighting, customizable hot-swappable switches, and ultra-fast wireless connectivity for gaming and productivity.', 89.99, 12, 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=600&auto=format&fit=crop&q=80'),
(4, 2, 'Classic Leather Minimalist Wallet', 'Genuine full-grain leather wallet with RFID blocking technology and sleek bi-fold architecture.', 45.00, 40, 'https://images.unsplash.com/photo-1627123424574-724758594e93?w=600&auto=format&fit=crop&q=80'),
(5, 2, 'Vintage Denim Jacket', 'Premium unisex cotton denim jacket with reinforced stitching and comfortable classic fit.', 79.95, 15, 'https://images.unsplash.com/photo-1576995853123-5a10305d93c0?w=600&auto=format&fit=crop&q=80'),
(6, 3, 'Smart Aroma Essential Oil Diffuser', 'App-controlled ultrasonic mist humidifier with 7 LED mood lights and whisper-quiet operation.', 34.99, 30, 'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?w=600&auto=format&fit=crop&q=80'),
(7, 3, 'Handcrafted Ceramic Coffee Mug Set', 'Set of 4 matte glazed stoneware mugs designed for specialty coffees, lattes, and teas.', 28.50, 22, 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?w=600&auto=format&fit=crop&q=80'),
(8, 4, 'Mastering Modern Full-Stack Development', 'Comprehensive hardcover guide covering architecture, clean code principles, performance, and scaling modern web apps.', 59.00, 50, 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=600&auto=format&fit=crop&q=80');

-- Seed Data: Initial Sample Order
INSERT INTO `orders` (`id`, `user_id`, `total_amount`, `shipping_address`, `status`) VALUES
(1, 2, 244.99, '123 Tech Lane, Suite 400, San Francisco, CA 94107', 'completed');

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`) VALUES
(1, 1, 1, 1, 199.99),
(2, 1, 4, 1, 45.00);
