<?php
// Database update script for notification and messaging system
require_once 'db.php';

echo "<h2>🔧 Updating Database...</h2>";

try {
    // Read and execute the SQL file
    $sql = file_get_contents('update_database.sql');
    if ($sql) {
        // Split by semicolons and execute each statement
        $statements = explode(';', $sql);
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement) && !str_starts_with($statement, '--')) {
                try {
                    $pdo->exec($statement);
                    echo "✅ Executed: " . substr($statement, 0, 50) . "...<br>";
                } catch (PDOException $e) {
                    // Ignore errors for statements that might already exist
                    if (strpos($e->getMessage(), 'Duplicate key name') !== false || 
                        strpos($e->getMessage(), 'already exists') !== false) {
                        echo "⚠️ Skipped (already exists): " . substr($statement, 0, 50) . "...<br>";
                    } else {
                        echo "❌ Error: " . $e->getMessage() . "<br>";
                    }
                }
            }
        }
        echo "<br>✅ Database update completed!<br>";
        
        // Test the notification system
        echo "<h2>🧪 Testing Notification System...</h2>";
        
        // Simulate John Smith's session
        $_SESSION['user_id'] = 5;
        $_SESSION['user_role'] = 'staff';
        
        // Include and test get_notifications.php
        ob_start();
        include 'get_notifications.php';
        $output = ob_get_clean();
        
        echo "✅ Notification API Response:<br>";
        echo "<pre>" . htmlspecialchars($output) . "</pre>";
        
        // Test messages API
        echo "<h2>💬 Testing Messages System...</h2>";
        ob_start();
        include 'get_messages.php';
        $messages_output = ob_get_clean();
        
        echo "✅ Messages API Response:<br>";
        echo "<pre>" . htmlspecialchars($messages_output) . "</pre>";
        
    } else {
        echo "❌ Could not read update_database.sql file<br>";
    }
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<h2>🎉 Database Update Complete!</h2>";
echo "<p>You can now test the notification and messaging system.</p>";
echo "<p><a href='test_notification_simple.php'>Test Notifications</a></p>";
echo "<p><a href='staff_dashboard.php'>Go to Staff Dashboard</a></p>";
?>
