-- Banking System Database Schema
-- Run: mysql -u root -p < db_schema.sql (default XAMPP root no pass)

CREATE DATABASE IF NOT EXISTS banking_system;
USE banking_system;

-- Customers table (5 columns)
CREATE TABLE customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT
);

-- Accounts table (5 columns)
CREATE TABLE accounts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT,
    account_number VARCHAR(20) UNIQUE NOT NULL,
    balance DECIMAL(15,2) DEFAULT 0.00,
    status ENUM('active', 'inactive') DEFAULT 'active',
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- Transactions table (5 columns)
CREATE TABLE transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    account_id INT,
    type ENUM('deposit', 'withdraw', 'transfer') NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
);

-- Loans table (5 columns)
CREATE TABLE loans (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT,
    amount DECIMAL(15,2) NOT NULL,
    interest_rate DECIMAL(5,2) NOT NULL,
    status ENUM('pending', 'approved', 'paid') DEFAULT 'pending',
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- Sample data for testing
INSERT INTO customers (name, email, phone, address) VALUES
('John Doe', 'john@example.com', '123-456-7890', '123 Main St'),
('Jane Smith', 'jane@example.com', '098-765-4321', '456 Oak Ave');

INSERT INTO accounts (customer_id, account_number, balance, status) VALUES
(1, 'ACC001', 1000.00, 'active'),
(2, 'ACC002', 2500.50, 'active');

INSERT INTO transactions (account_id, type, amount) VALUES
(1, 'deposit', 1000.00),
(2, 'withdraw', 500.00);

INSERT INTO loans (customer_id, amount, interest_rate, status) VALUES
(1, 5000.00, 5.50, 'approved'),
(2, 10000.00, 4.75, 'pending');
