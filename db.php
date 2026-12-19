<?php
$host = 'localhost';
$dbname = 'fyp';  // Changed from 'fyp' to 'e-isms'
$username = 'root'; // default XAMPP username
$password = '';     // default XAMPP password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>