<?php
session_start();
require_once 'db.php';

echo "<h1>🔔 Notification System Test</h1>";

// Test 1: Check if notifications table exists and has correct structure
echo "<h2>1. Database Structure Test</h2>";
try {
    $stmt = $pdo->prepare("DESCRIBE notifications");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "✅ Notifications table structure:<br>";
    foreach ($columns as $column) {
        echo "- {$column['Field']}: {$column['Type']}<br>";
    }
} catch (PDOException $e) {
    echo "❌ Error checking table structure: " . $e->getMessage() . "<br>";
}

// Test 2: Check if there are any existing notifications
echo "<h2>2. Existing Notifications Test</h2>";
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "✅ Total notifications in database: {$result['count']}<br>";
    
    if ($result['count'] > 0) {
        $stmt = $pdo->prepare("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 3");
        $stmt->execute();
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Latest notifications:<br>";
        foreach ($notifications as $notification) {
            echo "- ID: {$notification['id']}, User: {$notification['user_id']}, Type: {$notification['type']}, Title: {$notification['title']}, Read: {$notification['read_status']}<br>";
        }
    }
} catch (PDOException $e) {
    echo "❌ Error checking existing notifications: " . $e->getMessage() . "<br>";
}

// Test 3: Create a test notification for a student
echo "<h2>3. Create Test Notification</h2>";
try {
    // First, let's find a student user
    $stmt = $pdo->prepare("SELECT id, full_name, role FROM users WHERE role = 'student' LIMIT 1");
    $stmt->execute();
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        echo "✅ Found student: {$student['full_name']} (ID: {$student['id']})<br>";
        
        // Create a test notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, read_status) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([
            $student['id'],
            'printing',
            'Test Printing Notification',
            'This is a test notification to verify the notification system is working for students.',
            'unread'
        ]);
        
        if ($result) {
            $notification_id = $pdo->lastInsertId();
            echo "✅ Test notification created successfully! ID: {$notification_id}<br>";
            
            // Verify the notification was created
            $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id = ?");
            $stmt->execute([$notification_id]);
            $notification = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($notification) {
                echo "✅ Notification details:<br>";
                echo "- ID: {$notification['id']}<br>";
                echo "- User ID: {$notification['user_id']}<br>";
                echo "- Type: {$notification['type']}<br>";
                echo "- Title: {$notification['title']}<br>";
                echo "- Message: {$notification['message']}<br>";
                echo "- Read Status: {$notification['read_status']}<br>";
                echo "- Created: {$notification['created_at']}<br>";
            }
        } else {
            echo "❌ Failed to create test notification<br>";
        }
    } else {
        echo "❌ No student users found in database<br>";
    }
} catch (PDOException $e) {
    echo "❌ Error creating test notification: " . $e->getMessage() . "<br>";
}

// Test 4: Test the get_notifications.php API
echo "<h2>4. API Test</h2>";
echo "To test the API, you need to:<br>";
echo "1. Log in as a student<br>";
echo "2. Check if the notification appears in the student dashboard<br>";
echo "3. Click on the notification to mark it as read<br>";
echo "4. Verify the notification badge updates<br>";

echo "<h2>🎯 Next Steps</h2>";
echo "1. Log in as a student<br>";
echo "2. Check the notification bell icon in the header<br>";
echo "3. Verify that the test notification appears<br>";
echo "4. Click on the notification to mark it as read<br>";
echo "5. Check if the notification badge count updates<br>";

echo "<h2>🔧 Troubleshooting</h2>";
echo "If notifications still don't appear:<br>";
echo "1. Check browser console for JavaScript errors<br>";
echo "2. Verify that get_notifications.php is accessible<br>";
echo "3. Check if the student header is properly loading<br>";
echo "4. Verify that the notification toggle is visible in the header<br>";
?>
