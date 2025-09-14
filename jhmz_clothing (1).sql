-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 11, 2025 at 01:50 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `jhmz_clothing`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `firstname`, `lastname`, `email`, `password`, `created_at`, `updated_at`) VALUES
(3, 'James', 'Sumagang', 'Admin@gmail.com', '123456789', '2025-09-07 11:53:10', '2025-09-07 12:10:08');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `apartment` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) NOT NULL,
  `municipality` varchar(100) NOT NULL,
  `barangay` varchar(100) NOT NULL,
  `city` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `payment_method` enum('cod','gcash','paymaya') NOT NULL,
  `payment_screenshot` varchar(255) DEFAULT NULL,
  `reference_number` varchar(100) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_status` enum('pending','processing','shipping','completed','canceled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `expected_delivery` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `email`, `firstname`, `lastname`, `address`, `apartment`, `postal_code`, `municipality`, `barangay`, `city`, `phone`, `payment_method`, `payment_screenshot`, `reference_number`, `total_amount`, `payment_status`, `created_at`, `updated_at`, `expected_delivery`) VALUES
(6, 4, 'sjmanayon@gmail.com', 'Sj', 'Manayon', 'Judas belt', 'NAGA GYM', '6015', 'LAPU-LAPU', 'BABAG', 'CEBU', '09105006060', 'cod', NULL, 'JHMZ-20250907-7752', 2097.00, 'completed', '2025-09-07 12:27:00', '2025-09-10 18:59:34', '2025-09-11 00:00:00'),
(8, 6, 'Jevolter@gmail.com', 'Jevolter', 'Sumagang', 'Purok tambis', '', '6017', 'Cordova', 'Bangbang', 'Cebu', '09105006060', 'cod', NULL, 'JHMZ-20250909-2270', 3500.00, 'completed', '2025-09-09 08:37:12', '2025-09-10 18:59:31', '2025-09-11 00:00:00'),
(9, 5, 'Leonard@gmail.com', 'Leonard', 'Sanchez', 'Purok tambis', '', '6017', 'Cordova', 'Bangbang', 'Cebu', '09927904755', 'cod', NULL, 'JHMZ-20250909-5719', 2898.00, 'completed', '2025-09-09 08:42:14', '2025-09-10 18:59:38', '2025-09-11 00:00:00'),
(10, 5, 'Leonard@gmail.com', 'Leonard', 'Sanchez', 'Purok tambis', '', '6017', 'Cordova', 'Bangbang', 'Cebu', '09105006060', 'cod', NULL, 'JHMZ-20250909-8212', 500.00, 'completed', '2025-09-09 08:48:41', '2025-09-10 18:59:43', '2025-09-11 00:00:00'),
(11, 4, 'sjmanayon@gmail.com', 'Sj', 'Manayon', 'Purok judas belt', '', '6015', 'Lapulapu', 'Babag naga', 'Cebu', '09928855839', 'cod', NULL, 'JHMZ-20250909-8660', 1699.00, 'completed', '2025-09-09 09:33:39', '2025-09-10 19:06:43', '2025-09-11 00:00:00'),
(12, 6, 'Jevolter@gmail.com', 'Jevolter', 'Sumagang', 'Purok tambis', '', '6017', 'Cordova', 'Bangbang', 'Cebu', '09105006060', 'cod', NULL, 'JHMZ-20250909-5036', 1199.00, 'completed', '2025-09-09 09:42:51', '2025-09-09 10:52:00', '2025-09-19 18:30:00'),
(13, 6, 'Jevolter@gmail.com', 'Jevolter', 'Sumagang', 'Purok tambis', '', '6017', 'Cordova', 'Bangbang', 'Cebu', '09105006060', 'cod', NULL, 'JHMZ-20250909-3103', 5000.00, 'completed', '2025-09-09 11:10:23', '2025-09-10 19:00:12', '2025-09-11 00:00:00'),
(30, 6, 'Jevolter@gmail.com', 'Jevolter', 'Sumagang', 'dsa', '', '6017', 'sadsa', 'dsad', 'dsad', '09105006060', 'cod', NULL, 'JHMZ-20250909-7610', 1000.00, 'completed', '2025-09-09 11:39:37', '2025-09-10 19:11:46', '2025-09-26 00:00:00'),
(31, 4, 'sjmanayon@gmail.com', 'Sj', 'Manayon', 'Judas belt', 'Gym', '6017', 'Lapu-lapu', 'Babag ', 'Cebu', '09927904755', 'cod', NULL, 'JHMZ-20250909-2531', 1500.00, 'canceled', '2025-09-09 12:16:28', '2025-09-11 11:49:10', '2025-09-20 00:00:00'),
(32, 4, 'sjmanayon@gmail.com', 'Sj', 'Manayon', 'Purok judas belt', 'Naga gym', '6017', 'Lapu-lapu', 'Babag', 'Cebu', '09927904755', 'gcash', 'uploads/payments/payment_1757420964_9528.png', 'JHMZ-20250909-6713', 2500.00, 'processing', '2025-09-09 12:29:24', '2025-09-11 11:48:47', '2025-09-13 00:00:00'),
(33, 6, 'Jevolter@gmail.com', 'Jevolter', 'Sumagang', 'Purok tambis', '', '6017', 'Cordova', 'Bangbang', 'Cebu', '09105006060', 'cod', NULL, 'JHMZ-20250910-6245', 6291.00, 'shipping', '2025-09-10 18:54:38', '2025-09-11 11:21:29', '2025-09-11 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `product_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `size` varchar(20) NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `product_price`, `quantity`, `size`, `image_url`, `created_at`) VALUES
(9, 6, 10, 'PEACE', 699.00, 1, 'M', 'uploads/products/product_1757242252_8244.jpg', '2025-09-07 12:27:00'),
(10, 6, 3, 'GAME', 699.00, 1, 'M', './images/3.jpg', '2025-09-07 12:27:00'),
(11, 6, 5, 'Civic', 699.00, 1, 'M', './images/6.jpg', '2025-09-07 12:27:00'),
(13, 8, 13, 'JHMZ V2', 500.00, 4, 'XL', 'uploads/products/product_1757406519_2212.jpg', '2025-09-09 08:37:12'),
(14, 8, 12, 'Batang CORDO', 500.00, 2, 'XL', 'uploads/products/product_1757406459_8378.jpg', '2025-09-09 08:37:12'),
(15, 8, 11, 'JHMZ', 500.00, 1, 'XL', 'uploads/products/product_1757406410_7344.jpg', '2025-09-09 08:37:12'),
(17, 9, 13, 'JHMZ V2', 500.00, 2, 'XL', 'uploads/products/product_1757406519_2212.jpg', '2025-09-09 08:42:14'),
(18, 9, 11, 'JHMZ', 500.00, 1, 'L', 'uploads/products/product_1757406410_7344.jpg', '2025-09-09 08:42:14'),
(19, 9, 10, 'PEACE', 699.00, 1, 'M', 'uploads/products/product_1757242252_8244.jpg', '2025-09-09 08:42:14'),
(20, 10, 12, 'Batang CORDO', 500.00, 1, 'XL', 'uploads/products/product_1757406459_8378.jpg', '2025-09-09 08:48:41'),
(21, 11, 11, 'JHMZ', 500.00, 1, 'M', 'uploads/products/product_1757406410_7344.jpg', '2025-09-09 09:33:39'),
(22, 11, 13, 'JHMZ V2', 500.00, 1, 'M', 'uploads/products/product_1757406519_2212.jpg', '2025-09-09 09:33:39'),
(23, 11, 6, 'TAKES TIME', 699.00, 1, 'M', './images/5.jpg', '2025-09-09 09:33:39'),
(24, 12, 11, 'JHMZ', 500.00, 1, 'M', 'uploads/products/product_1757406410_7344.jpg', '2025-09-09 09:42:51'),
(26, 13, 13, 'JHMZ V2', 500.00, 10, 'M', 'uploads/products/product_1757406519_2212.jpg', '2025-09-09 11:10:23'),
(41, 30, 13, 'JHMZ V2', 500.00, 2, 'M', 'uploads/products/product_1757406519_2212.jpg', '2025-09-09 11:39:37'),
(42, 31, 13, 'JHMZ V2', 500.00, 3, 'M', 'uploads/products/product_1757406519_2212.jpg', '2025-09-09 12:16:28'),
(43, 32, 13, 'JHMZ V2', 500.00, 5, 'M', 'uploads/products/product_1757406519_2212.jpg', '2025-09-09 12:29:24'),
(45, 33, 3, 'GAME', 699.00, 5, 'M', './images/3.jpg', '2025-09-10 18:54:38');

