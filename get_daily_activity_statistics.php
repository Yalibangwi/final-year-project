<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

if (!isLoggedIn() || !hasRole('printingadmin')) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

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

$stmt = $pdo->prepare("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as requests,
        SUM(total_amount) as revenue,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved
    FROM printing_requests pr
    $whereSql
    GROUP BY DATE(created_at)
    ORDER BY date DESC
");
$stmt->execute($params);
$daily_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_requests = array_sum(array_column($daily_activity, 'requests'));

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'data' => $daily_activity,
    'total_requests' => $total_requests,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>
