<?php
session_start();
require_once 'db.php';

// This is a test file to verify the catering notification system
// Only run this if you're testing the system

echo "<h2>Catering Notification System Test</h2>";

// Check if user is logged in as catering admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'cateringadmin') {
    echo "<p style='color: red;'>Please log in as a catering admin to test this system.</p>";
    exit;
}

echo "<h3>Current Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Get pending catering requests
$stmt = $pdo->prepare("
    SELECT cr.*, u.full_name as user_name, u.email as user_email
    FROM catering_requests cr
    JOIN users u ON cr.user_id = u.id
    WHERE cr.status = 'pending'
    ORDER BY cr.created_at DESC
");
$stmt->execute();
$pending_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Pending Catering Requests:</h3>";
if (empty($pending_requests)) {
    echo "<p>No pending requests found.</p>";
} else {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>User</th><th>Event</th><th>Date</th><th>Status</th></tr>";
    foreach ($pending_requests as $request) {
        $is_seen = isset($_SESSION['seen_catering_requests']) && in_array($request['id'], $_SESSION['seen_catering_requests']);
        $status_color = $is_seen ? 'green' : 'red';
        echo "<tr>";
        echo "<td>{$request['id']}</td>";
        echo "<td>{$request['user_name']}</td>";
        echo "<td>{$request['event_name']}</td>";
        echo "<td>{$request['event_date']}</td>";
        echo "<td style='color: {$status_color};'>" . ($is_seen ? 'SEEN' : 'UNSEEN') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h3>Test Actions:</h3>";
echo "<p><a href='catering_admin_dashboard.php'>Go to Dashboard</a> - This should mark all pending requests as seen</p>";
echo "<p><a href='pending_catering.php'>Go to Pending Requests</a> - This should also mark all pending requests as seen</p>";

// Test the notification API
echo "<h3>Notification API Test:</h3>";
echo "<button onclick='testNotifications()'>Test Notification API</button>";
echo "<div id='notification-result'></div>";

?>

<script>
function testNotifications() {
    fetch('get_notifications.php')
        .then(response => response.json())
        .then(data => {
            document.getElementById('notification-result').innerHTML = 
                '<h4>API Response:</h4><pre>' + JSON.stringify(data, null, 2) + '</pre>';
        })
        .catch(error => {
            document.getElementById('notification-result').innerHTML = 
                '<p style="color: red;">Error: ' + error + '</p>';
        });
}
</script>
