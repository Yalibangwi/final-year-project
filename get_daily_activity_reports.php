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
$start_date = $_GET['from'] ?? date('Y-m-01');
$end_date = $_GET['to'] ?? date('Y-m-t');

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

// Get daily activity for chart
$daily_stmt = $pdo->prepare("
    SELECT 
        DATE(pr.created_at) as date,
        COUNT(*) as requests,
        SUM(pr.total_amount) as revenue
    FROM printing_requests pr
    $whereSql 
    GROUP BY DATE(pr.created_at)
    ORDER BY date DESC
    LIMIT 14
");
$daily_stmt->execute($params);
$daily_activity = $daily_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total requests
$total_requests = array_sum(array_column($daily_activity, 'requests'));

// Set JSON header
header('Content-Type: application/json');

// Return the data
echo json_encode([
    'success' => true,
    'data' => $daily_activity,
    'total_requests' => $total_requests,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>