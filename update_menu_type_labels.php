<?php
session_start();
require_once 'db.php';

// Check if user is logged in and has catering admin role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'cateringadmin') {
    echo "Access denied. Please log in as a catering admin.";
    exit;
}

echo "<h2>Update Menu Type Labels</h2>";

try {
    // Find records with "SELECTED MENU ITEMS" and update them to "Selected Menu"
    $stmt = $pdo->prepare("
        SELECT id, menu_type 
        FROM catering_requests 
        WHERE menu_type LIKE '%SELECTED MENU ITEMS%'
    ");
    $stmt->execute();
    $records_to_update = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Found " . count($records_to_update) . " records with 'SELECTED MENU ITEMS' that need updating.</p>";
    
    if (!empty($records_to_update)) {
        echo "<h3>Records to be updated:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Current Menu Type (First 100 chars)</th></tr>";
        
        foreach ($records_to_update as $record) {
            echo "<tr>";
            echo "<td>{$record['id']}</td>";
            echo "<td>" . htmlspecialchars(substr($record['menu_type'], 0, 100)) . "...</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Update the records
        $update_stmt = $pdo->prepare("
            UPDATE catering_requests 
            SET menu_type = REPLACE(menu_type, 'SELECTED MENU ITEMS:', 'Selected Menu:')
            WHERE menu_type LIKE '%SELECTED MENU ITEMS%'
        ");
        
        $update_stmt->execute();
        $updated_count = $update_stmt->rowCount();
        
        echo "<p style='color: green; font-weight: bold;'>✅ Successfully updated {$updated_count} records!</p>";
        echo "<p>All 'SELECTED MENU ITEMS:' labels have been changed to 'Selected Menu:'</p>";
        
    } else {
        echo "<p style='color: blue;'>✅ No records found with 'SELECTED MENU ITEMS' - all records are already using the correct format.</p>";
    }
    
    // Show current status
    echo "<h3>Current Status:</h3>";
    
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(CASE WHEN menu_type LIKE '%SELECTED MENU ITEMS%' THEN 1 END) as old_format,
            COUNT(CASE WHEN menu_type LIKE '%Selected Menu:%' THEN 1 END) as new_format,
            COUNT(*) as total_records
        FROM catering_requests
    ");
    $stmt->execute();
    $status = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<ul>";
    echo "<li>Total catering requests: {$status['total_records']}</li>";
    echo "<li>Using 'SELECTED MENU ITEMS': {$status['old_format']}</li>";
    echo "<li>Using 'Selected Menu': {$status['new_format']}</li>";
    echo "</ul>";
    
    if ($status['old_format'] == 0) {
        echo "<p style='color: green; font-weight: bold;'>🎉 All records are now using the consistent 'Selected Menu:' format!</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>
