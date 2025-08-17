<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';

// Handle new loan creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_loan'])) {
    $customer_id = $_POST['customer_id'];
    $amount = $_POST['amount'];
    $interest_rate = $_POST['interest_rate'];
    $duration_months = $_POST['duration_months'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $purpose = $_POST['purpose'];

    $loan_no = 'LN-' . strtoupper(uniqid());

    try {
        $stmt = $pdo->prepare("
            INSERT INTO loans (loan_no, customer_id, amount, interest_rate, duration_months, start_date, end_date, purpose, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([$loan_no, $customer_id, $amount, $interest_rate, $duration_months, $start_date, $end_date, $purpose]);
        $_SESSION['success'] = 'Loan created successfully';
        header('Location: loans.php');
        exit;
    } catch (PDOException $e) {
        $errors[] = 'Failed to create loan: ' . $e->getMessage();
    }
}

// Search filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch loans with calculated interest
$sql = "
    SELECT l.*, c.full_name,
           (l.amount * l.interest_rate * l.duration_months / 100) AS total_interest
    FROM loans l
    LEFT JOIN customers c ON l.customer_id = c.id
";
if (!empty($search)) {
    $sql .= " WHERE c.full_name LIKE :search OR l.loan_no LIKE :search";
}
$sql .= " ORDER BY l.created_at DESC";
$stmt = $pdo->prepare($sql);
if (!empty($search)) $stmt->bindValue(':search', "%$search%");
$stmt->execute();
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch customers for dropdown
$customers = $pdo->query("SELECT id, full_name FROM customers")->fetchAll(PDO::FETCH_ASSOC);

function getStatusColor($status) {
    switch ($status) {
        case 'active': return 'bg-green-100 text-green-800';
        case 'pending': return 'bg-yellow-100 text-yellow-800';
        case 'approved': return 'bg-blue-100 text-blue-800';
        case 'rejected': return 'bg-red-100 text-red-800';
        case 'closed': return 'bg-gray-100 text-gray-800';
        case 'default': return 'bg-red-200 text-red-900';
        default: return 'bg-gray-100 text-gray-800';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Loans - CMS</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<div class="flex min-h-screen">
    <?php include 'sidebar.php'; ?>

    <div class="flex-1 p-8">
        <header class="flex justify-between items-center mb-8">
            <h1 class="text-2xl font-bold">Loans</h1>
            <div class="flex items-center space-x-4">
                <form method="GET" class="flex">
                    <input type="text" name="search" placeholder="Search by customer or loan no..." 
                           value="<?= htmlspecialchars($search) ?>"
                           class="px-4 py-2 border rounded-l-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-r-lg hover:bg-blue-700">
                        Search
                    </button>
                </form>
                <button onclick="document.getElementById('add-loan-modal').classList.remove('hidden')"
                        class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                    New Loan
                </button>
            </div>
        </header>

        <!-- Success/Error messages -->
        <?php if (!empty($errors)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <!-- Loans Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Loan No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Interest</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($loans)): ?>
                            <?php foreach ($loans as $loan): ?>
                                <tr>
                                    <td class="px-6 py-4"><?= htmlspecialchars($loan['loan_no']) ?></td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($loan['full_name']) ?></td>
                                    <td class="px-6 py-4">Rs. <?= number_format($loan['amount'], 2) ?></td>
                                    <td class="px-6 py-4">Rs. <?= number_format($loan['total_interest'], 2) ?></td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-1 text-xs rounded-full <?= getStatusColor($loan['status']) ?>">
                                            <?= ucfirst($loan['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="loan_view.php?id=<?= $loan['id'] ?>" class="text-blue-600 hover:text-blue-900 mr-3">View</a>
                                        <?php if($_SESSION['role']=='manager'): ?>
                                            <?php if($loan['status']=='pending'): ?>
                                                <a href="loan_status_update.php?id=<?= $loan['id']; ?>&status=active" class="text-green-600 hover:text-green-900 mr-2">Approve</a>
                                                <a href="loan_status_update.php?id=<?= $loan['id']; ?>&status=rejected" class="text-red-600 hover:text-red-900">Reject</a>
                                            <?php elseif($loan['status']=='active'): ?>
                                                <a href="loan_status_update.php?id=<?= $loan['id']; ?>&status=closed" class="text-blue-600 hover:text-blue-900 mr-2">Close</a>
                                                <a href="loan_status_update.php?id=<?= $loan['id']; ?>&status=default" class="text-yellow-600 hover:text-yellow-900">Default</a>
                                            <?php endif; ?>
                                        <?php elseif($loan['status']=='approved' || $loan['status']=='active'): ?>
                                            <a href="loan_payment.php?id=<?= $loan['id'] ?>" class="text-green-600 hover:text-green-900">Add Payment</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">No loans found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add Loan Modal -->
        <div id="add-loan-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
            <div class="bg-white rounded-lg p-6 w-full max-w-md">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-semibold">New Loan</h3>
                    <button onclick="document.getElementById('add-loan-modal').classList.add('hidden')"
                            class="text-gray-500 hover:text-gray-700">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="create_loan" value="1">
                    <div>
                        <label class="block text-gray-700 mb-2">Customer *</label>
                        <select name="customer_id" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Select Customer</option>
                            <?php foreach($customers as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-2">Amount (Rs.) *</label>
                        <input type="number" name="amount" step="0.01" min="100" required
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-2">Interest Rate (%) *</label>
                        <input type="number" name="interest_rate" step="0.01" required
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-2">Duration (months) *</label>
                        <input type="number" name="duration_months" min="1" required
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-2">Start Date *</label>
                        <input type="date" name="start_date" required
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-2">End Date *</label>
                        <input type="date" name="end_date" required
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-2">Purpose</label>
                        <textarea name="purpose" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="document.getElementById('add-loan-modal').classList.add('hidden')"
                                class="px-4 py-2 text-gray-700 border rounded-lg hover:bg-gray-100">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Create Loan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>
