<?php
// Run SQL fixes for the notification system
require_once 'db.php';

try {
    echo "<h2>🔧 Running Database Fixes...</h2>";
    
    // Read and execute the SQL file
    $sql = file_get_contents('create_missing_tables.sql');
    if ($sql) {
        // Split by semicolons and execute each statement
        $statements = explode(';', $sql);
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement)) {
                $pdo->exec($statement);
                echo "✅ Executed: " . substr($statement, 0, 50) . "...<br>";
            }
        }
        echo "<br>✅ All SQL statements executed successfully!<br>";
    } else {
        echo "❌ Could not read create_missing_tables.sql file<br>";
    }
    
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
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}
?>
