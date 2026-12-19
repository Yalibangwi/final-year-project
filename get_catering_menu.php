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
    // Get current catering menu items from database (only available items)
    $stmt = $pdo->prepare("SELECT id, name, description, price, category, dietary_info, is_available FROM catering_menu WHERE is_available = 1 ORDER BY category, name");
    $stmt->execute();
    
    $menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group by category for better organization
    $grouped_menu = [];
    foreach ($menu_items as $item) {
        $category = $item['category'] ?: 'Uncategorized';
        if (!isset($grouped_menu[$category])) {
            $grouped_menu[$category] = [];
        }
        $grouped_menu[$category][] = $item;
    }
    
    // Get the last update time for menu items
    $stmt_update = $pdo->query("SELECT MAX(updated_at) as last_update FROM catering_menu");
    $last_update = $stmt_update->fetchColumn();
    
    // Return current menu items
    $response = [
        'success' => true,
        'menu_items' => $menu_items,
        'grouped_menu' => $grouped_menu,
        'timestamp' => date('Y-m-d H:i:s'),
        'last_menu_update' => $last_update,
        'total_items' => count($menu_items)
    ];
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    // Return default menu items if database error occurs
    $response = [
        'success' => true,
        'menu_items' => [
            ['id' => 1, 'name' => 'Grilled Chicken Breast', 'description' => 'Fresh grilled chicken with herbs', 'price' => 25.00, 'category' => 'Main Course', 'dietary_info' => 'High Protein'],
            ['id' => 2, 'name' => 'Caesar Salad', 'description' => 'Fresh greens with Caesar dressing', 'price' => 15.00, 'category' => 'Appetizers', 'dietary_info' => 'Vegetarian'],
            ['id' => 3, 'name' => 'Chocolate Cake', 'description' => 'Rich chocolate cake with frosting', 'price' => 12.00, 'category' => 'Desserts', 'dietary_info' => 'Contains Dairy']
        ],
        'grouped_menu' => [
            'Main Course' => [
                ['id' => 1, 'name' => 'Grilled Chicken Breast', 'description' => 'Fresh grilled chicken with herbs', 'price' => 25.00, 'category' => 'Main Course', 'dietary_info' => 'High Protein']
            ],
            'Appetizers' => [
                ['id' => 2, 'name' => 'Caesar Salad', 'description' => 'Fresh greens with Caesar dressing', 'price' => 15.00, 'category' => 'Appetizers', 'dietary_info' => 'Vegetarian']
            ],
            'Desserts' => [
                ['id' => 3, 'name' => 'Chocolate Cake', 'description' => 'Rich chocolate cake with frosting', 'price' => 12.00, 'category' => 'Desserts', 'dietary_info' => 'Contains Dairy']
            ]
        ],
        'timestamp' => date('Y-m-d H:i:s'),
        'note' => 'Using default menu items due to database error'
    ];
    
    echo json_encode($response);
}
?>
