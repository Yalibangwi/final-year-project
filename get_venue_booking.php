<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

if (!isLoggedIn() || !hasRole('venueadmin')) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT vb.*, u.full_name as user_name, u.email as user_email, v.name as venue_name FROM venue_bookings vb JOIN users u ON vb.user_id = u.id JOIN venues v ON vb.venue_id = v.id WHERE vb.id = ?");
$stmt->execute([$id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit();
}

header('Content-Type: application/json');
echo json_encode($booking);

