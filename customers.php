<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Add new customer
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $citizenship_no = trim($_POST['citizenship_no']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $customer_type = $_POST['customer_type'];

    // Validate inputs
    $errors = [];
    if (empty($full_name)) $errors[] = 'Full name is required';
    if (empty($citizenship_no)) $errors[] = 'Citizenship number is required';
    if (empty($address)) $errors[] = 'Address is required';
    if (empty($phone)) $errors[] = 'Phone number is required';

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO customers (full_name, citizenship_no, address, phone, email, customer_type)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$full_name, $citizenship_no, $address, $phone, $email, $customer_type]);
            
            $_SESSION['success'] = 'Customer added successfully';
            header('Location: customers.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Failed to add customer: ' . $e->getMessage();
        }
    }
}

// Get all customers with optional search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$query = "SELECT * FROM customers";
$params = [];

if (!empty($search)) {
    $query .= " WHERE full_name LIKE ? OR citizenship_no LIKE ? OR phone LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$query .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - Cooperative Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <header class="flex justify-between items-center mb-8">
                <h1 class="text-2xl font-bold">Customers</h1>
                <div class="flex items-center space-x-4">
                    <form method="GET" class="flex">
                        <input type="text" name="search" placeholder="Search..." 
                               value="<?php echo htmlspecialchars($search); ?>"
                               class="px-4 py-2 border rounded-l-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-r-lg hover:bg-blue-700">
                            Search
                        </button>
                    </form>
                    <button onclick="document.getElementById('add-customer-modal').classList.remove('hidden')"
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        Add Customer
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

            <!-- Customers Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Citizenship</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($customer['id']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($customer['full_name']); ?>
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        <?php echo htmlspecialchars($customer['email']); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($customer['citizenship_no']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($customer['phone']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                        <?php 
                                            echo $customer['customer_type'] === 'saver' ? 'bg-blue-100 text-blue-800' : 
                                                 ($customer['customer_type'] === 'borrower' ? 'bg-purple-100 text-purple-800' : 'bg-green-100 text-green-800'); 
                                        ?>">
                                        <?php echo ucfirst($customer['customer_type']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <a href="customer_view.php?id=<?php echo $customer['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-900 mr-3">View</a>
                                    <a href="customer_edit.php?id=<?php echo $customer['id']; ?>" 
                                       class="text-green-600 hover:text-green-900 mr-3">Edit</a>
                                    <a href="customer_delete.php?id=<?php echo $customer['id']; ?>" 
                                       onclick="return confirm('Are you sure you want to delete this customer?')"
                                       class="text-red-600 hover:text-red-900">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination would go here -->
        </div>
    </div>

    <!-- Add Customer Modal -->
    <div id="add-customer-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold">Add New Customer</h3>
                <button onclick="document.getElementById('add-customer-modal').classList.add('hidden')"
                        class="text-gray-500 hover:text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form method="POST" class="space-y-4">
                <div>
                    <label for="full_name" class="block text-gray-700 mb-2">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" required
                           class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="citizenship_no" class="block text-gray-700 mb-2">Citizenship No. *</label>
                    <input type="text" id="citizenship_no" name="citizenship_no" required
                           class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="address" class="block text-gray-700 mb-2">Address *</label>
                    <textarea id="address" name="address" required
                              class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <div>
                    <label for="phone" class="block text-gray-700 mb-2">Phone Number *</label>
                    <input type="text" id="phone" name="phone" required
                           class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="email" class="block text-gray-700 mb-2">Email</label>
                    <input type="email" id="email" name="email"
                           class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="customer_type" class="block text-gray-700 mb-2">Customer Type *</label>
                    <select id="customer_type" name="customer_type" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="saver">Saver</option>
                        <option value="borrower">Borrower</option>
                        <option value="both">Both</option>
                    </select>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="document.getElementById('add-customer-modal').classList.add('hidden')"
                            class="px-4 py-2 text-gray-700 border rounded-lg hover:bg-gray-100">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Save Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
