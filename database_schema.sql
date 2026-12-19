-- E-ISMS Database Recreation Script
-- Database: fyp

-- Drop existing database if it exists
DROP DATABASE IF EXISTS `fyp`;

-- Create new database
CREATE DATABASE `fyp` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Use the new database
USE `fyp`;

-- Drop existing tables if they exist
DROP TABLE IF EXISTS venue_bookings;
DROP TABLE IF EXISTS printing_requests;
DROP TABLE IF EXISTS catering_requests;
DROP TABLE IF EXISTS venues;
DROP TABLE IF EXISTS users;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'staff', 'printingadmin', 'cateringadmin', 'venueadmin', 'superadmin') NOT NULL,
    profile_image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Venues table
CREATE TABLE venues (
    id INT PRIMARY KEY AUTO_INCREMENT,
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
CREATE TABLE venue_bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    venue_id INT NOT NULL,
    user_id INT NOT NULL,
    event_name VARCHAR(255) NOT NULL,
    reason TEXT,
    event_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    total_hours INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_screenshot VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'declined', 'cancelled') DEFAULT 'pending',
    admin_notes TEXT,
    is_hidden BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Printing Requests table
CREATE TABLE printing_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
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
CREATE TABLE catering_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    event_name VARCHAR(255) NOT NULL,
    event_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    number_of_guests INT NOT NULL,
    menu_type VARCHAR(100) NOT NULL,
    special_requirements TEXT,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_screenshot VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'in_progress', 'completed', 'declined', 'cancelled') DEFAULT 'pending',
    admin_notes TEXT,
    is_hidden BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Catering Menu table
