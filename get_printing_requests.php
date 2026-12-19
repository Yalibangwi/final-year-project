<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has printing admin role
if (!isLoggedIn() || !hasRole('printingadmin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    // Get ALL printing requests for real-time updates (same as main dashboard)
    // This ensures filtering works properly with all available data
    $stmt = $pdo->prepare("
        SELECT pr.*, u.full_name as user_name, u.email as user_email 
        FROM printing_requests pr 
        JOIN users u ON pr.user_id = u.id 
        ORDER BY pr.created_at DESC
        LIMIT 50
    ");
    $stmt->execute();
    $printing_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics from ALL requests (not just filtered ones)
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_requests,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_requests,
            COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_requests,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_requests
        FROM printing_requests
    ");
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Return success response with data and statistics
    echo json_encode([
        'success' => true,
        'requests' => $printing_requests,
        'statistics' => $stats,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
