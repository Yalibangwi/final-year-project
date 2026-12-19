<?php
session_start();
require_once 'db.php';

// Test script to verify hide/restore functionality
echo "<h2>Hide/Restore Functionality Test</h2>";

// Check if user is logged in as catering admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'cateringadmin') {
    echo "<p style='color: red;'>Please log in as a catering admin to test this functionality.</p>";
    exit;
}

echo "<p>✅ User logged in as catering admin</p>";

try {
    // Check if is_hidden column exists
    $checkColumn = $pdo->query("SHOW COLUMNS FROM catering_requests LIKE 'is_hidden'");
    if ($checkColumn->rowCount() == 0) {
        echo "<p style='color: orange;'>⚠️ is_hidden column doesn't exist. It will be created when you first use hide/restore functionality.</p>";
    } else {
        echo "<p>✅ is_hidden column exists in catering_requests table</p>";
    }
    
    // Get some sample catering requests
    $stmt = $pdo->prepare("
        SELECT cr.*, u.full_name as user_name, u.email as user_email
        FROM catering_requests cr
        JOIN users u ON cr.user_id = u.id
        ORDER BY cr.created_at DESC
        LIMIT 5
    ");
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($requests)) {
        echo "<p style='color: red;'>❌ No catering requests found to test with.</p>";
        exit;
    }
    
    echo "<h3>Sample Catering Requests:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>User</th><th>Event</th><th>Status</th><th>Hidden</th><th>Actions</th></tr>";
    
    foreach ($requests as $request) {
        $is_hidden = isset($request['is_hidden']) ? $request['is_hidden'] : 0;
        $hidden_status = $is_hidden ? 'Yes' : 'No';
        $hidden_color = $is_hidden ? 'red' : 'green';
        
        echo "<tr>";
        echo "<td>{$request['id']}</td>";
        echo "<td>{$request['user_name']}</td>";
        echo "<td>{$request['event_name']}</td>";
        echo "<td>{$request['status']}</td>";
        echo "<td style='color: {$hidden_color}; font-weight: bold;'>{$hidden_status}</td>";
        echo "<td>";
        if ($is_hidden) {
            echo "<button onclick='testRestore({$request['id']})' style='background: #28a745; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;'>Restore</button>";
        } else {
            echo "<button onclick='testHide({$request['id']})' style='background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;'>Hide</button>";
        }
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Test Results:</h3>";
    echo "<div id='test-results'></div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<script>
function testHide(requestId) {
    const resultsDiv = document.getElementById('test-results');
    resultsDiv.innerHTML = '<p>Testing hide functionality...</p>';
    
    fetch('hide_catering_request.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ request_id: requestId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            resultsDiv.innerHTML = '<p style="color: green;">✅ Hide functionality works! Request ' + requestId + ' has been hidden.</p>';
            setTimeout(() => location.reload(), 1000);
        } else {
            resultsDiv.innerHTML = '<p style="color: red;">❌ Hide failed: ' + data.error + '</p>';
        }
    })
    .catch(error => {
        resultsDiv.innerHTML = '<p style="color: red;">❌ Error: ' + error + '</p>';
    });
}

function testRestore(requestId) {
    const resultsDiv = document.getElementById('test-results');
    resultsDiv.innerHTML = '<p>Testing restore functionality...</p>';
    
    fetch('restore_catering_request.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ request_id: requestId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            resultsDiv.innerHTML = '<p style="color: green;">✅ Restore functionality works! Request ' + requestId + ' has been restored.</p>';
            setTimeout(() => location.reload(), 1000);
        } else {
            resultsDiv.innerHTML = '<p style="color: red;">❌ Restore failed: ' + data.error + '</p>';
        }
    })
    .catch(error => {
        resultsDiv.innerHTML = '<p style="color: red;">❌ Error: ' + error + '</p>';
    });
}
</script>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>
