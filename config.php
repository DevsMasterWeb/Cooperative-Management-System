<?php
session_start(); // Start the session
$host = 'fdb1032.awardspace.net';
$dbname = 'CMS_DB';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Database connection successful"; // Add this line for testing
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

?>
