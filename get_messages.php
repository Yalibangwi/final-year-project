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
$user_type = $_SESSION['user_role'] ?? 'staff';

try {
    // Fetch messages for the user
    $stmt = $pdo->prepare("
        SELECT 
            m.id,
            m.sender_id,
            m.receiver_id,
            m.subject,
            m.message,
            m.created_at,
            m.is_read,
            s.full_name as sender_name,
            s.profile_image as sender_image,
            s.role as sender_type
        FROM messages m
        JOIN users s ON m.sender_id = s.id
        WHERE m.receiver_id = ?
        ORDER BY m.created_at DESC
        LIMIT 10
    ");
    
    $stmt->execute([$user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the messages for display
    $formatted_messages = [];
    foreach ($messages as $message) {
        $time_ago = timeAgo($message['created_at']);
        $read_status = $message['is_read'] ? 'read' : 'unread';
        
        // Get sender avatar
        $sender_avatar = $message['sender_image'] ? './uploads/profile_images/' . $message['sender_image'] : './uploads/profile_images/default-avatar.png';
        
        $formatted_messages[] = [
            'id' => $message['id'],
            'sender_id' => $message['sender_id'],
            'sender_name' => $message['sender_name'],
            'sender_avatar' => $sender_avatar,
            'sender_type' => $message['sender_type'],
            'subject' => $message['subject'],
            'message' => $message['message'],
            'time_ago' => $time_ago,
            'created_at' => $message['created_at'],
            'read_status' => $read_status
        ];
    }
    
    echo json_encode([
        'success' => true,
        'messages' => $formatted_messages,
        'count' => count($formatted_messages)
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

// Helper function to format time ago with natural language
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    // Handle negative time differences (future dates or timezone issues)
    if ($diff < 0) {
        return 'Just now';
    }
    
    if ($diff < 60) {
        return $diff . ' second' . ($diff > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 3600) { // 60 minutes = 3600 seconds
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) { // 24 hours = 86400 seconds
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) { // 7 days = 604800 seconds
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 2419200) { // 4 weeks = 2419200 seconds
        $weeks = floor($diff / 604800);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 31536000) { // 12 months = 31536000 seconds
        $months = floor($diff / 2592000); // 30 days = 2592000 seconds
        return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    } else {
        $years = floor($diff / 31536000);
        return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
    }
}
?>
