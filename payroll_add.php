<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $staff_id = intval($_POST['staff_id']);
        $salary_month = $_POST['salary_month'] . '-01'; // Add day component
        $amount = floatval($_POST['amount']);

        // Basic validation
        if (empty($staff_id) || empty($salary_month) || $amount <= 0) {
            throw new Exception("Please fill all required fields with valid data");
        }

        // Insert payroll record
        $stmt = $pdo->prepare("INSERT INTO staff_salaries (staff_id, salary_month, amount, status) VALUES (?, ?, ?, ?)");
        
        if (!$stmt->execute([$staff_id, $salary_month, $amount, 'unpaid'])) {
            $errorInfo = $stmt->errorInfo();
            throw new Exception("Database error: " . $errorInfo[2]);
        }

        $_SESSION['success'] = "Payroll record added successfully";
        header('Location: staff.php');
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header('Location: staff.php');
        exit;
    }
}

header('Location: staff.php');
exit;
?>
