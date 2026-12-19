<?php
session_start();
require_once 'db.php';

// Debug script to check notification system
echo "<h2>Notification System Debug</h2>";

// Check session
echo "<h3>Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color: red;'>User not logged in</p>";
    exit;
}

echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
echo "<p>User Role: " . ($_SESSION['user_role'] ?? 'Not set') . "</p>";

// Check pending catering requests
echo "<h3>Pending Catering Requests:</h3>";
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

if (empty($pending_requests)) {
    echo "<p>No pending requests found in the last 7 days.</p>";
} else {
    echo "<p>Found " . count($pending_requests) . " pending requests:</p>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>User</th><th>Event</th><th>Date</th><th>Created</th></tr>";
    foreach ($pending_requests as $request) {
        echo "<tr>";
        echo "<td>{$request['id']}</td>";
        echo "<td>{$request['user_name']}</td>";
        echo "<td>{$request['event_name']}</td>";
        echo "<td>{$request['event_date']}</td>";
        echo "<td>{$request['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test the notification API
echo "<h3>Notification API Test:</h3>";
echo "<button onclick='testAPI()'>Test get_notifications.php</button>";
echo "<div id='api-result'></div>";

// Test seen requests logic
echo "<h3>Seen Requests Logic Test:</h3>";
$seen_requests = isset($_SESSION['seen_catering_requests']) && !empty($_SESSION['seen_catering_requests']) 
    ? implode(',', array_map('intval', $_SESSION['seen_catering_requests'])) 
    : '0';
echo "<p>Seen requests: " . $seen_requests . "</p>";

// Test SQL query
echo "<h3>SQL Query Test:</h3>";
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
    
    echo "<p>SQL Query executed successfully. Found " . count($notifications) . " notifications:</p>";
    echo "<pre>";
    print_r($notifications);
    echo "</pre>";
    
    // Count unread notifications
    $unread_count = count(array_filter($notifications, function($n) { return $n['read_status'] === 'unread'; }));
    echo "<p>Unread notifications: " . $unread_count . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>SQL Error: " . $e->getMessage() . "</p>";
}

?>

<script>
function testAPI() {
    fetch('get_notifications.php')
        .then(response => response.json())
        .then(data => {
            document.getElementById('api-result').innerHTML = 
                '<h4>API Response:</h4><pre>' + JSON.stringify(data, null, 2) + '</pre>';
        })
        .catch(error => {
            document.getElementById('api-result').innerHTML = 
                '<p style="color: red;">Error: ' + error + '</p>';
        });
}
</script>