CREATE TABLE catering_menu (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    category VARCHAR(100) NOT NULL,
    dietary_info VARCHAR(255),
    is_available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Catering Packages table
CREATE TABLE catering_packages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price_per_person DECIMAL(10,2) NOT NULL,
    min_guests INT NOT NULL,
    max_guests INT NOT NULL,
    includes TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Catering Rules table
CREATE TABLE catering_rules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    rule_type VARCHAR(100) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Catering Settings table
CREATE TABLE catering_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    min_notice_hours INT NOT NULL DEFAULT 24,
    max_guests INT NOT NULL DEFAULT 200,
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    service_charge DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Messages table for chat functionality
CREATE TABLE messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert sample venues
INSERT INTO venues (name, description, capacity, hourly_rate) VALUES
('Conference Room A', 'Large conference room with projector and audio system', 50, 25.00),
('Conference Room B', 'Medium conference room with whiteboard', 30, 20.00),
('Seminar Hall', 'Large hall for seminars and presentations', 100, 35.00),
('Computer Lab', 'Computer lab with 25 workstations', 25, 15.00),
('Meeting Room 1', 'Small meeting room for 10 people', 10, 12.00),
('Meeting Room 2', 'Medium meeting room for 15 people', 15, 18.00);

-- Insert sample users (password: 123456 for all users)
INSERT INTO users (full_name, email, password, role) VALUES
-- Admin users
('Printing Admin', 'padmin@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'printingadmin'),
('Catering Admin', 'cadmin@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cateringadmin'),
('Venue Admin', 'vadmin@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'venueadmin'),
('Super Admin', 'sadmin@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin'),

-- Staff users
('John Smith', 'jsmith@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff'),
('Mary Johnson', 'mjohnson@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff'),
('Robert Brown', 'rbrown@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff'),
('Sarah Wilson', 'swilson@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff'),
('Michael Davis', 'mdavis@dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff'),

-- Student users
('Micah Yalibangwi', '210535@student.dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('Terence Ulani', '210533@student.dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('Hosea Gilnig', '210521@student.dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('Luther Stewart', '211625@student.dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('Nehemiah Nembeli', '210809@student.dwu.ac.pg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student');

-- User Online Status table for chat functionality
CREATE TABLE user_online_status (
    user_id INT PRIMARY KEY,
    is_online BOOLEAN DEFAULT FALSE,
    last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert sample messages for testing
INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES
(1, 5, 'Welcome Message', 'Welcome to the E-ISMS system!'),
(2, 5, 'System Update', 'Your account has been successfully activated.'),
(3, 5, 'Notification Test', 'This is a test message to verify the messaging system.');

-- Insert sample catering menu items
INSERT INTO catering_menu (name, description, price, category, dietary_info) VALUES
('Grilled Chicken Breast', 'Fresh grilled chicken breast with herbs and spices', 15.00, 'Main Course', 'High Protein'),
('Vegetable Stir Fry', 'Mixed vegetables in light soy sauce', 12.00, 'Main Course', 'Vegetarian, Vegan'),
('Caesar Salad', 'Fresh lettuce with Caesar dressing and croutons', 8.50, 'Appetizers', 'Vegetarian'),
('Chocolate Cake', 'Rich chocolate cake with chocolate frosting', 6.00, 'Desserts', 'Vegetarian'),
('Fruit Punch', 'Refreshing fruit punch with tropical flavors', 4.00, 'Beverages', 'Vegan'),
('Beef Stir Fry', 'Tender beef strips with vegetables', 18.00, 'Main Course', 'High Protein'),
('Fish and Chips', 'Crispy battered fish with golden fries', 16.00, 'Main Course', 'Contains Fish'),
('Pasta Carbonara', 'Creamy pasta with bacon and cheese', 14.00, 'Main Course', 'Vegetarian'),
('Chicken Soup', 'Hearty chicken soup with vegetables', 10.00, 'Appetizers', 'High Protein'),
('Ice Cream Sundae', 'Vanilla ice cream with chocolate sauce', 7.00, 'Desserts', 'Vegetarian');

-- Insert sample catering packages
INSERT INTO catering_packages (name, description, price_per_person, min_guests, max_guests, includes) VALUES
('Basic Buffet Package', 'Simple buffet with main dishes and sides', 25.00, 10, 50, 'Main course, side dishes, beverages, basic setup'),
('Premium Buffet Package', 'Premium buffet with appetizers and desserts', 35.00, 15, 100, 'Appetizers, main course, side dishes, desserts, beverages, professional setup'),
('Corporate Lunch Package', 'Professional lunch service for corporate events', 30.00, 20, 200, 'Main course, side dishes, beverages, professional service, cleanup'),
('Wedding Reception Package', 'Elegant wedding reception catering', 45.00, 50, 300, 'Appetizers, main course, side dishes, desserts, beverages, professional service, decoration, cleanup'),
('Student Event Package', 'Affordable catering for student events', 20.00, 25, 150, 'Main course, side dishes, beverages, basic setup');

-- Insert sample catering rules
INSERT INTO catering_rules (title, description, rule_type, is_active) VALUES
('Minimum Order Notice', 'All catering orders must be placed at least 24 hours in advance', 'Ordering', TRUE),
('Payment Policy', 'Full payment is required before service delivery', 'Payment', TRUE),
('Cancellation Policy', 'Cancellations must be made 48 hours before the event for full refund', 'Cancellation', TRUE),
('Delivery Service', 'Delivery is available within campus for orders over K100', 'Delivery', TRUE),
('Food Safety Standards', 'All food is prepared following strict food safety guidelines', 'Food Safety', TRUE),
('Special Dietary Requirements', 'Please inform us of any special dietary requirements at least 72 hours in advance', 'Ordering', TRUE);

-- Insert default catering settings
INSERT INTO catering_settings (min_notice_hours, max_guests, delivery_fee, service_charge) VALUES
(24, 200, 0.00, 10.00);

-- Add online status for some users
INSERT INTO user_online_status (user_id, is_online) VALUES
(1, TRUE),
(2, FALSE),
(3, TRUE),
(5, TRUE);

-- Create indexes for better performance
CREATE INDEX idx_venue_bookings_date ON venue_bookings(event_date);
CREATE INDEX idx_venue_bookings_venue_id ON venue_bookings(venue_id);
CREATE INDEX idx_venue_bookings_user_id ON venue_bookings(user_id);
CREATE INDEX idx_venue_bookings_is_hidden ON venue_bookings(is_hidden);
CREATE INDEX idx_printing_requests_user_id ON printing_requests(user_id);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_messages_sender_id ON messages(sender_id);
CREATE INDEX idx_messages_receiver_id ON messages(receiver_id);
CREATE INDEX idx_messages_created_at ON messages(created_at);

-- Venue Cleanup Settings table
CREATE TABLE venue_cleanup_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    cleanup_days INT NOT NULL DEFAULT 14,
    cleanup_statuses JSON NOT NULL,
    auto_cleanup BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Notifications table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('printing', 'catering', 'venue', 'general') DEFAULT 'general',
    read_status ENUM('read', 'unread') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert default cleanup settings for venue admin
INSERT INTO venue_cleanup_settings (admin_id, cleanup_days, cleanup_statuses, auto_cleanup) VALUES
(3, 14, '["completed", "cancelled", "declined"]', TRUE);

-- Create additional indexes for new tables
CREATE INDEX idx_venue_cleanup_settings_admin_id ON venue_cleanup_settings(admin_id);
CREATE INDEX idx_notifications_user_id ON notifications(user_id);
CREATE INDEX idx_notifications_read_status ON notifications(read_status);

-- Create indexes for catering tables
CREATE INDEX idx_catering_requests_user_id ON catering_requests(user_id);
CREATE INDEX idx_catering_requests_event_date ON catering_requests(event_date);
CREATE INDEX idx_catering_requests_status ON catering_requests(status);
CREATE INDEX idx_catering_requests_is_hidden ON catering_requests(is_hidden);
CREATE INDEX idx_catering_menu_category ON catering_menu(category);
CREATE INDEX idx_catering_menu_is_available ON catering_menu(is_available);
CREATE INDEX idx_catering_packages_price ON catering_packages(price_per_person);
CREATE INDEX idx_catering_packages_is_active ON catering_packages(is_active);
CREATE INDEX idx_catering_rules_rule_type ON catering_rules(rule_type);
CREATE INDEX idx_catering_rules_is_active ON catering_rules(is_active); 