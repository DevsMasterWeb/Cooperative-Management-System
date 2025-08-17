<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Dashboard statistics
$stats = $pdo->query(
    "SELECT 
        (SELECT COUNT(*) FROM customers) AS total_customers,
        (SELECT COUNT(*) FROM savings_accounts) AS total_savings,
        (SELECT SUM(balance) FROM savings_accounts) AS total_savings_balance,
        (SELECT SUM(amount) FROM loans WHERE status = 'active') AS total_loans_balance"
)->fetch(PDO::FETCH_ASSOC);

// Counts for active loans and pending approvals
$active_loans_count = $pdo->query("SELECT COUNT(*) FROM loans WHERE status='active'")->fetchColumn();
$pending_count = $pdo->query("SELECT COUNT(*) FROM loans WHERE status='pending'")->fetchColumn();
$pending_amount = $pdo->query("SELECT SUM(amount) FROM loans WHERE status='pending'")->fetchColumn();

// Recent transactions
$recent_transactions = $pdo->query(
    "SELECT st.*, sa.account_no, c.full_name 
     FROM savings_transactions st
     JOIN savings_accounts sa ON st.account_id = sa.id
     JOIN customers c ON sa.customer_id = c.id
     ORDER BY st.created_at DESC LIMIT 5"
)->fetchAll(PDO::FETCH_ASSOC);

// Pending loans needing approval
$pending_loans = [];
if ($_SESSION['role'] === 'manager') {
    $pending_loans = $pdo->query(
        "SELECT l.*, c.full_name 
         FROM loans l
         JOIN customers c ON l.customer_id = c.id
         WHERE l.status = 'pending'
         ORDER BY l.created_at DESC LIMIT 5"
    )->fetchAll(PDO::FETCH_ASSOC);
}

// Financial Reports
$total_income = $pdo->query("SELECT SUM(interest_amount) FROM loan_payments")->fetchColumn();
$total_expenses = $pdo->query("SELECT SUM(salary) FROM staff")->fetchColumn(); // Assuming staff salaries are the only expenses
$profit_loss = $total_income - $total_expenses;

