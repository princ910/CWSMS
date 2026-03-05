-- Carwash Management System (CWSMS) - MySQL/MariaDB Version
-- Database Setup Script - WITH DRIVER NAME AND PLATE NUMBER

-- Create Database
CREATE DATABASE IF NOT EXISTS CarwashDB_PHP DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE CarwashDB_PHP;

-- Drop existing tables if they exist
DROP TABLE IF EXISTS Payments;
DROP TABLE IF EXISTS Bookings;
DROP TABLE IF EXISTS Inventory;
DROP TABLE IF EXISTS Services;
DROP TABLE IF EXISTS Customers;
DROP TABLE IF EXISTS Schedule;
DROP TABLE IF EXISTS Users;

-- 1. Users/Admin Table (for login)
CREATE TABLE Users (
    UserID INT PRIMARY KEY AUTO_INCREMENT,
    Username VARCHAR(100) UNIQUE NOT NULL,
    Email VARCHAR(100) UNIQUE NOT NULL,
    Password VARCHAR(255) NOT NULL,
    FullName VARCHAR(100),
    Role VARCHAR(50) DEFAULT 'staff',
    Status VARCHAR(20) DEFAULT 'Active',
    CreatedDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    LastLogin TIMESTAMP NULL,
    INDEX idx_username (Username),
    INDEX idx_status (Status)
);

-- 2. Customers Table
CREATE TABLE Customers (
    CustomerID INT PRIMARY KEY AUTO_INCREMENT,
    FirstName VARCHAR(50) NOT NULL,
    LastName VARCHAR(50) NOT NULL,
    Email VARCHAR(100) UNIQUE NOT NULL,
    Phone VARCHAR(15) NOT NULL,
    Address VARCHAR(200),
    City VARCHAR(50),
    State VARCHAR(50),
    ZipCode VARCHAR(20),
    RegistrationDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Status VARCHAR(20) DEFAULT 'Active',
    INDEX idx_email (Email),
    INDEX idx_status (Status)
);

-- 3. Services Table
CREATE TABLE Services (
    ServiceID INT PRIMARY KEY AUTO_INCREMENT,
    ServiceName VARCHAR(100) NOT NULL,
    Description VARCHAR(500),
    BasePrice DECIMAL(10,2) NOT NULL,
    DurationMinutes INT NOT NULL,
    Status VARCHAR(20) DEFAULT 'Active',
    INDEX idx_status (Status),
    INDEX idx_price (BasePrice)
);

-- 4. Bookings Table - UPDATED WITH DRIVER NAME AND PLATE NUMBER
CREATE TABLE Bookings (
    BookingID INT PRIMARY KEY AUTO_INCREMENT,
    CustomerID INT NOT NULL,
    ServiceID INT NOT NULL,
    BookingDate DATETIME NOT NULL,
    DriverName VARCHAR(100),
    PlateNumber VARCHAR(20),
    Status VARCHAR(20) DEFAULT 'Pending',
    PaymentStatus VARCHAR(20) DEFAULT 'Unpaid',
    TotalAmount DECIMAL(10,2) NOT NULL,
    Notes VARCHAR(500),
    CreatedDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (CustomerID) REFERENCES Customers(CustomerID) ON DELETE CASCADE,
    FOREIGN KEY (ServiceID) REFERENCES Services(ServiceID) ON DELETE CASCADE,
    INDEX idx_booking_date (BookingDate),
    INDEX idx_status (Status),
    INDEX idx_payment_status (PaymentStatus),
    INDEX idx_customer (CustomerID),
    INDEX idx_plate_number (PlateNumber)
);

-- 5. Inventory Table
CREATE TABLE Inventory (
    InventoryID INT PRIMARY KEY AUTO_INCREMENT,
    ItemName VARCHAR(100) NOT NULL,
    ItemDescription VARCHAR(500),
    Quantity INT NOT NULL,
    Unit VARCHAR(50),
    ReorderLevel INT,
    Price DECIMAL(10,2) NOT NULL,
    LastRestockDate TIMESTAMP NULL,
    Status VARCHAR(20) DEFAULT 'Active',
    INDEX idx_item_name (ItemName),
    INDEX idx_status (Status),
    INDEX idx_quantity (Quantity)
);

