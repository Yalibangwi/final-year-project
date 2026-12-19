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

// Get daily revenue data for chart
$stmt = $pdo->prepare("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as requests,
        SUM(total_amount) as revenue
    FROM printing_requests 
    WHERE created_at BETWEEN ? AND ? AND status IN ('approved', 'completed')
    GROUP BY DATE(created_at)
    ORDER BY date
");
$stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$daily_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total revenue
$total_revenue = array_sum(array_column($daily_data, 'revenue'));

// Set JSON header
header('Content-Type: application/json');

// Return the data
echo json_encode([
    'success' => true,
    'data' => $daily_data,
    'total_revenue' => $total_revenue,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>