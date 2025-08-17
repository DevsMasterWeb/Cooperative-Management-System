<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';

// Handle new saving account creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_account'])) {
    $customer_id = $_POST['customer_id'];
    $account_type = $_POST['account_type'];
    $interest_rate = $_POST['interest_rate'];
    $initial_deposit = $_POST['initial_deposit'];
    $duration_months = ($account_type === 'fixed') ? $_POST['duration_months'] : null;

    // Generate account number
    $account_no = 'SAV-' . strtoupper(uniqid());

    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Create saving account
        $stmt = $pdo->prepare(
            "INSERT INTO savings_accounts (account_no, customer_id, account_type, balance, interest_rate, duration_months)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$account_no, $customer_id, $account_type, $initial_deposit, $interest_rate, $duration_months]);
        $account_id = $pdo->lastInsertId();
        
        // Record initial deposit
        $stmt = $pdo->prepare(
            "INSERT INTO savings_transactions (account_id, transaction_type, amount, description)
             VALUES (?, 'deposit', ?, 'Initial deposit')"
        );
        $stmt->execute([$account_id, $initial_deposit]);
        
        $pdo->commit();
        
        $_SESSION['success'] = 'Savings account created successfully';
        header('Location: savings.php');
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $errors[] = 'Failed to create account: ' . $e->getMessage();
    }
}

// Handle deposit/withdrawal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transaction'])) {
    $account_id = $_POST['account_id'];
    $transaction_type = $_POST['transaction_type'];
    $amount = $_POST['amount'];
    $description = $_POST['description'];

    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Record transaction
        $stmt = $pdo->prepare(
            "INSERT INTO savings_transactions (account_id, transaction_type, amount, description)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$account_id, $transaction_type, $amount, $description]);
        
        // Update account balance
        if ($transaction_type === 'deposit') {
            $stmt = $pdo->prepare(
                "UPDATE savings_accounts SET balance = balance + ? WHERE id = ?"
            );
        } else { // withdrawal
            // Check sufficient balance
            $stmt = $pdo->prepare("SELECT balance FROM savings_accounts WHERE id = ?");
            $stmt->execute([$account_id]);
            $account = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($account['balance'] < $amount) {
                throw new Exception("Insufficient balance for withdrawal");
            }
            
            $stmt = $pdo->prepare(
                "UPDATE savings_accounts SET balance = balance - ? WHERE id = ?"
            );
        }
        $stmt->execute([$amount, $account_id]);
        
        $pdo->commit();
        
        $_SESSION['success'] = 'Transaction completed successfully';
        header('Location: savings.php');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $errors[] = $e->getMessage();
    }
}

// Get all saving accounts with customer info
$query = "SELECT sa.*, c.full_name, c.phone 
          FROM savings_accounts sa
          JOIN customers c ON sa.customer_id = c.id";

// Add search filter if provided
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
if (!empty($search)) {
    $query .= " WHERE c.full_name LIKE :search OR sa.account_no LIKE :search";
}

$query .= " ORDER BY sa.created_at DESC";

