<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has venue admin role
if (!isLoggedIn() || !hasRole('venueadmin')) {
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
if ($start_date && $end_date) {
    $where[] = "vb.event_date BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get monthly trends with approved bookings only
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(vb.event_date, '%Y-%m') as month,
        COUNT(CASE WHEN vb.status = 'approved' THEN 1 END) as approved_bookings,
        COUNT(*) as total_bookings,
        SUM(CASE WHEN vb.status = 'approved' THEN vb.total_amount ELSE 0 END) as revenue
    FROM venue_bookings vb
    $where_clause
    GROUP BY DATE_FORMAT(vb.event_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");
$stmt->execute($params);
$monthly_trends = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for Chart.js
$chart_data = [
    'labels' => [],
    'approved_bookings' => [],
    'total_bookings' => [],
    'revenue' => []
];

foreach ($monthly_trends as $trend) {
    $chart_data['labels'][] = date('M Y', strtotime($trend['month'] . '-01'));
    $chart_data['approved_bookings'][] = (int)$trend['approved_bookings'];
    $chart_data['total_bookings'][] = (int)$trend['total_bookings'];
    $chart_data['revenue'][] = (float)number_format($trend['revenue'] / 1000, 2);
}

// Set JSON header
header('Content-Type: application/json');

// Return the data
echo json_encode([
    'success' => true,
    'data' => $chart_data,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>
