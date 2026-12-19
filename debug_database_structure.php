<?php
// Debug script to check database structure and notification data
require_once 'db.php';

echo "<h2>🔍 Database Structure Debug</h2>";

try {
    // Check users table structure
    echo "<h3>📋 Users Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    foreach ($columns as $column) {
        print_r($column);
    }
    echo "</pre>";
    
    // Check catering_requests table structure
    echo "<h3>🍽️ Catering Requests Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE catering_requests");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    foreach ($columns as $column) {
        print_r($column);
    }
    echo "</pre>";
    
    // Check if there are any catering requests
    echo "<h3>🍽️ Catering Requests Data:</h3>";
    $stmt = $pdo->query("SELECT * FROM catering_requests LIMIT 5");
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    print_r($requests);
    echo "</pre>";
    
    // Check John Smith's user record
    echo "<h3>👤 John Smith's User Record:</h3>";
    $stmt = $pdo->prepare("SELECT * FROM users WHERE Email = 'jsmith@dwu.ac.pg'");
    $stmt->execute();
    $john = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<pre>";
    print_r($john);
    echo "</pre>";
    
    // Test the notification query directly
    echo "<h3>🔔 Testing Notification Query:</h3>";
    $user_id = 5; // John Smith's ID
    
    $stmt = $pdo->prepare("
        SELECT 
            'catering' as type,
            'Catering Request Update' as title,
            CONCAT('Your catering request for \"', menuType, '\" has been ', 
                CASE 
                    WHEN status = 'approved' THEN 'approved'
                    WHEN status = 'declined' THEN 'declined'
                    WHEN status = 'completed' THEN 'completed'
                    ELSE CONCAT('updated to ', status)
                END
            ) as message,
            updatedAt as created_at,
            'unread' as read_status
        FROM catering_requests 
        WHERE requestedByUserId = ? AND status IN ('approved', 'declined', 'completed')
        AND updatedAt >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<pre>";
    print_r($notifications);
    echo "</pre>";
    
    // Check if there are any approved catering requests for John Smith
    echo "<h3>✅ Approved Catering Requests for John Smith:</h3>";
    $stmt = $pdo->prepare("
        SELECT * FROM catering_requests 
        WHERE requestedByUserId = ? AND status = 'approved'
    ");
    $stmt->execute([$user_id]);
    $approved = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    print_r($approved);
    echo "</pre>";
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}
?>
