-- Venue Cleanup System Database Setup
-- Run this script to add the necessary tables and columns

-- Add cleanup-related columns to venue_bookings table
ALTER TABLE venue_bookings 
ADD COLUMN is_hidden TINYINT(1) DEFAULT 0 COMMENT 'Whether the record is hidden from dashboard',
ADD COLUMN hidden_at DATETIME NULL COMMENT 'When the record was hidden',
ADD COLUMN hidden_by INT NULL COMMENT 'Admin ID who hid the record',
ADD INDEX idx_is_hidden (is_hidden),
ADD INDEX idx_hidden_at (hidden_at);

-- Create venue_cleanup_settings table
CREATE TABLE IF NOT EXISTS venue_cleanup_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL COMMENT 'Admin who created these settings',
    cleanup_days INT NOT NULL DEFAULT 14 COMMENT 'Days after which records are hidden',
    cleanup_statuses JSON NOT NULL COMMENT 'JSON array of statuses to cleanup',
    auto_cleanup TINYINT(1) DEFAULT 0 COMMENT 'Whether automatic cleanup is enabled',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_admin_settings (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create venue_cleanup_logs table
CREATE TABLE IF NOT EXISTS venue_cleanup_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL COMMENT 'Admin who performed the cleanup',
    cleanup_days INT NOT NULL COMMENT 'Days setting used for cleanup',
    cleanup_statuses JSON NOT NULL COMMENT 'Statuses that were cleaned up',
    records_hidden INT NOT NULL DEFAULT 0 COMMENT 'Number of records hidden',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create venue_booking_logs table for tracking hide/restore actions
CREATE TABLE IF NOT EXISTS venue_booking_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL COMMENT 'ID of the venue booking',
    action VARCHAR(50) NOT NULL COMMENT 'Action performed (hidden, restored, etc.)',
    admin_id INT NOT NULL COMMENT 'Admin who performed the action',
    details TEXT NULL COMMENT 'Additional details about the action',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES venue_bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_booking_id (booking_id),
    INDEX idx_action (action),
    INDEX idx_admin_id (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default cleanup settings for existing venue admins
INSERT INTO venue_cleanup_settings (admin_id, cleanup_days, cleanup_statuses, auto_cleanup)
SELECT DISTINCT u.id, 14, '["completed", "declined", "cancelled"]', 0
FROM users u 
WHERE u.role = 'venueadmin' 
AND NOT EXISTS (
    SELECT 1 FROM venue_cleanup_settings vcs WHERE vcs.admin_id = u.id
);

-- Update existing records to ensure they are visible
UPDATE venue_bookings SET is_hidden = 0 WHERE is_hidden IS NULL;

-- Add comments to existing columns for clarity
ALTER TABLE venue_bookings 
MODIFY COLUMN status ENUM('pending', 'approved', 'completed', 'declined', 'cancelled') NOT NULL DEFAULT 'pending' 
COMMENT 'Current status of the booking request';

-- Create a view for easy access to visible bookings
CREATE OR REPLACE VIEW venue_bookings_visible AS
SELECT vb.*, u.full_name as user_name, u.email as user_email, v.name as venue_name
FROM venue_bookings vb
JOIN users u ON vb.user_id = u.id
JOIN venues v ON vb.venue_id = v.id
WHERE vb.is_hidden = 0;

-- Create a view for hidden bookings
CREATE OR REPLACE VIEW venue_bookings_hidden AS
SELECT vb.*, u.full_name as user_name, u.email as user_email, v.name as venue_name
FROM venue_bookings vb
JOIN users u ON vb.user_id = u.id
JOIN venues v ON vb.venue_id = v.id
WHERE vb.is_hidden = 1;