-- --------------------------------------------------------

--
-- Table structure for table `order_ratings`
--

CREATE TABLE `order_ratings` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_ratings`
--

INSERT INTO `order_ratings` (`id`, `order_id`, `user_id`, `rating`, `comment`, `created_at`) VALUES
(1, 10, 5, 5, 'Nindut kaayu og quality!', '2025-09-09 09:11:59'),
(6, 8, 6, 5, 'SUPER LEGIT ORDER NIYAKO BALIK!', '2025-09-09 09:43:51'),
(7, 33, 6, 5, '', '2025-09-10 18:56:21'),
(8, 13, 6, 5, 'Sheshhhh nindutag quality oy!', '2025-09-10 18:57:13'),
(9, 12, 6, 5, 'Damnnnnnn the best clothing store! Super quality design and tshirts.', '2025-09-10 18:58:36'),
(10, 11, 4, 5, 'Balik ko order puhon nindut kaayu. recommended', '2025-09-10 19:07:42'),
(11, 34, 4, 5, '', '2025-09-10 19:09:42');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `stock` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `image_url`, `category`, `created_at`, `stock`) VALUES
(3, 'GAME', 'Life is a game play it wiser', 699.00, './images/3.jpg', 'T-Shirts', '2025-09-06 11:57:40', 95),
(4, 'MAN', 'No man is perfect but a trying man is everything.', 699.00, './images/4.jpg', 'T-Shirts', '2025-09-06 11:57:40', 5),
(5, 'Civic', 'Money can’t buy happiness, but it buys choices', 699.00, './images/6.jpg', 'T-Shirts', '2025-09-06 11:57:40', 8),
(6, 'TAKES TIME', 'Things take time so just be patient.', 699.00, './images/5.jpg', 'T-Shirts', '2025-09-06 11:57:40', 10),
(10, 'PEACE', 'CREATE PEACE.', 699.00, 'uploads/products/product_1757242252_8244.jpg', 'Tops', '2025-09-07 10:50:52', 5),
(11, 'JHMZ', 'SUPPORT THE LOCALS', 500.00, 'uploads/products/product_1757406410_7344.jpg', NULL, '2025-09-09 08:26:50', 6),
(12, 'Batang CORDO', 'Codova represent 6017', 500.00, 'uploads/products/product_1757406459_8378.jpg', NULL, '2025-09-09 08:27:39', 50),
(13, 'JHMZ V2', 'Calmness of sea.', 500.00, 'uploads/products/product_1757406519_2212.jpg', NULL, '2025-09-09 08:28:39', 20),
(14, 'CHILL', 'TAKE TIME TO CHILL.', 699.00, 'uploads/products/product_1757535730_1186.jpg', NULL, '2025-09-10 20:22:10', 10);

-- --------------------------------------------------------

--
-- Table structure for table `product_ratings`
--

CREATE TABLE `product_ratings` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `size` varchar(64) DEFAULT NULL,
  `rating` tinyint(4) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_ratings`
