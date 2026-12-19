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
$action = $_POST['action'] ?? 'ping';

try {
    if ($action === 'online') {
        // Set user as online
        $stmt = $pdo->prepare("
            INSERT INTO user_online_status (user_id, is_online, last_seen) 
            VALUES (?, TRUE, NOW()) 
            ON DUPLICATE KEY UPDATE 
            is_online = TRUE, 
            last_seen = NOW()
        ");
        $stmt->execute([$user_id]);
        
    } elseif ($action === 'offline') {
        // Set user as offline
        $stmt = $pdo->prepare("
            UPDATE user_online_status 
            SET is_online = FALSE, last_seen = NOW() 
            WHERE user_id = ?
        ");
        $stmt->execute([$user_id]);
        
    } elseif ($action === 'ping') {
        // Update last seen timestamp
        $stmt = $pdo->prepare("
            INSERT INTO user_online_status (user_id, is_online, last_seen) 
            VALUES (?, TRUE, NOW()) 
            ON DUPLICATE KEY UPDATE 
            last_seen = NOW()
        ");
        $stmt->execute([$user_id]);
    }
    
    echo json_encode(['success' => true]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
