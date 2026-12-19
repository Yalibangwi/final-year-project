<?php
$host = 'localhost';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Available Databases:</h2>";
    $stmt = $pdo->query("SHOW DATABASES");
    $databases = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($databases as $db) {
        echo "<p><strong>$db</strong></p>";
        
        // Check if this database has venue-related tables
        try {
            $pdo->exec("USE `$db`");
            $stmt = $pdo->query("SHOW TABLES LIKE 'venue_%'");
            $venue_tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (!empty($venue_tables)) {
                echo "<ul>";
                foreach ($venue_tables as $table) {
                    echo "<li>$table</li>";
                    
                    // Check if venue_bookings table has is_hidden column
                    if ($table === 'venue_bookings') {
                        try {
                            $stmt = $pdo->query("SHOW COLUMNS FROM venue_bookings LIKE 'is_hidden'");
                            if ($stmt->rowCount() > 0) {
                                echo "  ✓ has is_hidden column";
                            } else {
                                echo "  ❌ missing is_hidden column";
                            }
                        } catch (Exception $e) {
                            echo "  ❌ error checking columns";
                        }
                    }
                }
                echo "</ul>";
            }
        } catch (Exception $e) {
            echo "<p>Error accessing $db: " . $e->getMessage() . "</p>";
        }
    }
    
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
