<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has printing admin role
if (!isLoggedIn() || !hasRole('printingadmin')) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get date range from query parameters or default to current month
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Build WHERE clause for date filtering
$where = [];
$params = [];
if ($start_date) { 
    $where[] = 'pr.created_at >= ?'; 
    $params[] = $start_date . ' 00:00:00'; 
}
if ($end_date) { 
    $where[] = 'pr.created_at <= ?'; 
    $params[] = $end_date . ' 23:59:59'; 
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// Get user role statistics with date filtering
$role_stmt = $pdo->prepare("
    SELECT 
        u.role,
        COUNT(pr.id) as total_requests,
        SUM(pr.total_amount) as total_spent,
        AVG(pr.total_amount) as avg_spent,
        COUNT(CASE WHEN pr.status = 'completed' THEN 1 END) as completed_requests
    FROM printing_requests pr
    JOIN users u ON pr.user_id = u.id
    $whereSql
    GROUP BY u.role
    ORDER BY total_requests DESC
");
$role_stmt->execute($params);
$role_stats = $role_stmt->fetchAll(PDO::FETCH_ASSOC);

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'data' => $role_stats,
    'date_range' => [
        'start_date' => $start_date,
        'end_date' => $end_date
    ],
    'timestamp' => time()
]);
?>
