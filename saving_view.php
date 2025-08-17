<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: savings.php');
    exit;
}

$account_id = $_GET['id'];

// Fetch savings account details
$stmt = $pdo->prepare("
    SELECT sa.*, c.full_name, c.phone, c.email 
    FROM savings_accounts sa
    JOIN customers c ON sa.customer_id = c.id
    WHERE sa.id = ?
");
$stmt->execute([$account_id]);
$account = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$account) {
    $_SESSION['error'] = "Savings account not found.";
    header('Location: savings.php');
    exit;
}

// Fetch account transactions
$stmt = $pdo->prepare("SELECT * FROM savings_transactions WHERE account_id = ? ORDER BY created_at DESC");
$stmt->execute([$account_id]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Savings Account Details - CMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <?php include 'sidebar.php'; ?>

        <div class="flex-1 p-8">
            <header class="flex justify-between items-center mb-8">
                <h1 class="text-2xl font-bold">Savings Account Details</h1>
                <a href="savings.php" class="bg-gray-200 px-4 py-2 rounded-lg hover:bg-gray-300">Back to Savings</a>
            </header>

            <!-- Account Info -->
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <h2 class="text-xl font-semibold mb-4">Account Info</h2>
                <div class="grid grid-cols-2 gap-4">
                    <div><strong>Account No:</strong> <?= htmlspecialchars($account['account_no']) ?></div>
                    <div><strong>Customer Name:</strong> <?= htmlspecialchars($account['full_name']) ?></div>
                    <div><strong>Account Type:</strong> <?= ucfirst($account['account_type']) ?></div>
                    <div><strong>Balance:</strong> Rs. <?= number_format($account['balance'], 2) ?></div>
                    <div><strong>Interest Rate:</strong> <?= $account['interest_rate'] ?>%</div>
                    <div><strong>Duration:</strong> <?= $account['duration_months'] ?> months</div>
                </div>
            </div>

            <!-- Transactions Info -->
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <h2 class="text-xl font-semibold mb-4">Transactions</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Transaction Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Transaction Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (!empty($transactions)): ?>
                                <?php foreach ($transactions as $transaction): ?>
                                    <tr>
                                        <td class="px-6 py-4"><?= $transaction['created_at'] ?></td>
                                        <td class="px-6 py-4"><?= ucfirst($transaction['transaction_type']) ?></td>
                                        <td class="px-6 py-4">Rs. <?= number_format($transaction['amount'], 2) ?></td>
                                        <td class="px-6 py-4"><?= htmlspecialchars($transaction['description']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="px-6 py-4 text-center text-gray-500">No transactions found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
