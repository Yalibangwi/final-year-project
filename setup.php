<?php
echo "<h2>E-ISMS Setup Script</h2>";

// Test database connection
echo "<h3>1. Testing Database Connection</h3>";
try {
    require_once 'db.php';
    echo "✅ Database connection successful!<br>";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
    echo "<strong>Please ensure:</strong><br>";
    echo "- XAMPP MySQL is running<br>";
    echo "- Database 'fyp' exists<br>";
    echo "- Import database.sql file<br><br>";
}

// Create upload directories
echo "<h3>2. Creating Upload Directories</h3>";
$directories = [
    'uploads/profile_images',
    'uploads/payment_screenshots',
    'uploads/documents',
    'uploads/temp'
];

foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "✅ Created directory: $dir<br>";
        } else {
            echo "❌ Failed to create directory: $dir<br>";
        }
    } else {
        echo "✅ Directory already exists: $dir<br>";
    }
}

// Test functions file
echo "<h3>3. Testing Helper Functions</h3>";
try {
    require_once 'includes/functions.php';
    echo "✅ Functions file loaded successfully!<br>";
} catch (Exception $e) {
    echo "❌ Functions file error: " . $e->getMessage() . "<br>";
}

// Check if tables exist
echo "<h3>4. Checking Database Tables</h3>";
try {
    $tables = ['users', 'venues', 'venue_bookings', 'printing_requests', 'catering_requests'];
    foreach ($tables as $table) {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        if ($stmt->fetch()) {
            echo "✅ Table '$table' exists<br>";
        } else {
            echo "❌ Table '$table' missing<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Error checking tables: " . $e->getMessage() . "<br>";
}

echo "<h3>5. Setup Instructions</h3>";
echo "<ol>";
echo "<li><strong>Start XAMPP:</strong> Make sure Apache and MySQL are running</li>";
echo "<li><strong>Create Database:</strong> Open phpMyAdmin and create database 'fyp'</li>";
echo "<li><strong>Import Schema:</strong> Import the database.sql file into 'fyp' database</li>";
echo "<li><strong>Set Permissions:</strong> Ensure upload directories have write permissions</li>";
echo "<li><strong>Test Login:</strong> Use student@dwu.ac.pg / 123456 to test</li>";
echo "</ol>";

echo "<h3>6. Sample Users</h3>";
echo "<ul>";
echo "<li><strong>Student:</strong> student@dwu.ac.pg / 123456</li>";
echo "<li><strong>Staff:</strong> staff@dwu.ac.pg / 123456</li>";
echo "<li><strong>Printing Admin:</strong> printing@dwu.ac.pg / 123456</li>";
echo "<li><strong>Catering Admin:</strong> catering@dwu.ac.pg / 123456</li>";
echo "<li><strong>Venue Admin:</strong> venue@dwu.ac.pg / 123456</li>";
echo "</ul>";
?>
