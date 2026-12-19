-- Update existing database with new tables for notification and messaging system
-- This script adds missing tables without dropping the existing database

USE `fyp`;

-- Create notifications table to track read status
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type ENUM('printing', 'catering', 'venue') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create user_online_status table if it doesn't exist
CREATE TABLE IF NOT EXISTS user_online_status (
    user_id INT PRIMARY KEY,
    is_online BOOLEAN DEFAULT FALSE,
    last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert sample messages for testing (only if they don't exist)
INSERT IGNORE INTO messages (sender_id, receiver_id, subject, message) VALUES
(1, 5, 'Welcome Message', 'Welcome to the E-ISMS system!'),
(2, 5, 'System Update', 'Your account has been successfully activated.'),
(3, 5, 'Notification Test', 'This is a test message to verify the messaging system.');

-- Add online status for some users (only if they don't exist)
INSERT IGNORE INTO user_online_status (user_id, is_online) VALUES
(1, TRUE),
(2, FALSE),
(3, TRUE),
(5, TRUE);

-- Create indexes for better performance (only if they don't exist)
CREATE INDEX IF NOT EXISTS idx_messages_sender_id ON messages(sender_id);
CREATE INDEX IF NOT EXISTS idx_messages_receiver_id ON messages(receiver_id);
CREATE INDEX IF NOT EXISTS idx_messages_created_at ON messages(created_at);
CREATE INDEX IF NOT EXISTS idx_notifications_user_id ON notifications(user_id);
CREATE INDEX IF NOT EXISTS idx_notifications_is_read ON notifications(is_read);
CREATE INDEX IF NOT EXISTS idx_notifications_created_at ON notifications(created_at);

-- Add a sample catering request for John Smith if it doesn't exist
INSERT IGNORE INTO catering_requests (user_id, event_name, event_date, event_time, number_of_people, menu_preferences, total_amount, payment_screenshot, status, admin_notes) VALUES
(5, 'Lunch', '2025-08-19', '12:30:00', 5, 'Hamburger, Coke', 75.00, 'sample_payment.png', 'approved', 'Ready');

-- Update the catering request to have a recent update time
UPDATE catering_requests 
SET updated_at = NOW() 
WHERE user_id = 5 AND event_name = 'Lunch' AND status = 'approved';

-- Insert a notification for John Smith's approved catering request
INSERT IGNORE INTO notifications (user_id, type, title, message) VALUES
(5, 'catering', 'Catering Request Update', 'Your catering request for "Lunch" has been approved');
