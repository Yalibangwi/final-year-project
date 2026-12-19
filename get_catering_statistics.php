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

header('Content-Type: application/json');

// Get date range parameters
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : null;
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : null;

// Build date filter conditions
$date_filter = "";
$date_params = [];
if ($from_date && $to_date) {
    $date_filter = " AND DATE(created_at) BETWEEN ? AND ?";
    $date_params = [$from_date, $to_date];
} elseif ($from_date) {
    $date_filter = " AND DATE(created_at) >= ?";
    $date_params = [$from_date];
} elseif ($to_date) {
    $date_filter = " AND DATE(created_at) <= ?";
    $date_params = [$to_date];
}

try {
    // Get comprehensive statistics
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
        WHERE 1=1" . $date_filter
    );
    $stmt->execute($date_params);
    $overall_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get today's statistics (requests created today) - always show actual today
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as today_requests,
            SUM(total_amount) as today_revenue,
            COUNT(CASE WHEN status = 'approved' THEN 1 END) as today_approved
        FROM catering_requests 
        WHERE DATE(created_at) = CURDATE()
    ");
    $stmt->execute();
    $today_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get this week's statistics (requests created this week) - always show actual this week
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as week_requests,
            SUM(total_amount) as week_revenue,
            COUNT(CASE WHEN status = 'approved' THEN 1 END) as week_approved
        FROM catering_requests 
        WHERE YEARWEEK(created_at) = YEARWEEK(NOW())
    ");
    $stmt->execute();
    $week_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get this month's statistics - always show actual this month
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as month_requests,
            SUM(total_amount) as month_revenue,
            COUNT(CASE WHEN status = 'approved' THEN 1 END) as month_approved
        FROM catering_requests 
        WHERE YEAR(event_date) = YEAR(NOW()) AND MONTH(event_date) = MONTH(NOW())
    ");
    $stmt->execute();
    $month_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Prepare date range info for display
    $date_range_info = "";
    if ($from_date && $to_date) {
        $date_range_info = date('M d, Y', strtotime($from_date)) . " to " . date('M d, Y', strtotime($to_date));
    } elseif ($from_date) {
        $date_range_info = "From " . date('M d, Y', strtotime($from_date));
    } elseif ($to_date) {
        $date_range_info = "Until " . date('M d, Y', strtotime($to_date));
    } else {
        $date_range_info = "All Time";
    }

    // Return the statistics as JSON
    echo json_encode([
        'success' => true,
        'overall_stats' => $overall_stats,
        'today_stats' => $today_stats,
        'week_stats' => $week_stats,
        'month_stats' => $month_stats,
        'date_range_info' => $date_range_info,
        'from_date' => $from_date,
        'to_date' => $to_date,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching statistics: ' . $e->getMessage()
    ]);
}
?>
