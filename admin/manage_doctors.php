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

// Handle doctor actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Add/Edit Doctor
    if (isset($_POST['save_doctor'])) {
        try {
            $name = trim($_POST['name']);
            $specialization = trim($_POST['specialization']);
            $qualifications = trim($_POST['qualifications']);
            $experience_years = $_POST['experience_years'];
            $bio = trim($_POST['bio']);
            $availability = trim($_POST['availability']);
            $phone = trim($_POST['phone']);
            $email = trim($_POST['email']);
            $doctor_id = $_POST['doctor_id'] ?? null;
            
            // Handle image upload
            $image_path = $_POST['existing_image'] ?? '';
            if (isset($_FILES['doctor_image']) && $_FILES['doctor_image']['error'] == 0) {
                $upload_dir = '../Assets/doctors/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = pathinfo($_FILES['doctor_image']['name'], PATHINFO_EXTENSION);
                $new_filename = 'doctor_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['doctor_image']['tmp_name'], $upload_path)) {
                    $image_path = 'Assets/doctors/' . $new_filename;
                    
                    // Delete old image if editing
                    if ($doctor_id && $_POST['existing_image'] && file_exists('../' . $_POST['existing_image'])) {
                        unlink('../' . $_POST['existing_image']);
                    }
                }
            }
            
            if ($doctor_id) {
                // Update existing doctor
                $stmt = $conn->prepare("
                    UPDATE doctors 
                    SET name = :name, specialization = :specialization, qualifications = :qualifications, 
                        experience_years = :experience_years, bio = :bio, availability = :availability,
                        phone = :phone, email = :email, image_path = :image_path, updated_at = CURRENT_TIMESTAMP
                    WHERE id = :id
                ");
                $params = [
                    ':name' => $name,
                    ':specialization' => $specialization,
                    ':qualifications' => $qualifications,
                    ':experience_years' => $experience_years,
                    ':bio' => $bio,
                    ':availability' => $availability,
                    ':phone' => $phone,
                    ':email' => $email,
                    ':image_path' => $image_path,
                    ':id' => $doctor_id
                ];
                $success_message = "Doctor updated successfully!";
            } else {
                // Add new doctor
                $stmt = $conn->prepare("
                    INSERT INTO doctors (name, specialization, qualifications, experience_years, 
                                       bio, availability, phone, email, image_path)
                    VALUES (:name, :specialization, :qualifications, :experience_years, 
                           :bio, :availability, :phone, :email, :image_path)
                ");
                $params = [
                    ':name' => $name,
                    ':specialization' => $specialization,
                    ':qualifications' => $qualifications,
                    ':experience_years' => $experience_years,
                    ':bio' => $bio,
                    ':availability' => $availability,
                    ':phone' => $phone,
                    ':email' => $email,
                    ':image_path' => $image_path
                ];
                $success_message = "Doctor added successfully!";
            }
            
            $stmt->execute($params);
            
        } catch (Exception $e) {
            $error_message = "Error saving doctor: " . $e->getMessage();
        }
    }
    
    // Delete Doctor
    if (isset($_POST['delete_doctor'])) {
        $doctor_id = $_POST['doctor_id'];
        
        try {
            // Get image path before deleting
            $img_stmt = $conn->prepare("SELECT image_path FROM doctors WHERE id = :id");
            $img_stmt->execute([':id' => $doctor_id]);
            $image_path = $img_stmt->fetchColumn();
            
            // Delete doctor
            $delete_stmt = $conn->prepare("DELETE FROM doctors WHERE id = :id");
            $delete_stmt->execute([':id' => $doctor_id]);
            
            // Delete image file
            if ($image_path && file_exists('../' . $image_path)) {
                unlink('../' . $image_path);
            }
            
            $success_message = "Doctor deleted successfully!";
            
        } catch (Exception $e) {
            $error_message = "Error deleting doctor: " . $e->getMessage();
        }
    }
}

// Get filter parameters
$specialization_filter = $_GET['specialization'] ?? '';
$search = $_GET['search'] ?? '';

// Build WHERE clause for doctors
$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(name ILIKE :search OR specialization ILIKE :search OR qualifications ILIKE :search)";
    $params[':search'] = "%$search%";
}

