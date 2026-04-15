-- phpMyAdmin SQL Dump
-- version 5.2.0
-- Database: `stockmaster`

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `stockmaster` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `stockmaster`;

-- 1. users
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin','Store Manager','Viewer') NOT NULL DEFAULT 'Viewer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. categories
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. products
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `sku` varchar(50) NOT NULL UNIQUE,
  `category_id` int(11) NOT NULL,
  `purchase_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. suppliers
CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `contact` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `gst` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. purchases
CREATE TABLE `purchases` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `purchase_price` decimal(10,2) NOT NULL,
  `total_cost` decimal(10,2) NOT NULL,
  `purchase_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`supplier_id`) REFERENCES `suppliers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. sales
CREATE TABLE `sales` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(150) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `sale_date` date NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. sale_items
CREATE TABLE `sale_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `selling_price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`sale_id`) REFERENCES `sales`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping Data

-- Admin Password is 'admin123'
INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES
('Admin User', 'admin@stockmaster.com', '$2y$10$QxRjVw5d8f0O3w5v6D1W5.zR.LzHj/E5v2x2C/mP7G6I2O7aA8C4S', 'Admin'),
('John Store Manager', 'manager@stockmaster.com', '$2y$10$QxRjVw5d8f0O3w5v6D1W5.zR.LzHj/E5v2x2C/mP7G6I2O7aA8C4S', 'Store Manager'),
('Jane Viewer', 'viewer@stockmaster.com', '$2y$10$QxRjVw5d8f0O3w5v6D1W5.zR.LzHj/E5v2x2C/mP7G6I2O7aA8C4S', 'Viewer');

INSERT INTO `categories` (`name`, `description`) VALUES
('Electronics', 'Mobile phones, laptops, and accessories'),
('Furniture', 'Office and home furniture'),
('Clothing', 'Men and women apparel');

INSERT INTO `products` (`name`, `sku`, `category_id`, `purchase_price`, `selling_price`, `quantity`, `image`) VALUES
('Samsung Galaxy S23', 'SKU-ELEC-001', 1, 60000.00, 75000.00, 15, 'default.png'),
('Dell XPS 15', 'SKU-ELEC-002', 1, 90000.00, 110000.00, 4, 'default.png'),
('Ergonomic Office Chair', 'SKU-FURN-001', 2, 5000.00, 7500.00, 20, 'default.png'),
('Wooden Desk', 'SKU-FURN-002', 2, 8000.00, 12000.00, 10, 'default.png'),
('Cotton T-Shirt', 'SKU-CLOT-001', 3, 300.00, 600.00, 50, 'default.png');

INSERT INTO `suppliers` (`name`, `contact`, `address`, `gst`) VALUES
('Tech Wholesalers Ltd', '9876543210', 'Mumbai, India', '27ABCDE1234F1Z5'),
('Furniture Hub', '9123456789', 'Delhi, India', '07FGHIJ5678K1Z2');

COMMIT;
