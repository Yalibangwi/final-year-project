<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

if (!isLoggedIn() || !hasRole('cateringadmin')) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT cr.*, u.full_name as user_name, u.email as user_email FROM catering_requests cr JOIN users u ON cr.user_id = u.id WHERE cr.id = ?");
$stmt->execute([$id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit();
}

header('Content-Type: application/json');
echo json_encode($request);

