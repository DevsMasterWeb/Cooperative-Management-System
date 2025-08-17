<?php
session_start();
require 'config.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if the user is logged in and is a manager
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: dashboard.php'); // Redirect to dashboard if not authorized
    exit;
}

// Initialize variables
$staff = [];
$payrolls = [];
$search = '';

try {
    // Fetch all staff
    $staff = $pdo->query("SELECT * FROM staff ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

    // Handle Search
    if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
        $search = trim($_GET['search']);
        $stmt = $pdo->prepare("SELECT * FROM staff WHERE full_name LIKE ? ORDER BY created_at DESC");
        $stmt->execute(["%$search%"]);
        $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Fetch Payrolls
    $payrolls = $pdo->query("
        SELECT ss.*, s.full_name 
        FROM staff_salaries ss
        JOIN staff s ON ss.staff_id = s.id
        ORDER BY ss.salary_month DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Management - Cooperative Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
<div class="flex min-h-screen">
    <!-- Sidebar
    <?php include 'sidebar.php'; ?> -->

    <!-- Main Content -->
    <div class="flex-1 p-8">
        <header class="flex justify-between items-center mb-8">
            <h1 class="text-2xl font-bold">Staff Management</h1>
            <div class="flex items-center space-x-4">
                <form method="GET" class="flex">
                    <input type="text" name="search" placeholder="Search staff..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="px-4 py-2 border rounded-l-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-r-lg hover:bg-blue-700">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
                <button onclick="document.getElementById('add-staff-modal').classList.remove('hidden')"
                        class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 flex items-center">
                    <i class="fas fa-plus mr-2"></i> Add Staff
                </button>
            </div>
        </header>

        <!-- Status Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <i class="fas fa-check-circle mr-2"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Staff Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden mb-8">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Salary (Rs.)</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created At</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($staff as $s): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo $s['id']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($s['full_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($s['role']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">Rs. <?php echo number_format($s['salary'], 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    <?php echo $s['status'] == 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo ucfirst($s['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo date('M j, Y', strtotime($s['created_at'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <a href="staff_edit.php?id=<?php echo $s['id']; ?>" 
                                   class="text-blue-600 hover:text-blue-900 mr-3">
                                   <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="staff_delete.php?id=<?php echo $s['id']; ?>" 
                                   onclick="return confirm('Are you sure you want to delete this staff member?')"
                                   class="text-red-600 hover:text-red-900">
                                   <i class="fas fa-trash-alt"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($staff)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-gray-500">No staff members found</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payroll Section -->
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-semibold">Payroll Overview</h2>
                <button onclick="document.getElementById('add-payroll-modal').classList.remove('hidden')"
                        class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
                    <i class="fas fa-plus mr-1"></i> Add Payroll
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Staff Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Salary Month</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount (Rs.)</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created At</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($payrolls as $payroll): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($payroll['full_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('F Y', strtotime($payroll['salary_month'])); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">Rs. <?php echo number_format($payroll['amount'], 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    <?php echo $payroll['status'] == 'paid' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo ucfirst($payroll['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo date('M j, Y', strtotime($payroll['created_at'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <?php if($payroll['status'] == 'unpaid'): ?>
                                    <a href="mark_salary_paid.php?id=<?php echo $payroll['id']; ?>" 
                                       class="text-green-600 hover:text-green-900 mr-3">
                                       <i class="fas fa-check-circle"></i> Mark Paid
                                    </a>
                                <?php else: ?>
                                    <span class="text-gray-400">Payment completed</span>
                                <?php endif; ?>
                                <a href="payroll_delete.php?id=<?php echo $payroll['id']; ?>" 
                                   onclick="return confirm('Are you sure you want to delete this payroll record?')"
                                   class="text-red-600 hover:text-red-900">
                                   <i class="fas fa-trash-alt"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($payrolls)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-gray-500">No payroll records found</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Staff Modal -->
<div id="add-staff-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 w-full max-w-md">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold">Add New Staff</h3>
            <button onclick="document.getElementById('add-staff-modal').classList.add('hidden')"
                    class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form action="staff_add.php" method="POST" class="space-y-4">
            <div>
                <label for="full_name" class="block text-gray-700 mb-2">Full Name *</label>
                <input type="text" id="full_name" name="full_name" required 
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="role" class="block text-gray-700 mb-2">Role *</label>
                <select id="role" name="role" required 
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Role</option>
                    <option value="Manager">Manager</option>
                    <option value="Accountant">Accountant</option>
                    <option value="Clerk">Clerk</option>
                    <option value="Loan Officer">Loan Officer</option>
                </select>
            </div>
            <div>
                <label for="salary" class="block text-gray-700 mb-2">Monthly Salary (Rs.) *</label>
                <input type="number" id="salary" name="salary" required min="0" step="0.01"
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="status" class="block text-gray-700 mb-2">Status *</label>
                <select id="status" name="status" required 
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="document.getElementById('add-staff-modal').classList.add('hidden')" 
                        class="px-4 py-2 text-gray-700 border rounded-lg hover:bg-gray-100">
                    <i class="fas fa-times mr-1"></i> Cancel
                </button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-save mr-1"></i> Save Staff
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Add Payroll Modal -->
<div id="add-payroll-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 w-full max-w-md">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold">Add Payroll Record</h3>
            <button onclick="document.getElementById('add-payroll-modal').classList.add('hidden')"
                    class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form action="payroll_add.php" method="POST" class="space-y-4">
            <div>
                <label for="staff_id" class="block text-gray-700 mb-2">Staff Member *</label>
                <select id="staff_id" name="staff_id" required 
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Staff</option>
                    <?php foreach ($staff as $s): ?>
                        <option value="<?php echo $s['id']; ?>">
                            <?php echo htmlspecialchars($s['full_name']); ?> (<?php echo $s['role']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="salary_month" class="block text-gray-700 mb-2">Salary Month *</label>
                <input type="month" id="salary_month" name="salary_month" required 
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="amount" class="block text-gray-700 mb-2">Amount (Rs.) *</label>
                <input type="number" id="amount" name="amount" required min="0" step="0.01"
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="document.getElementById('add-payroll-modal').classList.add('hidden')" 
                        class="px-4 py-2 text-gray-700 border rounded-lg hover:bg-gray-100">
                    <i class="fas fa-times mr-1"></i> Cancel
                </button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                    <i class="fas fa-save mr-1"></i> Save Payroll
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Set default month to current month
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date();
        const month = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0');
        document.getElementById('salary_month').value = month;
    });
</script>
</body>
</html>