if ($specialization_filter) {
    $where_conditions[] = "specialization ILIKE :specialization";
    $params[':specialization'] = "%$specialization_filter%";
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get doctors
$doctors_query = "
    SELECT * FROM doctors
    $where_clause
    ORDER BY created_at DESC
";

$doctors_stmt = $conn->prepare($doctors_query);
$doctors_stmt->execute($params);
$doctors = $doctors_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique specializations for filter
$specializations_stmt = $conn->query("SELECT DISTINCT specialization FROM doctors WHERE specialization IS NOT NULL ORDER BY specialization");
$specializations = $specializations_stmt->fetchAll(PDO::FETCH_COLUMN);

// Get doctor being edited
$edit_doctor = null;
if (isset($_GET['edit'])) {
    $edit_stmt = $conn->prepare("SELECT * FROM doctors WHERE id = :id");
    $edit_stmt->execute([':id' => $_GET['edit']]);
    $edit_doctor = $edit_stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Management - VisionPlus Admin</title>
    <link href="../dist/output.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">

    <!-- Admin Navbar -->
    <?php include('../include/admin_navbar.php'); ?>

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
            <h2 class="text-3xl font-bold text-gray-800">Doctor Management</h2>
            <button onclick="toggleDoctorForm()" class="bg-primary text-white px-4 py-2 rounded hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i>Add Doctor
            </button>
        </div>

        <!-- Add/Edit Doctor Form -->
        <div id="doctorForm" class="bg-white rounded-lg shadow p-6 mb-6 <?= $edit_doctor ? '' : 'hidden' ?>">
            <h3 class="text-lg font-semibold mb-4"><?= $edit_doctor ? 'Edit Doctor' : 'Add New Doctor' ?></h3>
            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <?php if ($edit_doctor): ?>
                    <input type="hidden" name="doctor_id" value="<?= $edit_doctor['id'] ?>">
                    <input type="hidden" name="existing_image" value="<?= htmlspecialchars($edit_doctor['image_path']) ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Doctor Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" required
                               value="<?= $edit_doctor ? htmlspecialchars($edit_doctor['name']) : '' ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Specialization <span class="text-red-500">*</span></label>
                        <input type="text" name="specialization" required
                               value="<?= $edit_doctor ? htmlspecialchars($edit_doctor['specialization']) : '' ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Qualifications</label>
                    <textarea name="qualifications" rows="2"
                              placeholder="e.g., MD, MBBS, Fellowship details..."
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none"><?= $edit_doctor ? htmlspecialchars($edit_doctor['qualifications']) : '' ?></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Experience (Years)</label>
                        <input type="number" name="experience_years" min="0" max="50"
                               value="<?= $edit_doctor ? $edit_doctor['experience_years'] : '' ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                        <input type="tel" name="phone"
                               value="<?= $edit_doctor ? htmlspecialchars($edit_doctor['phone']) : '' ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                    <input type="email" name="email"
                           value="<?= $edit_doctor ? htmlspecialchars($edit_doctor['email']) : '' ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Bio</label>
                    <textarea name="bio" rows="3"
                              placeholder="Brief description about the doctor..."
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none"><?= $edit_doctor ? htmlspecialchars($edit_doctor['bio']) : '' ?></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Availability</label>
                    <input type="text" name="availability"
                           placeholder="e.g., Mon-Fri 9AM-5PM, Weekends by appointment"
                           value="<?= $edit_doctor ? htmlspecialchars($edit_doctor['availability']) : '' ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Doctor Photo</label>
                    <input type="file" name="doctor_image" accept="image/*"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    <?php if ($edit_doctor && $edit_doctor['image_path']): ?>
                        <p class="text-sm text-gray-500 mt-1">Current image: <?= htmlspecialchars($edit_doctor['image_path']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" name="save_doctor" class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i><?= $edit_doctor ? 'Update Doctor' : 'Add Doctor' ?>
                    </button>
                    <button type="button" onclick="hideDoctorForm()" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </button>
                </div>
            </form>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-lg shadow mb-6">
            <h3 class="text-lg font-semibold mb-4">Filter Doctors</h3>
            <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                       placeholder="Search doctors, specializations..."
                       class="border rounded-lg px-3 py-2">
                
                <select name="specialization" class="border rounded-lg px-3 py-2">
                    <option value="">All Specializations</option>
                    <?php foreach ($specializations as $specialization): ?>
                        <option value="<?= htmlspecialchars($specialization) ?>" 
                                <?= $specialization_filter === $specialization ? 'selected' : '' ?>>
                            <?= htmlspecialchars($specialization) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </form>
        </div>

        <!-- Doctors Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Specialization</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Experience</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Availability</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($doctors as $doctor): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="w-12 h-12 bg-gray-100 rounded-full mr-4 flex items-center justify-center overflow-hidden">
                                        <?php if ($doctor['image_path'] && file_exists('../' . $doctor['image_path'])): ?>
                                            <img src="../<?= htmlspecialchars($doctor['image_path']) ?>" 
                                                 alt="<?= htmlspecialchars($doctor['name']) ?>"
                                                 class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <i class="fas fa-user-md text-gray-400 text-xl"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($doctor['name']) ?></div>
                                        <div class="text-sm text-gray-500"><?= htmlspecialchars($doctor['qualifications']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?= htmlspecialchars($doctor['specialization']) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= $doctor['experience_years'] ? $doctor['experience_years'] . ' years' : 'N/A' ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <?php if ($doctor['phone']): ?>
                                    <div><i class="fas fa-phone text-xs mr-1"></i><?= htmlspecialchars($doctor['phone']) ?></div>
                                <?php endif; ?>
                                <?php if ($doctor['email']): ?>
                                    <div><i class="fas fa-envelope text-xs mr-1"></i><?= htmlspecialchars($doctor['email']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <?= $doctor['availability'] ? htmlspecialchars($doctor['availability']) : 'Not specified' ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="?edit=<?= $doctor['id'] ?>" class="text-blue-600 hover:text-blue-900" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button onclick="viewDoctor(<?= $doctor['id'] ?>)" class="text-green-600 hover:text-green-900" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this doctor?')">
                                    <input type="hidden" name="doctor_id" value="<?= $doctor['id'] ?>">
                                    <button type="submit" name="delete_doctor" class="text-red-600 hover:text-red-900" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($doctors)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                <i class="fas fa-user-md text-4xl mb-4 block"></i>
                                No doctors found.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-8">
            <div class="bg-white p-6 rounded-lg shadow">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                        <i class="fas fa-user-md text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Total Doctors</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= count($doctors) ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600">
                        <i class="fas fa-stethoscope text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Specializations</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= count($specializations) ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                        <i class="fas fa-clock text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Available Today</p>
                        <p class="text-2xl font-semibold text-gray-900">
                            <?php
                            $available_count = 0;
                            foreach ($doctors as $doctor) {
                                if ($doctor['availability']) {
                                    $available_count++;
                                }
                            }
                            echo $available_count;
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                        <i class="fas fa-graduation-cap text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Avg Experience</p>
                        <p class="text-2xl font-semibold text-gray-900">
                            <?php
                            $total_exp = array_sum(array_column($doctors, 'experience_years'));
                            $avg_exp = count($doctors) > 0 ? round($total_exp / count($doctors)) : 0;
                            echo $avg_exp . ' yrs';
                            ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Doctor Details Modal -->
    <div id="doctorModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white p-6 rounded-lg shadow-xl max-w-2xl w-full max-h-screen overflow-y-auto">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold">Doctor Details</h3>
                    <button onclick="closeDoctorModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div id="doctorDetails">
                    <!-- Doctor details will be loaded here via JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleDoctorForm() {
            const form = document.getElementById('doctorForm');
            form.classList.toggle('hidden');
        }

        function hideDoctorForm() {
            document.getElementById('doctorForm').classList.add('hidden');
            // Clear the URL if editing
            if (window.location.search.includes('edit=')) {
                window.location.href = 'doctors.php';
            }
        }

        function viewDoctor(doctorId) {
            // In a real implementation, you would fetch doctor details via AJAX
            // For now, we'll show a simple alert
            alert(`View detailed information for Doctor ID: ${doctorId}`);
            
            // Example of how you might implement the modal:
            // fetch(`get_doctor_details.php?id=${doctorId}`)
            //     .then(response => response.json())
            //     .then(data => {
            //         document.getElementById('doctorDetails').innerHTML = formatDoctorDetails(data);
            //         document.getElementById('doctorModal').classList.remove('hidden');
            //     });
        }

        function closeDoctorModal() {
            document.getElementById('doctorModal').classList.add('hidden');
        }

        // Auto-show doctor form if editing
        <?php if ($edit_doctor): ?>
        document.getElementById('doctorForm').classList.remove('hidden');
        <?php endif; ?>

        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form[method="POST"]');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const name = document.querySelector('input[name="name"]').value.trim();
                    const specialization = document.querySelector('input[name="specialization"]').value.trim();
                    
                    if (!name || !specialization) {
                        e.preventDefault();
                        alert('Please fill in all required fields (Name and Specialization).');
                        return false;
                    }
                    
                    const email = document.querySelector('input[name="email"]').value.trim();
                    if (email && !isValidEmail(email)) {
                        e.preventDefault();
                        alert('Please enter a valid email address.');
                        return false;
                    }
                });
            }
        });

        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }
    </script>

</body>
</html>