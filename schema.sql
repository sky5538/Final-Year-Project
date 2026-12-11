-- BookHub live-data schema reference.
-- The running application connects to the existing `bookhub` database.
-- This file contains no INSERT statements or demo records.
-- Do not import it over a populated database; use it only to provision a new empty instance.

CREATE DATABASE IF NOT EXISTS bookhub CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE bookhub;

CREATE TABLE IF NOT EXISTS users (
    userID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    role VARCHAR(30) NOT NULL DEFAULT 'Admin',
    contactNo VARCHAR(30) NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS book (
    ISBN VARCHAR(20) NOT NULL PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(150) NOT NULL,
    publisher VARCHAR(150) NULL,
    price DECIMAL(10,2) NOT NULL,
    stockQuantity INT NOT NULL DEFAULT 0,
    lowStock INT NOT NULL DEFAULT 5,
    isActive TINYINT(1) NOT NULL DEFAULT 1,
    photo VARCHAR(500) NULL,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_book_title (title),
    KEY idx_book_stock (stockQuantity),
    CONSTRAINT chk_book_price CHECK (price >= 0),
    CONSTRAINT chk_book_stock CHECK (stockQuantity >= 0),
    CONSTRAINT chk_book_lowstock CHECK (lowStock >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS apiconfiguration (
    configID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userID INT NOT NULL,
    platformName VARCHAR(50) NOT NULL,
    webhookURL VARCHAR(500) NULL,
    apiKey VARCHAR(500) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Inactive',
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_config_user (userID), KEY idx_config_platform (platformName),
    CONSTRAINT fk_config_user FOREIGN KEY (userID) REFERENCES users(userID) ON UPDATE CASCADE,
    CONSTRAINT chk_config_status CHECK (status IN ('Active','Inactive','Error'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS orders (
    orderID BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    configID INT NOT NULL,
    orderDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    totalAmount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    orderStatus VARCHAR(30) NOT NULL DEFAULT 'Pending',
    externalOrderRef VARCHAR(150) NOT NULL,
    customerName VARCHAR(150) NULL,
    contactNo VARCHAR(30) NULL,
    shippingAddress TEXT NULL,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_external_order (configID, externalOrderRef),
    KEY idx_order_date (orderDate), KEY idx_order_status (orderStatus),
    CONSTRAINT fk_order_config FOREIGN KEY (configID) REFERENCES apiconfiguration(configID) ON UPDATE CASCADE,
    CONSTRAINT chk_order_amount CHECK (totalAmount >= 0),
    CONSTRAINT chk_order_status CHECK (orderStatus IN ('Pending','Processing','Completed','Cancelled','Conflict'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS orderitems (
    orderID BIGINT NOT NULL,
    ISBN VARCHAR(20) NOT NULL,
    quantity INT NOT NULL,
    unitPrice DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(12,2) GENERATED ALWAYS AS (quantity * unitPrice) STORED,
    PRIMARY KEY (orderID, ISBN), KEY idx_item_isbn (ISBN),
    CONSTRAINT fk_item_book FOREIGN KEY (ISBN) REFERENCES book(ISBN) ON UPDATE CASCADE,
    CONSTRAINT fk_item_order FOREIGN KEY (orderID) REFERENCES orders(orderID) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_item_quantity CHECK (quantity > 0),
    CONSTRAINT chk_item_price CHECK (unitPrice >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS stockmovements (
    movementID BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ISBN VARCHAR(20) NOT NULL,
    type ENUM('in','out','correction','order') NOT NULL,
    quantity INT NOT NULL,
    note TEXT NULL,
    operator VARCHAR(100) DEFAULT 'Admin',
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_movement_isbn (ISBN), KEY idx_movement_date (createdAt),
    CONSTRAINT fk_movement_book FOREIGN KEY (ISBN) REFERENCES book(ISBN) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS conflictlogs (
    logID BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    timestamp TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    userID INT NULL, configID INT NULL, orderID BIGINT NULL, ISBN VARCHAR(20) NULL,
    conflictType VARCHAR(50) NOT NULL, description TEXT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Open', resolutionNotes TEXT NULL, resolvedAt DATETIME NULL,
    KEY idx_conflict_user (userID), KEY idx_conflict_config (configID), KEY idx_conflict_book (ISBN),
    KEY idx_conflict_status (status), KEY idx_conflict_timestamp (timestamp), KEY idx_conflict_order (orderID),
    CONSTRAINT fk_conflict_book FOREIGN KEY (ISBN) REFERENCES book(ISBN) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_conflict_config FOREIGN KEY (configID) REFERENCES apiconfiguration(configID) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_conflict_order FOREIGN KEY (orderID) REFERENCES orders(orderID) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_conflict_user FOREIGN KEY (userID) REFERENCES users(userID) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_conflict_status CHECK (status IN ('Open','Investigating','Resolved','Dismissed'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
