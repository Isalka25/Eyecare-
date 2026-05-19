<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION["user_id"]) || $_SESSION["user_type"] !== "admin") {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - EyeCare</title>
    <link href="../dist/output.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <!-- Admin Navbar -->
<?php include('../include/admin_navbar.php'); ?>


    <div class="container mx-auto mt-8 px-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Dashboard Cards -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Total Users</h3>
                <p class="text-3xl font-bold text-blue-600">1,234</p>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Active Sessions</h3>
                <p class="text-3xl font-bold text-green-600">456</p>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Total Orders</h3>
                <p class="text-3xl font-bold text-purple-600">789</p>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Revenue</h3>
                <p class="text-3xl font-bold text-yellow-600">$12,345</p>
            </div>
        </div>

        <!-- Admin Menu -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-4">User Management</h3>
                <ul class="space-y-2">
                    <li><a href="users.php" class="text-blue-600 hover:underline">View All Users</a></li>
                    <li><a href="add_admin.php" class="text-blue-600 hover:underline">Add New Admin</a></li>
                </ul>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-4">Product Management</h3>
                <ul class="space-y-2">
                    <li><a href="product_manage.php" class="text-blue-600 hover:underline">Manage products</a></li>
                    <li><a href="inventory.php" class="text-blue-600 hover:underline">Inventory</a></li>
                </ul>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-4">System Settings</h3>
                <ul class="space-y-2">
                    <li><a href="settings.php" class="text-blue-600 hover:underline">General Settings</a></li>
                    <li><a href="logs.php" class="text-blue-600 hover:underline">System Logs</a></li>
                    <li><a href="backup.php" class="text-blue-600 hover:underline">Backup</a></li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html