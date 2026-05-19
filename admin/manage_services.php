<?php
session_start();
include '../backend/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION["user_id"]) || $_SESSION["user_type"] !== "admin") {
    header("Location: ../loginpage.php");
    exit();
}

$success_message = "";
$error_message = "";

// Handle service actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Add/Edit Service
    if (isset($_POST['save_service'])) {
        try {
            $service_name = trim($_POST['service_name']);
            $description = trim($_POST['description']);
            $price = $_POST['price'];
            $duration_minutes = $_POST['duration_minutes'];
            $is_active = isset($_POST['is_active']) ? true : false;
            $service_id = $_POST['service_id'] ?? null;
            $selected_doctors = $_POST['doctors'] ?? [];
            
            $conn->beginTransaction();
            
            if ($service_id) {
                // Update existing service
                $stmt = $conn->prepare("
                    UPDATE services 
                    SET service_name = :name, description = :description, price = :price, 
                        duration_minutes = :duration, is_active = :is_active
                    WHERE id = :id
                ");
                $params = [
                    ':name' => $service_name,
                    ':description' => $description,
                    ':price' => $price,
                    ':duration' => $duration_minutes,
                    ':is_active' => $is_active,
                    ':id' => $service_id
                ];
                $stmt->execute($params);
                
                // Clear existing doctor assignments
                $clear_stmt = $conn->prepare("DELETE FROM service_doctors WHERE service_id = :service_id");
                $clear_stmt->execute([':service_id' => $service_id]);
                
                $success_message = "Service updated successfully!";
            } else {
                // Add new service
                $stmt = $conn->prepare("
                    INSERT INTO services (service_name, description, price, duration_minutes, is_active)
                    VALUES (:name, :description, :price, :duration, :is_active)
                ");
                $params = [
                    ':name' => $service_name,
                    ':description' => $description,
                    ':price' => $price,
                    ':duration' => $duration_minutes,
                    ':is_active' => $is_active
                ];
                $stmt->execute($params);
                $service_id = $conn->lastInsertId();
                
                $success_message = "Service added successfully!";
            }
            
            // Add doctor assignments
            if (!empty($selected_doctors)) {
                $doctor_stmt = $conn->prepare("
                    INSERT INTO service_doctors (service_id, doctor_id, created_at) 
                    VALUES (:service_id, :doctor_id, NOW())
                ");
                
                foreach ($selected_doctors as $doctor_id) {
                    $doctor_stmt->execute([
                        ':service_id' => $service_id,
                        ':doctor_id' => $doctor_id
                    ]);
                }
            }
            
            $conn->commit();
            
        } catch (Exception $e) {
            $conn->rollBack();
            $error_message = "Error saving service: " . $e->getMessage();
        }
    }
    
    // Delete Service
    if (isset($_POST['delete_service'])) {
        $service_id = $_POST['service_id'];
        
        try {
            $conn->beginTransaction();
            
            // Check if service is being used in appointments
            $check_stmt = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE service_id = :id");
            $check_stmt->execute([':id' => $service_id]);
            $appointment_count = $check_stmt->fetchColumn();
            
            if ($appointment_count > 0) {
                // Don't delete, just deactivate
                $deactivate_stmt = $conn->prepare("UPDATE services SET is_active = false WHERE id = :id");
                $deactivate_stmt->execute([':id' => $service_id]);
                $success_message = "Service deactivated (cannot delete as it has associated appointments)";
            } else {
                // Safe to delete - remove doctor assignments first
                $delete_doctors_stmt = $conn->prepare("DELETE FROM service_doctors WHERE service_id = :id");
                $delete_doctors_stmt->execute([':id' => $service_id]);
                
                $delete_stmt = $conn->prepare("DELETE FROM services WHERE id = :id");
                $delete_stmt->execute([':id' => $service_id]);
                $success_message = "Service deleted successfully!";
            }
            
            $conn->commit();
            
        } catch (Exception $e) {
            $conn->rollBack();
            $error_message = "Error deleting service: " . $e->getMessage();
        }
    }
}

// Get all available doctors from the doctors table
$doctors_stmt = $conn->query("
    SELECT id, name as full_name, specialization, email
    FROM doctors 
    ORDER BY name
");
$all_doctors = $doctors_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get filter parameters
$status_filter = $_GET['status'] ?? '';

// Build WHERE clause for services
$where_conditions = [];
$params = [];

if ($status_filter !== '') {
    $where_conditions[] = "s.is_active = :status";
    $params[':status'] = $status_filter === '1';
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get services with appointment count and assigned doctors
$services_query = "
    SELECT s.*, 
           COUNT(DISTINCT a.id) as appointment_count,
           COUNT(DISTINCT CASE WHEN a.status = 'pending' THEN a.id END) as pending_appointments,
           STRING_AGG(DISTINCT d.name, ', ') as assigned_doctors,
           COUNT(DISTINCT sd.doctor_id) as doctor_count
    FROM services s
    LEFT JOIN appointments a ON s.id = a.service_id
    LEFT JOIN service_doctors sd ON s.id = sd.service_id
    LEFT JOIN doctors d ON sd.doctor_id = d.id
    $where_clause
    GROUP BY s.id, s.service_name, s.description, s.price, s.duration_minutes, s.is_active, s.created_at
    ORDER BY s.service_name
";

$services_stmt = $conn->prepare($services_query);
$services_stmt->execute($params);
$services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get service being edited with assigned doctors
$edit_service = null;
$assigned_doctor_ids = [];
if (isset($_GET['edit'])) {
    $edit_stmt = $conn->prepare("SELECT * FROM services WHERE id = :id");
    $edit_stmt->execute([':id' => $_GET['edit']]);
    $edit_service = $edit_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($edit_service) {
        // Get assigned doctors for this service
        $assigned_stmt = $conn->prepare("SELECT doctor_id FROM service_doctors WHERE service_id = :id");
        $assigned_stmt->execute([':id' => $edit_service['id']]);
        $assigned_doctor_ids = $assigned_stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}

// Get service statistics
$stats_stmt = $conn->query("
    SELECT 
        COUNT(*) as total_services,
        COUNT(CASE WHEN is_active = true THEN 1 END) as active_services,
        COUNT(CASE WHEN is_active = false THEN 1 END) as inactive_services,
        AVG(price) as average_price
    FROM services
");
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services Management - VisionPlus Admin</title>
    <link href="../dist/output.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .doctor-checkbox {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            transition: all 0.2s;
        }
        .doctor-checkbox:hover {
            background: #f1f5f9;
            border-color: #cbd5e0;
        }
        .doctor-checkbox input:checked + .doctor-info {
            background: #e0f2fe;
            border-color: #0891b2;
        }
        .multi-select-container {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 12px;
        }
    </style>
</head>
<body class="bg-gray-100">

    <!-- Admin Navbar -->
    <nav class="bg-blue-800 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <h1 class="text-xl font-bold">VisionPlus Admin</h1>
                <a href="admin_dashboard.php" class="text-blue-200 hover:text-white">Dashboard</a>
                <a href="appointments.php" class="text-blue-200 hover:text-white">Appointments</a>
                <a href="contact_messages.php" class="text-blue-200 hover:text-white">Messages</a>
                <a href="products.php" class="text-blue-200 hover:text-white">Products</a>
                <a href="services.php" class="text-white font-semibold">Services</a>
            </div>
            <div class="flex items-center space-x-4">
                <span>Welcome, <?= htmlspecialchars($_SESSION["username"]) ?></span>
                <a href="../logout.php" class="bg-red-600 px-4 py-2 rounded hover:bg-red-700">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto mt-8 px-4">
        
        <!-- Success/Error Messages -->
        <?php if ($success_message): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?= htmlspecialchars($success_message) ?>
        </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?= htmlspecialchars($error_message) ?>
        </div>
        <?php endif; ?>

        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Services Management</h2>
            <button onclick="toggleServiceForm()" class="bg-primary text-white px-4 py-2 rounded hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i>Add Service
            </button>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Total Services</h3>
                <p class="text-3xl font-bold text-blue-600"><?= $stats['total_services'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Active Services</h3>
                <p class="text-3xl font-bold text-green-600"><?= $stats['active_services'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Inactive Services</h3>
                <p class="text-3xl font-bold text-red-600"><?= $stats['inactive_services'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Average Price</h3>
                <p class="text-3xl font-bold text-purple-600">Rs. <?= number_format($stats['average_price'], 0) ?></p>
            </div>
        </div>

        <!-- Add/Edit Service Form -->
        <div id="serviceForm" class="bg-white rounded-lg shadow p-6 mb-6 <?= $edit_service ? '' : 'hidden' ?>">
            <h3 class="text-lg font-semibold mb-4"><?= $edit_service ? 'Edit Service' : 'Add New Service' ?></h3>
            <form method="POST" class="space-y-4">
                <?php if ($edit_service): ?>
                    <input type="hidden" name="service_id" value="<?= $edit_service['id'] ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Service Name</label>
                        <input type="text" name="service_name" required
                               value="<?= $edit_service ? htmlspecialchars($edit_service['service_name']) : '' ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Price (Rs.)</label>
                        <input type="number" step="0.01" name="price" required
                               value="<?= $edit_service ? $edit_service['price'] : '' ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="3" required
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none"><?= $edit_service ? htmlspecialchars($edit_service['description']) : '' ?></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Duration (Minutes)</label>
                    <input type="number" name="duration_minutes" required
                           value="<?= $edit_service ? $edit_service['duration_minutes'] : '' ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                </div>

                <!-- Doctor Assignment Section -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-user-md mr-2"></i>Assign Doctors to Service
                        <span class="text-xs text-gray-500 ml-2">(Select preferred doctors for this service)</span>
                    </label>
                    
                    <?php if (!empty($all_doctors)): ?>
                    <div class="multi-select-container">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <?php foreach ($all_doctors as $doctor): ?>
                            <label class="doctor-checkbox p-3 cursor-pointer">
                                <input type="checkbox" 
                                       name="doctors[]" 
                                       value="<?= $doctor['id'] ?>"
                                       <?= in_array($doctor['id'], $assigned_doctor_ids) ? 'checked' : '' ?>
                                       class="sr-only">
                                <div class="doctor-info p-2">
                                    <div class="flex items-start">
                                        <div class="flex-shrink-0 mt-1">
                                            <div class="w-4 h-4 border-2 border-gray-300 rounded flex items-center justify-center checkbox-visual">
                                                <i class="fas fa-check text-xs text-white hidden check-icon"></i>
                                            </div>
                                        </div>
                                        <div class="ml-3 flex-1">
                                            <div class="font-medium text-gray-900"><?= htmlspecialchars($doctor['full_name']) ?></div>
                                            <div class="text-sm text-gray-600"><?= htmlspecialchars($doctor['specialization']) ?></div>
                                            <div class="text-xs text-gray-500"><?= htmlspecialchars($doctor['email']) ?></div>
                                        </div>
                                    </div>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Select All / None buttons -->
                        <div class="mt-4 pt-3 border-t border-gray-200">
                            <button type="button" onclick="selectAllDoctors(true)" class="text-sm text-blue-600 hover:text-blue-800 mr-4">
                                <i class="fas fa-check-square mr-1"></i>Select All
                            </button>
                            <button type="button" onclick="selectAllDoctors(false)" class="text-sm text-gray-600 hover:text-gray-800">
                                <i class="fas fa-square mr-1"></i>Select None
                            </button>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="text-gray-500 text-sm p-4 bg-gray-50 rounded-lg">
                        <i class="fas fa-info-circle mr-2"></i>No doctors available. Please add doctors first.
                    </div>
                    <?php endif; ?>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="is_active" id="is_active" 
                           <?= !$edit_service || $edit_service['is_active'] ? 'checked' : '' ?>
                           class="mr-2">
                    <label for="is_active" class="text-sm font-medium text-gray-700">Active</label>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" name="save_service" class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i><?= $edit_service ? 'Update Service' : 'Add Service' ?>
                    </button>
                    <button type="button" onclick="hideServiceForm()" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400">
                        Cancel
                    </button>
                </div>
            </form>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-lg shadow mb-6">
            <h3 class="text-lg font-semibold mb-4">Filter Services</h3>
            <form method="GET" class="flex gap-4">
                <select name="status" class="border rounded-lg px-3 py-2">
                    <option value="">All Status</option>
                    <option value="1" <?= $status_filter === '1' ? 'selected' : '' ?>>Active</option>
                    <option value="0" <?= $status_filter === '0' ? 'selected' : '' ?>>Inactive</option>
                </select>
                
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </form>
        </div>

        <!-- Services Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price & Duration</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assigned Doctors</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Appointments</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($services as $service): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div>
                                    <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($service['service_name']) ?></div>
                                    <div class="text-sm text-gray-500"><?= htmlspecialchars(substr($service['description'], 0, 60)) ?>...</div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">Rs. <?= number_format($service['price'], 2) ?></div>
                                <div class="text-sm text-gray-500"><?= $service['duration_minutes'] ?> minutes</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm">
                                    <?php if ($service['doctor_count'] > 0): ?>
                                        <div class="flex items-center mb-1">
                                            <span class="bg-blue-100 text-blue-800 text-xs font-medium px-2 py-1 rounded-full">
                                                <?= $service['doctor_count'] ?> <?= $service['doctor_count'] == 1 ? 'Doctor' : 'Doctors' ?>
                                            </span>
                                        </div>
                                        <div class="text-xs text-gray-600 max-w-xs">
                                            <?= htmlspecialchars($service['assigned_doctors']) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-gray-400 text-xs">No doctors assigned</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <div><?= $service['appointment_count'] ?> total</div>
                                <?php if ($service['pending_appointments'] > 0): ?>
                                <div class="text-orange-600"><?= $service['pending_appointments'] ?> pending</div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= 
                                    $service['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                    <?= $service['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="?edit=<?= $service['id'] ?>" class="text-blue-600 hover:text-blue-900" title="Edit Service">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="../service-doctors.php?service=<?= urlencode($service['service_name']) ?>" target="_blank" class="text-green-600 hover:text-green-900" title="View Service Page">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this service?')">
                                    <input type="hidden" name="service_id" value="<?= $service['id'] ?>">
                                    <button type="submit" name="delete_service" class="text-red-600 hover:text-red-900" title="Delete Service">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($services)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                <i class="fas fa-cog text-4xl mb-4 block"></i>
                                No services found.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function toggleServiceForm() {
            const form = document.getElementById('serviceForm');
            form.classList.toggle('hidden');
        }

        function hideServiceForm() {
            document.getElementById('serviceForm').classList.add('hidden');
            // Clear the URL if editing
            if (window.location.search.includes('edit=')) {
                window.location.href = 'services.php';
            }
        }

        function selectAllDoctors(selectAll) {
            const checkboxes = document.querySelectorAll('input[name="doctors[]"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll;
                updateCheckboxVisual(checkbox);
            });
        }

        function updateCheckboxVisual(checkbox) {
            const label = checkbox.closest('label');
            const checkIcon = label.querySelector('.check-icon');
            const checkboxVisual = label.querySelector('.checkbox-visual');
            
            if (checkbox.checked) {
                checkboxVisual.classList.add('bg-blue-600', 'border-blue-600');
                checkboxVisual.classList.remove('border-gray-300');
                checkIcon.classList.remove('hidden');
            } else {
                checkboxVisual.classList.remove('bg-blue-600', 'border-blue-600');
                checkboxVisual.classList.add('border-gray-300');
                checkIcon.classList.add('hidden');
            }
        }

        // Initialize checkbox visuals and add event listeners
        document.addEventListener('DOMContentLoaded', function() {
            const checkboxes = document.querySelectorAll('input[name="doctors[]"]');
            checkboxes.forEach(checkbox => {
                updateCheckboxVisual(checkbox);
                checkbox.addEventListener('change', function() {
                    updateCheckboxVisual(this);
                });
            });
        });

        // Auto-show service form if editing
        <?php if ($edit_service): ?>
        document.getElementById('serviceForm').classList.remove('hidden');
        <?php endif; ?>
    </script>

</body>
</html>