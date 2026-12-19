-- Add Messages table for chat functionality
-- Run this script if you already have an existing database

USE `fyp`;

-- Create Messages table
CREATE TABLE IF NOT EXISTS messages (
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

-- Insert some sample messages for testing
INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES
(1, 2, 'Venue Booking Discussion', 'Hi, I need to discuss the venue booking for next week\'s event. Can we schedule a meeting?'),
(2, 1, 'Printing Request Status', 'Your document has been printed and is ready for collection at the main office.'),
(3, 1, 'Catering Request Update', 'Your catering request for the department meeting has been confirmed.'),
(1, 3, 'Meeting Schedule', 'Let\'s meet tomorrow at 2 PM to discuss the upcoming event details.');

-- Update user_type column if it doesn't exist (for compatibility)
ALTER TABLE users ADD COLUMN IF NOT EXISTS user_type ENUM('student', 'staff', 'printing_admin', 'catering_admin', 'venue_admin', 'super_admin') DEFAULT 'staff';

-- Update existing role values to match user_type format
UPDATE users SET user_type = 'printing_admin' WHERE role = 'printingadmin';
UPDATE users SET user_type = 'catering_admin' WHERE role = 'cateringadmin';
UPDATE users SET user_type = 'venue_admin' WHERE role = 'venueadmin';
UPDATE users SET user_type = 'super_admin' WHERE role = 'superadmin';
UPDATE users SET user_type = 'staff' WHERE role = 'staff';
UPDATE users SET user_type = 'student' WHERE role = 'student';

-- Create online status table
CREATE TABLE IF NOT EXISTS user_online_status (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    is_online BOOLEAN DEFAULT FALSE,
    last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert online status for existing users (all offline initially)
INSERT IGNORE INTO user_online_status (user_id, is_online) 
SELECT id, FALSE FROM users;
