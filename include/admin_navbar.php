<nav class="bg-blue-800 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <h1 class="text-xl font-bold">VisionPlus Admin</h1>
                <a href="../admin/admin_dashboard.php" class="text-blue-200 hover:text-white">Dashboard</a>
                <a href="../admin/appointment_manage.php" class="text-blue-200 hover:text-white">Appointments</a>
                <a href="../admin/contact_manage.php" class="text-blue-200 hover:text-white">Messages</a>
                <a href="../admin/product_manage.php" class="text-white font-semibold">Products</a>
                <a href="../admin/manage_doctors.php" class="text-blue-200 hover:text-white">Doctors</a>
                <a href="../admin/manage_services.php" class="text-white font-semibold">services</a>
            </div>
            <div class="flex items-center space-x-4">
                <span>Welcome, <?= htmlspecialchars($_SESSION["username"]) ?></span>
                <a href="/EYEware/backend/logout.php" class="bg-red-600 px-4 py-2 rounded hover:bg-red-700">Logout</a>
            </div>
        </div>
    </nav>