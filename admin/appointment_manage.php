<?php
session_start();
include '../backend/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION["user_id"]) || $_SESSION["user_type"] !== "admin") {
    header("Location: ../loginpage.php");
    exit();
}

// Handle appointment status updates
if (isset($_POST['update_status'])) {
    $appointment_id = $_POST['appointment_id'];
    $new_status = $_POST['status'];
    
    $update_stmt = $conn->prepare("UPDATE appointments SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
    $update_stmt->execute([':status' => $new_status, ':id' => $appointment_id]);
    
    $success_message = "Appointment status updated successfully!";
}

// Handle appointment deletion
if (isset($_POST['delete_appointment'])) {
    $appointment_id = $_POST['appointment_id'];
    
    $delete_stmt = $conn->prepare("DELETE FROM appointments WHERE id = :id");
    $delete_stmt->execute([':id' => $appointment_id]);
    
    $success_message = "Appointment deleted successfully!";
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date'] ?? '';
$doctor_filter = $_GET['doctor'] ?? '';

// Build query with filters
$where_conditions = [];
$params = [];

if ($status_filter) {
    $where_conditions[] = "a.status = :status";
    $params[':status'] = $status_filter;
}

if ($date_filter) {
    $where_conditions[] = "a.appointment_date = :date";
    $params[':date'] = $date_filter;
}

if ($doctor_filter) {
    $where_conditions[] = "a.doctor_id = :doctor_id";
    $params[':doctor_id'] = $doctor_filter;
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Fetch appointments with doctor and service info
$appointments_query = "
    SELECT a.*, d.name as doctor_name, s.service_name, s.price
    FROM appointments a
    LEFT JOIN doctors d ON a.doctor_id = d.id
    LEFT JOIN services s ON a.service_id = s.id
    $where_clause
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
";

$appointments_stmt = $conn->prepare($appointments_query);
$appointments_stmt->execute($params);
$appointments = $appointments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get doctors for filter dropdown
$doctors_stmt = $conn->query("SELECT id, name FROM doctors ORDER BY name");
$doctors = $doctors_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get appointment statistics
$stats_query = "
    SELECT 
        status,
        COUNT(*) as count
    FROM appointments 
    GROUP BY status
";
$stats_stmt = $conn->query($stats_query);
$stats = $stats_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments - VisionPlus Admin</title>
    <link href="../dist/output.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">

<?php include('../include/admin_navbar.php'); ?>


    <div class="container mx-auto mt-8 px-4">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Appointment Management</h2>
        </div>

        <!-- Success Message -->
        <?php if (isset($success_message)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?= htmlspecialchars($success_message) ?>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Total Appointments</h3>
                <p class="text-3xl font-bold text-blue-600"><?= array_sum($stats) ?></p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Pending</h3>
                <p class="text-3xl font-bold text-yellow-600"><?= $stats['pending'] ?? 0 ?></p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Confirmed</h3>
                <p class="text-3xl font-bold text-green-600"><?= $stats['confirmed'] ?? 0 ?></p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Completed</h3>
                <p class="text-3xl font-bold text-purple-600"><?= $stats['completed'] ?? 0 ?></p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-lg shadow mb-6">
            <h3 class="text-lg font-semibold mb-4">Filter Appointments</h3>
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <select name="status" class="border rounded-lg px-3 py-2">
                    <option value="">All Statuses</option>
                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="confirmed" <?= $status_filter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                    <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
                
                <input type="date" name="date" value="<?= htmlspecialchars($date_filter) ?>" 
                       class="border rounded-lg px-3 py-2">
                
                <select name="doctor" class="border rounded-lg px-3 py-2">
                    <option value="">All Doctors</option>
                    <?php foreach ($doctors as $doctor): ?>
                        <option value="<?= $doctor['id'] ?>" <?= $doctor_filter == $doctor['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($doctor['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </form>
        </div>

        <!-- Appointments Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($appointments as $appointment): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($appointment['full_name']) ?></div>
                                <div class="text-sm text-gray-500"><?= htmlspecialchars($appointment['email']) ?></div>
                                <div class="text-sm text-gray-500"><?= htmlspecialchars($appointment['phone']) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= htmlspecialchars($appointment['doctor_name']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <div><?= date('M d, Y', strtotime($appointment['appointment_date'])) ?></div>
                                <div><?= date('g:i A', strtotime($appointment['appointment_time'])) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= $appointment['service_name'] ? htmlspecialchars($appointment['service_name']) : 'General Consultation' ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <form method="POST" class="inline">
                                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                    <select name="status" onchange="this.form.submit()" 
                                            class="text-sm border rounded px-2 py-1 <?= 
                                                $appointment['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 
                                                ($appointment['status'] === 'confirmed' ? 'bg-green-100 text-green-800' : 
                                                ($appointment['status'] === 'completed' ? 'bg-blue-100 text-blue-800' : 
                                                'bg-red-100 text-red-800')) ?>">
                                        <option value="pending" <?= $appointment['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="confirmed" <?= $appointment['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                        <option value="completed" <?= $appointment['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                        <option value="cancelled" <?= $appointment['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button onclick="showDetails(<?= $appointment['id'] ?>)" 
                                        class="text-blue-600 hover:text-blue-900 mr-3">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this appointment?')">
                                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                    <button type="submit" name="delete_appointment" class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Appointment Details Modal (Basic) -->
    <div id="appointmentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden">
        <div class="flex items-center justify-center min-h-screen">
            <div class="bg-white p-6 rounded-lg shadow-xl max-w-md w-full">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold">Appointment Details</h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div id="modalContent">
                    <!-- Content will be populated by JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script>
        function showDetails(appointmentId) {
            // This would typically fetch appointment details via AJAX
            // For now, just show the modal
            document.getElementById('appointmentModal').classList.remove('hidden');
            document.getElementById('modalContent').innerHTML = '<p>Appointment ID: ' + appointmentId + '</p><p>Additional details would be loaded here...</p>';
        }

        function closeModal() {
            document.getElementById('appointmentModal').classList.add('hidden');
        }
    </script>

</body>
</html>