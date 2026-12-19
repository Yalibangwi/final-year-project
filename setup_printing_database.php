<?php
// Database setup script for printing functionality
require_once 'db.php';

echo "<h2>Setting up Printing Database Tables...</h2>";

try {
    // Read and execute the SQL file
    $sql_file = 'create_printing_tables.sql';
    
    if (file_exists($sql_file)) {
        $sql_content = file_get_contents($sql_file);
        
        // Split SQL commands by semicolon
        $sql_commands = array_filter(array_map('trim', explode(';', $sql_content)));
        
        foreach ($sql_commands as $command) {
            if (!empty($command)) {
                try {
                    $pdo->exec($command);
                    echo "<p style='color: green;'>✓ Executed: " . substr($command, 0, 50) . "...</p>";
                } catch (PDOException $e) {
                    // Skip if table already exists or other non-critical errors
                    if (strpos($e->getMessage(), 'already exists') === false && 
                        strpos($e->getMessage(), 'Duplicate key name') === false) {
                        echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
                    } else {
                        echo "<p style='color: orange;'>⚠ Skipped (already exists): " . substr($command, 0, 50) . "...</p>";
                    }
                }
            }
        }
        
        echo "<h3 style='color: green;'>Database setup completed!</h3>";
        echo "<p>You can now access the <a href='printing_settings.php'>Printing Settings</a> page.</p>";
        
    } else {
        echo "<p style='color: red;'>Error: SQL file not found!</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Fatal Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='printing_settings.php'>Go to Printing Settings</a> | <a href='printing_admin_dashboard.php'>Go to Printing Admin Dashboard</a></p>";
?>
