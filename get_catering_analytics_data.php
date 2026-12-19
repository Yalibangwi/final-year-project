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

// Get peak usage times
$stmt = $pdo->prepare("
    SELECT 
        HOUR(cr.start_time) as hour,
        COUNT(*) as requests
    FROM catering_requests cr
    $where_clause
    GROUP BY HOUR(cr.start_time)
    ORDER BY hour
");
$stmt->execute($params);
$peak_hours = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly trends
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(cr.event_date, '%Y-%m') as month,
        COUNT(*) as total_requests,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as revenue
    FROM catering_requests cr
    $where_clause
    GROUP BY DATE_FORMAT(cr.event_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");
$stmt->execute($params);
$monthly_trends = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get daily usage trends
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
$daily_usage = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get daily revenue trends
$stmt = $pdo->prepare("
    SELECT 
        DATE(cr.event_date) as date,
        SUM(CASE WHEN cr.status = 'approved' THEN cr.total_amount ELSE 0 END) as revenue,
        COUNT(CASE WHEN cr.status = 'approved' THEN 1 END) as approved_requests
    FROM catering_requests cr
    $where_clause
    GROUP BY DATE(cr.event_date)
    ORDER BY date DESC
    LIMIT 30
");
$stmt->execute($params);
$daily_revenue = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'peak_hours' => $peak_hours,
    'monthly_trends' => $monthly_trends,
    'daily_usage' => $daily_usage,
    'daily_revenue' => $daily_revenue,
    'date_range' => [
        'from' => $start_date,
        'to' => $end_date
    ]
]);
?>
