<?php
// Simple test for notification API
session_start();

// Simulate John Smith's session
$_SESSION['user_id'] = 5;
$_SESSION['user_role'] = 'staff';

echo "<h2>🧪 Testing Notification API</h2>";
echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
echo "<p>User Role: " . $_SESSION['user_role'] . "</p>";

// Include the notification API
ob_start();
include 'get_notifications.php';
$output = ob_get_clean();

echo "<h3>📡 API Response:</h3>";
echo "<pre>" . htmlspecialchars($output) . "</pre>";

// Try to decode JSON
$json_data = json_decode($output, true);
if ($json_data) {
    echo "<h3>✅ JSON Decoded Successfully:</h3>";
    echo "<pre>";
    print_r($json_data);
    echo "</pre>";
    
    if (isset($json_data['notifications'])) {
        echo "<h3>🔔 Notifications Found: " . count($json_data['notifications']) . "</h3>";
        foreach ($json_data['notifications'] as $notification) {
            echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 5px;'>";
            echo "<strong>" . $notification['title'] . "</strong><br>";
            echo $notification['message'] . "<br>";
            echo "<small>" . $notification['time_ago'] . "</small>";
            echo "</div>";
        }
    }
} else {
    echo "<h3>❌ Failed to decode JSON</h3>";
    echo "<p>Raw output:</p>";
    echo "<pre>" . htmlspecialchars($output) . "</pre>";
}
?>
