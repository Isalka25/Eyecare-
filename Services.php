<?php
session_start();
include 'backend/db.php';

// Get all active services from database with proper doctor count using service_doctors junction table
$services_stmt = $conn->query("
    SELECT s.*, COUNT(DISTINCT sd.doctor_id) as doctor_count
    FROM services s
    LEFT JOIN service_doctors sd ON s.id = sd.service_id
    WHERE s.is_active = true
    GROUP BY s.id, s.service_name, s.description, s.price, s.duration_minutes, s.is_active, s.created_at
    ORDER BY s.service_name
");
$services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>VisionPlus - Our Services</title>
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
          },
          fontFamily: {
            'sans': ['Inter', 'system-ui', 'sans-serif']
          }
        }
      }
    }
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    .card-hover {
      transition: all 0.3s ease;
    }
    .card-hover:hover {
      transform: translateY(-8px);
      box-shadow: 0 20px 40px -8px rgba(0, 0, 0, 0.15);
    }
    .service-image {
      transition: transform 0.3s ease;
    }
    .card-hover:hover .service-image {
      transform: scale(1.05);
    }
    .service-card {
      cursor: pointer;
      position: relative;
    }
    .service-card::after {
      content: '';
      position: absolute;
      inset: 0;
      background: rgba(30, 64, 175, 0.1);
      opacity: 0;
      transition: opacity 0.3s ease;
      border-radius: 1rem;
    }
    .service-card:hover::after {
      opacity: 1;
    }
    .find-doctors-overlay {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      opacity: 0;
      transition: opacity 0.3s ease;
      z-index: 10;
    }
    .service-card:hover .find-doctors-overlay {
      opacity: 1;
    }
  </style>
</head>
<body class="font-sans bg-gray-50">

<?php include 'include/navbar.php'; ?>

<section class="relative bg-gradient-to-r from-primary to-accent text-white py-20 overflow-hidden">
  <div class="absolute inset-0 bg-black/20"></div>
  <div class="absolute inset-0">
    <img src="https://images.unsplash.com/photo-1559757148-5c350d0d3c56?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" 
         alt="Eye care professional" 
         class="w-full h-full object-cover opacity-20">
  </div>
  <div class="relative max-w-4xl mx-auto text-center px-4">
    <h2 class="text-5xl font-bold mb-4">Our Medical Services</h2>
    <p class="text-lg text-blue-100 max-w-2xl mx-auto">Comprehensive eye care services with expert specialists. Click on any service to find doctors and book appointments.</p>
  </div>
</section>

<!-- Medical Services Section -->
<section class="py-20 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-16">
      <h2 class="text-4xl font-bold text-gray-900 mb-4">Medical Services</h2>
      <p class="text-xl text-gray-600 max-w-2xl mx-auto">Click on any service to find specialist doctors and book appointments</p>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mb-12">
      <?php foreach ($services as $service): ?>
        <div class="service-card card-hover bg-white border-2 border-gray-200 rounded-xl p-6 text-center hover:border-primary relative" 
             onclick="findDoctorsForService('<?= htmlspecialchars($service['service_name'], ENT_QUOTES, 'UTF-8') ?>')">
          <div class="w-16 h-16 bg-primary/10 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-<?= getServiceIcon($service['service_name']) ?> text-primary text-2xl"></i>
          </div>
          <h3 class="text-xl font-semibold text-gray-900 mb-2"><?= htmlspecialchars($service['service_name']) ?></h3>
          <p class="text-gray-600 text-sm mb-4"><?= htmlspecialchars($service['description']) ?></p>
          
          <div class="space-y-2 text-sm text-gray-500">
            <div class="flex justify-between items-center">
              <span><i class="fas fa-clock mr-1 text-primary"></i><?= $service['duration_minutes'] ?> minutes</span>
              <span class="font-semibold text-primary">Rs. <?= number_format($service['price'], 2) ?></span>
            </div>
            <div class="flex justify-center items-center">
              <i class="fas fa-user-md mr-1 text-green-600"></i>
              <span class="text-green-600 font-medium">
                <?= $service['doctor_count'] ?> 
                <?= $service['doctor_count'] == 1 ? 'specialist' : 'specialists' ?> assigned
              </span>
            </div>
          </div>
          
          <!-- Overlay that appears on hover -->
          <div class="find-doctors-overlay">
            <div class="bg-primary text-white px-4 py-2 rounded-lg shadow-lg">
              <i class="fas fa-search mr-2"></i>Find Doctors
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    
    <?php if (empty($services)): ?>
    <div class="text-center py-12">
      <div class="w-24 h-24 mx-auto mb-6 bg-gray-100 rounded-full flex items-center justify-center">
        <i class="fas fa-cog text-3xl text-gray-400"></i>
      </div>
      <h3 class="text-xl font-semibold text-gray-700 mb-2">No Services Available</h3>
      <p class="text-gray-500 mb-6">No medical services are currently active in our database.</p>
    </div>
    <?php endif; ?>
    
    <div class="text-center">
      <a href="doctors.php" class="bg-primary text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-blue-700 transition-all transform hover:scale-105 shadow-lg inline-block mr-4">
        <i class="fas fa-users mr-2"></i>View All Doctors
      </a>
    </div>
  </div>
