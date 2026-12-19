<?php
require_once 'db.php';

function createMessageNotification($sender_id, $receiver_id, $message_preview) {
    global $pdo;
    
    try {
        // Get sender information
        $stmt = $pdo->prepare("SELECT full_name, role FROM users WHERE id = ?");
        $stmt->execute([$sender_id]);
        $sender = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$sender) {
            return false;
        }
        
        // Create notification title and message
        $sender_role = ucfirst(str_replace('admin', ' Admin', $sender['role']));
        $title = "New Message from {$sender['full_name']}";
        $notification_message = "({$sender_role}) {$message_preview}";
        
        // Insert notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, created_at) 
            VALUES (?, ?, ?, 'message', NOW())
        ");
        
        $result = $stmt->execute([$receiver_id, $title, $notification_message]);
        
        return $result;
        
    } catch (PDOException $e) {
        error_log("Error creating message notification: " . $e->getMessage());
        return false;
    }
}

// Function to be called when a new message is sent
function notifyNewMessage($sender_id, $receiver_id, $message) {
    // Create a preview of the message (first 100 characters)
    $message_preview = strlen($message) > 100 ? substr($message, 0, 100) . '...' : $message;
    
    return createMessageNotification($sender_id, $receiver_id, $message_preview);
}
?>
