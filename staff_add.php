<?php
session_start();
require 'config.php';

// Error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $full_name = trim($_POST['full_name']);
        $role = trim($_POST['role']);
        $salary = floatval($_POST['salary']);
        $status = $_POST['status'];

        // Basic validation
        if (empty($full_name) || empty($role) || $salary <= 0) {
            throw new Exception("Please fill all required fields with valid data");
        }

        $pdo->beginTransaction();

        // Insert staff
        $stmt = $pdo->prepare("INSERT INTO staff (full_name, role, salary, status) VALUES (?, ?, ?, ?)");
        if (!$stmt->execute([$full_name, $role, $salary, $status])) {
            throw new Exception("Failed to add staff");
        }

        // Get the new staff ID
        $staff_id = $pdo->lastInsertId();

        // Insert payroll record
        $month = date('Y-m-01');
        $stmt2 = $pdo->prepare("INSERT INTO staff_salaries (staff_id, salary_month, amount, status) VALUES (?, ?, ?, ?)");
        if (!$stmt2->execute([$staff_id, $month, $salary, 'unpaid'])) {
            throw new Exception("Failed to create payroll record");
        }

        $pdo->commit();
        
        $_SESSION['success'] = "Staff added successfully";
        header('Location: staff.php');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header('Location: staff.php');
        exit;
    }
}

// If not POST request, redirect
header('Location: staff.php');
exit;
?>
