-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 13, 2025 at 05:13 AM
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
-- Database: `e-isms`
--

-- --------------------------------------------------------

--
-- Table structure for table `catering_requests`
--

CREATE TABLE `catering_requests` (
  `id` int(11) NOT NULL,
  `menuType` enum('breakfast','lunch','dinner','snacks','custom') NOT NULL,
  `date` date NOT NULL,
  `guestCount` int(11) NOT NULL,
  `estimatedCost` decimal(10,2) DEFAULT 0.00,
  `requestedByUserId` int(11) NOT NULL,
  `status` enum('pending','approved','declined','completed') DEFAULT 'pending',
  `paymentStatus` enum('pending','paid','refunded') DEFAULT 'pending',
  `specialRequirements` text DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `date` date NOT NULL,
  `startTime` time NOT NULL,
  `endTime` time NOT NULL,
  `venueId` int(11) NOT NULL,
  `createdByUserId` int(11) NOT NULL,
  `status` enum('pending','approved','declined','cancelled') DEFAULT 'pending',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `serviceType` enum('venue_booking','printing','catering','event') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `date` timestamp NOT NULL DEFAULT current_timestamp(),
  `userId` int(11) NOT NULL,
  `status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `transactionReference` varchar(100) DEFAULT NULL,
  `paymentProvider` enum('bsp_pay','kinabank','cellmoni','mpaisa') NOT NULL,
  `requestId` int(11) DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `printing_requests`
--

CREATE TABLE `printing_requests` (
  `id` int(11) NOT NULL,
  `documentPath` varchar(500) NOT NULL,
  `type` enum('black_white','color') NOT NULL,
  `quantity` int(11) NOT NULL,
  `pickupTime` datetime NOT NULL,
  `requestedByUserId` int(11) NOT NULL,
  `status` enum('pending','approved','declined','completed') DEFAULT 'pending',
  `paymentStatus` enum('pending','paid','refunded') DEFAULT 'pending',
  `amount` decimal(10,2) DEFAULT 0.00,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `UserID` int(11) NOT NULL,
  `FullName` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `PasswordHash` varchar(255) NOT NULL,
  `Role` enum('student','staff','printingadmin','cateringadmin','venueadmin','superadmin') NOT NULL,
  `Status` enum('active','inactive') DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`UserID`, `FullName`, `Email`, `PasswordHash`, `Role`, `Status`, `createdAt`, `updatedAt`) VALUES
(1, 'Printing Admin', 'padmin@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'printingadmin', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(2, 'Catering Admin', 'cadmin@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cateringadmin', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(3, 'Venue Admin', 'vadmin@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'venueadmin', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(4, 'Super Admin', 'sadmin@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(5, 'John Smith', 'jsmith@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(6, 'Mary Johnson', 'mjohnson@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(7, 'Robert Brown', 'rbrown@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(8, 'Sarah Wilson', 'swilson@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(9, 'Michael Davis', 'mdavis@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(10, 'Alice Thompson', '210535@student.dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(11, 'Bob Wilson', '211234@student.dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(12, 'Carol Garcia', '213456@student.dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(13, 'David Miller', '214789@student.dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(14, 'Emma Taylor', '215123@student.dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active', '2025-08-07 22:32:28', '2025-08-07 22:32:28');

-- --------------------------------------------------------

--
-- Table structure for table `venues`
--

CREATE TABLE `venues` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `location` varchar(200) NOT NULL,
  `capacity` int(11) NOT NULL,
  `hourly_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `availabilityStatus` enum('available','maintenance','booked') DEFAULT 'available',
  `description` text DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `venues`
--

INSERT INTO `venues` (`id`, `name`, `location`, `capacity`, `hourly_rate`, `availabilityStatus`, `description`, `createdAt`, `updatedAt`) VALUES
(1, 'Main Auditorium', 'Main Campus', 500, 150.00, 'available', 'Large auditorium for major events and conferences', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(2, 'Conference Room A', 'Admin Building', 50, 75.00, 'available', 'Medium-sized conference room with projector', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(3, 'Seminar Room 1', 'Academic Building', 30, 60.00, 'available', 'Small seminar room for group discussions', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(4, 'Computer Lab 1', 'ICT Building', 25, 45.00, 'available', 'Computer lab with workstations', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(5, 'Outdoor Amphitheater', 'Campus Grounds', 200, 100.00, 'available', 'Open-air venue for outdoor events', '2025-08-07 22:32:28', '2025-08-07 22:32:28'),
(6, 'Library Study Room', 'Library Building', 15, 35.00, 'available', 'Quiet study room in the library', '2025-08-07 22:32:28', '2025-08-07 22:32:28');

-- --------------------------------------------------------

--
-- Table structure for table `venue_bookings`
--

CREATE TABLE `venue_bookings` (
  `id` int(11) NOT NULL,
  `venueId` int(11) NOT NULL,
  `userId` int(11) NOT NULL,
  `date` date NOT NULL,
  `startTime` time NOT NULL,
  `endTime` time NOT NULL,
  `purpose` varchar(500) NOT NULL,
  `status` enum('pending','approved','declined','cancelled') DEFAULT 'pending',
  `paymentStatus` enum('pending','paid','refunded') DEFAULT 'pending',
  `amount` decimal(10,2) DEFAULT 0.00,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `catering_requests`
--
ALTER TABLE `catering_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_catering_requests_user_id` (`requestedByUserId`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `venueId` (`venueId`),
  ADD KEY `createdByUserId` (`createdByUserId`),
  ADD KEY `idx_events_date` (`date`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transactionReference` (`transactionReference`),
  ADD KEY `idx_payments_user_id` (`userId`),
  ADD KEY `idx_payments_transaction_reference` (`transactionReference`);

--
-- Indexes for table `printing_requests`
--
ALTER TABLE `printing_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_printing_requests_user_id` (`requestedByUserId`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- Indexes for table `venues`
--
ALTER TABLE `venues`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `venue_bookings`
--
ALTER TABLE `venue_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `userId` (`userId`),
  ADD KEY `idx_venue_bookings_date` (`date`),
  ADD KEY `idx_venue_bookings_venue_id` (`venueId`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `catering_requests`
--
ALTER TABLE `catering_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `printing_requests`
--
ALTER TABLE `printing_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `venues`
--
ALTER TABLE `venues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `venue_bookings`
--
ALTER TABLE `venue_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `catering_requests`
--
ALTER TABLE `catering_requests`
  ADD CONSTRAINT `catering_requests_ibfk_1` FOREIGN KEY (`requestedByUserId`) REFERENCES `users` (`UserID`);

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_ibfk_1` FOREIGN KEY (`venueId`) REFERENCES `venues` (`id`),
  ADD CONSTRAINT `events_ibfk_2` FOREIGN KEY (`createdByUserId`) REFERENCES `users` (`UserID`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`userId`) REFERENCES `users` (`UserID`);

--
-- Constraints for table `printing_requests`
--
ALTER TABLE `printing_requests`
  ADD CONSTRAINT `printing_requests_ibfk_1` FOREIGN KEY (`requestedByUserId`) REFERENCES `users` (`UserID`);

--
-- Constraints for table `venue_bookings`
--
ALTER TABLE `venue_bookings`
  ADD CONSTRAINT `venue_bookings_ibfk_1` FOREIGN KEY (`venueId`) REFERENCES `venues` (`id`),
  ADD CONSTRAINT `venue_bookings_ibfk_2` FOREIGN KEY (`userId`) REFERENCES `users` (`UserID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