</section>

<!-- General Services Section (Non-medical) -->
<section class="py-20 bg-gray-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-16">
      <h2 class="text-4xl font-bold text-gray-900 mb-4">Additional Services</h2>
      <p class="text-xl text-gray-600 max-w-2xl mx-auto">Comprehensive eyewear services for your convenience</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">

      <div class="card-hover bg-white border rounded-2xl overflow-hidden shadow-lg">
        <div class="h-48 overflow-hidden">
          <img src="Assets/pictures/doctor4.jpeg" 
               alt="Eye examination with modern equipment" 
               class="service-image w-full h-full object-cover">
        </div>
        <div class="p-8">
          <div class="w-14 h-14 bg-primary/10 text-primary flex items-center justify-center rounded-full mb-6">
            <i class="fas fa-eye text-xl"></i>
          </div>
          <h3 class="text-2xl font-semibold mb-3">Eye Testing</h3>
          <p class="text-gray-600">Comprehensive eye exams by professionals using advanced diagnostic tools.</p>
        </div>
      </div>

      <div class="card-hover bg-white border rounded-2xl overflow-hidden shadow-lg">
        <div class="h-48 overflow-hidden">
          <img src="Assets/pictures/specs_repair.avif" 
               alt="Glasses repair tools and workstation" 
               class="service-image w-full h-full object-cover">
        </div>
        <div class="p-8">
          <div class="w-14 h-14 bg-green-100 text-green-500 flex items-center justify-center rounded-full mb-6">
            <i class="fas fa-tools text-xl"></i>
          </div>
          <h3 class="text-2xl font-semibold mb-3">Free Spectacles Repair</h3>
          <p class="text-gray-600">We offer free minor repairs such as screw tightening and nose pad replacement.</p>
        </div>
      </div>

      <div class="card-hover bg-white border rounded-2xl overflow-hidden shadow-lg">
        <div class="h-48 overflow-hidden">
          <img src="Assets/pictures/Screenshot 2025-07-31 122518.png" 
               alt="Professional fitting glasses on customer" 
               class="service-image w-full h-full object-cover">
        </div>
        <div class="p-8">
          <div class="w-14 h-14 bg-blue-100 text-blue-600 flex items-center justify-center rounded-full mb-6">
            <i class="fas fa-glasses text-xl"></i>
          </div>
          <h3 class="text-2xl font-semibold mb-3">Frame Fitting</h3>
          <p class="text-gray-600">Get your frames adjusted for comfort and a perfect fit, handled by our specialists.</p>
        </div>
      </div>

      <div class="card-hover bg-white border rounded-2xl overflow-hidden shadow-lg">
        <div class="h-48 overflow-hidden">
          <img src="Assets/pictures/lens_consultaion.png" 
               alt="Optometrist showing different lens types and options" 
               class="service-image w-full h-full object-cover">
        </div>
        <div class="p-8">
          <div class="w-14 h-14 bg-yellow-100 text-yellow-600 flex items-center justify-center rounded-full mb-6">
            <i class="fas fa-search text-xl"></i>
          </div>
          <h3 class="text-2xl font-semibold mb-3">Lens Consultation</h3>
          <p class="text-gray-600">We help you select the right lenses: anti-reflective, blue light filter, bifocal, and more.</p>
        </div>
      </div>

      <div class="card-hover bg-white border rounded-2xl overflow-hidden shadow-lg">
        <div class="h-48 overflow-hidden">
          <img src="Assets/pictures/fast_delivery.png" 
               alt="Delivery person with eyewear package at doorstep" 
               class="service-image w-full h-full object-cover">
        </div>
        <div class="p-8">
          <div class="w-14 h-14 bg-purple-100 text-purple-600 flex items-center justify-center rounded-full mb-6">
            <i class="fas fa-shipping-fast text-xl"></i>
          </div>
          <h3 class="text-2xl font-semibold mb-3">Fast Delivery</h3>
          <p class="text-gray-600">Quick and safe delivery of your eyewear and contact lenses to your doorstep.</p>
        </div>
      </div>

      <div class="card-hover bg-white border rounded-2xl overflow-hidden shadow-lg">
        <div class="h-48 overflow-hidden">
          <img src="Assets/pictures/aftersale.avif" 
               alt="Customer service representative helping client" 
               class="service-image w-full h-full object-cover">
        </div>
        <div class="p-8">
          <div class="w-14 h-14 bg-red-100 text-red-500 flex items-center justify-center rounded-full mb-6">
            <i class="fas fa-headset text-xl"></i>
          </div>
          <h3 class="text-2xl font-semibold mb-3">After-Sales Support</h3>
          <p class="text-gray-600">We're here to support you with adjustments, re-checks, and expert advice anytime.</p>
        </div>
      </div>

    </div>
  </div>
