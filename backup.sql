-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 11:04 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `costume_rental`
--

-- --------------------------------------------------------

--
-- Table structure for table `costumes`
--

CREATE TABLE `costumes` (
  `costume_id` int(11) NOT NULL,
  `costume_name` varchar(100) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `size` varchar(20) DEFAULT NULL,
  `price_per_3_days` decimal(12,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `costumes`
--

INSERT INTO `costumes` (`costume_id`, `costume_name`, `category`, `description`, `size`, `price_per_3_days`, `stock`, `image`, `created_at`) VALUES
(1, 'Hitori Gotoh', 'Anime', 'Kostum cosplay', 'M', 150000.00, 1, 'costume/Hitori Gotoh/1.jpg', '2026-11-28 13:25:03'),
(2, 'Jubah Survey Corps', 'Anime', 'Kostum cosplay', 'M', 150000.00, 1, 'costume/Jubah Survey Corps/1.jpg', '2026-11-28 13:25:03'),
(3, 'Kanao', 'Anime', 'Kostum cosplay', 'XL', 150000.00, 1, 'costume/Kanao/1.jpg', '2026-11-28 13:25:03'),
(4, 'Lance Crown', 'Anime', 'Kostum cosplay', 'M', 150000.00, 1, 'costume/Lance Crown/1.jpg', '2026-11-28 13:25:03'),
(5, 'Lemon Irvine', 'Anime', 'Kostum cosplay', 'S', 150000.00, 1, 'costume/Lemon Irvine/1.jpg', '2026-11-28 13:25:03'),
(6, 'Lunox - Divine Goddess', 'Anime', 'Kostum cosplay', 'L', 150000.00, 1, 'costume/Lunox - Divine Goddess/1.jpg', '2026-11-28 13:25:03'),
(7, 'Mashle', 'Anime', 'Kostum cosplay', 'M', 150000.00, 1, 'costume/Mashle/1.jpg', '2026-11-28 13:25:03'),
(8, 'Mikasa Ackerman', 'Anime', 'Kostum cosplay', 'L', 150000.00, 1, 'costume/Mikasa Ackerman/2.jpg', '2026-11-28 13:25:03'),
(9, 'Mikasa Last Scene', 'Anime', 'Kostum cosplay', 'XL', 150000.00, 1, 'costume/Mikasa Last Scene/3.jpg', '2026-11-28 13:25:03'),
(10, 'Muichiro Tokito', 'Anime', 'Kostum cosplay', 'M', 150000.00, 1, 'costume/Muichiro Tokito/1.jpg', '2026-11-28 13:25:03'),
(11, 'Orter Madl', 'Anime', 'Kostum cosplay', 'L', 150000.00, 1, 'costume/Orter Madl/1.jpg', '2026-11-28 13:25:03'),
(12, 'Pieck Finger', 'Anime', 'Kostum cosplay', 'XL', 150000.00, 1, 'costume/Pieck Finger/1.jpg', '2026-11-28 13:25:03'),
(13, 'Shinobu', 'Anime', 'Kostum cosplay', 'M', 150000.00, 1, 'costume/Shinobu/1.jpg', '2026-11-28 13:25:03'),
(14, 'Shoko', 'Anime', 'Kostum cosplay', 'L', 150000.00, 1, 'costume/Shoko/1.jpg', '2026-11-28 13:25:03'),
(15, 'Survey Corps Coat', 'Anime', 'Kostum cosplay', 'XL', 150000.00, 1, 'costume/Survey Corps Coat/1.jpg', '2026-11-28 13:25:03');

-- --------------------------------------------------------

--
-- Table structure for table `customer_profiles`
--

CREATE TABLE `customer_profiles` (
  `profile_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `number` varchar(50) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_profiles`
--

INSERT INTO `customer_profiles` (`profile_id`, `user_id`, `full_name`, `number`, `phone`, `address`) VALUES
(1, 1, 'Kinaa', NULL, '0899999999', 'Jln ayam terbang');

-- --------------------------------------------------------

--
-- Table structure for table `feedbacks`
--

CREATE TABLE `feedbacks` (
  `feedback_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedbacks`
--

INSERT INTO `feedbacks` (`feedback_id`, `user_id`, `name`, `email`, `message`, `created_at`) VALUES
(1, NULL, 'Kinaa', NULL, 'Hawoo kak abenn :3', '2026-11-28 15:51:22');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `rental_id` int(11) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_status` enum('unpaid','paid','failed') DEFAULT 'unpaid',
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rentals`
--

CREATE TABLE `rentals` (
  `rental_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `renter_name` varchar(100) DEFAULT NULL,
  `renter_email` varchar(100) DEFAULT NULL,
  `renter_phone` varchar(20) DEFAULT NULL,
  `renter_address` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `return_date` date NOT NULL,
  `duration_days` smallint(5) UNSIGNED NOT NULL DEFAULT 3,
  `total_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','confirmed','ongoing','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rentals`
--

INSERT INTO `rentals` (`rental_id`, `user_id`, `renter_name`, `renter_email`, `renter_phone`, `renter_address`, `start_date`, `return_date`, `duration_days`, `total_price`, `status`, `created_at`) VALUES
(3, 1, 'Kinaa', 'kinasih@email.com', '0899999999', 'Jln ayam terbang', '2026-12-13', '2026-12-16', 3, 150000.00, 'pending', '2026-12-12 09:38:29');

-- --------------------------------------------------------

--
-- Table structure for table `rental_details`
--

CREATE TABLE `rental_details` (
  `detail_id` int(11) NOT NULL,
  `rental_id` int(11) NOT NULL,
  `costume_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rental_details`
--

INSERT INTO `rental_details` (`detail_id`, `rental_id`, `costume_id`, `quantity`, `price`, `subtotal`) VALUES
(3, 3, 1, 1, 150000.00, 150000.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `password_hash`, `created_at`) VALUES
(1, 'Kinaa', 'kinasih@email.com', '$2y$10$lpSOHT5ztTpalFaWWYLBWuRnILVoVG64LRn58FsUk/86rcg3Yuonm', '2026-11-21 09:06:25');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `costumes`
--
ALTER TABLE `costumes`
  ADD PRIMARY KEY (`costume_id`);

--
-- Indexes for table `customer_profiles`
--
ALTER TABLE `customer_profiles`
  ADD PRIMARY KEY (`profile_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `feedbacks`
--
ALTER TABLE `feedbacks`
  ADD PRIMARY KEY (`feedback_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `rental_id` (`rental_id`);

--
-- Indexes for table `rentals`
--
ALTER TABLE `rentals`
  ADD PRIMARY KEY (`rental_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_rentals_active_dates` (`start_date`,`return_date`,`status`);

--
-- Indexes for table `rental_details`
--
ALTER TABLE `rental_details`
  ADD PRIMARY KEY (`detail_id`),
  ADD KEY `rental_id` (`rental_id`),
  ADD KEY `idx_rentals_costume_dates` (`costume_id`,`rental_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `costumes`
--
ALTER TABLE `costumes`
  MODIFY `costume_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `customer_profiles`
--
ALTER TABLE `customer_profiles`
  MODIFY `profile_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `feedbacks`
--
ALTER TABLE `feedbacks`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `rentals`
--
ALTER TABLE `rentals`
  MODIFY `rental_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `rental_details`
--
ALTER TABLE `rental_details`
  MODIFY `detail_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `customer_profiles`
--
ALTER TABLE `customer_profiles`
  ADD CONSTRAINT `customer_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `feedbacks`
--
ALTER TABLE `feedbacks`
  ADD CONSTRAINT `feedbacks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`rental_id`) ON DELETE CASCADE;

--
-- Constraints for table `rentals`
--
ALTER TABLE `rentals`
  ADD CONSTRAINT `rentals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `rental_details`
--
ALTER TABLE `rental_details`
  ADD CONSTRAINT `rental_details_ibfk_1` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`rental_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rental_details_ibfk_2` FOREIGN KEY (`costume_id`) REFERENCES `costumes` (`costume_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
