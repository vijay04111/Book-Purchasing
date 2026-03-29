<?php
/**
 * Database Configuration File
 * Library Management System
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_management');

// Create connection using MySQLi
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8");

// Ensure purchases table exists (for buy history flow)
$createPurchasesTable = "CREATE TABLE IF NOT EXISTS purchases (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    book_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    total_price DECIMAL(10,2) NOT NULL,
    payment_method ENUM('credit_card','debit_card','upi','net_banking','cod') NOT NULL DEFAULT 'upi',
    payment_status ENUM('pending','completed','failed') NOT NULL DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    INDEX idx_purchases_admin_id (admin_id),
    INDEX idx_purchases_book_id (book_id),
    INDEX idx_purchases_payment_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8";

if (!$conn->query($createPurchasesTable)) {
    error_log('Error creating purchases table: ' . $conn->error);
}

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
