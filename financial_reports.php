<?php
session_start();
require 'config.php';

// Verify manager access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: dashboard.php');
    exit;
}

// Get current fiscal year
$current_year = date('Y');
$current_month = date('m');

// Financial calculations
try {
    // STAFF SALARIES
    $staff_salaries = $pdo->query("
        SELECT 
            s.full_name,
            ss.amount, 
            ss.salary_month,
            ss.status
        FROM staff_salaries ss
        JOIN staff s ON ss.staff_id = s.id
        ORDER BY ss.salary_month DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $total_salaries = array_sum(array_column($staff_salaries, 'amount'));
    
    // SAVINGS ACCOUNTS
    $savings_data = $pdo->query("
        SELECT 
            sa.account_type,
            COUNT(*) as count,
            SUM(balance) as total_balance
        FROM savings_accounts sa
        GROUP BY sa.account_type
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $total_savings = $pdo->query("SELECT SUM(balance) FROM savings_accounts")->fetchColumn();
    
    // LOAN INTEREST INCOME
    $loan_income = $pdo->query("
        SELECT 
            YEAR(payment_date) as year,
            MONTH(payment_date) as month,
            SUM(interest_amount) as monthly_interest
        FROM loan_payments
        GROUP BY YEAR(payment_date), MONTH(payment_date)
        ORDER BY year DESC, month DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $total_interest = array_sum(array_column($loan_income, 'monthly_interest'));
    
    // PROFIT CALCULATION
    $profit_loss = $total_interest - $total_salaries;

    // TRANSACTION REPORT
    $transactions = $pdo->query("
        SELECT 
            'salary' as type,
            CONCAT('Salary: ', s.full_name) as description,
            ss.amount as amount,
            ss.salary_month as date,
            'expense' as category
        FROM staff_salaries ss
        JOIN staff s ON ss.staff_id = s.id
        
        UNION ALL
        
        SELECT 
            'interest' as type,
            CONCAT('Loan Interest: ', l.loan_no) as description,
            lp.interest_amount as amount,
            lp.payment_date as date,
            'income' as category
        FROM loan_payments lp
        JOIN loans l ON lp.loan_id = l.id
        
        UNION ALL
        
        SELECT 
            'saving' as type,
            CONCAT('Saving Deposit: ', c.full_name) as description,
            st.amount as amount,
            st.created_at as date,
            'income' as category
        FROM savings_transactions st
        JOIN savings_accounts sa ON st.account_id = sa.id
        JOIN customers c ON sa.customer_id = c.id
        WHERE st.transaction_type = 'deposit'
        
        UNION ALL
        
        SELECT 
            'withdrawal' as type,
            CONCAT('Saving Withdrawal: ', c.full_name) as description,
            st.amount as amount,
            st.created_at as date,
            'expense' as category
        FROM savings_transactions st
        JOIN savings_accounts sa ON st.account_id = sa.id
        JOIN customers c ON sa.customer_id = c.id
        WHERE st.transaction_type = 'withdrawal'
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Calculate totals for transactions
    $total_income = array_sum(array_column(array_filter($transactions, fn($t) => $t['category'] === 'income'), 'amount'));
    $total_expenses = array_sum(array_column(array_filter($transactions, fn($t) => $t['category'] === 'expense'), 'amount'));
    $net_profit = $total_income - $total_expenses;

    // BALANCE SHEET DATA
    // Assets
    $assets = [
        'Cash' => $pdo->query("SELECT SUM(balance) FROM savings_accounts")->fetchColumn(),
        'Loans Receivable' => $pdo->query("SELECT SUM(amount) FROM loans WHERE status = 'active'")->fetchColumn()
    ];
    $total_assets = array_sum($assets);
    
    // Liabilities
    $liabilities = [
        'Customer Savings' => $pdo->query("SELECT SUM(balance) FROM savings_accounts")->fetchColumn()
    ];
    $total_liabilities = array_sum($liabilities);
    
    // Equity
    $equity = $total_assets - $total_liabilities;

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Reports - CMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <h1 class="text-2xl font-bold mb-6">Financial Reports</h1>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-blue-50 p-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold mb-2">Total Savings</h3>
                    <p class="text-3xl font-bold">Rs. <?= number_format($total_savings, 2) ?></p>
                </div>
                
                <div class="bg-green-50 p-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold mb-2">Loan Interest Income</h3>
                    <p class="text-3xl font-bold">Rs. <?= number_format($total_interest, 2) ?></p>
                </div>
                
                <div class="bg-purple-50 p-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold mb-2">Staff Salaries</h3>
                    <p class="text-3xl font-bold">Rs. <?= number_format($total_salaries, 2) ?></p>
                </div>
            </div>

            <!-- Staff Salaries Section -->
            <div class="bg-white p-6 rounded-lg shadow mb-8">
                <h2 class="text-xl font-semibold mb-4">Staff Salary Payments</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Month</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($staff_salaries as $salary): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($salary['full_name']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">Rs. <?= number_format($salary['amount'], 2) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?= date('F Y', strtotime($salary['salary_month'])) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs rounded-full <?= $salary['status'] === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                        <?= ucfirst($salary['status']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Savings Accounts Breakdown -->
            <div class="bg-white p-6 rounded-lg shadow mb-8">
                <h2 class="text-xl font-semibold mb-4">Savings Accounts</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Account Type</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Count</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Balance</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($savings_data as $saving): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= ucfirst($saving['account_type']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= $saving['count'] ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">Rs. <?= number_format($saving['total_balance'], 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div>
                        <canvas id="savingsChart" height="200"></canvas>
                    </div>
                </div>
            </div>

            <!-- Loan Interest Income -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h2 class="text-xl font-semibold mb-4">Loan Interest Income</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Month</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Interest Earned</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($loan_income as $income): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= date('F Y', mktime(0, 0, 0, $income['month'], 1, $income['year'])) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">Rs. <?= number_format($income['monthly_interest'], 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div>
                        <canvas id="loanIncomeChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Transaction Report -->
            <div class="bg-white p-6 rounded-lg shadow mb-8">
                <h2 class="text-xl font-semibold mb-4">Transaction Report</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($transactions as $transaction): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?= date('M j, Y', strtotime($transaction['date'])) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($transaction['description']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs rounded-full <?= $transaction['category'] === 'income' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                        <?= ucfirst($transaction['category']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap <?= $transaction['category'] === 'income' ? 'text-green-600' : 'text-red-600' ?>">
                                    <?= $transaction['category'] === 'income' ? '+' : '-' ?> Rs. <?= number_format($transaction['amount'], 2) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-gray-500">No transactions found</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Balance Sheet -->
            <div class="bg-white p-6 rounded-lg shadow mb-8">
                <h2 class="text-xl font-semibold mb-4">Balance Sheet</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Assets -->
                    <div>
                        <h3 class="text-lg font-semibold mb-2 bg-blue-50 px-4 py-2 rounded">Assets</h3>
                        <table class="min-w-full divide-y divide-gray-200">
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($assets as $name => $value): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= $name ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">Rs. <?= number_format($value, 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="border-t-2 border-gray-200">
                                    <td class="px-6 py-4 whitespace-nowrap font-semibold">Total Assets</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right font-semibold">Rs. <?= number_format($total_assets, 2) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Liabilities & Equity -->
                    <div>
                        <h3 class="text-lg font-semibold mb-2 bg-blue-50 px-4 py-2 rounded">Liabilities</h3>
                        <table class="min-w-full divide-y divide-gray-200">
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($liabilities as $name => $value): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= $name ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">Rs. <?= number_format($value, 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <h3 class="text-lg font-semibold mt-4 mb-2 bg-blue-50 px-4 py-2 rounded">Equity</h3>
                        <table class="min-w-full divide-y divide-gray-200">
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">Retained Earnings</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">Rs. <?= number_format($equity, 2) ?></td>
                                </tr>
                                <tr class="border-t-2 border-gray-200">
                                    <td class="px-6 py-4 whitespace-nowrap font-semibold">Total Liabilities & Equity</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right font-semibold">Rs. <?= number_format($total_liabilities + $equity, 2) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Savings Chart
        const savingsCtx = document.getElementById('savingsChart').getContext('2d');
        new Chart(savingsCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($savings_data, 'account_type')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($savings_data, 'total_balance')) ?>,
                    backgroundColor: ['#3B82F6', '#10B981', '#8B5CF6', '#EF4444']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });

        // Loan Income Chart
        const loanCtx = document.getElementById('loanIncomeChart').getContext('2d');
        new Chart(loanCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_map(function($item) {
                    return date('M Y', mktime(0, 0, 0, $item['month'], 1, $item['year']));
                }, $loan_income)) ?>,
                datasets: [{
                    label: 'Interest Income',
                    data: <?= json_encode(array_column($loan_income, 'monthly_interest')) ?>,
                    backgroundColor: '#10B981'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
