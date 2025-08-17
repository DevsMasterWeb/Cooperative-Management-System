<?php
session_start();
require 'config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    $_SESSION['error'] = "Unauthorized access";
    header('Location: staff.php');
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid payroll ID";
    header('Location: staff.php');
    exit;
}

try {
    $payroll_id = (int)$_GET['id'];
    
    $stmt = $pdo->prepare("DELETE FROM staff_salaries WHERE id = ?");
    $stmt->execute([$payroll_id]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['success'] = "Payroll record deleted successfully";
    } else {
        $_SESSION['error'] = "No payroll record found with that ID";
    }
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}

header('Location: staff.php');
exit;
?>
