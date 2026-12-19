<?php
session_start();
require_once 'db.php';
require_once 'create_message_notification.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$receiver_id = $input['receiver_id'] ?? null;
$message = trim($input['message'] ?? '');

if (!$receiver_id || !$message) {
    http_response_code(400);
    echo json_encode(['error' => 'Receiver ID and message are required']);
    exit;
}

$sender_id = $_SESSION['user_id'];

try {
    // Insert the message
    $stmt = $pdo->prepare("
        INSERT INTO messages (sender_id, receiver_id, subject, message) 
        VALUES (?, ?, 'Chat Message', ?)
    ");
    
    $result = $stmt->execute([$sender_id, $receiver_id, $message]);
    
    if ($result) {
        $message_id = $pdo->lastInsertId();
        
        // Create notification for the receiver
        notifyNewMessage($sender_id, $receiver_id, $message);
        
        // Get the inserted message with sender details
        $stmt = $pdo->prepare("
            SELECT 
                m.*,
                s.full_name as sender_name,
                s.profile_image as sender_image
            FROM messages m
            JOIN users s ON m.sender_id = s.id
            WHERE m.id = ?
        ");
        $stmt->execute([$message_id]);
        $new_message = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'message' => $new_message
        ]);
    } else {
        echo json_encode(['error' => 'Failed to send message']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
