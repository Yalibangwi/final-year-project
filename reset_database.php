<?php
$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Connect to MySQL
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Drop and recreate database
    $pdo->exec("DROP DATABASE IF EXISTS fyp");
    $pdo->exec("CREATE DATABASE fyp");
    echo "✅ Database reset successfully<br>";
    
    // Select the database
    $pdo->exec("USE fyp");
    
    // Create tables and insert data
    $sql = file_get_contents('database_schema.sql');
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $pdo->exec($statement);
                echo "✅ Executed: " . substr($statement, 0, 50) . "...<br>";
            } catch (PDOException $e) {
                echo "❌ Error executing: " . substr($statement, 0, 50) . "...<br>";
                echo "Error message: " . $e->getMessage() . "<br><br>";
            }
        }
    }
    
    echo "<br>✅ Database setup complete!<br>";
    echo "<br><strong>You can now login with:</strong><br>";
    echo "- Student: student@dwu.ac.pg / 123456<br>";
    echo "- Staff: staff@dwu.ac.pg / 123456<br>";
    echo "- Printing Admin: printing@dwu.ac.pg / 123456<br>";
    echo "- Catering Admin: catering@dwu.ac.pg / 123456<br>";
    echo "- Venue Admin: venue@dwu.ac.pg / 123456<br>";
    
} catch(PDOException $e) {
    echo "❌ Connection failed: " . $e->getMessage();
}
?>
