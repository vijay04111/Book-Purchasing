-- Library Management System Database
-- Created: 2026-03-28

-- Create database
CREATE DATABASE IF NOT EXISTS library_management;
USE library_management;

-- Table: admins
CREATE TABLE IF NOT EXISTS admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table: books
CREATE TABLE IF NOT EXISTS books (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    quantity INT NOT NULL,
    image_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table: users
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(15),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table: issued_books
CREATE TABLE IF NOT EXISTS issued_books (
    id INT PRIMARY KEY AUTO_INCREMENT,
    book_id INT NOT NULL,
    user_id INT NOT NULL,
    issue_date DATE NOT NULL,
    return_date DATE,
    status ENUM('issued', 'returned') DEFAULT 'issued',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_book_id (book_id),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Insert sample admin
INSERT INTO admins (email, password, name) VALUES 
('admin@library.com', '$2y$10$YIjlrDflS3EqVfD80dHK8OPST9/PgBkqquzi.Ss7KIUgO2t0jKMse', 'Admin User');
-- Password: admin123

-- Insert sample books
INSERT INTO books (title, author, category, quantity, image_url) VALUES 
('To Kill a Mockingbird', 'Harper Lee', 'Fiction', 5, 'https://images.unsplash.com/photo-1507842217343-583f20270319?w=300&h=400&fit=crop'),
('The Great Gatsby', 'F. Scott Fitzgerald', 'Fiction', 3, 'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=300&h=400&fit=crop'),
('1984', 'George Orwell', 'Fiction', 4, 'https://images.unsplash.com/photo-1506880018603-83d5b814b5a6?w=300&h=400&fit=crop'),
('Pride and Prejudice', 'Jane Austen', 'Romance', 6, 'https://images.unsplash.com/photo-1505142468610-359e7d316be0?w=300&h=400&fit=crop'),
('The Catcher in the Rye', 'J.D. Salinger', 'Fiction', 2, 'https://images.unsplash.com/photo-1507842217343-583f20270319?w=300&h=400&fit=crop'),
('Atomic Habits', 'James Clear', 'Self-Help', 7, 'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=300&h=400&fit=crop'),
('Start with Why', 'Simon Sinek', 'Business', 4, 'https://images.unsplash.com/photo-1506880018603-83d5b814b5a6?w=300&h=400&fit=crop'),
('Sapiens', 'Yuval Noah Harari', 'History', 5, 'https://images.unsplash.com/photo-1507842624882-7f3a60e75b66?w=300&h=400&fit=crop'),
('The Lean Startup', 'Eric Ries', 'Business', 3, 'https://images.unsplash.com/photo-1507842217343-583f20270319?w=300&h=400&fit=crop'),
('Deep Work', 'Cal Newport', 'Self-Help', 4, 'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=300&h=400&fit=crop');

-- Insert sample users
INSERT INTO users (name, email, phone, address) VALUES 
('John Doe', 'john@example.com', '9876543210', '123 Main Street, City, Country'),
('Jane Smith', 'jane@example.com', '9876543211', '456 Oak Avenue, City, Country'),
('Bob Johnson', 'bob@example.com', '9876543212', '789 Pine Road, City, Country'),
('Alice Brown', 'alice@example.com', '9876543213', '321 Elm Street, City, Country'),
('Charlie Davis', 'charlie@example.com', '9876543214', '654 Maple Avenue, City, Country');

-- Insert sample issued books
INSERT INTO issued_books (book_id, user_id, issue_date, return_date, status) VALUES 
(1, 1, '2026-03-20', NULL, 'issued'),
(2, 2, '2026-03-15', '2026-03-25', 'returned'),
(3, 1, '2026-03-22', NULL, 'issued'),
(4, 3, '2026-03-18', NULL, 'issued'),
(5, 4, '2026-03-10', '2026-03-20', 'returned'),
(6, 2, '2026-03-25', NULL, 'issued');

-- Create indexes for better query performance
CREATE INDEX idx_admin_email ON admins(email);
CREATE INDEX idx_book_category ON books(category);
CREATE INDEX idx_user_email ON users(email);
CREATE INDEX idx_issued_books_status ON issued_books(status);

-- New table: purchases (book buying flow)
CREATE TABLE IF NOT EXISTS purchases (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
