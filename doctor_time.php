<?php
session_start();
include 'backend/db.php';

$doctor_id = $_GET['doctor_id'] ?? null;
$service_filter = $_GET['service'] ?? '';

if (!$doctor_id) {
    header("Location: doctors.php");
    exit();
}

// Get doctor information
$doctor_stmt = $conn->prepare("SELECT * FROM doctors WHERE id = :id");
$doctor_stmt->execute([':id' => $doctor_id]);
$doctor = $doctor_stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    header("Location: doctors.php");
    exit();
}

// Get services for dropdown
$services_stmt = $conn->query("SELECT * FROM services WHERE is_active = true ORDER BY service_name");
$services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get booked appointments for this doctor to show unavailable slots
$booked_stmt = $conn->prepare("
    SELECT appointment_date, appointment_time 
    FROM appointments 
    WHERE doctor_id = :doctor_id 
    AND status != 'cancelled'
    AND appointment_date >= CURRENT_DATE
");
$booked_stmt->execute([':doctor_id' => $doctor_id]);
$booked_slots = $booked_stmt->fetchAll(PDO::FETCH_ASSOC);

// Create array of booked slots for easy checking
$booked_times = [];
foreach ($booked_slots as $slot) {
    $date_key = $slot['appointment_date'];
    if (!isset($booked_times[$date_key])) {
        $booked_times[$date_key] = [];
    }
    $booked_times[$date_key][] = $slot['appointment_time'];
}

// Available time slots (from system settings or default)
$time_slots = ['9:00', '10:00', '11:00', '14:00', '15:00', '16:00'];

$success_message = "";
$error_message = "";

// Handle appointment booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    try {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $appointment_date = $_POST['appointment_date'];
        $appointment_time = $_POST['appointment_time'];
        $service_id = $_POST['service_id'];
        $reason_for_visit = trim($_POST['reason_for_visit']);
        
        // Validation
        if (empty($full_name) || empty($email) || empty($phone) || empty($appointment_date) || empty($appointment_time)) {
            throw new Exception("Please fill in all required fields.");
        }
        
        // Check if slot is still available
        $check_stmt = $conn->prepare("
            SELECT COUNT(*) FROM appointments 
            WHERE doctor_id = :doctor_id 
            AND appointment_date = :date 
            AND appointment_time = :time 
            AND status != 'cancelled'
        ");
        $check_stmt->execute([
            ':doctor_id' => $doctor_id,
            ':date' => $appointment_date,
            ':time' => $appointment_time
        ]);
        
        if ($check_stmt->fetchColumn() > 0) {
            throw new Exception("This time slot has been taken. Please choose another time.");
        }
        
        // Insert appointment
        $insert_stmt = $conn->prepare("
            INSERT INTO appointments (user_id, doctor_id, service_id, appointment_date, appointment_time, 
                                    full_name, email, phone, reason_for_visit, status) 
            VALUES (:user_id, :doctor_id, :service_id, :date, :time, :name, :email, :phone, :reason, 'pending')
        ");
        
        $insert_stmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? null,
            ':doctor_id' => $doctor_id,
            ':service_id' => $service_id,
            ':date' => $appointment_date,
            ':time' => $appointment_time,
            ':name' => $full_name,
            ':email' => $email,
            ':phone' => $phone,
            ':reason' => $reason_for_visit
        ]);
        
        $success_message = "Your appointment has been booked successfully! We will contact you soon to confirm.";
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - <?= htmlspecialchars($doctor['name']) ?> - VisionPlus</title>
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
    <div class="mb-6">
        <a href="doctors.php" class="text-primary hover:underline">
            <i class="fas fa-arrow-left mr-2"></i>Back to Doctors
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Doctor Information -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-lg p-6 sticky top-4">
                <div class="text-center mb-6">
                    <img src="<?= htmlspecialchars($doctor['image_path'] ?: 'Assets/pictures/default-doctor.jpg') ?>" 
                         alt="<?= htmlspecialchars($doctor['name']) ?>"
                         class="w-32 h-32 rounded-full mx-auto mb-4 object-cover">
                    <h2 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($doctor['name']) ?></h2>
                    <p class="text-primary font-semibold"><?= htmlspecialchars($doctor['specialization']) ?></p>
                    <p class="text-sm text-gray-600"><?= htmlspecialchars($doctor['qualifications']) ?></p>
                </div>
                
                <div class="space-y-3 text-sm">
                    <div class="flex items-center text-gray-600">
                        <i class="fas fa-clock w-4 mr-3 text-primary"></i>
                        <span><?= $doctor['experience_years'] ?> years experience</span>
                    </div>
                    <?php if ($doctor['phone']): ?>
                    <div class="flex items-center text-gray-600">
                        <i class="fas fa-phone w-4 mr-3 text-primary"></i>
                        <span><?= htmlspecialchars($doctor['phone']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($doctor['email']): ?>
                    <div class="flex items-center text-gray-600">
                        <i class="fas fa-envelope w-4 mr-3 text-primary"></i>
                        <span><?= htmlspecialchars($doctor['email']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($doctor['bio']): ?>
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <h4 class="font-semibold text-gray-900 mb-2">About</h4>
                    <p class="text-sm text-gray-600"><?= htmlspecialchars($doctor['bio']) ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Appointment Booking Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-lg p-8">
                <form method="POST" class="space-y-6">
                    <!-- Personal Information -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                            <input type="text" name="full_name" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none"
                                   value="<?= isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : '' ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                            <input type="email" name="email" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none"
                                   value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number *</label>
                        <input type="tel" name="phone" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none"
                               value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>">
                    </div>

                    <!-- Service Selection -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Service</label>
                        <select name="service_id" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                            <option value="">Select a service (Optional)</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?= $service['id'] ?>" <?= ($service_filter == $service['service_name']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($service['service_name']) ?> - Rs. <?= number_format($service['price'], 2) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Date Selection -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Preferred Date *</label>
                        <input type="date" name="appointment_date" required
                               min="<?= date('Y-m-d') ?>"
                               max="<?= date('Y-m-d', strtotime('+30 days')) ?>"
                               onchange="loadAvailableTimes(this.value)"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>

                    <!-- Time Selection -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Available Times *</label>
                        <div id="timeSlots" class="grid grid-cols-3 md:grid-cols-4 gap-3">
                            <p class="col-span-full text-gray-500 text-center py-4">Please select a date first</p>
                        </div>
                        <input type="hidden" name="appointment_time" id="selectedTime" required>
                    </div>

                    <!-- Reason for Visit -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Reason for Visit / Symptoms</label>
                        <textarea name="reason_for_visit" rows="4" 
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none"
                                  placeholder="Please describe your symptoms or reason for the visit..."><?= isset($_POST['reason_for_visit']) ? htmlspecialchars($_POST['reason_for_visit']) : '' ?></textarea>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-4">
                        <button type="submit" name="book_appointment" 
                                class="w-full bg-primary text-white py-4 rounded-lg text-lg font-semibold hover:bg-blue-700 transition-colors">
                            <i class="fas fa-calendar-check mr-2"></i>Book Appointment
                        </button>
                    </div>

                    <p class="text-sm text-gray-600 text-center">
                        * Required fields. We will contact you within 24 hours to confirm your appointment.
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Available time slots
const timeSlots = <?= json_encode($time_slots) ?>;
// Booked appointments
const bookedTimes = <?= json_encode($booked_times) ?>;

function loadAvailableTimes(selectedDate) {
    const timeSlotsContainer = document.getElementById('timeSlots');
    const selectedTimeInput = document.getElementById('selectedTime');
    
    if (!selectedDate) {
        timeSlotsContainer.innerHTML = '<p class="col-span-full text-gray-500 text-center py-4">Please select a date first</p>';
        return;
    }
    
    // Get booked times for selected date
    const bookedForDate = bookedTimes[selectedDate] || [];
    
    // Generate time slot buttons
    let slotsHTML = '';
    timeSlots.forEach(time => {
        const isBooked = bookedForDate.includes(time + ':00') || bookedForDate.includes(time);
        const timeFormatted = formatTime(time);
        
        if (isBooked) {
            slotsHTML += `
                <button type="button" disabled 
                        class="p-3 bg-gray-200 text-gray-500 rounded-lg cursor-not-allowed text-sm">
                    ${timeFormatted}
                    <br><small>Booked</small>
                </button>`;
        } else {
            slotsHTML += `
                <button type="button" onclick="selectTime('${time}', this)" 
                        class="time-slot p-3 bg-white border-2 border-gray-300 hover:border-primary hover:bg-primary/10 rounded-lg transition-colors text-sm font-medium">
                    ${timeFormatted}
                    <br><small>Available</small>
                </button>`;
        }
    });
    
    if (slotsHTML === '') {
        slotsHTML = '<p class="col-span-full text-gray-500 text-center py-4">No available time slots for this date</p>';
    }
    
    timeSlotsContainer.innerHTML = slotsHTML;
    selectedTimeInput.value = ''; // Reset selected time
}

function selectTime(time, button) {
    // Remove selection from other buttons
    document.querySelectorAll('.time-slot').forEach(btn => {
        btn.classList.remove('border-primary', 'bg-primary', 'text-white');
        btn.classList.add('border-gray-300', 'bg-white');
    });
    
    // Highlight selected button
    button.classList.remove('border-gray-300', 'bg-white');
    button.classList.add('border-primary', 'bg-primary', 'text-white');
    
    // Set the selected time
    document.getElementById('selectedTime').value = time;
}

function formatTime(time) {
    const [hour, minute] = time.split(':');
    const hourNum = parseInt(hour);
    const ampm = hourNum >= 12 ? 'PM' : 'AM';
    const displayHour = hourNum > 12 ? hourNum - 12 : (hourNum === 0 ? 12 : hourNum);
    return `${displayHour}:${minute || '00'} ${ampm}`;
}

// Check if we need to preselect a date (for returning to form after error)
document.addEventListener('DOMContentLoaded', function() {
    const dateInput = document.querySelector('input[name="appointment_date"]');
    if (dateInput.value) {
        loadAvailableTimes(dateInput.value);
    }
});
</script>

</body>
</html>