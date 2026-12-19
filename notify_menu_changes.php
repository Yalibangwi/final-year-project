<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if user is logged in and has catering admin role
if (!isLoggedIn() || !hasRole('cateringadmin')) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Handle POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$item_id = $input['item_id'] ?? 0;

try {
    // Create a menu change notification entry
    $notification_data = [
        'timestamp' => date('Y-m-d H:i:s'),
        'admin_id' => $_SESSION['user_id'],
        'admin_name' => $_SESSION['full_name'],
        'action' => $action,
        'item_id' => $item_id
    ];
    
    // Store in a simple file-based notification system (you could also use database)
    $notifications_file = 'menu_notifications.json';
    $notifications = [];
    
    if (file_exists($notifications_file)) {
        $notifications = json_decode(file_get_contents($notifications_file), true) ?: [];
    }
    
    // Keep only last 50 notifications
    if (count($notifications) >= 50) {
        $notifications = array_slice($notifications, -49);
    }
    
    $notifications[] = $notification_data;
    
    // Save notifications
    file_put_contents($notifications_file, json_encode($notifications));
    
    echo json_encode(['success' => true, 'message' => 'Notification sent']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Failed to send notification: ' . $e->getMessage()]);
}
?>
