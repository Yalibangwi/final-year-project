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
    // Get current active printing locations from database
    $stmt = $pdo->prepare("SELECT id, name, address FROM printing_locations WHERE is_active = 1 ORDER BY name");
    $stmt->execute();
    
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Return current locations
    $response = [
        'success' => true,
        'locations' => $locations,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    // Return default locations if database error occurs
    $response = [
        'success' => true,
        'locations' => [
            ['id' => 1, 'name' => 'Main Library', 'address' => 'Ground Floor, Main Library Building'],
            ['id' => 2, 'name' => 'Computer Lab A', 'address' => 'First Floor, Computer Science Building'],
            ['id' => 3, 'name' => 'Student Center', 'address' => 'Student Center, Room 101']
        ],
        'timestamp' => date('Y-m-d H:i:s'),
        'note' => 'Using default locations due to database error'
    ];
    
    echo json_encode($response);
}
?>
