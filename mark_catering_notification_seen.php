<?php
session_start();
require_once 'db.php';

// Check if user is logged in and has catering admin role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'cateringadmin') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Check if request ID is provided
if (!isset($_POST['request_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Request ID is required']);
    exit;
}

$request_id = (int)$_POST['request_id'];

try {
    // Store the seen request ID in session
    if (!isset($_SESSION['seen_catering_requests'])) {
        $_SESSION['seen_catering_requests'] = [];
    }
    
    // Add the request ID to seen requests
    if (!in_array($request_id, $_SESSION['seen_catering_requests'])) {
        $_SESSION['seen_catering_requests'][] = $request_id;
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Notification marked as seen'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>
