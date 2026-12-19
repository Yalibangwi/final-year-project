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

// Get date range from query parameters
$from_date = $_GET['from_date'] ?? '';
$to_date = $_GET['to_date'] ?? '';

// Build WHERE clause for date filtering
$where = [];
$params = [];
if ($from_date && $to_date) {
    $where[] = "event_date BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $to_date;
} elseif ($from_date) {
    $where[] = "event_date >= ?";
    $params[] = $from_date;
} elseif ($to_date) {
    $where[] = "event_date <= ?";
    $params[] = $to_date;
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get daily activity for the last 7 days
$stmt = $pdo->prepare("
    SELECT 
        DATE(event_date) as date,
        COUNT(*) as requests,
        SUM(total_amount) as revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved
    FROM catering_requests 
    " . ($where_clause ? $where_clause . " AND event_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)" : "WHERE event_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)") . "
    GROUP BY DATE(event_date)
    ORDER BY date DESC
");
$stmt->execute($params);
$daily_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly trends for the last 12 months
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(event_date, '%Y-%m') as month,
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'approved' THEN total_amount ELSE 0 END) as revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_requests
    FROM catering_requests 
    " . ($where_clause ? $where_clause . " AND event_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)" : "WHERE event_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)") . "
    GROUP BY DATE_FORMAT(event_date, '%Y-%m')
    ORDER BY month DESC
");
$stmt->execute($params);
$monthly_trends = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get overall statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_requests,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
        COUNT(CASE WHEN status = 'declined' THEN 1 END) as declined_count,
        COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_count,
        SUM(total_amount) as total_revenue,
        AVG(total_amount) as avg_amount,
        MIN(total_amount) as min_amount,
        MAX(total_amount) as max_amount,
        SUM(number_of_guests) as total_people,
        AVG(number_of_guests) as avg_people
    FROM catering_requests
    $where_clause
");
$stmt->execute($params);
$overall_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get today's statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as today_requests,
        SUM(total_amount) as today_revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as today_approved
    FROM catering_requests 
    WHERE DATE(created_at) = CURDATE()
    " . ($where_clause ? "AND " . str_replace('event_date', 'created_at', implode(' AND ', $where)) : '') . "
");
$stmt->execute($params);
$today_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get this week's statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as week_requests,
        SUM(total_amount) as week_revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as week_approved
    FROM catering_requests 
    WHERE YEARWEEK(created_at) = YEARWEEK(NOW())
    " . ($where_clause ? "AND " . str_replace('event_date', 'created_at', implode(' AND ', $where)) : '') . "
");
$stmt->execute($params);
$week_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'daily_activity' => $daily_activity,
    'monthly_trends' => $monthly_trends,
    'overall_stats' => $overall_stats,
    'today_stats' => $today_stats,
    'week_stats' => $week_stats,
    'from_date' => $from_date,
    'to_date' => $to_date,
    'date_range_info' => $from_date && $to_date ? 
        date('M d, Y', strtotime($from_date)) . ' - ' . date('M d, Y', strtotime($to_date)) : 
        ($from_date ? 'From ' . date('M d, Y', strtotime($from_date)) : 
         ($to_date ? 'Until ' . date('M d, Y', strtotime($to_date)) : 'All time'))
]);
?>
