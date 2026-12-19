<?php
// Catering Database Setup Script
// This script will create the missing catering tables and populate them with sample data

require_once 'db.php';

echo "<h2>Catering Database Setup</h2>";
echo "<p>Setting up catering tables and sample data...</p>";

try {
    // Read the simplified SQL file
    $sql = file_get_contents('add_catering_tables_simple.sql');
    
    if ($sql === false) {
        throw new Exception("Could not read add_catering_tables_simple.sql file");
    }
    
    // Split the SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    $success_count = 0;
    $error_count = 0;
    
    foreach ($statements as $statement) {
        if (empty($statement)) continue;
        
        try {
            $result = $pdo->exec($statement);
            if ($result !== false) {
                $success_count++;
                echo "<p style='color: green;'>✓ Executed: " . substr($statement, 0, 50) . "...</p>";
            } else {
                // This might be a SELECT statement or other non-executable statement
                $success_count++;
                echo "<p style='color: blue;'>ℹ Processed: " . substr($statement, 0, 50) . "...</p>";
            }
        } catch (Exception $e) {
            $error_count++;
            echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
            
            // If it's a duplicate key error, we can ignore it
            if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
                echo "<p style='color: orange;'>⚠ This index already exists - this is normal if tables were created before.</p>";
            }
        }
    }
    
    echo "<hr>";
    echo "<h3>Setup Complete!</h3>";
    echo "<p><strong>Successful statements:</strong> $success_count</p>";
    echo "<p><strong>Errors:</strong> $error_count</p>";
    
    if ($error_count == 0) {
        echo "<p style='color: green; font-weight: bold;'>All catering tables have been created successfully!</p>";
    } else {
        echo "<p style='color: orange;'>Some errors occurred, but this is normal if some tables or indexes already exist.</p>";
    }
    
    echo "<p>You can now:</p>";
    echo "<ul>";
    echo "<li>Access the Menu Management page</li>";
    echo "<li>Access the Package Management page</li>";
    echo "<li>Access the Ordering Rules page</li>";
    echo "<li>Access the Catering Settings page</li>";
    echo "</ul>";
    
    echo "<p><strong>Quick Links:</strong></p>";
    echo "<p><a href='catering_menu.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block;'>📋 Menu Management</a> ";
    echo "<a href='catering_packages.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block;'>📦 Package Management</a> ";
    echo "<a href='catering_rules.php' style='background: #ffc107; color: #212529; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block;'>📜 Ordering Rules</a> ";
    echo "<a href='catering_settings.php' style='background: #6f42c1; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block;'>⚙️ Catering Settings</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red; font-weight: bold;'>Fatal Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><small>Setup script completed at: " . date('Y-m-d H:i:s') . "</small></p>";
?>
