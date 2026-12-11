-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 11, 2026 at 08:49 PM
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
-- Database: `bookhub`
--

-- --------------------------------------------------------

--
-- Table structure for table `apiconfiguration`
--

CREATE TABLE `apiconfiguration` (
  `configID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `platformName` varchar(50) NOT NULL,
  `webhookURL` varchar(500) DEFAULT NULL,
  `apiKey` varchar(500) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Inactive',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `apiconfiguration`
--

INSERT INTO `apiconfiguration` (`configID`, `userID`, `platformName`, `webhookURL`, `apiKey`, `status`, `createdAt`, `updatedAt`) VALUES
(1, 2, 'Shopee', 'http://localhost/bookhub-os/api/v1/orders.php', '$2y$10$9wwQzRWA9oP42PiI8UMkfO19GfklQMklmFsSSATjJWEYpyh8iNGJK', 'Active', '2026-10-16 14:44:09', '2026-11-16 03:47:51'),
(2, 2, 'Lazada', 'http://localhost/bookhub-os/api/v1/orders.php', '$2y$10$LkWdq.DjfJQTAACRh3oslO8sWZ3ydYcZjQp0WSe4xn4V79Iutnq0m', 'Active', '2026-10-16 14:44:09', '2026-11-09 14:57:59');

-- --------------------------------------------------------

--
-- Table structure for table `book`
--

CREATE TABLE `book` (
  `ISBN` varchar(20) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(150) NOT NULL,
  `publisher` varchar(150) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stockQuantity` int(11) NOT NULL DEFAULT 0,
  `lowStock` int(11) NOT NULL DEFAULT 5,
  `isActive` tinyint(1) NOT NULL DEFAULT 1,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `photo` varchar(255) NOT NULL
) ;

--
-- Dumping data for table `book`
--

