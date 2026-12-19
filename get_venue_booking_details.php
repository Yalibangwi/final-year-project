<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in and has venue admin role
if (!isLoggedIn() || !hasRole('venueadmin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

// Check if booking ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid booking ID']);
    exit();
}

$booking_id = (int)$_GET['id'];

try {
    // Get venue booking details with user and venue information
    $stmt = $pdo->prepare("
        SELECT 
            vb.*,
            u.full_name as user_name,
            u.email as user_email,
            v.name as venue_name
        FROM venue_bookings vb
        JOIN users u ON vb.user_id = u.id
        JOIN venues v ON vb.venue_id = v.id
        WHERE vb.id = ?
    ");
    
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Booking not found']);
        exit();
    }
    
    // Return the booking details
    echo json_encode([
        'success' => true,
        'data' => $booking
    ]);
    
} catch (Exception $e) {
    error_log("Error fetching venue booking details: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
}
?>
