<?php
// Simple script to create the database and tables
$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Connect to MySQL server (without specifying database)
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS fyp");
    echo "✅ Database 'fyp' created successfully!<br>";
    
    // Select the database
    $pdo->exec("USE fyp");
    
    // Read and execute SQL file
    $sql = file_get_contents('database.sql');
    if ($sql) {
        // Split by semicolons and execute each statement
        $statements = explode(';', $sql);
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        echo "✅ Database tables created successfully!<br>";
        echo "✅ Sample data inserted!<br>";
        echo "<br><strong>You can now use the system with these sample users:</strong><br>";
        echo "- Student: student@dwu.ac.pg / 123456<br>";
        echo "- Staff: staff@dwu.ac.pg / 123456<br>";
        echo "- Printing Admin: printing@dwu.ac.pg / 123456<br>";
        echo "- Catering Admin: catering@dwu.ac.pg / 123456<br>";
        echo "- Venue Admin: venue@dwu.ac.pg / 123456<br>";
    } else {
        echo "❌ Could not read database.sql file<br>";
    }
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}
?>