INSERT INTO `book` (`ISBN`, `title`, `author`, `publisher`, `price`, `stockQuantity`, `lowStock`, `isActive`, `createdAt`, `updatedAt`, `photo`) VALUES
('978-0-06-112008-4', 'To Kill a Mockingbird', 'Harper Lee', 'Harper Perennial', 19.90, 19, 5, 1, '2026-10-16 14:44:09', '2026-12-11 18:50:11', 'assets/images/books/f32e54ad69cef625267ecd74e016764e.jpg'),
('978-0-14-143951-8', 'Pride and Prejudice', 'Jane Austen', 'Penguin Classics', 15.50, 20, 5, 1, '2026-10-16 14:44:09', '2026-12-11 18:50:20', 'assets/images/books/fe41b8ac407be46b91472c2e61ba67d5.jpg'),
('978-0-345-39180-3', 'The Hobbit', 'JRR Tolkien', 'George Allen & Unwin', 22.00, 10, 5, 1, '2026-10-16 14:44:09', '2026-12-11 18:52:08', 'assets/images/books/2d54fc594239b8245813fc90d2de1cb9.png'),
('978-0-452-28423-4', '1984', 'George Orwell', 'Signet Classic', 18.00, 44, 5, 1, '2026-10-16 14:44:09', '2026-12-11 18:50:48', 'assets/images/books/34ff351612ecb0ee3ae0f973ea678074.jpg'),
('978-0-7432-7356-5', 'The Great Gatsby', 'F. Scott Fitzgerald', 'Scribner', 24.50, 0, 5, 1, '2026-10-16 14:44:09', '2026-12-11 18:50:36', 'assets/images/books/146c5597db871953d10f93bdedbe9757.jpg'),
('9781408855634', 'Educated', 'tara', 'Random House', 100.00, 13, 5, 1, '2026-11-09 08:49:13', '2026-12-11 18:44:32', 'assets/images/books/8cbd486ea9412b6bf4e02eb2bb0273ce.jpg'),
('9781408855652', 'Harry Potter', 'JK Rowling', 'Bloomsbury', 20.00, 10, 5, 0, '2026-11-09 08:20:57', '2026-12-11 18:49:53', 'assets/images/books/612453bc21cea4d67e3a6669f3b5458a.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `conflictlogs`
--

CREATE TABLE `conflictlogs` (
  `logID` bigint(20) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `userID` int(11) DEFAULT NULL,
  `configID` int(11) DEFAULT NULL,
  `orderID` bigint(20) DEFAULT NULL,
  `ISBN` varchar(20) DEFAULT NULL,
  `conflictType` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'Open',
  `resolutionNotes` text DEFAULT NULL,
  `resolvedAt` datetime DEFAULT NULL
) ;

--
-- Dumping data for table `conflictlogs`
--

INSERT INTO `conflictlogs` (`logID`, `timestamp`, `userID`, `configID`, `orderID`, `ISBN`, `conflictType`, `description`, `status`, `resolutionNotes`, `resolvedAt`) VALUES
(1, '2026-10-16 14:44:09', 1, NULL, NULL, '978-0-7432-7356-5', 'Oversell Risk', 'Simultaneous stock deduction by Shopee and Website on last unit', 'Resolved', '', '2026-11-09 04:08:59'),
(2, '2026-11-09 15:03:29', 2, 2, 12, '978-0-7432-7356-5', 'Oversell Risk', 'Order LA-BOOKHUB-1794236608937: requested 1, available 0', 'Resolved', 'restock to customer', '2026-11-09 23:05:05'),
(3, '2026-11-16 04:14:27', 2, 1, 15, '978-0-7432-7356-5', 'Oversell Risk', 'Order SH-BOOKHUB-1794802467597: requested 1, available 0', 'Open', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `orderitems`
--

CREATE TABLE `orderitems` (
  `orderID` bigint(20) NOT NULL,
  `ISBN` varchar(20) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unitPrice` decimal(10,2) NOT NULL,
  `subtotal` decimal(12,2) GENERATED ALWAYS AS (`quantity` * `unitPrice`) STORED
) ;

--
-- Dumping data for table `orderitems`
--

INSERT INTO `orderitems` (`orderID`, `ISBN`, `quantity`, `unitPrice`) VALUES
(1, '978-0-7432-7356-5', 2, 24.50),
(2, '978-0-452-28423-4', 1, 18.00),
(4, '978-0-06-112008-4', 2, 19.90),
(5, '978-0-06-112008-4', 1, 19.90),
(6, '978-0-345-39180-3', 2, 22.00),
(7, '978-0-06-112008-4', 1, 19.90),
(7, '978-0-345-39180-3', 1, 22.00),
(7, '978-0-452-28423-4', 1, 18.00),
(7, '978-0-7432-7356-5', 1, 24.50),
(8, '978-0-06-112008-4', 2, 19.90),
(9, '978-0-06-112008-4', 4, 19.90),
(10, '9781408855634', 2, 100.00),
(11, '978-0-7432-7356-5', 1, 24.50),
(12, '978-0-7432-7356-5', 1, 24.50),
(13, '9781408855634', 1, 100.00),
(14, '978-0-7432-7356-5', 1, 24.50),
(15, '978-0-7432-7356-5', 1, 24.50),
(16, '978-0-345-39180-3', 1, 22.00),
(16, '9781408855634', 1, 100.00),
(17, '9781408855634', 2, 100.00),
(18, '978-0-06-112008-4', 1, 19.90),
(19, '9781408855634', 1, 100.00);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `orderID` bigint(20) NOT NULL,
  `configID` int(11) NOT NULL,
  `orderDate` datetime NOT NULL DEFAULT current_timestamp(),
  `totalAmount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `orderStatus` varchar(30) NOT NULL DEFAULT 'Pending',
  `externalOrderRef` varchar(150) NOT NULL,
  `customerName` varchar(150) DEFAULT NULL,
  `contactNo` varchar(30) DEFAULT NULL,
  `shippingAddress` text DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`orderID`, `configID`, `orderDate`, `totalAmount`, `orderStatus`, `externalOrderRef`, `customerName`, `contactNo`, `shippingAddress`, `createdAt`, `updatedAt`) VALUES
(1, 1, '2026-10-16 22:44:09', 49.00, 'Pending', 'SH-90123', 'John Doe', '012-3456789', '123 Main St, KL', '2026-10-16 14:44:09', '2026-10-16 14:44:09'),
(2, 2, '2026-10-16 22:44:09', 18.00, 'Completed', 'LZ-8841', 'Jane Smith', '017-9876543', '456 Garden Ave, PJ', '2026-10-16 14:44:09', '2026-10-16 14:44:09'),
(4, 1, '2026-10-28 21:16:43', 39.80, 'Pending', 'SHOPEE-TEST-1001', 'Test Customer', '0123456789', 'Kuala Lumpur, Malaysia', '2026-10-28 13:16:43', '2026-10-28 13:16:43'),
(5, 1, '2026-11-09 01:12:59', 19.90, 'Pending', 'SHOPEE-DIRECT-TEST-002', 'Direct Test', '0123456789', 'Kuala Lumpur', '2026-11-08 17:12:59', '2026-11-08 17:12:59'),
(6, 1, '2026-11-09 15:50:06', 44.00, 'Pending', 'SH-BOOKHUB-1794210605878', 'Kai Ng', '018-55696', '160, Jalan Ketapang 1', '2026-11-09 07:50:06', '2026-11-09 07:50:06'),
(7, 1, '2026-11-09 15:50:59', 84.40, 'Completed', 'SH-BOOKHUB-1794210659534', 'Kai Ng', '018-55696', '160, Jalan Ketapang 1', '2026-11-09 07:50:59', '2026-11-09 08:57:11'),
(8, 1, '2026-11-09 16:13:52', 39.80, 'Pending', 'SH-BOOKHUB-1794212032714', 'Kai Ng', '018-55696', '160, Jalan Ketapang 1', '2026-11-09 08:13:52', '2026-11-09 08:13:52'),
(9, 1, '2026-11-09 16:21:56', 79.60, 'Completed', 'SH-BOOKHUB-1794212515921', 'Kai Ng', '018-55696', '160, Jalan Ketapang 1', '2026-11-09 08:21:56', '2026-11-09 08:56:50'),
(10, 2, '2026-11-09 22:57:59', 200.00, 'Completed', 'LA-BOOKHUB-1794236279509', 'Kai Ng', '018-55696', '160, Jalan Ketapang 1', '2026-11-09 14:57:59', '2026-11-09 14:58:31'),
(11, 1, '2026-11-09 23:03:28', 24.50, 'Completed', 'SH-BOOKHUB-1794236608169', 'sky', '018-55696', '160, Jalan Ketapang 1', '2026-11-09 15:03:28', '2026-11-14 00:50:17'),
(12, 2, '2026-11-09 23:03:29', 24.50, 'Conflict', 'LA-BOOKHUB-1794236608937', 'Kai Ng', '018-55696', '160, Jalan Ketapang 1', '2026-11-09 15:03:29', '2026-11-09 15:03:29'),
(13, 1, '2026-11-16 12:12:21', 100.00, 'Pending', 'SH-BOOKHUB-1794802341260', 'SHENG KAI NG', '0187715956', '149,jln ketapang', '2026-11-16 04:12:21', '2026-11-16 04:12:21'),
(14, 2, '2026-11-16 12:14:25', 24.50, 'Pending', 'LA-BOOKHUB-1794802465749', 'SHENG KAI NG', '0187715956', 'giwd', '2026-11-16 04:14:25', '2026-11-16 04:14:25'),
(15, 1, '2026-11-16 12:14:27', 24.50, 'Conflict', 'SH-BOOKHUB-1794802467597', 'sky', '0187715956', '1223,jjodbb', '2026-11-16 04:14:27', '2026-11-16 04:14:27'),
(16, 2, '2026-11-21 19:41:23', 122.00, 'Pending', 'LA-BOOKHUB-1795261283131', 'sky', '018-55696', 'gifiebfohpowd', '2026-11-21 11:41:23', '2026-11-21 11:41:23'),
(17, 2, '2026-11-21 19:43:41', 200.00, 'Pending', 'LA-BOOKHUB-1795261420890', 'sky', '018-55696', 'qsqsq', '2026-11-21 11:43:41', '2026-11-21 11:43:41'),
(18, 2, '2026-11-21 19:50:21', 19.90, 'Pending', 'LA-BOOKHUB-1795261821402', 'sky', '018-55696', 'qqq', '2026-11-21 11:50:21', '2026-11-21 11:50:21'),
(19, 1, '2026-11-21 19:51:03', 100.00, 'Pending', 'SH-BOOKHUB-1795261863434', 'sky', '018-55696', 'qqq', '2026-11-21 11:51:03', '2026-11-21 11:51:03');

-- --------------------------------------------------------

--
-- Table structure for table `stockmovements`
--

CREATE TABLE `stockmovements` (
  `movementID` bigint(20) NOT NULL,
  `ISBN` varchar(20) NOT NULL,
  `type` enum('in','out','correction','order') NOT NULL,
  `quantity` int(11) NOT NULL,
  `note` text DEFAULT NULL,
  `operator` varchar(100) DEFAULT 'Admin',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stockmovements`
--

INSERT INTO `stockmovements` (`movementID`, `ISBN`, `type`, `quantity`, `note`, `operator`, `createdAt`) VALUES
(1, '978-0-7432-7356-5', 'correction', -2, 'Damaged books removed', 'superadmin', '2026-10-16 08:44:09'),
(2, '978-0-452-28423-4', 'order', -1, 'Order LZ-8841 auto-deduct', 'Lazada Sync', '2026-10-16 07:44:09'),
(3, '978-0-06-112008-4', 'in', 50, 'Supplier shipment batch #402', 'Warehouse Staff', '2026-10-15 08:44:09'),
(4, '978-0-06-112008-4', 'order', -1, 'Order SHOPEE-DIRECT-TEST-002 auto-deduct', 'Shopee Sync', '2026-11-08 17:12:59'),
(5, '978-0-345-39180-3', 'order', -2, 'Order SH-BOOKHUB-1794210605878 auto-deduct', 'Shopee webhook', '2026-11-09 07:50:06'),
(6, '978-0-06-112008-4', 'order', -1, 'Order SH-BOOKHUB-1794210659534 auto-deduct', 'Shopee webhook', '2026-11-09 07:50:59'),
(7, '978-0-345-39180-3', 'order', -1, 'Order SH-BOOKHUB-1794210659534 auto-deduct', 'Shopee webhook', '2026-11-09 07:50:59'),
(8, '978-0-452-28423-4', 'order', -1, 'Order SH-BOOKHUB-1794210659534 auto-deduct', 'Shopee webhook', '2026-11-09 07:50:59'),
(9, '978-0-7432-7356-5', 'order', -1, 'Order SH-BOOKHUB-1794210659534 auto-deduct', 'Shopee webhook', '2026-11-09 07:50:59'),
(10, '978-0-06-112008-4', 'order', -2, 'Order SH-BOOKHUB-1794212032714 auto-deduct', 'Shopee webhook', '2026-11-09 08:13:52'),
(11, '9781408855652', 'in', 10, 'Initial stock', 'Admin2', '2026-11-09 08:20:57'),
(12, '978-0-06-112008-4', 'order', -4, 'Order SH-BOOKHUB-1794212515921 auto-deduct', 'Shopee webhook', '2026-11-09 08:21:56'),
(13, '9781408855634', 'in', 10, 'Initial stock', 'Admin2', '2026-11-09 08:49:13'),
(14, '9781408855634', 'order', -2, 'Order LA-BOOKHUB-1794236279509 auto-deduct', 'Lazada webhook', '2026-11-09 14:57:59'),
(15, '978-0-7432-7356-5', 'order', -1, 'Order SH-BOOKHUB-1794236608169 auto-deduct', 'Shopee webhook', '2026-11-09 15:03:28'),
(16, '978-0-06-112008-4', 'in', 20, 'add stock', 'Admin2', '2026-11-16 03:50:01'),
(17, '978-0-14-143951-8', 'in', 20, 'add stock', 'Admin2', '2026-11-16 03:50:21'),
(18, '978-0-7432-7356-5', 'in', 1, 'add stock', 'Admin2', '2026-11-16 03:50:33'),
(19, '9781408855634', 'in', 10, 'add stock', 'Admin2', '2026-11-16 04:09:21'),
(20, '9781408855634', 'order', -1, 'Order SH-BOOKHUB-1794802341260 auto-deduct', 'Shopee webhook', '2026-11-16 04:12:21'),
(21, '978-0-7432-7356-5', 'order', -1, 'Order LA-BOOKHUB-1794802465749 auto-deduct', 'Lazada webhook', '2026-11-16 04:14:26'),
(22, '978-0-345-39180-3', 'order', -1, 'Order LA-BOOKHUB-1795261283131 auto-deduct', 'Lazada webhook', '2026-11-21 11:41:23'),
(23, '9781408855634', 'order', -1, 'Order LA-BOOKHUB-1795261283131 auto-deduct', 'Lazada webhook', '2026-11-21 11:41:23'),
(24, '9781408855634', 'order', -2, 'Order LA-BOOKHUB-1795261420890 auto-deduct', 'Lazada webhook', '2026-11-21 11:43:41'),
(25, '978-0-06-112008-4', 'order', -1, 'Order LA-BOOKHUB-1795261821402 auto-deduct', 'Lazada webhook', '2026-11-21 11:50:21'),
(26, '9781408855634', 'order', -1, 'Order SH-BOOKHUB-1795261863434 auto-deduct', 'Shopee webhook', '2026-11-21 11:51:03');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `userID` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'Admin',
  `contactNo` varchar(30) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(150) NOT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`userID`, `username`, `role`, `contactNo`, `password`, `email`, `createdAt`) VALUES
(1, 'superadmin', 'Admin', '012-87654321', 'abc0000', 'superadmin@gmail.com\r\n', '2026-10-16 14:33:24'),
(2, 'Admin', 'Admin', NULL, 'Admin@123', 'test@gmail.com', '2026-10-28 10:43:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `apiconfiguration`
--
ALTER TABLE `apiconfiguration`
  ADD PRIMARY KEY (`configID`),
  ADD KEY `fk_config_user` (`userID`),
  ADD KEY `idx_config_platform` (`platformName`);

--
-- Indexes for table `book`
--
ALTER TABLE `book`
  ADD PRIMARY KEY (`ISBN`),
  ADD KEY `idx_book_title` (`title`),
  ADD KEY `idx_book_stock` (`stockQuantity`);

--
-- Indexes for table `conflictlogs`
--
ALTER TABLE `conflictlogs`
  ADD PRIMARY KEY (`logID`),
  ADD KEY `fk_conflict_user` (`userID`),
  ADD KEY `fk_conflict_config` (`configID`),
  ADD KEY `fk_conflict_book` (`ISBN`),
  ADD KEY `idx_conflict_status` (`status`),
  ADD KEY `idx_conflict_timestamp` (`timestamp`),
  ADD KEY `idx_conflict_order` (`orderID`);

--
-- Indexes for table `orderitems`
--
ALTER TABLE `orderitems`
  ADD PRIMARY KEY (`orderID`,`ISBN`),
  ADD KEY `idx_item_isbn` (`ISBN`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`orderID`),
  ADD UNIQUE KEY `uq_external_order` (`configID`,`externalOrderRef`),
  ADD KEY `idx_order_date` (`orderDate`),
  ADD KEY `idx_order_status` (`orderStatus`);

--
-- Indexes for table `stockmovements`
--
ALTER TABLE `stockmovements`
  ADD PRIMARY KEY (`movementID`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`userID`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `apiconfiguration`
--
ALTER TABLE `apiconfiguration`
  MODIFY `configID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `conflictlogs`
--
ALTER TABLE `conflictlogs`
  MODIFY `logID` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `orderID` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stockmovements`
--
ALTER TABLE `stockmovements`
  MODIFY `movementID` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `userID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `apiconfiguration`
--
ALTER TABLE `apiconfiguration`
  ADD CONSTRAINT `fk_config_user` FOREIGN KEY (`userID`) REFERENCES `users` (`userID`) ON UPDATE CASCADE;

--
-- Constraints for table `conflictlogs`
--
ALTER TABLE `conflictlogs`
  ADD CONSTRAINT `fk_conflict_book` FOREIGN KEY (`ISBN`) REFERENCES `book` (`ISBN`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_conflict_config` FOREIGN KEY (`configID`) REFERENCES `apiconfiguration` (`configID`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_conflict_order` FOREIGN KEY (`orderID`) REFERENCES `orders` (`orderID`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_conflict_user` FOREIGN KEY (`userID`) REFERENCES `users` (`userID`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `orderitems`
--
ALTER TABLE `orderitems`
  ADD CONSTRAINT `fk_item_book` FOREIGN KEY (`ISBN`) REFERENCES `book` (`ISBN`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_item_order` FOREIGN KEY (`orderID`) REFERENCES `orders` (`orderID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_order_config` FOREIGN KEY (`configID`) REFERENCES `apiconfiguration` (`configID`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
