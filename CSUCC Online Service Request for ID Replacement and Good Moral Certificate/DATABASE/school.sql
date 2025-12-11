-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 21, 2025 at 12:39 PM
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
-- Database: `school`
--

-- --------------------------------------------------------

--
-- Table structure for table `id_requests`
--

CREATE TABLE `id_requests` (
  `id` int(11) NOT NULL,
  `idNumber` varchar(15) DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `firstName` varchar(30) DEFAULT NULL,
  `lastName` varchar(20) DEFAULT NULL,
  `middleName` varchar(20) DEFAULT NULL,
  `sex` varchar(10) DEFAULT NULL,
  `applicationDate` date DEFAULT NULL,
  `schoolYear` varchar(20) DEFAULT NULL,
  `semester` varchar(20) DEFAULT NULL,
  `program` varchar(100) DEFAULT NULL,
  `yearLevel` varchar(20) DEFAULT NULL,
  `typeOfRequest` varchar(50) DEFAULT NULL,
  `reason` varchar(100) DEFAULT NULL,
  `note` varchar(255) NOT NULL,
  `osas_note` varchar(100) NOT NULL,
  `osas_status` varchar(255) DEFAULT NULL,
  `cashier_status` varchar(100) NOT NULL,
  `charges` varchar(150) DEFAULT NULL,
  `officialReceiptNo` varchar(50) DEFAULT NULL,
  `dateOfPayment` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `id_requests`
--

INSERT INTO `id_requests` (`id`, `idNumber`, `processed_by`, `firstName`, `lastName`, `middleName`, `sex`, `applicationDate`, `schoolYear`, `semester`, `program`, `yearLevel`, `typeOfRequest`, `reason`, `note`, `osas_note`, `osas_status`, `cashier_status`, `charges`, `officialReceiptNo`, `dateOfPayment`) VALUES
(58, '2023-0492', 11, 'Ivan', 'Esma', '', 'Male', '2025-10-21', '2025-2026', '1st Semester', 'BSIT', '3rd Year', 'New ID', 'Lost ID', 'Payment has been successfully received. Please click the ‘Needing Update’ button below to initiate the processing of your new ID.', 'Lakaw na', 'Completed', 'Paid', 'Temporary ID: Php 50.00', '12345', '2025-10-21');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `idNumber` varchar(15) NOT NULL,
  `firstName` varchar(30) NOT NULL,
  `lastName` varchar(20) NOT NULL,
  `middleName` varchar(20) NOT NULL,
  `sex` varchar(10) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`idNumber`, `firstName`, `lastName`, `middleName`, `sex`, `email`, `password`, `address`) VALUES
('2023-0491', 'Ricamae', 'Azumbrado', '', 'Female', 'nishimurariki@gmail.com', '$2y$10$FvnQNvQ5HWRRTJ0bKGlsxukKIajIOHqbOQRaDQqYdHhFYxyWqmgSa', 'P3'),
('2023-0492', 'Ivan', 'Esma', '', 'Male', 'ivan.esma@gmail.com', '$2y$10$7.HqP6wUefHBmcw4CA/dXenzELLp92Wj7Pgxj8xi.ExDDBvb3bpzS', 'Cabayawa');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Osas','Cashier','ID_Production','Admin') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `username`, `password`, `role`, `created_at`) VALUES
(10, 'Maria', 'Mercedes', 'mariamercedes@gmail.com', 'osas', '$2y$10$OC.s6AKvmDpb0JtcRukP4.3nFrrAJbrTSROBIU9dfgnc7sapIeFU.', 'Osas', '2025-10-15 22:03:53'),
(11, 'Ivan', 'Esma', 'ivan.esma30@gmail.com', 'cashier', '$2y$10$Blh3625io05/gteLbbth1..8irsTh7GbnZdJY.zQHPzSYR.eErpnu', 'Cashier', '2025-10-15 22:04:44'),
(12, 'John', 'Galve', 'johngalve@gmail.com', 'idprod', '$2y$10$URLpyHtXVBRhYhmgmy5wo.zy615soKTeKAUgY.azJZ0q0vk2oG1qu', 'ID_Production', '2025-10-21 08:44:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `id_requests`
--
ALTER TABLE `id_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idNumber` (`idNumber`),
  ADD KEY `processed_by` (`processed_by`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`idNumber`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `id_requests`
--
ALTER TABLE `id_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `id_requests`
--
ALTER TABLE `id_requests`
  ADD CONSTRAINT `id_requests_ibfk_1` FOREIGN KEY (`idNumber`) REFERENCES `students` (`idNumber`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `id_requests_ibfk_2` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