--

INSERT INTO `product_ratings` (`id`, `order_id`, `user_id`, `product_name`, `size`, `rating`, `comment`, `created_at`) VALUES
(1, 6, 4, 'PEACE', 'M', 5, '', '2025-09-09 09:30:29'),
(2, 11, 4, 'TAKES TIME', 'M', 5, 'Super legit!', '2025-09-09 09:37:12'),
(3, 8, 6, 'JHMZ V2', 'XL', 5, 'Chuya kaayu!', '2025-09-09 09:40:19'),
(4, 8, 6, 'Batang CORDO', 'XL', 5, 'Chuya kaayu oy kapa kayba!', '2025-09-09 09:43:25'),
(5, 8, 6, 'JHMZ', 'XL', 5, 'Legit!', '2025-09-09 09:43:41'),
(6, 33, 6, 'TAKE TIME TO CHILL', 'M', 5, 'Bagtika!', '2025-09-10 18:55:56'),
(7, 33, 6, 'GAME', 'M', 5, 'Quality kaayu dol! palit ko balik', '2025-09-10 18:56:15'),
(8, 13, 6, 'JHMZ V2', 'M', 5, 'Quality much!', '2025-09-10 18:57:11'),
(9, 12, 6, 'JHMZ', 'M', 5, 'Apoyyyyyyyyyyyyy', '2025-09-10 18:58:30'),
(10, 12, 6, 'TAKE TIME TO CHILL', 'M', 5, 'Order ko balik sulit kayu ako kwarta!', '2025-09-10 18:58:35'),
(11, 11, 4, 'JHMZ', 'M', 5, '', '2025-09-10 19:07:17'),
(12, 11, 4, 'JHMZ V2', 'M', 5, '', '2025-09-10 19:07:20'),
(13, 34, 4, 'Civic', 'M', 5, 'Super quality!', '2025-09-10 19:09:29'),
(14, 34, 4, 'MAN', 'M', 5, 'Damnnnnnnnnnnnnnnn', '2025-09-10 19:09:40');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_activity` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `firstname`, `lastname`, `email`, `password`, `created_at`, `last_activity`, `last_login`) VALUES
(4, 'Sj', 'Manayon', 'sjmanayon@gmail.com', '123456789', '2025-09-07 11:51:21', '2025-09-10 18:24:27', '2025-09-10 18:34:16'),
(5, 'Leonard', 'Sanchez', 'Leonard@gmail.com', '123456789', '2025-09-07 11:54:12', '2025-09-10 18:22:05', '2025-09-10 18:31:40'),
(6, 'Jevolter', 'Sumagang', 'Jevolter@gmail.com', '123456789', '2025-09-07 12:10:40', '2025-09-10 18:22:58', '2025-09-10 18:32:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference_number` (`reference_number`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_reference_number` (`reference_number`),
  ADD KEY `idx_payment_status` (`payment_status`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_product_id` (`product_id`);

--
-- Indexes for table `order_ratings`
--
ALTER TABLE `order_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_order_user` (`order_id`,`user_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_ratings`
--
ALTER TABLE `product_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_order_user_product_size` (`order_id`,`user_id`,`product_name`,`size`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `order_ratings`
--
ALTER TABLE `order_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `product_ratings`
--
ALTER TABLE `product_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
