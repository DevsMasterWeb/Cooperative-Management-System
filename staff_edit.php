<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $full_name = trim($_POST['full_name']);
    $role = trim($_POST['role']);
    $salary = floatval($_POST['salary']);
    $status = $_POST['status'];

    $stmt = $pdo->prepare("UPDATE staff SET full_name=?, role=?, salary=?, status=? WHERE id=?");
    $stmt->execute([$full_name, $role, $salary, $status, $id]);

    $_SESSION['success'] = "Staff updated successfully";
    header('Location: staff.php');
    exit;
}
