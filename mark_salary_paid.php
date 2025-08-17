<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if(!isset($_GET['id'])){
    header('Location: staff.php');
    exit;
}

$id = $_GET['id'];
$stmt = $pdo->prepare("UPDATE staff_salaries SET status='paid' WHERE id=?");
$stmt->execute([$id]);

$_SESSION['success'] = "Salary marked as paid.";
header('Location: staff.php');
exit;