$stmt = $pdo->prepare($query);
if (!empty($search)) {
    $stmt->bindValue(':search', "%$search%");
}
$stmt->execute();
$savings_accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get customers for dropdown
$customers = $pdo->query("SELECT id, full_name FROM customers")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Savings - Cooperative Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <header class="flex justify-between items-center mb-8">
                <h1 class="text-2xl font-bold">Savings Accounts</h1>
                <div class="flex items-center space-x-4">
                    <form method="GET" class="flex">
                        <input type="text" name="search" placeholder="Search..." 
                               value="<?php echo htmlspecialchars($search); ?>"
                               class="px-4 py-2 border rounded-l-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-r-lg hover:bg-blue-700">
                            Search
                        </button>
                    </form>
                    <button onclick="document.getElementById('add-account-modal').classList.remove('hidden')"
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        New Account
                    </button>
                </div>
            </header>

            <!-- Success Message -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Savings Accounts Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Account No</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Balance</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($savings_accounts as $account): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($account['account_no']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($account['full_name']); ?>
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        <?php echo htmlspecialchars($account['phone']); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo ucfirst($account['account_type']); ?>
                                    <?php if ($account['account_type'] === 'fixed'): ?>
                                        <br>(<?php echo $account['duration_months']; ?> months)
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    Rs. <?php echo number_format($account['balance'], 2); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <a href="saving_view.php?id=<?php echo $account['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-900 mr-3">View</a>
                                    <button onclick="showTransactionModal(<?php echo $account['id']; ?>, '<?php echo htmlspecialchars($account['account_no']); ?>', 'deposit')"
                                            class="text-green-600 hover:text-green-900 mr-3">Deposit</button>
                                    <?php if ($account['balance'] > 0): ?>
                                        <button onclick="showTransactionModal(<?php echo $account['id']; ?>, '<?php echo htmlspecialchars($account['account_no']); ?>', 'withdrawal')"
                                                class="text-purple-600 hover:text-purple-900">Withdraw</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($savings_accounts)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-gray-500">No savings accounts found</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Add Account Modal -->
            <div id="add-account-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
                <div class="bg-white rounded-lg p-6 w-full max-w-md">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl font-semibold">New Savings Account</h3>
                        <button onclick="document.getElementById('add-account-modal').classList.add('hidden')"
                                class="text-gray-500 hover:text-gray-700">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="create_account" value="1">
                        <div>
                            <label for="customer_id" class="block text-gray-700 mb-2">Customer *</label>
                            <select id="customer_id" name="customer_id" required
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Select Customer</option>
                                <?php foreach ($customers as $customer): ?>
                                <option value="<?php echo $customer['id']; ?>"><?php echo htmlspecialchars($customer['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="account_type" class="block text-gray-700 mb-2">Account Type *</label>
                            <select id="account_type" name="account_type" required
                                    onchange="toggleDurationField()"
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="daily">Daily Savings (5% interest)</option>
                                <option value="monthly">Monthly Savings (8% interest)</option>
                                <option value="fixed">Fixed Deposit (10% interest)</option>
                            </select>
                        </div>
                        <div id="duration-field" style="display: none;">
                            <label for="duration_months" class="block text-gray-700 mb-2">Duration (months) *</label>
                            <input type="number" id="duration_months" name="duration_months"
                                   min="1" max="60" value="12"
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="interest_rate" class="block text-gray-700 mb-2">Interest Rate (%) *</label>
                            <input type="number" id="interest_rate" name="interest_rate" step="0.01"
                                   value="5.00" required
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="initial_deposit" class="block text-gray-700 mb-2">Initial Deposit (Rs.) *</label>
                            <input type="number" id="initial_deposit" name="initial_deposit" step="0.01"
                                   min="100" required
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="flex justify-end space-x-3">
                            <button type="button" onclick="document.getElementById('add-account-modal').classList.add('hidden')"
                                    class="px-4 py-2 text-gray-700 border rounded-lg hover:bg-gray-100">
                                Cancel
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                Create Account
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Transaction Modal -->
            <div id="transaction-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
                <div class="bg-white rounded-lg p-6 w-full max-w-md">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl font-semibold" id="transaction-title">Account Transaction</h3>
                        <button onclick="document.getElementById('transaction-modal').classList.add('hidden')"
                                class="text-gray-500 hover:text-gray-700">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="transaction" value="1">
                        <input type="hidden" id="transaction-account-id" name="account_id">
                        <input type="hidden" id="transaction-type" name="transaction_type">
                        
                        <div>
                            <label class="block text-gray-700 mb-2">
                                Account: <span id="transaction-account-no" class="font-semibold"></span>
                            </label>
                        </div>
                        
                        <div>
                            <label for="transaction-amount" class="block text-gray-700 mb-2">Amount (Rs.) *</label>
                            <input type="number" id="transaction-amount" name="amount" step="0.01" min="100" required
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label for="transaction-description" class="block text-gray-700 mb-2">Description</label>
                            <textarea id="transaction-description" name="description"
                                      class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                        </div>
                        
                        <div class="flex justify-end space-x-3">
                            <button type="button" onclick="document.getElementById('transaction-modal').classList.add('hidden')"
                                    class="px-4 py-2 text-gray-700 border rounded-lg hover:bg-gray-100">
                                Cancel
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                Process Transaction
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
                // Toggle duration field based on account type
                function toggleDurationField() {
                    const accountType = document.getElementById('account_type').value;
                    const durationField = document.getElementById('duration-field');
                    
                    if (accountType === 'fixed') {
                        durationField.style.display = 'block';
                        document.getElementById('interest_rate').value = '10.00';
                    } else if (accountType === 'monthly') {
                        durationField.style.display = 'none';
                        document.getElementById('interest_rate').value = '8.00';
                    } else {
                        durationField.style.display = 'none';
                        document.getElementById('interest_rate').value = '5.00';
                    }
                }
                
                // Show transaction modal
                function showTransactionModal(accountId, accountNo, transactionType) {
                    document.getElementById('transaction-account-id').value = accountId;
                    document.getElementById('transaction-account-no').textContent = accountNo;
                    document.getElementById('transaction-type').value = transactionType;
                    
                    if (transactionType === 'deposit') {
                        document.getElementById('transaction-title').textContent = 'Deposit to Account';
                    } else {
                        document.getElementById('transaction-title').textContent = 'Withdraw from Account';
                    }
                    
                    document.getElementById('transaction-modal').classList.remove('hidden');
                }
            </script>
        </div>
    </div>
</body>
</html>
