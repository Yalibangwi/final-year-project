-- Fix for missing venue database elements
-- Run this script to add missing columns and tables

USE `fyp`;

-- Add is_hidden column to venue_bookings table
ALTER TABLE venue_bookings 
ADD COLUMN is_hidden BOOLEAN DEFAULT FALSE AFTER admin_notes;

-- Create venue_cleanup_settings table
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

-- Insert default cleanup settings for venue admin
INSERT INTO venue_cleanup_settings (admin_id, cleanup_days, cleanup_statuses, auto_cleanup) VALUES
(3, 14, '["completed", "cancelled", "declined"]', TRUE);

-- Create notifications table if it doesn't exist
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('printing', 'catering', 'venue', 'general') DEFAULT 'general',
    read_status ENUM('read', 'unread') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create indexes for better performance
CREATE INDEX idx_venue_bookings_is_hidden ON venue_bookings(is_hidden);
CREATE INDEX idx_venue_cleanup_settings_admin_id ON venue_cleanup_settings(admin_id);
CREATE INDEX idx_notifications_user_id ON notifications(user_id);
CREATE INDEX idx_notifications_read_status ON notifications(read_status);
