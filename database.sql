-- Database for E-ISMS Booking and Document Management System
CREATE DATABASE IF NOT EXISTS fyp;
USE fyp;

-- Users table (existing structure)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    role ENUM('student', 'staff', 'admin', 'superadmin', 'printingadmin', 'cateringadmin', 'venueadmin') NOT NULL,
    profile_image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Venues table
CREATE TABLE IF NOT EXISTS venues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    capacity INT NOT NULL,
    hourly_rate DECIMAL(10,2) NOT NULL,
    is_available BOOLEAN DEFAULT TRUE,
    is_maintenance BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Venue Bookings table
CREATE TABLE IF NOT EXISTS venue_bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    venue_id INT NOT NULL,
    event_name VARCHAR(255) NOT NULL,
    event_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    total_hours INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_screenshot VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'declined', 'cancelled') DEFAULT 'pending',
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE CASCADE
);

-- Printing Requests table
CREATE TABLE IF NOT EXISTS printing_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    document_name VARCHAR(255) NOT NULL,
    document_file VARCHAR(255) NOT NULL,
    description TEXT,
    copies INT DEFAULT 1,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_screenshot VARCHAR(255) NOT NULL,
    status ENUM('pending', 'in_progress', 'completed', 'declined', 'cancelled') DEFAULT 'pending',
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Catering Requests table
CREATE TABLE IF NOT EXISTS catering_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    event_name VARCHAR(255) NOT NULL,
    event_date DATE NOT NULL,
    event_time TIME NOT NULL,
    number_of_people INT NOT NULL,
    menu_preferences TEXT,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_screenshot VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'declined', 'cancelled') DEFAULT 'pending',
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert sample venues
INSERT INTO venues (name, description, capacity, hourly_rate) VALUES
('Conference Room A', 'Large conference room with projector and audio system', 50, 25.00),
('Conference Room B', 'Medium conference room with whiteboard', 30, 20.00),
('Seminar Hall', 'Large hall for seminars and presentations', 100, 35.00),
('Computer Lab', 'Computer lab with 25 workstations', 25, 15.00),
('Meeting Room 1', 'Small meeting room for 10 people', 10, 12.00),
('Meeting Room 2', 'Medium meeting room for 15 people', 15, 18.00);

-- Insert sample users (password: 123456)
INSERT INTO users (email, password, full_name, role) VALUES
('student@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Student', 'student'),
('staff@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Staff', 'staff'),
('admin@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 'admin'),
('printing@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Printing Admin', 'printingadmin'),
('catering@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Catering Admin', 'cateringadmin'),
('venue@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Venue Admin', 'venueadmin');