-- 6. Payments Table
CREATE TABLE Payments (
    PaymentID INT PRIMARY KEY AUTO_INCREMENT,
    BookingID INT NOT NULL,
    Amount DECIMAL(10,2) NOT NULL,
    PaymentMethod VARCHAR(50),
    PaymentDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    TransactionID VARCHAR(100),
    Status VARCHAR(20) DEFAULT 'Completed',
    FOREIGN KEY (BookingID) REFERENCES Bookings(BookingID) ON DELETE CASCADE,
    INDEX idx_booking (BookingID),
    INDEX idx_payment_date (PaymentDate),
    INDEX idx_status (Status)
);

-- 7. Schedule Table
CREATE TABLE Schedule (
    ScheduleID INT PRIMARY KEY AUTO_INCREMENT,
    DayOfWeek VARCHAR(10) NOT NULL UNIQUE,
    OpeningTime TIME NOT NULL,
    ClosingTime TIME NOT NULL,
    IsHoliday TINYINT DEFAULT 0,
    Status VARCHAR(20) DEFAULT 'Active'
);

-- INSERT USERS WITH SIMPLE PASSWORDS
INSERT INTO Users (Username, Email, Password, FullName, Role, Status) 
VALUES 
('admin', 'admin@carwash.com', 'admin123', 'Administrator', 'admin', 'Active'),
('manager', 'manager@carwash.com', 'manager123', 'Manager User', 'manager', 'Active');

-- INSERT SAMPLE SERVICES WITH RWANDAN FRANCS (RWF)
INSERT INTO Services (ServiceName, Description, BasePrice, DurationMinutes) VALUES
('Basic Wash', 'Exterior hand wash', 10000, 30),
('Premium Wash', 'Full exterior and interior wash', 20000, 60),
('Deluxe Package', 'Complete detailing with wax', 50000, 120),
('Interior Hand Wash', 'Interior cleaning only', 15000, 45),
('Exterior and Interior Hand Wash', 'Complete exterior and interior hand wash', 35000, 90);

-- INSERT SAMPLE SCHEDULE
INSERT INTO Schedule (DayOfWeek, OpeningTime, ClosingTime, IsHoliday) VALUES
('Monday', '08:00:00', '18:00:00', 0),
('Tuesday', '08:00:00', '18:00:00', 0),
('Wednesday', '08:00:00', '18:00:00', 0),
('Thursday', '08:00:00', '18:00:00', 0),
('Friday', '08:00:00', '20:00:00', 0),
('Saturday', '09:00:00', '19:00:00', 0),
('Sunday', '10:00:00', '17:00:00', 0);

-- INSERT SAMPLE INVENTORY
INSERT INTO Inventory (ItemName, ItemDescription, Quantity, Unit, ReorderLevel, Price, Status) VALUES
('Car Shampoo', 'Professional grade car wash soap', 50, 'Bottles', 10, 8000, 'Active'),
('Microfiber Towels', 'Premium microfiber drying towels', 100, 'Pieces', 20, 5000, 'Active'),
('Wax Polish', 'High-quality car wax', 30, 'Bottles', 5, 12000, 'Active'),
('Interior Cleaner', 'Dashboard and interior cleaner', 40, 'Bottles', 8, 6000, 'Active'),
('Tire Shine', 'Professional tire shine product', 35, 'Bottles', 7, 4000, 'Active');

-- INSERT SAMPLE CUSTOMERS
INSERT INTO Customers (FirstName, LastName, Email, Phone, Address, City, State, ZipCode) VALUES
('Jean', 'Ndagijimana', 'jean@email.com', '0788123456', '123 Main St', 'Kigali', 'Kigali', '1000'),
('Marie', 'Habimana', 'marie@email.com', '0788234567', '456 Oak Ave', 'Kigali', 'Kigali', '1001'),
('Pierre', 'Mukamusoni', 'pierre@email.com', '0788345678', '789 Pine Rd', 'Kigali', 'Kigali', '1002');

-- INSERT SAMPLE BOOKINGS WITH DRIVER NAME AND PLATE NUMBER
INSERT INTO Bookings (CustomerID, ServiceID, BookingDate, DriverName, PlateNumber, Status, PaymentStatus, TotalAmount) VALUES
(1, 1, '2026-03-10 10:00:00', 'Jean Claude', 'RAJ 123 A', 'Completed', 'Paid', 10000),
(2, 2, '2026-03-11 14:00:00', 'Marie Jeanne', 'RAJ 456 B', 'Pending', 'Unpaid', 20000),
(3, 3, '2026-03-12 09:00:00', 'Pierre Paul', 'RAJ 789 C', 'Completed', 'Paid', 50000);

SELECT 'Database setup completed successfully!' AS Message;
