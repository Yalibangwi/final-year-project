<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$message_id = $input['message_id'] ?? null;

if (!$message_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Message ID is required']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Mark message as read
    $stmt = $pdo->prepare("
        UPDATE messages 
        SET is_read = 1 
        WHERE id = ? AND receiver_id = ?
    ");
    
    $result = $stmt->execute([$message_id, $user_id]);
    
    if ($result) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Failed to mark message as read']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
