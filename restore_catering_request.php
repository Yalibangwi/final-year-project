<?php
session_start();
require_once 'db.php';

// Check if user is logged in and has catering admin role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'cateringadmin') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Check if request ID is provided
$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['request_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Request ID is required']);
    exit;
}

$request_id = (int)$input['request_id'];

try {
    // First, check if the is_hidden column exists
    $checkColumn = $pdo->query("SHOW COLUMNS FROM catering_requests LIKE 'is_hidden'");
    if ($checkColumn->rowCount() == 0) {
        // Add the is_hidden column if it doesn't exist
        $pdo->exec("ALTER TABLE catering_requests ADD COLUMN is_hidden TINYINT(1) DEFAULT 0");
    }
    
    // Restore the catering request (make it visible again)
    $stmt = $pdo->prepare("UPDATE catering_requests SET is_hidden = 0 WHERE id = ?");
    $stmt->execute([$request_id]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Catering request restored successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Request not found or already visible'
        ]);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
