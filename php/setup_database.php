<?php
$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Connect without specifying database
    $conn = new PDO("mysql:host=$host", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if it doesn't exist
    $conn->exec("CREATE DATABASE IF NOT EXISTS fyp");
    echo "Database 'fyp' created or already exists.\n";
    
    // Connect to the fyp database
    $conn = new PDO("mysql:host=$host;dbname=fyp", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Read and execute the database schema
    $schema = file_get_contents('database_schema.sql');
    $statements = explode(';', $schema);
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            try {
                $conn->exec($statement);
                echo "Executed: " . substr($statement, 0, 50) . "...\n";
            } catch (Exception $e) {
                echo "Error executing statement: " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "\nDatabase setup completed successfully!\n";
    
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?> 