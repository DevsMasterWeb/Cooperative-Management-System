<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: customers.php');
    exit;
}

$id = $_GET['id'];

// Delete customer
$stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
if ($stmt->execute([$id])) {
    $_SESSION['success'] = "Customer deleted successfully";
} else {
    $_SESSION['error'] = "Failed to delete customer";
}

header('Location: customers.php');
exit;
?>
