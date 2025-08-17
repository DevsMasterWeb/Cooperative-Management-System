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

// Handle form submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $citizenship_no = trim($_POST['citizenship_no']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $customer_type = $_POST['customer_type'];

    if (empty($full_name)) $errors[] = "Full name is required";
    if (empty($citizenship_no)) $errors[] = "Citizenship no is required";
    if (empty($address)) $errors[] = "Address is required";
    if (empty($phone)) $errors[] = "Phone is required";

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "UPDATE customers SET full_name=?, citizenship_no=?, address=?, phone=?, email=?, customer_type=? WHERE id=?"
        );
        $stmt->execute([$full_name, $citizenship_no, $address, $phone, $email, $customer_type, $id]);
        $_SESSION['success'] = "Customer updated successfully";
        header('Location: customers.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Customer</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<div class="flex min-h-screen">
    <?php include 'sidebar.php'; ?>

    <div class="flex-1 p-8">
        <h1 class="text-2xl font-bold mb-6">Edit Customer</h1>

        <?php if(!empty($errors)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php foreach($errors as $error) echo "<p>$error</p>"; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="bg-white rounded-lg shadow p-6 space-y-4">
            <div>
                <label class="block mb-2 text-gray-700">Full Name *</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($customer['full_name']); ?>" required class="w-full px-4 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-2 text-gray-700">Citizenship No *</label>
                <input type="text" name="citizenship_no" value="<?php echo htmlspecialchars($customer['citizenship_no']); ?>" required class="w-full px-4 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-2 text-gray-700">Address *</label>
                <textarea name="address" required class="w-full px-4 py-2 border rounded-lg"><?php echo htmlspecialchars($customer['address']); ?></textarea>
            </div>
            <div>
                <label class="block mb-2 text-gray-700">Phone *</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($customer['phone']); ?>" required class="w-full px-4 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-2 text-gray-700">Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($customer['email']); ?>" class="w-full px-4 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-2 text-gray-700">Customer Type *</label>
                <select name="customer_type" required class="w-full px-4 py-2 border rounded-lg">
                    <option value="saver" <?php if($customer['customer_type']=='saver') echo 'selected'; ?>>Saver</option>
                    <option value="borrower" <?php if($customer['customer_type']=='borrower') echo 'selected'; ?>>Borrower</option>
                    <option value="both" <?php if($customer['customer_type']=='both') echo 'selected'; ?>>Both</option>
                </select>
            </div>
            <div class="flex justify-end space-x-3">
                <a href="customers.php" class="px-4 py-2 border rounded-lg hover:bg-gray-100">Cancel</a>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Update</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
