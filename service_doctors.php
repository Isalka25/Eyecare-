<?php
session_start();
include 'backend/db.php';

// Enhanced parameter handling with proper decoding and trimming
$service_name = '';
if (isset($_GET['service'])) {
    $service_name = trim(urldecode($_GET['service']));
}


if (!$service_name) {
    header("Location: services.php");
    exit();
}

// Enhanced service lookup with better error handling
try {
  
    // Use exact match instead of ILIKE for better reliability
    $service_stmt = $conn->prepare("SELECT * FROM services WHERE service_name = :service AND is_active = true");
    $service_stmt->execute([':service' => $service_name]);
    $service_details = $service_stmt->fetch(PDO::FETCH_ASSOC);

    // If exact match fails, try case-insensitive match (for PostgreSQL)
    if (!$service_details) {
        $service_stmt = $conn->prepare("SELECT * FROM services WHERE LOWER(service_name) = LOWER(:service) AND is_active = true");
        $service_stmt->execute([':service' => $service_name]);
        $service_details = $service_stmt->fetch(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    error_log("Database error in service lookup: " . $e->getMessage());
    header("Location: services.php");
    exit();
}

if (!$service_details) {
    // Enhanced error handling - redirect with error message
    header("Location: services.php?error=service_not_found&service=" . urlencode($service_name));
    exit();
}

// Get doctors assigned to this specific service using the service_doctors junction table
try {
    $doctors_stmt = $conn->prepare("
        SELECT d.* 
        FROM doctors d
        INNER JOIN service_doctors sd ON d.id = sd.doctor_id
        INNER JOIN services s ON sd.service_id = s.id
        WHERE s.id = :service_id
        ORDER BY d.experience_years DESC, d.name
    ");

    $doctors_stmt->execute([':service_id' => $service_details['id']]);
    $doctors = $doctors_stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no specific doctors are assigned, fall back to specialty matching
    
} catch (PDOException $e) {
    error_log("Database error in doctor lookup: " . $e->getMessage());
    $doctors = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($service_name) ?> - VisionPlus Specialists</title>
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
    <style>
        .doctor-card {
            transition: all 0.3s ease;
        }
        .doctor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px -5px rgba(0, 0, 0, 0.1);
        }
        .appointment-btn {
            transition: all 0.3s ease;
        }
        .appointment-btn:hover {
            background: linear-gradient(135deg, #1e40af 0%, #0ea5e9 100%);
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="bg-gray-50">

<?php include 'include/navbar.php'; ?>

<!-- Service Header -->
<section class="relative bg-gradient-to-r from-primary to-accent text-white py-20 overflow-hidden">
    <div class="absolute inset-0 bg-black/20"></div>
    <div class="relative max-w-4xl mx-auto px-4 text-center">
        <div class="mb-4">
            <a href="services.php" class="text-blue-200 hover:text-white transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>Back to Services
            </a>
        </div>
        <h1 class="text-5xl font-bold mb-4"><?= htmlspecialchars($service_name) ?></h1>
        <p class="text-xl text-blue-100 mb-6"><?= htmlspecialchars($service_details['description']) ?></p>
        <div class="inline-flex items-center space-x-6 bg-white/20 rounded-lg px-6 py-3">
            <div class="text-center">
                <div class="text-2xl font-bold"><?= $service_details['duration_minutes'] ?> min</div>
                <div class="text-sm opacity-90">Duration</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold">Rs. <?= number_format($service_details['price'], 2) ?></div>
                <div class="text-sm opacity-90">Price</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold"><?= count($doctors) ?></div>
                <div class="text-sm opacity-90"><?= count($doctors) == 1 ? 'Specialist' : 'Specialists' ?></div>
            </div>
        </div>
    </div>
</section>

<!-- Specialists Section -->
<section class="py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-gray-900 mb-4">Our Specialists for <?= htmlspecialchars($service_name) ?></h2>
            <p class="text-lg text-gray-600">Expert doctors specialized in providing this service</p>
        </div>
        
        <?php if (!empty($doctors)): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($doctors as $doctor): ?>
            <div class="doctor-card bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="p-6">
                    <?php if (!empty($doctor['image_path']) && file_exists($doctor['image_path'])): ?>
                    <div class="w-24 h-24 mx-auto mb-4 rounded-full overflow-hidden bg-gray-200">
                        <img src="<?= htmlspecialchars($doctor['image_path']) ?>" 
                             alt="<?= htmlspecialchars($doctor['name']) ?>"
                             class="w-full h-full object-cover"
                             onerror="this.parentElement.innerHTML='<i class=\'fas fa-user-md text-3xl text-primary\'></i>'">
                    </div>
                    <?php else: ?>
                    <div class="w-24 h-24 mx-auto mb-4 rounded-full bg-primary/10 flex items-center justify-center">
                        <i class="fas fa-user-md text-3xl text-primary"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="text-center">
                        <h3 class="text-xl font-bold text-gray-900 mb-2"><?= htmlspecialchars($doctor['name']) ?></h3>
                        <p class="text-primary font-semibold mb-2"><?= htmlspecialchars($doctor['specialization']) ?></p>
                        
                        <?php if (!empty($doctor['experience_years'])): ?>
                        <p class="text-sm text-gray-600 mb-3">
                            <i class="fas fa-calendar-alt mr-1"></i>
                            <?= $doctor['experience_years'] ?> years experience
                        </p>
                        <?php endif; ?>
                        
                        <?php if (!empty($doctor['qualifications'])): ?>
                        <p class="text-sm text-gray-600 mb-3">
                            <i class="fas fa-graduation-cap mr-1"></i>
                            <?= htmlspecialchars($doctor['qualifications']) ?>
                        </p>
                        <?php endif; ?>
                        
                        <?php if (!empty($doctor['bio'])): ?>
                        <p class="text-sm text-gray-700 mb-4 line-clamp-3">
                            <?= htmlspecialchars(substr($doctor['bio'], 0, 120)) ?>...
                        </p>
                        <?php endif; ?>
                        
                        <div class="space-y-2">
                            <?php if (!empty($doctor['phone'])): ?>
                            <div class="text-sm text-gray-600">
                                <i class="fas fa-phone mr-2"></i>
                                <a href="tel:<?= htmlspecialchars($doctor['phone']) ?>" class="hover:text-primary">
                                    <?= htmlspecialchars($doctor['phone']) ?>
                                </a>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($doctor['email'])): ?>
                            <div class="text-sm text-gray-600">
                                <i class="fas fa-envelope mr-2"></i>
                                <a href="mailto:<?= htmlspecialchars($doctor['email']) ?>" class="hover:text-primary">
                                    <?= htmlspecialchars($doctor['email']) ?>
                                </a>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($doctor['availability'])): ?>
                            <div class="text-sm text-gray-600">
                                <i class="fas fa-clock mr-2"></i>
                                <?= htmlspecialchars($doctor['availability']) ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="px-6 pb-6">
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <button onclick="bookAppointment(<?= $doctor['id'] ?>, '<?= htmlspecialchars($service_name, ENT_QUOTES) ?>')" 
                            class="appointment-btn w-full bg-gradient-to-r from-primary to-accent text-white py-3 px-6 rounded-lg font-semibold hover:shadow-lg">
                        <i class="fas fa-calendar-plus mr-2"></i>Book Appointment
                    </button>
                    <?php else: ?>
                    <a href="loginpage.php" 
                       class="appointment-btn block w-full bg-gradient-to-r from-primary to-accent text-white py-3 px-6 rounded-lg font-semibold text-center hover:shadow-lg">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login to Book
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php else: ?>
        <div class="text-center py-12">
            <div class="w-24 h-24 mx-auto mb-6 bg-gray-100 rounded-full flex items-center justify-center">
                <i class="fas fa-user-md text-3xl text-gray-400"></i>
            </div>
            <h3 class="text-xl font-semibold text-gray-700 mb-2">No Specialists Available</h3>
            <p class="text-gray-500 mb-6">
                No doctors have been assigned to "<?= htmlspecialchars($service_name) ?>" yet. 
                Please contact us directly or check other services.
            </p>
            <div class="space-y-3">
                <a href="services.php" class="inline-block text-primary hover:text-accent font-semibold">
                    <i class="fas fa-arrow-left mr-2"></i>Browse Other Services
                </a>
                <br>
                <a href="contact.php" class="inline-block bg-primary text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-phone mr-2"></i>Contact Us
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Related Services Section -->
<section class="py-20 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-gray-900 mb-4">Related Services</h2>
            <p class="text-lg text-gray-600">Other services you might be interested in</p>
        </div>
        
        <?php
        // Get related services (excluding current one)
        try {
            $related_stmt = $conn->prepare("
                SELECT * FROM services 
                WHERE is_active = true AND id != :current_service_id 
                ORDER BY RANDOM() 
                LIMIT 3
            ");
            $related_stmt->execute([':current_service_id' => $service_details['id']]);
            $related_services = $related_stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching related services: " . $e->getMessage());
            $related_services = [];
        }
        ?>
        
        <?php if (!empty($related_services)): ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($related_services as $related): ?>
            <div class="bg-white p-6 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 cursor-pointer hover:-translate-y-1"
                 onclick="window.location.href='service_doctors.php?service=<?= urlencode($related['service_name']) ?>'">
                <div class="w-12 h-12 bg-primary/10 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-<?= getServiceIcon($related['service_name']) ?> text-primary text-lg"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2"><?= htmlspecialchars($related['service_name']) ?></h3>
                <p class="text-sm text-gray-600 mb-3"><?= htmlspecialchars(substr($related['description'], 0, 80)) ?>...</p>
                <div class="text-sm text-primary font-semibold">Rs. <?= number_format($related['price'], 2) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="text-center text-gray-500">
            <p>No other services available at the moment.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'include/footer.php'; ?>


<script>
// Enhanced booking function with error handling
function bookAppointment(doctorId, serviceName) {
    console.log('Booking appointment for doctor:', doctorId, 'service:', serviceName);
    
    if (!doctorId || !serviceName) {
        alert('Error: Missing booking information. Please try again.');
        return;
    }
    
    // Redirect to booking page with parameters
    // Use the same booking flow as Doctors.php (doctor_time.php)
    const url = `doctor_time.php?doctor_id=${doctorId}&service=${encodeURIComponent(serviceName)}`;
    console.log('Redirecting to booking page:', url);
    window.location.href = url;
}

// Debug logging
console.log('Service page loaded for:', '<?= addslashes($service_name) ?>');
console.log('Found doctors:', <?= count($doctors) ?>);
console.log('Service details:', <?= json_encode($service_details) ?>);
</script>

</body>
</html>

<?php
function getServiceIcon($serviceName) {
    $icons = [
        'Comprehensive Eye Exam' => 'eye',
        'Contact Lens Fitting' => 'circle',
        'Eyewear Consultation' => 'glasses',
        'LASIK Surgery' => 'laser-pointer',
        'Glaucoma Treatment' => 'heartbeat',
        'Retinal Examination' => 'shield-alt',
        'Eye Testing' => 'eye',
        'Cataract Surgery' => 'eye-dropper',
        'Diabetic Eye Care' => 'heart',
        'Pediatric Eye Care' => 'baby',
        'Vision Therapy' => 'brain',
        'Emergency Eye Care' => 'ambulance'
    ];
    
    foreach ($icons as $service => $icon) {
        if (stripos($serviceName, $service) !== false || stripos($service, $serviceName) !== false) {
            return $icon;
        }
    }
    
    return 'user-md';
}
?>