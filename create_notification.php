<?php
session_start();
require_once 'db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['printingadmin', 'cateringadmin', 'venueadmin', 'superadmin'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Check if required parameters are provided
if (!isset($_POST['user_id']) || !isset($_POST['type']) || !isset($_POST['title']) || !isset($_POST['message'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required parameters']);
    exit;
}

$user_id = $_POST['user_id'];
$type = $_POST['type'];
$title = $_POST['title'];
$message = $_POST['message'];

try {
    // Check if notification already exists for this user and type
    $stmt = $pdo->prepare("
        SELECT id FROM notifications 
        WHERE user_id = ? AND type = ? AND title = ? AND message = ?
        AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    
    $stmt->execute([$user_id, $type, $title, $message]);
    
    if ($stmt->rowCount() == 0) {
        // Create new notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, read_status) 
            VALUES (?, ?, ?, ?, 'unread')
        ");
        
        $stmt->execute([$user_id, $type, $title, $message]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Notification created successfully',
            'notification_id' => $pdo->lastInsertId()
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Notification already exists'
        ]);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