// Top earning loans by interest
$top_earning_loans = $pdo->query("
    SELECT l.loan_no, c.full_name, SUM(lp.interest_amount) as total_interest
    FROM loan_payments lp
    JOIN loans l ON lp.loan_id = l.id
    JOIN customers c ON l.customer_id = c.id
    GROUP BY lp.loan_id
    ORDER BY total_interest DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Cooperative Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <div class="bg-blue-800 text-white w-64 p-4">
            <div class="flex items-center mb-8">
                <img src="https://placehold.co/40x40" alt="Cooperative logo" class="h-10 w-10 rounded-full">
                <span class="ml-2 text-xl font-semibold">Nepal Co-op</span>
            </div>
            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center p-2 rounded hover:bg-blue-700"><span class="ml-3">Dashboard</span></a>
                <a href="customers.php" class="flex items-center p-2 rounded hover:bg-blue-700"><span class="ml-3">Customers</span></a>
                <a href="savings.php" class="flex items-center p-2 rounded hover:bg-blue-700"><span class="ml-3">Savings</span></a>
                <a href="loans.php" class="flex items-center p-2 rounded hover:bg-blue-700"><span class="ml-3">Loans</span></a>
                <a href="staff.php" class="flex items-center p-2 rounded hover:bg-blue-700"><span class="ml-3">Staff Salaries</span></a>
                <a href="financial_reports.php" class="flex items-center p-2 rounded hover:bg-blue-700"><span class="ml-3">Financial Reports</span></a>
                <a href="logout.php" class="flex items-center p-2 rounded hover:bg-blue-700"><span class="ml-3">Logout</span></a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <header class="flex justify-between items-center mb-8">
                <h1 class="text-2xl font-bold">Dashboard</h1>
                <div class="flex items-center space-x-4">
                    <div class="flex items-center space-x-2">
                        <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                        <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full">
                            <?php echo ucfirst($_SESSION['role']); ?>
                        </span>
                    </div>
                </div>
            </header>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Total Customers -->
                <div class="bg-white p-6 rounded-lg shadow">
                    <div class="flex justify-between">
                        <div>
                            <p class="text-gray-500">Total Customers</p>
                            <h3 class="text-2xl font-bold"><?php echo $stats['total_customers']; ?></h3>
                        </div>
                    </div>
                </div>

                <!-- Total Savings -->
                <div class="bg-white p-6 rounded-lg shadow">
                    <div class="flex justify-between">
                        <div>
                            <p class="text-gray-500">Total Savings</p>
                            <h3 class="text-2xl font-bold">Rs. <?php echo number_format($stats['total_savings_balance'], 2); ?></h3>
                            <p class="text-sm text-gray-500"><?php echo $stats['total_savings']; ?> accounts</p>
                        </div>
                    </div>
                </div>

                <!-- Active Loans -->
                <div class="bg-white p-6 rounded-lg shadow">
                    <div class="flex justify-between">
                        <div>
                            <p class="text-gray-500">Active Loans</p>
                            <h3 class="text-2xl font-bold">Rs. <?php echo number_format($stats['total_loans_balance'], 2); ?></h3>
                            <p class="text-sm text-gray-500"><?php echo $active_loans_count; ?> loans</p>
                        </div>
                    </div>
                </div>

                <!-- Pending Approvals -->
                <div class="bg-white p-6 rounded-lg shadow">
                    <div class="flex justify-between">
                        <div>
                            <p class="text-gray-500">Pending Approvals</p>
                            <h3 class="text-2xl font-bold">Rs. <?php echo number_format($pending_amount ?? 0, 2); ?></h3>
                            <p class="text-sm text-gray-500"><?php echo $pending_count; ?> loans waiting</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="bg-white p-6 rounded-lg shadow mb-8">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-semibold">Recent Transactions</h2>
                    <a href="transactions.php" class="text-blue-600 hover:text-blue-800">View All</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Account</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($recent_transactions as $transaction): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M j, Y', strtotime($transaction['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($transaction['account_no']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($transaction['full_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo ucfirst($transaction['transaction_type']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium <?php echo $transaction['transaction_type'] === 'deposit' ? 'text-green-600' : 'text-red-600'; ?>">
                                    <?php echo ($transaction['transaction_type'] === 'deposit' ? '+' : '-') . ' Rs. ' . number_format($transaction['amount'], 2); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pending Loans (for managers) -->
            <?php if ($_SESSION['role'] === 'manager' && count($pending_loans) > 0): ?>
            <div class="bg-white p-6 rounded-lg shadow">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-semibold">Pending Loan Approvals</h2>
                    <a href="loans.php?status=pending" class="text-blue-600 hover:text-blue-800">View All</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Loan No</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($pending_loans as $loan): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($loan['loan_no']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($loan['full_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    Rs. <?php echo number_format($loan['amount'], 2); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $loan['duration_months']; ?> months
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <a href="loan_approve.php?id=<?php echo $loan['id']; ?>" class="text-green-600 hover:text-green-800 mr-3">Approve</a>
                                    <a href="loan_reject.php?id=<?php echo $loan['id']; ?>" class="text-red-600 hover:text-red-800">Reject</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Financial Overview -->
            <div class="bg-white p-6 rounded-lg shadow mt-8">
                <h2 class="text-xl font-semibold mb-6">Financial Overview</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div class="bg-green-50 p-4 rounded-lg">
                        <h3 class="font-semibold mb-2 text-green-800">Total Income</h3>
                        <p class="text-2xl font-bold">Rs. <?php echo number_format($total_income, 2); ?></p>
                    </div>
                    <div class="bg-red-50 p-4 rounded-lg">
                        <h3 class="font-semibold mb-2 text-red-800">Total Expenses</h3>
                        <p class="text-2xl font-bold">Rs. <?php echo number_format($total_expenses, 2); ?></p>
                    </div>
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <h3 class="font-semibold mb-2 text-blue-800">Profit/Loss</h3>
                        <p class="text-2xl font-bold <?php echo $profit_loss >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                            Rs. <?php echo number_format($profit_loss, 2); ?>
                        </p>
                    </div>
                </div>
                <canvas id="financialChart" height="100"></canvas>
            </div>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('financialChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Savings', 'Loans'],
                datasets: [{
                    label: 'Total Amount (Rs.)',
                    data: [
                        <?php echo $stats['total_savings_balance']; ?>,
                        <?php echo $stats['total_loans_balance']; ?>
                    ],
                    backgroundColor: [
                        'rgba(59, 130, 246, 0.7)',
                        'rgba(139, 92, 246, 0.7)'
                    ],
                    borderColor: [
                        'rgba(59, 130, 246, 1)',
                        'rgba(139, 92, 246, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                scales: { y: { beginAtZero: true } }
            }
        });
    </script>
</body>
</html>
