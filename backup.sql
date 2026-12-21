-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 21, 2026 at 03:44 AM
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
(1, 'Hitori Gotoh', 'wanita', 'Kostum Hitori Gotoh dari Anime \"Bocchi the Rock!\".', 'M', 50000.00, 2, 'assets/images/costume/Hitori Gotoh/1.jpg', '2026-11-28 13:25:03'),
(2, 'Jubah Survey Corps', 'pria', 'Jubah Survey Corps dari Anime \"Attack on Titan\".', 'S', 50000.00, 1, 'assets/images/costume/Jubah Survey Corps/1.jpg', '2026-11-28 13:25:03'),
(3, 'Kanao', 'wanita', 'Kostum Tsuyuri Kanao dari Anime \"Demon Slayer\".', 'S', 50000.00, 1, 'assets/images/costume/Kanao/1.jpg', '2026-11-28 13:25:03'),
(4, 'Lance Crown', 'pria', 'Kostum Lance Crown dari Anime \"Mashle: Magic and Muscles\".', 'XL', 50000.00, 1, 'assets/images/costume/Lance Crown/1.jpg', '2026-11-28 13:25:03'),
(5, 'Lemon Irvine', 'wanita', 'Kostum Lemon Irvine dari Anime \"Mashle: Magic and Muscles\".', 'S', 50000.00, 1, 'assets/images/costume/Lemon Irvine/1.jpg', '2026-11-28 13:25:03'),
(6, 'Lunox - Divine Goddess', 'wanita', 'Kostum Lunox Legend dari Game \"Mobile Legends\".', 'M', 150000.00, 1, 'assets/images/costume/Lunox - Divine Goddess/1.jpg', '2026-11-28 13:25:03'),
(7, 'Mashle', 'pria', 'Kostum Mash dari Anime \"Mashle: Magic and Muscles\".', 'XL', 50000.00, 1, 'assets/images/costume/Mashle/1.jpg', '2026-11-28 13:25:03'),
(8, 'Mikasa Ackerman', 'wanita', 'Kostum Mikasa dari Anime \"Attack on Titan\".', 'M', 75000.00, 1, 'assets/images/costume/Mikasa Ackerman/1.jpg', '2026-11-28 13:25:03'),
(9, 'Mikasa Last Scene', 'wanita', 'Kostum Mikasa dari Anime \"Attack on Titan\".', 'M', 25000.00, 1, 'assets/images/costume/Mikasa Last Scene/1.jpg', '2026-11-28 13:25:03'),
(10, 'Muichiro Tokito', 'pria', 'Kostum Muichiro Tokito dari Anime \"Demon Slayer\".', 'S', 75000.00, 1, 'assets/images/costume/Muichiro Tokito/1.jpg', '2026-11-28 13:25:03'),
(11, 'Orter Madl', 'pria', 'Kostum Orter Madl dari Anime \"Mashle: Magic and Muscles\".', 'XL', 100000.00, 1, 'assets/images/costume/Orter Madl/1.jpg', '2026-11-28 13:25:03'),
(12, 'Pieck Finger', 'wanita', 'Kostum Pieck dari Anime \"Attack on Titan\".', 'S', 75000.00, 1, 'assets/images/costume/Pieck Finger/1.jpg', '2026-11-28 13:25:03'),
(13, 'Shinobu', 'wanita', 'Kostum Shinobu dari Anime \"Demon Slayer\".', 'M', 70000.00, 1, 'assets/images/costume/Shinobu/1.jpg', '2026-11-28 13:25:03'),
(14, 'Shoko', 'wanita', 'Kostum Shoko Ieiri Season 2 dari Anime \"Jujutsu Kaisen\".', 'M', 75000.00, 1, 'assets/images/costume/Shoko/1.jpg', '2026-11-28 13:25:03'),
(15, 'Survey Corps Coat', 'pria', 'Kostum Survey Corps dari Anime \"Attack on Titan\".', 'XL', 70000.00, 1, 'assets/images/costume/Survey Corps Coat/1.jpg', '2026-11-28 13:25:03');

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
(1, 1, 'Kinasih', '0899999999', '0899999999', 'Jln ayam terbang'),
(4, 4, 'Aben', NULL, '08454352352', 'Jln tembok tenggelam'),
(35, 35, 'Alya Pratama', NULL, '081200000001', 'Jl. Melati No. 1, Bandung'),
(36, 36, 'Bagas Saputra', NULL, '081200000002', 'Jl. Kenanga No. 2, Jakarta'),
(37, 37, 'Citra Maharani', NULL, '081200000003', 'Jl. Mawar No. 3, Bogor'),
(38, 38, 'Dimas Nugraha', NULL, '081200000004', 'Jl. Anggrek No. 4, Depok'),
(39, 39, 'Eka Putri', NULL, '081200000005', 'Jl. Dahlia No. 5, Bekasi'),
(40, 40, 'Farhan Akbar', NULL, '081200000006', 'Jl. Flamboyan No. 6, Tangerang'),
(41, 41, 'Gita Larasati', NULL, '081200000007', 'Jl. Cempaka No. 7, Yogyakarta'),
(42, 42, 'Hanif Ramadhan', NULL, '081200000008', 'Jl. Teratai No. 8, Surabaya'),
(43, 43, 'Intan Permata', NULL, '081200000009', 'Jl. Kamboja No. 9, Semarang'),
(44, 44, 'Joko Santoso', NULL, '081200000010', 'Jl. Pahlawan No. 10, Malang'),
(75, 75, 'Alya Pratama', NULL, '081200000001', 'Jl. Melati No. 1, Palembang'),
(76, 76, 'Bagas Saputra', NULL, '081200000002', 'Jl. Kenanga No. 2, Palembang'),
(77, 77, 'Citra Maharani', NULL, '081200000003', 'Jl. Mawar No. 3, Palembang'),
(78, 78, 'Dimas Nugraha', NULL, '081200000004', 'Jl. Anggrek No. 4, Palembang'),
(79, 79, 'Eka Putri', NULL, '081200000005', 'Jl. Dahlia No. 5, Palembang'),
(80, 80, 'Farhan Akbar', NULL, '081200000006', 'Jl. Flamboyan No. 6, Palembang'),
(81, 81, 'Gita Larasati', NULL, '081200000007', 'Jl. Cempaka No. 7, Palembang'),
(82, 82, 'Hanif Ramadhan', NULL, '081200000008', 'Jl. Teratai No. 8, Palembang'),
(83, 83, 'Intan Permata', NULL, '081200000009', 'Jl. Kamboja No. 9, Palembang'),
(84, 84, 'Joko Santoso', NULL, '081200000010', 'Jl. Pahlawan No. 10, Palembang');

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
(74, 75, 'Alya Pratama', 'alya.p.7842@email.com', '081200000001', 'Jl. Melati No. 1, Palembang', '2026-10-05', '2026-10-08', 3, 50000.00, 'completed', '2026-10-05 03:00:00'),
(75, 76, 'Bagas Saputra', 'bagas.s.2196@email.com', '081200000002', 'Jl. Kenanga No. 2, Palembang', '2026-10-12', '2026-10-15', 3, 50000.00, 'completed', '2026-10-12 03:00:00'),
(76, 77, 'Citra Maharani', 'citra.m.6305@email.com', '081200000003', 'Jl. Mawar No. 3, Palembang', '2026-10-19', '2026-10-22', 3, 50000.00, 'completed', '2026-10-19 03:00:00'),
(77, 78, 'Dimas Nugraha', 'dimas.n.9471@email.com', '081200000004', 'Jl. Anggrek No. 4, Palembang', '2026-10-26', '2026-10-29', 3, 50000.00, 'completed', '2026-10-26 03:00:00'),
(78, 79, 'Eka Putri', 'eka.p.3864@email.com', '081200000005', 'Jl. Dahlia No. 5, Palembang', '2026-11-02', '2026-11-05', 3, 50000.00, 'completed', '2026-11-02 03:00:00'),
(81, 1, 'Kinasih', 'kinasih@email.com', '0899999999', 'Jln ayam terbang', '2026-12-31', '2027-01-03', 3, 50000.00, 'pending', '2026-12-21 02:42:54');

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
(74, 74, 1, 1, 50000.00, 50000.00),
(75, 75, 2, 1, 50000.00, 50000.00),
(76, 76, 3, 1, 50000.00, 50000.00),
(77, 77, 4, 1, 50000.00, 50000.00),
(78, 78, 5, 1, 50000.00, 50000.00),
(81, 81, 1, 1, 50000.00, 50000.00);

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
(1, 'Kinaa', 'kinasih@email.com', '$2y$10$lpSOHT5ztTpalFaWWYLBWuRnILVoVG64LRn58FsUk/86rcg3Yuonm', '2026-11-21 09:06:25'),
(4, 'Aben', 'aben@email.com', '$2y$10$5iKbj0sYM5kJk7nA8nu2GuJTyg7PPKjNhefS7ftcd6YrkBPT1rCk.', '2026-12-12 10:13:27'),
(35, 'Alya Pratama', 'dummy01@pennycosrent.test', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-12 10:28:42'),
(36, 'Bagas Saputra', 'dummy02@pennycosrent.test', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-12 10:28:42'),
(37, 'Citra Maharani', 'dummy03@pennycosrent.test', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-12 10:28:42'),
(38, 'Dimas Nugraha', 'dummy04@pennycosrent.test', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-12 10:28:42'),
(39, 'Eka Putri', 'dummy05@pennycosrent.test', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-12 10:28:42'),
(40, 'Farhan Akbar', 'dummy06@pennycosrent.test', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-12 10:28:42'),
(41, 'Gita Larasati', 'dummy07@pennycosrent.test', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-12 10:28:42'),
(42, 'Hanif Ramadhan', 'dummy08@pennycosrent.test', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-12 10:28:42'),
(43, 'Intan Permata', 'dummy09@pennycosrent.test', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-12 10:28:42'),
(44, 'Joko Santoso', 'dummy10@pennycosrent.test', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-12 10:28:42'),
(75, 'Alya Pratama', 'alya.p.7842@email.com', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-21 02:25:01'),
(76, 'Bagas Saputra', 'bagas.s.2196@email.com', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-21 02:25:01'),
(77, 'Citra Maharani', 'citra.m.6305@email.com', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-21 02:25:01'),
(78, 'Dimas Nugraha', 'dimas.n.9471@email.com', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-21 02:25:01'),
(79, 'Eka Putri', 'eka.p.3864@email.com', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-21 02:25:01'),
(80, 'Farhan Akbar', 'farhan.a.5713@email.com', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-21 02:25:01'),
(81, 'Gita Larasati', 'gita.l.8027@email.com', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-21 02:25:01'),
(82, 'Hanif Ramadhan', 'hanif.r.1438@email.com', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-21 02:25:01'),
(83, 'Intan Permata', 'intan.p.6950@email.com', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-21 02:25:01'),
(84, 'Joko Santoso', 'joko.s.4286@email.com', '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6', '2026-12-21 02:25:01');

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
  MODIFY `profile_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=90;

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
  MODIFY `rental_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT for table `rental_details`
--
ALTER TABLE `rental_details`
  MODIFY `detail_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=90;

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
