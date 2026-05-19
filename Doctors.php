<?php
session_start();
include 'backend/db.php';

// Get view parameter to determine if showing all doctors or just featured
$view_all = isset($_GET['view']) && $_GET['view'] === 'all';

if ($view_all) {
    // Get all doctors from database
    $doctors_stmt = $conn->query("SELECT * FROM doctors ORDER BY name");
    $all_doctors = $doctors_stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Get featured doctors for main display (limit 3)
    $featured_doctors_stmt = $conn->query("SELECT * FROM doctors ORDER BY experience_years DESC LIMIT 3");
    $featured_doctors = $featured_doctors_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Group doctors by specialization for all doctors view
$doctors_by_specialization = [];
if ($view_all && !empty($all_doctors)) {
    foreach ($all_doctors as $doctor) {
        $spec = $doctor['specialization'];
        if (!isset($doctors_by_specialization[$spec])) {
            $doctors_by_specialization[$spec] = [];
        }
        $doctors_by_specialization[$spec][] = $doctor;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>VisionPlus - Our Doctors</title>

  <link href="dist/output.css" rel="stylesheet">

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

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  
  <style>
    .doctor-card {
      transition: all 0.3s ease;
    }
    .doctor-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 20px 40px -8px rgba(0, 0, 0, 0.15);
    }
    .doctor-image {
      transition: transform 0.3s ease;
    }
    .doctor-card:hover .doctor-image {
      transform: scale(1.05);
    }
  </style>
</head>

<body class="font-sans bg-gray-50 text-gray-800">

<?php include 'include/navbar.php'; ?>

<section class="relative bg-gradient-to-r from-primary to-accent py-20 text-white text-center overflow-hidden">
  <div class="absolute inset-0 bg-black/20"></div>
  <div class="absolute inset-0">
    <img src="https://images.unsplash.com/photo-1551190822-a9333d879b1f?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" 
         alt="Medical team background" 
         class="w-full h-full object-cover opacity-20">
  </div>
  <div class="relative max-w-4xl mx-auto px-4">
    <h2 class="text-5xl font-bold mb-4">
      <?= $view_all ? 'All Our Doctors' : 'Meet Our Expert Doctors' ?>
    </h2>
    <p class="text-lg text-blue-100">
      <?= $view_all ? 'Browse through our complete team of specialists' : 'Our professional team of ophthalmologists and optometrists ensures quality care and personalized treatments.' ?>
    </p>
    <?php if ($view_all): ?>
      <div class="mt-6">
        <a href="doctors.php" class="bg-white text-primary px-6 py-3 rounded-lg font-medium hover:bg-gray-100 transition-colors">
          <i class="fas fa-arrow-left mr-2"></i>Back to Featured Doctors
        </a>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php if (!$view_all): ?>
<!-- Featured Doctors Section -->
<section class="py-20 bg-gray-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
      <h2 class="text-3xl font-bold text-gray-900 mb-4">Featured Doctors</h2>
      <p class="text-lg text-gray-600 max-w-2xl mx-auto">Meet our most experienced specialists</p>
    </div>
    
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-12">
      <?php foreach ($featured_doctors as $doctor): ?>
      <div class="doctor-card bg-white shadow-lg rounded-2xl overflow-hidden">
        <div class="relative">
          <img src="<?= htmlspecialchars($doctor['image_path'] ?: 'Assets/pictures/default-doctor.jpg') ?>" 
               alt="<?= htmlspecialchars($doctor['name']) ?>" 
               class="doctor-image w-full h-64 object-cover">
          <div class="absolute top-4 right-4 bg-primary text-white px-3 py-1 rounded-full text-sm font-medium">
            <?= htmlspecialchars($doctor['specialization']) ?>
          </div>
        </div>
        <div class="p-6 text-center">
          <h3 class="text-2xl font-semibold text-primary mb-1"><?= htmlspecialchars($doctor['name']) ?></h3>
          <p class="text-gray-600 mb-2"><?= htmlspecialchars($doctor['specialization']) ?></p>
          <p class="text-sm text-gray-500 mb-3"><?= htmlspecialchars($doctor['qualifications']) ?></p>
          <p class="text-sm text-gray-700 mb-4"><?= htmlspecialchars(substr($doctor['bio'], 0, 100)) ?>...</p>
          
          <div class="flex justify-center space-x-4 text-sm text-gray-600 mb-4">
            <div class="flex items-center">
              <i class="fas fa-clock text-primary mr-1"></i>
              <span><?= $doctor['experience_years'] ?>+ Years</span>
            </div>
            <?php if ($doctor['phone']): ?>
            <div class="flex items-center">
              <i class="fas fa-phone text-primary mr-1"></i>
              <span><?= htmlspecialchars($doctor['phone']) ?></span>
            </div>
            <?php endif; ?>
          </div>
          
          <a href="doctor_time.php?doctor_id=<?= $doctor['id'] ?>" 
             class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors inline-block">
            <i class="fas fa-calendar-alt mr-2"></i>Book Now
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    
    <!-- See All Link -->
    <div class="text-center mt-12">
    <a href="view_all.php" 
     class="bg-primary text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors inline-block">
    <i class="fas fa-users mr-2"></i>See All Doctors
  </a>
</div>
  </div>
</section>
<?php endif; ?>


<?php include 'include/footer.php'; ?>


</body>
</html>