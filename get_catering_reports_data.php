<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has catering admin role
if (!isLoggedIn() || !hasRole('cateringadmin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get date range from query parameters or default to current month
$start_date = $_GET['from'] ?? date('Y-m-01');
$end_date = $_GET['to'] ?? date('Y-m-t');

// Build WHERE clause for date filtering
$where = [];
$params = [];
if ($start_date && $end_date) {
    $where[] = "cr.event_date BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get daily usage data
$stmt = $pdo->prepare("
    SELECT 
        DATE(cr.event_date) as date,
        COUNT(*) as requests,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as revenue
    FROM catering_requests cr
    $where_clause
    GROUP BY DATE(cr.event_date)
    ORDER BY date DESC
    LIMIT 30
");
$stmt->execute($params);
$daily_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top users by requests
$stmt = $pdo->prepare("
    SELECT 
        u.full_name,
        COUNT(cr.id) as total_requests,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as total_spent,
        AVG(cr.total_amount) as avg_amount
    FROM catering_requests cr
    JOIN users u ON cr.user_id = u.id
    $where_clause
    GROUP BY u.id, u.full_name
    ORDER BY total_requests DESC
    LIMIT 10
");
$stmt->execute($params);
$top_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'daily_data' => $daily_data,
    'top_users' => $top_users,
    'date_range' => [
        'from' => $start_date,
        'to' => $end_date
    ]
]);
?>
