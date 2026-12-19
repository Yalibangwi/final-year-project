<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has printing admin role
if (!isLoggedIn() || !hasRole('printingadmin')) {
    http_response_code(403);
    exit('Unauthorized');
}

if (!isset($_GET['id'])) {
    http_response_code(400);
    exit('Request ID required');
}

$request_id = (int)$_GET['id'];

// Get printing request details
$stmt = $pdo->prepare("
    SELECT pr.*, u.full_name as user_name, u.email as user_email 
    FROM printing_requests pr 
    JOIN users u ON pr.user_id = u.id 
    WHERE pr.id = ?
");
$stmt->execute([$request_id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    http_response_code(404);
    exit('Request not found');
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($request);
?>
