<?php
session_start();
include 'backend/db.php';

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: loginpage.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$success_message = "";
$error_message = "";

// Handle profile updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    try {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        
        // Update user profile
        $stmt = $conn->prepare("
            UPDATE users 
            SET username = :username, email = :email, phone = :phone, address = :address, updated_at = CURRENT_TIMESTAMP
            WHERE id = :user_id
        ");
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':phone' => $phone,
            ':address' => $address,
            ':user_id' => $user_id
        ]);
        
        $_SESSION['username'] = $username; // Update session
        $success_message = "Profile updated successfully!";
        
    } catch (Exception $e) {
        $error_message = "Error updating profile: " . $e->getMessage();
    }
}

// Get user information
$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = :user_id");
$user_stmt->execute([':user_id' => $user_id]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Get user's appointments
$appointments_stmt = $conn->prepare("
    SELECT a.*, d.name as doctor_name, s.service_name, s.price
    FROM appointments a
    LEFT JOIN doctors d ON a.doctor_id = d.id
    LEFT JOIN services s ON a.service_id = s.id
    WHERE a.user_id = :user_id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 10
");
$appointments_stmt->execute([':user_id' => $user_id]);
$appointments = $appointments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user's orders
$orders_stmt = $conn->prepare("
    SELECT o.*, COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = :user_id
    GROUP BY o.id
    ORDER BY o.order_date DESC
    LIMIT 10
");
$orders_stmt->execute([':user_id' => $user_id]);
$orders = $orders_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user's prescriptions
$prescriptions_stmt = $conn->prepare("
    SELECT pr.*, d.name as doctor_name
    FROM patient_records pr
    LEFT JOIN doctors d ON pr.doctor_id = d.id
    WHERE pr.user_id = :user_id AND pr.prescription IS NOT NULL
    ORDER BY pr.visit_date DESC
    LIMIT 5
");
$prescriptions_stmt->execute([':user_id' => $user_id]);
$prescriptions = $prescriptions_stmt->fetchAll(PDO::FETCH_ASSOC);

// Add admin panel link for admins
$show_admin_link = false;
if (isset($_SESSION["role"]) && $_SESSION["role"] == "admin") {
    $show_admin_link = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - VisionPlus</title>
    <link href="dist/output.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#1e40af',
                        secondary: '#64748b',
                        accent: '#0ea5e9'
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50">

<?php include 'include/navbar.php'; ?>

<!-- Success/Error Messages -->
<?php if ($success_message): ?>
<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mx-4 my-4" role="alert">
    <div class="flex">
        <div class="py-1"><i class="fas fa-check-circle mr-2"></i></div>
        <div><?= htmlspecialchars($success_message) ?></div>
    </div>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mx-4 my-4" role="alert">
    <div class="flex">
        <div class="py-1"><i class="fas fa-exclamation-circle mr-2"></i></div>
        <div><?= htmlspecialchars($error_message) ?></div>
    </div>
</div>
<?php endif; ?>

<div class="container mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800">Welcome back, <?= htmlspecialchars($user['username']) ?>!</h1>
        <p class="text-gray-600 mt-2">Manage your appointments, orders, and profile information</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left Column - Profile & Quick Stats -->
        <div class="lg:col-span-1 space-y-6">
            
            <!-- Profile Card -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center mb-4">
                    <div class="w-16 h-16 bg-primary rounded-full flex items-center justify-center">
                        <i class="fas fa-user text-white text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <h2 class="text-xl font-semibold"><?= htmlspecialchars($user['username']) ?></h2>
                        <p class="text-gray-600"><?= htmlspecialchars($user['email']) ?></p>
                        <?php if ($user['phone']): ?>
                            <p class="text-gray-500 text-sm"><?= htmlspecialchars($user['phone']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <button onclick="toggleProfileEdit()" class="w-full bg-primary text-white py-2 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-edit mr-2"></i>Edit Profile
                </button>
            </div>

            <!-- Quick Stats -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold mb-4">Quick Stats</h3>
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Total Appointments</span>
                        <span class="font-semibold text-primary"><?= count($appointments) ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Total Orders</span>
                        <span class="font-semibold text-primary"><?= count($orders) ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Prescriptions</span>
                        <span class="font-semibold text-primary"><?= count($prescriptions) ?></span>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <a href="view_all.php" class="block w-full bg-primary text-white text-center py-3 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-calendar-plus mr-2"></i>Book Appointment
                    </a>
                    <a href="product.php" class="block w-full bg-green-600 text-white text-center py-3 rounded-lg hover:bg-green-700 transition">
                        <i class="fas fa-shopping-bag mr-2"></i>Shop Eyewear
                    </a>
                    <a href="contact.php" class="block w-full bg-gray-600 text-white text-center py-3 rounded-lg hover:bg-gray-700 transition">
                        <i class="fas fa-envelope mr-2"></i>Contact Us
                    </a>
                    <?php if ($show_admin_link): ?>
                    <a href="admin/admin_dashboard.php" class="block w-full bg-red-600 text-white text-center py-3 rounded-lg hover:bg-red-700 transition">
                        <i class="fas fa-cog mr-2"></i>Admin Panel
                    </a>
                    <?php endif; ?>
                    <a href="backend/logout.php" class="block w-full bg-red-500 text-white text-center py-3 rounded-lg hover:bg-red-600 transition">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>

        <!-- Right Column - Main Content -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Profile Edit Form (Hidden by default) -->
            <div id="profileEditForm" class="bg-white rounded-xl shadow-lg p-6 hidden">
                <h3 class="text-lg font-semibold mb-4">Edit Profile</h3>
                <form method="POST" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                            <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                        <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                        <textarea name="address" rows="3" 
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                    </div>
                    <div class="flex space-x-3">
                        <button type="submit" name="update_profile" class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                            Save Changes
                        </button>
                        <button type="button" onclick="toggleProfileEdit()" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>

            <!-- Recent Appointments -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold">Recent Appointments</h3>
                    <a href="appointments.php" class="text-primary hover:text-blue-700">View All</a>
                </div>
                <?php if (empty($appointments)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-calendar-times text-4xl mb-4"></i>
                        <p>No appointments yet</p>
                        <a href="book-appointment.php" class="text-primary hover:underline">Book your first appointment</a>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Date</th>
                                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Doctor</th>
                                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Service</th>
                                    <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach (array_slice($appointments, 0, 5) as $appointment): ?>
                                <tr>
                                    <td class="px-4 py-2 text-sm">
                                        <?= date('M d, Y', strtotime($appointment['appointment_date'])) ?><br>
                                        <span class="text-gray-500"><?= date('g:i A', strtotime($appointment['appointment_time'])) ?></span>
                                    </td>
                                    <td class="px-4 py-2 text-sm"><?= htmlspecialchars($appointment['doctor_name']) ?></td>
                                    <td class="px-4 py-2 text-sm"><?= htmlspecialchars($appointment['service_name'] ?: 'General Consultation') ?></td>
                                    <td class="px-4 py-2">
                                        <span class="px-2 py-1 text-xs rounded-full <?= 
                                            $appointment['status'] === 'confirmed' ? 'bg-green-100 text-green-800' : 
                                            ($appointment['status'] === 'completed' ? 'bg-blue-100 text-blue-800' : 
                                            ($appointment['status'] === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'))
                                        ?>">
                                            <?= ucfirst($appointment['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Orders -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold">Recent Orders</h3>
                    <a href="orders.php" class="text-primary hover:text-blue-700">View All</a>
                </div>
                <?php if (empty($orders)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-shopping-bag text-4xl mb-4"></i>
                        <p>No orders yet</p>
                        <a href="products.php" class="text-primary hover:underline">Start shopping</a>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach (array_slice($orders, 0, 3) as $order): ?>
                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="font-medium">Order #<?= $order['id'] ?></p>
                                    <p class="text-sm text-gray-600"><?= $order['item_count'] ?> items - Rs. <?= number_format($order['total_amount'], 2) ?></p>
                                    <p class="text-xs text-gray-500"><?= date('M d, Y', strtotime($order['order_date'])) ?></p>
                                </div>
                                <span class="px-2 py-1 text-xs rounded-full <?= 
                                    $order['status'] === 'delivered' ? 'bg-green-100 text-green-800' : 
                                    ($order['status'] === 'shipped' ? 'bg-blue-100 text-blue-800' : 
                                    ($order['status'] === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'))
                                ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Prescription History -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold">Prescription History</h3>
                    <a href="prescriptions.php" class="text-primary hover:text-blue-700">View All</a>
                </div>
                <?php if (empty($prescriptions)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-prescription text-4xl mb-4"></i>
                        <p>No prescriptions yet</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($prescriptions as $prescription): ?>
                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex justify-between items-start">
                                <div>
                                    <p class="font-medium">Dr. <?= htmlspecialchars($prescription['doctor_name']) ?></p>
                                    <p class="text-sm text-gray-600"><?= date('M d, Y', strtotime($prescription['visit_date'])) ?></p>
                                    <p class="text-xs text-gray-500 mt-1"><?= htmlspecialchars(substr($prescription['prescription'], 0, 100)) ?>...</p>
                                </div>
                                <button class="text-primary hover:text-blue-700 text-sm">
                                    <i class="fas fa-download mr-1"></i>Download
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'include/footer.php'; ?>


<script>
    function toggleProfileEdit() {
        const form = document.getElementById('profileEditForm');
        form.classList.toggle('hidden');
        
        // Scroll to form if showing
        if (!form.classList.contains('hidden')) {
            form.scrollIntoView({ behavior: 'smooth' });
        }
    }

    // Auto-hide success/error messages after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('[role="alert"]');
        alerts.forEach(alert => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
</script>

</body>
</html>