<?php
session_start();
require 'config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    $_SESSION['error'] = "You don't have permission to perform this action";
    header('Location: staff.php');
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid staff ID";
    header('Location: staff.php');
    exit;
}

$staff_id = (int)$_GET['id'];

try {
    $pdo->beginTransaction();
    
    // Delete related payroll records first
    $stmt = $pdo->prepare("DELETE FROM staff_salaries WHERE staff_id = ?");
    $stmt->execute([$staff_id]);
    
    // Then delete the staff member
    $stmt = $pdo->prepare("DELETE FROM staff WHERE id = ?");
    $stmt->execute([$staff_id]);
    
    $pdo->commit();
    
    $_SESSION['success'] = "Staff member deleted successfully";
} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['error'] = "Failed to delete staff: " . $e->getMessage();
}

header('Location: staff.php');
exit;
?>