</section>

<section class="py-16 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
      <h2 class="text-3xl font-bold text-gray-900 mb-4">Why Choose VisionPlus?</h2>
      <p class="text-lg text-gray-600 max-w-2xl mx-auto">Experience the difference with our state-of-the-art equipment and expert care</p>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
      <div class="text-center">
        <div class="relative mx-auto w-48 h-48 mb-6 rounded-full overflow-hidden">
          <img src="Assets/pictures/advanced_tech.png"
               alt="Modern eye testing equipment" 
               class="w-full h-full object-cover">
        </div>
        <h3 class="text-xl font-semibold mb-2">Advanced Technology</h3>
        <p class="text-gray-600">Latest diagnostic equipment for precise eye examinations</p>
      </div>
      
      <div class="text-center">
        <div class="relative mx-auto w-48 h-48 mb-6 rounded-full overflow-hidden">
          <img src="Assets/pictures/expert.jpeg" 
               alt="Professional optometrist" 
               class="w-full h-full object-cover">
        </div>
        <h3 class="text-xl font-semibold mb-2">Expert Professionals</h3>
        <p class="text-gray-600">Qualified optometrists with years of experience</p>
      </div>
      
      <div class="text-center">
        <div class="relative mx-auto w-48 h-48 mb-6 rounded-full overflow-hidden">
          <img src="Assets/pictures/wide_selection.png" 
               alt="Wide selection of eyewear" 
               class="w-full h-full object-cover">
        </div>
        <h3 class="text-xl font-semibold mb-2">Wide Selection</h3>
        <p class="text-gray-600">Extensive range of frames and lenses to suit every style</p>
      </div>
    </div>
  </div>
</section>


<?php include 'include/footer.php'; ?>


<script>
function findDoctorsForService(serviceName) {
    // Enhanced: Better URL encoding and error handling
    console.log('Clicking service:', serviceName);
    const encodedService = encodeURIComponent(serviceName);
    const url = `service_doctors.php?service=${encodedService}`;
    console.log('Redirecting to:', url);
    window.location.href = url;
}

// Add loading effect when clicking services
document.querySelectorAll('.service-card').forEach(card => {
    card.addEventListener('click', function() {
        // Add a brief loading state
        this.style.opacity = '0.7';
        this.style.transform = 'scale(0.98)';
    });
});

// Debug: Log all available services on page load
console.log('Available services on page:');
<?php foreach ($services as $service): ?>
console.log('- <?= addslashes($service['service_name']) ?>');
<?php endforeach; ?>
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
        'Pediatric Eye Care' => 'baby'
    ];
    
    foreach ($icons as $service => $icon) {
        if (stripos($serviceName, $service) !== false || stripos($service, $serviceName) !== false) {
            return $icon;
        }
    }
    
    return 'user-md'; // default icon
}
?>