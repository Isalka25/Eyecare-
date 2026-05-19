<?php
session_start();
include 'backend/db.php'; // adjust path if needed

// Fetch all doctors
$doctors_stmt = $conn->query("SELECT * FROM doctors ORDER BY name");
$all_doctors = $doctors_stmt->fetchAll(PDO::FETCH_ASSOC);

// Group doctors by specialization
$doctors_by_specialization = [];
if (!empty($all_doctors)) {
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
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>VisionPlus - All Doctors</title>
  <link href="dist/output.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
    <h2 class="text-5xl font-bold mb-4">All Our Doctors</h2>
    <p class="text-lg text-blue-100">Browse through our complete team of specialists</p>
    <div class="mt-6">
      <a href="Doctors.php" class="bg-white text-primary px-6 py-3 rounded-lg font-medium hover:bg-gray-100 transition-colors">
        <i class="fas fa-arrow-left mr-2"></i>Back to Featured Doctors
      </a>
    </div>
  </div>
</section>

<section class="py-20 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <?php if (empty($all_doctors)): ?>
      <div class="text-center py-12">
        <i class="fas fa-user-md text-6xl text-gray-300 mb-4"></i>
        <h3 class="text-xl font-semibold text-gray-600 mb-2">No doctors found</h3>
        <p class="text-gray-500">Please contact us for more information.</p>
      </div>
    <?php else: ?>
      <?php foreach ($doctors_by_specialization as $specialization => $spec_doctors): ?>
      <div class="mb-16">
        <div class="bg-primary/10 rounded-lg p-6 mb-8">
          <h3 class="text-3xl font-bold text-primary"><?= htmlspecialchars($specialization) ?></h3>
          <p class="text-gray-600 mt-2">Specialized in <?= strtolower($specialization) ?> treatments and care</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
          <?php foreach ($spec_doctors as $doctor): ?>
          <div class="doctor-card bg-white shadow-lg rounded-2xl overflow-hidden">
            <div class="relative">
              <img src="<?= htmlspecialchars($doctor['image_path'] ?: '../Assets/pictures/default-doctor.jpg') ?>"
                   alt="<?= htmlspecialchars($doctor['name']) ?>"
                   class="doctor-image w-full h-64 object-cover">
              <div class="absolute top-4 right-4 bg-primary text-white px-3 py-1 rounded-full text-sm font-medium">
                <?= $doctor['experience_years'] ?>+ Years
              </div>
            </div>
            <div class="p-6">
              <h4 class="text-xl font-semibold text-primary mb-2"><?= htmlspecialchars($doctor['name']) ?></h4>
              <p class="text-gray-600 mb-2"><?= htmlspecialchars($doctor['specialization']) ?></p>
              <p class="text-sm text-gray-500 mb-3"><?= htmlspecialchars($doctor['qualifications']) ?></p>
              <p class="text-sm text-gray-700 mb-4"><?= htmlspecialchars(substr($doctor['bio'], 0, 120)) ?>...</p>

              <div class="space-y-2 text-sm text-gray-600 mb-4">
                <?php if ($doctor['phone']): ?>
                <div class="flex items-center">
                  <i class="fas fa-phone text-primary mr-2 w-4"></i>
                  <span><?= htmlspecialchars($doctor['phone']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($doctor['email']): ?>
                <div class="flex items-center">
                  <i class="fas fa-envelope text-primary mr-2 w-4"></i>
                  <span class="text-xs"><?= htmlspecialchars($doctor['email']) ?></span>
                </div>
                <?php endif; ?>
              </div>

              <a href="doctor_time.php?doctor_id=<?= $doctor['id'] ?>"
                 class="w-full bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors inline-block text-center">
                <i class="fas fa-calendar-alt mr-2"></i>Book Now
              </a>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

<?php include 'include/footer.php'; ?>


</body>
</html>
