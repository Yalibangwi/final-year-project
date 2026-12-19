<?php
// Database Fix Script for Venue Management System
// This script will add missing columns and tables

require_once 'db.php';

echo "<h2>Database Fix Script</h2>";
echo "<p>Running database fixes...</p>";

try {
    // Check if venue_bookings table has is_hidden column
    $checkColumn = $pdo->query("SHOW COLUMNS FROM venue_bookings LIKE 'is_hidden'");
    if ($checkColumn->rowCount() == 0) {
        echo "<p>Adding is_hidden column to venue_bookings table...</p>";
        $pdo->exec("ALTER TABLE venue_bookings ADD COLUMN is_hidden BOOLEAN DEFAULT FALSE AFTER admin_notes");
        echo "<p>✓ is_hidden column added successfully</p>";
    } else {
        echo "<p>✓ is_hidden column already exists</p>";
    }
    
    // Check if venue_cleanup_settings table exists
    $checkTable = $pdo->query("SHOW TABLES LIKE 'venue_cleanup_settings'");
    if ($checkTable->rowCount() == 0) {
        echo "<p>Creating venue_cleanup_settings table...</p>";
        $pdo->exec("
            CREATE TABLE venue_cleanup_settings (
                id INT PRIMARY KEY AUTO_INCREMENT,
                admin_id INT NOT NULL,
                cleanup_days INT NOT NULL DEFAULT 14,
                cleanup_statuses JSON NOT NULL,
                auto_cleanup BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ");
        echo "<p>✓ venue_cleanup_settings table created successfully</p>";
        
        // Insert default cleanup settings for venue admin
        $stmt = $pdo->prepare("INSERT INTO venue_cleanup_settings (admin_id, cleanup_days, cleanup_statuses, auto_cleanup) VALUES (?, ?, ?, ?)");
        $stmt->execute([3, 14, '["completed", "cancelled", "declined"]', 1]);
        echo "<p>✓ Default cleanup settings inserted</p>";
    } else {
        echo "<p>✓ venue_cleanup_settings table already exists</p>";
    }
    
    // Check if notifications table exists
    $checkNotifications = $pdo->query("SHOW TABLES LIKE 'notifications'");
    if ($checkNotifications->rowCount() == 0) {
        echo "<p>Creating notifications table...</p>";
        $pdo->exec("
            CREATE TABLE notifications (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                type ENUM('printing', 'catering', 'venue', 'general') DEFAULT 'general',
                read_status ENUM('read', 'unread') DEFAULT 'unread',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ");
        echo "<p>✓ notifications table created successfully</p>";
    } else {
        echo "<p>✓ notifications table already exists</p>";
    }
    
    // Create indexes for better performance
    echo "<p>Creating indexes...</p>";
    try {
        $pdo->exec("CREATE INDEX idx_venue_bookings_is_hidden ON venue_bookings(is_hidden)");
        echo "<p>✓ Index on is_hidden column created</p>";
    } catch (Exception $e) {
        echo "<p>ℹ Index on is_hidden column already exists</p>";
    }
    
    try {
        $pdo->exec("CREATE INDEX idx_venue_cleanup_settings_admin_id ON venue_cleanup_settings(admin_id)");
        echo "<p>✓ Index on admin_id column created</p>";
    } catch (Exception $e) {
        echo "<p>ℹ Index on admin_id column already exists</p>";
    }
    
    echo "<h3>✅ Database fixes completed successfully!</h3>";
    echo "<p>You can now use the venue management system without errors.</p>";
    echo "<p><a href='venue_admin_dashboard.php'>Go to Venue Admin Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<h3>❌ Error occurred:</h3>";
    echo "<p style='color: red;'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Please check your database connection and try again.</p>";
}
?>
