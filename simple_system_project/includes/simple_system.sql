-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 14 يناير 2026 الساعة 22:56
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `simple_system`
--

-- --------------------------------------------------------

--
-- بنية الجدول `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `description`, `created_at`, `updated_at`) VALUES
(3, 'عصير برتقال', 250.00, 'عصير بنكهه البرتقال', '2026-01-13 14:59:46', '2026-01-13 22:20:04'),
(5, 'عصير تفاح', 500.00, 'عصير تفاح لذيذ وطازج', '2026-01-13 22:12:44', '2026-01-13 22:22:29'),
(6, 'موز', 500.00, 'شراب', '2026-01-13 23:20:04', '2026-01-14 04:45:57');

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(9) NOT NULL,
  `age` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `phone`, `age`, `status`, `created_at`) VALUES
(1, 'abdlrhman', 'abdo@gmail.com', '$2y$10$gciYZSapNMDeN0KVqroi8ulyN605Q9rcOu1AYZ32THHQvM21gOv1C', '777777777', 30, 'active', '2026-01-13 14:47:50'),
(2, 'abdo', 'abdo1@gmail.com', '$2y$10$ajTNk/wU04LYUgZPtvo3BOLKaXgPmZDQcW6H.lTrLrANTVBQkwjwW', '779708668', 8, 'active', '2026-01-13 19:21:13'),
(3, 'ali', 'abdlrhmanfuad996@gmail.com', '$2y$10$lL/96kX5ZHWLKM17JyNFeucOrpL7tn/395cHTBwhIgEDrw3wu8qPa', '771364098', 23, 'active', '2026-01-13 20:03:10'),
(4, 'ِAnis', 'Anees@gmail.com', '$2y$10$QdCTU.BVn0qyXua5uz2X9OsSnTzmRLzQsF0SbnxxS9btVTTHeLLPK', '735690779', 20, 'active', '2026-01-13 20:49:04'),
(5, 'moh', 'moh@gmail.com', '$2y$10$xC9ZcGIWGkVBPXThBJ64hOXvsC2JfG.jsts39HZq/NsxrJQ3cQzKG', '711353277', 20, 'active', '2026-01-13 23:10:03'),
(6, 'moha', 'moha@gmail.com', '$2y$10$WKMK4.3bZVr.vLpB1i.Pke9hojc6xi8CTFW8QGrp4DUV0WRPW8i/i', '786504504', 20, 'active', '2026-01-13 23:46:04'),
(7, 'almandop', 'al@gmail.com', '$2y$10$uhC9NWZw4EaIkouf/RaRmeXyvwCc3NQ3xQ6PWoT5LLZOdbT1Rb2AS', '778754652', 6, 'active', '2026-01-14 01:04:37'),
(8, 'abdoo', 'abdoo@gmail.com', '$2y$10$iG3RZZuk4wcD3llDpwrlROwsjGDdMN9gkNs9zPEa0uuj.dQl/fHoK', '779708669', 50, 'active', '2026-01-14 05:41:19'),
(9, 'ebrahe hhhh       hhhhhhh', 'mohammed@gmail.com', '$2y$10$XKY1w02tDvKLpIwOxcdTI.MC4KSWpUMulyHJPX35texy0zFkvbZ5u', '778956464', 7, 'active', '2026-01-14 07:10:55');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
