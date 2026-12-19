<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has printing admin role
if (!isLoggedIn() || !hasRole('printingadmin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

// Check if request ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid request ID']);
    exit();
}

$request_id = (int)$_GET['id'];

try {
    // Get printing request details with user information
    $stmt = $pdo->prepare("
        SELECT 
            pr.*,
            u.full_name as user_name,
            u.email as user_email
        FROM printing_requests pr
        JOIN users u ON pr.user_id = u.id
        WHERE pr.id = ?
    ");
    
    $stmt->execute([$request_id]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$request) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Request not found']);
        exit();
    }
    
    // Return the request details
    echo json_encode([
        'success' => true,
        'data' => $request
    ]);
    
} catch (Exception $e) {
    error_log("Error fetching printing request details: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
}
?>
