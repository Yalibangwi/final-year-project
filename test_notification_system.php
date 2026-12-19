<?php
session_start();
require_once 'db.php';

// Test script to verify the notification system
echo "<h2>Notification System Test</h2>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color: red;'>❌ User not logged in</p>";
    echo "<p>Please log in as a catering admin to test the system.</p>";
    exit;
}

echo "<p>✅ User logged in: " . $_SESSION['user_id'] . "</p>";
echo "<p>✅ User role: " . ($_SESSION['user_role'] ?? 'Not set') . "</p>";

// Check if user is catering admin
if ($_SESSION['user_role'] !== 'cateringadmin') {
    echo "<p style='color: red;'>❌ User is not a catering admin</p>";
    echo "<p>Current role: " . $_SESSION['user_role'] . "</p>";
    exit;
}

echo "<p>✅ User is catering admin</p>";

// Test database connection
try {
    $stmt = $pdo->query("SELECT 1");
    echo "<p>✅ Database connection working</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Check for pending catering requests
$stmt = $pdo->prepare("
    SELECT cr.*, u.full_name as user_name, u.email as user_email
    FROM catering_requests cr
    JOIN users u ON cr.user_id = u.id
    WHERE cr.status = 'pending'
    AND cr.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY cr.created_at DESC
");
$stmt->execute();
$pending_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Pending Catering Requests (Last 7 Days)</h3>";
if (empty($pending_requests)) {
    echo "<p>❌ No pending requests found</p>";
    echo "<p>This means the notification badge will not show.</p>";
    echo "<p>To test the system:</p>";
    echo "<ol>";
    echo "<li>Log in as a regular user (student/staff)</li>";
    echo "<li>Submit a catering request</li>";
    echo "<li>Log back in as catering admin</li>";
    echo "<li>Check the notification badge</li>";
    echo "</ol>";
} else {
    echo "<p>✅ Found " . count($pending_requests) . " pending requests:</p>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>User</th><th>Event</th><th>Date</th><th>Created</th><th>Status</th></tr>";
    foreach ($pending_requests as $request) {
        echo "<tr>";
        echo "<td>{$request['id']}</td>";
        echo "<td>{$request['user_name']}</td>";
        echo "<td>{$request['event_name']}</td>";
        echo "<td>{$request['event_date']}</td>";
        echo "<td>{$request['created_at']}</td>";
        echo "<td style='color: orange; font-weight: bold;'>{$request['status']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test the notification API
echo "<h3>Notification API Test</h3>";
echo "<button onclick='testAPI()' style='padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;'>Test get_notifications.php</button>";
echo "<div id='api-result' style='margin-top: 10px;'></div>";

// Check session data
echo "<h3>Session Data</h3>";
echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
print_r($_SESSION);
echo "</pre>";

// Test seen requests logic
echo "<h3>Seen Requests Logic</h3>";
$seen_requests = isset($_SESSION['seen_catering_requests']) && !empty($_SESSION['seen_catering_requests']) 
    ? implode(',', array_map('intval', $_SESSION['seen_catering_requests'])) 
    : '0';
echo "<p>Seen requests: " . $seen_requests . "</p>";

// Test the exact SQL query used by the API
echo "<h3>SQL Query Test</h3>";
try {
    $stmt = $pdo->prepare("
        SELECT 
            cr.id as request_id,
            'catering' as type,
            'New Catering Request' as title,
            CONCAT('New catering request from ', u.full_name, ' for \"', cr.event_name, '\"') as message,
            cr.created_at,
            CASE 
                WHEN cr.id IN ($seen_requests) 
                THEN 'read' 
                ELSE 'unread' 
            END as read_status
        FROM catering_requests cr
        JOIN users u ON cr.user_id = u.id
        WHERE cr.status = 'pending'
        AND cr.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY cr.created_at DESC
        LIMIT 10
    ");
    
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>✅ SQL Query executed successfully</p>";
    echo "<p>Found " . count($notifications) . " notifications:</p>";
    
    if (!empty($notifications)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Request ID</th><th>Type</th><th>Title</th><th>Message</th><th>Created</th><th>Read Status</th></tr>";
        foreach ($notifications as $notification) {
            $status_color = $notification['read_status'] === 'unread' ? 'red' : 'green';
            echo "<tr>";
            echo "<td>{$notification['request_id']}</td>";
            echo "<td>{$notification['type']}</td>";
            echo "<td>{$notification['title']}</td>";
            echo "<td>" . htmlspecialchars($notification['message']) . "</td>";
            echo "<td>{$notification['created_at']}</td>";
            echo "<td style='color: {$status_color}; font-weight: bold;'>{$notification['read_status']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Count unread notifications
        $unread_count = count(array_filter($notifications, function($n) { return $n['read_status'] === 'unread'; }));
        echo "<p><strong>Unread notifications: {$unread_count}</strong></p>";
        
        if ($unread_count > 0) {
            echo "<p style='color: green; font-weight: bold;'>✅ The notification badge should show with count: {$unread_count}</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ All notifications are marked as read, badge should be hidden</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ No notifications found - badge will not show</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ SQL Error: " . $e->getMessage() . "</p>";
}

?>

<script>
function testAPI() {
    const resultDiv = document.getElementById('api-result');
    resultDiv.innerHTML = '<p>Testing API...</p>';
    
    fetch('get_notifications.php')
        .then(response => {
            console.log('API Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('API Response data:', data);
            resultDiv.innerHTML = 
                '<h4>API Response:</h4>' +
                '<pre style="background: #f5f5f5; padding: 10px; border-radius: 5px; max-height: 400px; overflow-y: auto;">' + 
                JSON.stringify(data, null, 2) + 
                '</pre>';
        })
        .catch(error => {
            console.error('API Error:', error);
            resultDiv.innerHTML = 
                '<p style="color: red;">❌ Error: ' + error + '</p>';
        });
}
</script>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>