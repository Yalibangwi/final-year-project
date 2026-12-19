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
    // Get current printing prices from database
    $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM printing_settings WHERE setting_key IN ('bw_price', 'color_price')");
    $stmt->execute();
    
    $prices = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $prices[$row['setting_key']] = $row['setting_value'];
    }
    
    // Return current prices
    $response = [
        'success' => true,
        'bw_price' => isset($prices['bw_price']) ? floatval($prices['bw_price']) : 2.00,
        'color_price' => isset($prices['color_price']) ? floatval($prices['color_price']) : 3.00,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    // Return default prices if database error occurs
    $response = [
        'success' => true,
        'bw_price' => 2.00,
        'color_price' => 3.00,
        'timestamp' => date('Y-m-d H:i:s'),
        'note' => 'Using default prices due to database error'
    ];
    
    echo json_encode($response);
}
?>
