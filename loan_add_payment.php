<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loan_id = $_POST['loan_id'];
    $principal = $_POST['principal_amount'];
    $interest = $_POST['interest_amount'];
    $date = $_POST['payment_date'];

    $stmt = $pdo->prepare("
        INSERT INTO loan_payments (loan_id, principal_amount, interest_amount, amount, payment_date)
        VALUES (?, ?, ?, ?, ?)
    ");
    $total = $principal + $interest;
    if ($stmt->execute([$loan_id, $principal, $interest, $total, $date])) {
        $_SESSION['success'] = "Payment added successfully.";
    } else {
        $_SESSION['error'] = "Failed to add payment.";
    }

    header('Location: loan_view.php?id=' . $loan_id);
    exit;
}
