<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$chat_user_id = $_GET['user_id'] ?? null;

if (!$chat_user_id) {
    http_response_code(400);
    echo json_encode(['error' => 'User ID is required']);
    exit;
}

try {
    // Get chat user details with online status
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.profile_image, u.user_type, 
               COALESCE(os.is_online, FALSE) as is_online,
               os.last_seen
        FROM users u
        LEFT JOIN user_online_status os ON u.id = os.user_id
        WHERE u.id = ?
    ");
    $stmt->execute([$chat_user_id]);
    $chat_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$chat_user) {
        http_response_code(404);
        echo json_encode(['error' => 'User not found']);
        exit;
    }
    
    // Get conversation messages
    $stmt = $pdo->prepare("
        SELECT 
            m.*,
            s.full_name as sender_name,
            s.profile_image as sender_image
        FROM messages m
        JOIN users s ON m.sender_id = s.id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$user_id, $chat_user_id, $chat_user_id, $user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Mark messages as read
    $stmt = $pdo->prepare("
        UPDATE messages 
        SET is_read = 1 
        WHERE sender_id = ? AND receiver_id = ? AND is_read = 0
    ");
    $stmt->execute([$chat_user_id, $user_id]);
    
    echo json_encode([
        'success' => true,
        'chat_user' => $chat_user,
        'messages' => $messages
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
