<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

try {
    // Get current available venues from database
    $stmt = $pdo->prepare("SELECT id, name, hourly_rate, capacity, description FROM venues WHERE is_available = 1 AND is_maintenance = 0 ORDER BY name");
    $stmt->execute();
    
    $venues = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Return current venues
    $response = [
        'success' => true,
        'venues' => $venues,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    // Return default venues if database error occurs
    $response = [
        'success' => true,
        'venues' => [
            ['id' => 1, 'name' => 'Main Auditorium', 'hourly_rate' => 50.00, 'capacity' => 200, 'description' => 'Large auditorium for major events'],
            ['id' => 2, 'name' => 'Conference Room A', 'hourly_rate' => 25.00, 'capacity' => 50, 'description' => 'Medium conference room'],
            ['id' => 3, 'name' => 'Seminar Room 1', 'hourly_rate' => 15.00, 'capacity' => 30, 'description' => 'Small seminar room']
        ],
        'timestamp' => date('Y-m-d H:i:s'),
        'note' => 'Using default venues due to database error'
    ];
    
    echo json_encode($response);
}
?>
