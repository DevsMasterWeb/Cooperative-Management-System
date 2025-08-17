<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: loans.php');
    exit;
}

$loan_id = $_GET['id'];

// Fetch loan with customer info
$stmt = $pdo->prepare("
    SELECT l.*, c.full_name, c.phone, c.email, c.address
    FROM loans l
    JOIN customers c ON l.customer_id = c.id
    WHERE l.id = ?
");
$stmt->execute([$loan_id]);
$loan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$loan) {
    $_SESSION['error'] = "Loan not found";
    header('Location: loans.php');
    exit;
}

// Fetch loan payments
$stmt = $pdo->prepare("SELECT * FROM loan_payments WHERE loan_id = ? ORDER BY payment_date DESC");
$stmt->execute([$loan_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total paid and remaining
$total_paid = array_sum(array_column($payments, 'amount'));
$total_interest = $loan['amount'] * $loan['interest_rate'] * $loan['duration_months'] / 100;
$remaining = ($loan['amount'] + $total_interest) - $total_paid;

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
<title>Loan Details - CMS</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<div class="flex min-h-screen">
    <?php include 'sidebar.php'; ?>

    <div class="flex-1 p-8">
        <div class="mb-6 flex justify-between items-center">
            <h1 class="text-2xl font-bold">Loan Details</h1>
            <a href="loans.php" class="bg-gray-200 px-4 py-2 rounded-lg hover:bg-gray-300">Back to Loans</a>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?= htmlspecialchars($_SESSION['success']); ?>
                <?php unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?= htmlspecialchars($_SESSION['error']); ?>
                <?php unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Loan Info -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4">Loan Info</h2>
            <div class="grid grid-cols-2 gap-4">
                <div><strong>Loan No:</strong> <?= htmlspecialchars($loan['loan_no']) ?></div>
                <div><strong>Status:</strong> 
                    <span class="px-2 py-1 rounded-full <?= getStatusColor($loan['status']) ?>">
                        <?= ucfirst($loan['status']) ?>
                    </span>
                </div>
                <div><strong>Amount:</strong> Rs. <?= number_format($loan['amount'],2) ?></div>
                <div><strong>Interest Rate:</strong> <?= $loan['interest_rate'] ?>%</div>
                <div><strong>Duration:</strong> <?= $loan['duration_months'] ?> months</div>
                <div><strong>Total Interest:</strong> Rs. <?= number_format($total_interest,2) ?></div>
                <div><strong>Start Date:</strong> <?= $loan['start_date'] ?></div>
                <div><strong>End Date:</strong> <?= $loan['end_date'] ?></div>
                <div class="col-span-2"><strong>Purpose:</strong> <?= htmlspecialchars($loan['purpose']) ?></div>
            </div>
        </div>

        <!-- Customer Info -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4">Customer Info</h2>
            <div class="grid grid-cols-2 gap-4">
                <div><strong>Name:</strong> <?= htmlspecialchars($loan['full_name']) ?></div>
                <div><strong>Phone:</strong> <?= htmlspecialchars($loan['phone']) ?></div>
                <div><strong>Email:</strong> <?= htmlspecialchars($loan['email']) ?></div>
                <div class="col-span-2"><strong>Address:</strong> <?= htmlspecialchars($loan['address']) ?></div>
            </div>
        </div>

        <!-- Payment Info -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4">Loan Payments</h2>
            <div class="mb-4">
                <strong>Total Paid:</strong> Rs. <?= number_format($total_paid,2) ?> |
                <strong>Remaining:</strong> Rs. <?= number_format($remaining,2) ?>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Principal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Interest</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if(!empty($payments)): ?>
                            <?php foreach($payments as $pay): ?>
                                <tr>
                                    <td class="px-6 py-4"><?= $pay['payment_date'] ?></td>
                                    <td class="px-6 py-4">Rs. <?= number_format($pay['amount'],2) ?></td>
                                    <td class="px-6 py-4">Rs. <?= number_format($pay['principal_amount'],2) ?></td>
                                    <td class="px-6 py-4">Rs. <?= number_format($pay['interest_amount'],2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-gray-500">No payments made yet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Loan Approval / Rejection (for managers) -->
        <?php if($loan['status'] == 'pending' && $_SESSION['role'] == 'manager'): ?>
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4">Loan Approval</h2>
            <p class="mb-4">This loan is currently pending. You can approve or reject it below.</p>
            <div class="flex space-x-3">
                <a href="loan_status_update.php?id=<?= $loan['id']; ?>&status=active"
                   class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                   Approve Loan
                </a>
                <a href="loan_status_update.php?id=<?= $loan['id']; ?>&status=rejected"
                   class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                   Reject Loan
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Add Payment Button -->
        <?php if($loan['status'] == 'active' || $loan['status'] == 'default'): ?>
        <div class="mb-4">
            <button onclick="document.getElementById('add-payment-modal').classList.remove('hidden')"
                    class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                Add Payment
            </button>
        </div>
        <?php endif; ?>

        <!-- Close Defaulted Loan (for managers) -->
        <?php if($loan['status'] == 'default' && $_SESSION['role'] == 'manager' && $remaining <= 0): ?>
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4">Close Defaulted Loan</h2>
            <p class="mb-4">This loan has been fully paid after default. You can now close it.</p>
            <div class="flex space-x-3">
                <a href="loan_status_update.php?id=<?= $loan['id']; ?>&status=closed"
                   class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700">
                   Close Defaulted Loan
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Add Payment Modal -->
        <div id="add-payment-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
            <div class="bg-white rounded-lg p-6 w-full max-w-md">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-semibold">Add Loan Payment</h3>
                    <button onclick="document.getElementById('add-payment-modal').classList.add('hidden')"
                            class="text-gray-500 hover:text-gray-700">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="loan_add_payment.php" class="space-y-4">
                    <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">

                    <div>
                        <label for="payment_date" class="block text-gray-700 mb-2">Payment Date *</label>
                        <input type="date" id="payment_date" name="payment_date" required
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                               value="<?= date('Y-m-d') ?>">
                    </div>

                    <div>
                        <label for="principal_amount" class="block text-gray-700 mb-2">Principal Amount (Rs.) *</label>
                        <input type="number" id="principal_amount" name="principal_amount" step="0.01" min="0" required
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="interest_amount" class="block text-gray-700 mb-2">Interest Amount (Rs.) *</label>
                        <input type="number" id="interest_amount" name="interest_amount" step="0.01" min="0" required
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="document.getElementById('add-payment-modal').classList.add('hidden')"
                                class="px-4 py-2 text-gray-700 border rounded-lg hover:bg-gray-100">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Add Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
</body>
</html>
