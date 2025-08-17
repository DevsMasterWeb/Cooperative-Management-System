<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: loans.php');
    exit;
}

if (isset($_GET['id'], $_GET['status'])) {
    $loan_id = (int) $_GET['id'];
    $status = $_GET['status'];

    // Allow only valid statuses
    $allowed_statuses = ['active', 'rejected', 'closed', 'default'];

    if (!in_array($status, $allowed_statuses)) {
        $_SESSION['error'] = "Invalid loan status.";
        header('Location: loans.php');
        exit;
    }

    try {
        // If closing a loan, check if it's fully paid
        if ($status === 'closed') {
            // Check if the loan exists
            $stmt = $pdo->prepare("SELECT * FROM loans WHERE id = ?");
            $stmt->execute([$loan_id]);
            $loan = $stmt->fetch();

            if (!$loan) {
                $_SESSION['error'] = "Loan not found.";
                header('Location: loans.php');
                exit;
            }

            // Calculate total due
            $total_due = $loan['amount'] + ($loan['amount'] * $loan['interest_rate'] * $loan['duration_months'] / 100);

            // Calculate total paid
            $stmt = $pdo->prepare("SELECT SUM(amount) as total_paid FROM loan_payments WHERE loan_id = ?");
            $stmt->execute([$loan_id]);
            $result = $stmt->fetch();
            $total_paid = $result['total_paid'] ?? 0;

            // Check if the loan is fully paid
            if ($total_paid < $total_due) {
                $_SESSION['error'] = "Cannot close loan - not fully paid yet.";
                header('Location: loan_view.php?id=' . $loan_id);
                exit;
            }
        }

        // Update loan status
        $stmt = $pdo->prepare("UPDATE loans SET status = ? WHERE id = ?");
        $stmt->execute([$status, $loan_id]);

        if ($status === 'closed') {
            $_SESSION['success'] = "Loan has been closed successfully.";
        } elseif ($status === 'default') {
            $_SESSION['success'] = "Loan has been marked as default.";
        } elseif ($status === 'active') {
            $_SESSION['success'] = "Loan approved and activated.";
        } elseif ($status === 'rejected') {
            $_SESSION['success'] = "Loan rejected successfully.";
        }

    } catch (PDOException $e) {
        $_SESSION['error'] = "Failed to update loan status: " . $e->getMessage();
    }
}

header('Location: loans.php');
exit;
