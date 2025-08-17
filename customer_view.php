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
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    $_SESSION['error'] = "Customer not found.";
    header('Location: customers.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Customer</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<div class="flex min-h-screen">
    <?php include 'sidebar.php'; ?>

    <div class="flex-1 p-8">
        <h1 class="text-2xl font-bold mb-6">View Customer</h1>
        <div class="bg-white rounded-lg shadow p-6">
            <p><strong>ID:</strong> <?php echo $customer['id']; ?></p>
            <p><strong>Full Name:</strong> <?php echo htmlspecialchars($customer['full_name']); ?></p>
            <p><strong>Citizenship No:</strong> <?php echo htmlspecialchars($customer['citizenship_no']); ?></p>
            <p><strong>Address:</strong> <?php echo htmlspecialchars($customer['address']); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($customer['phone']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($customer['email']); ?></p>
            <p><strong>Customer Type:</strong> <?php echo ucfirst($customer['customer_type']); ?></p>
            <div class="mt-4">
                <a href="customers.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Back</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
