<?php
session_start();
include 'backend/db.php';

$success_message = "";
$error_message = "";

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $message = trim($_POST['message']);
        
        // Validation
        if (empty($first_name) || empty($last_name) || empty($email) || empty($message)) {
            throw new Exception("Please fill in all fields.");
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Please enter a valid email address.");
        }
        
        // Insert contact message
        $stmt = $conn->prepare("
            INSERT INTO contact_messages (first_name, last_name, email, message, status) 
            VALUES (:first_name, :last_name, :email, :message, 'unread')
        ");
        $stmt->execute([
            ':first_name' => $first_name,
            ':last_name'  => $last_name,
            ':email'      => $email,
            ':message'    => $message
        ]);
        
        // Redirect with success flag (prevents resubmission on reload)
        header("Location: contact.php?success=1");
        exit;
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Show success message if redirected
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success_message = "Thank you for contacting us! We will get back to you within 24 hours.";
}

// Fetch clinic info
$clinic_info = [];
$settings_stmt = $conn->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('clinic_phone', 'clinic_email', 'clinic_address')");
while ($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
    $clinic_info[$row['setting_key']] = $row['setting_value'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Contact Us | VisionPlus</title>
    <link href="dist/output.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>

  <style>
    body { font-family: 'Inter', sans-serif; }
    .primary { color: #1e40af; }
    .bg-primary { background-color: #1e40af; }
    .hover\:bg-primary-dark:hover { background-color: #16337d; }
  </style>
</head>
<body class="bg-gray-50 text-gray-800">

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

<section class="flex flex-col lg:flex-row min-h-screen items-center justify-center bg-gray-50 relative overflow-hidden">
  
  <div
    class="hidden lg:block lg:w-1/2 bg-cover bg-center rounded-r-3xl overflow-hidden relative animate__animated animate__fadeInLeft h-screen"
    style="background-image: url('Assets/pictures/contactusbg.avif');"
  >
    <div class="absolute inset-0 bg-black bg-opacity-30 rounded-r-3xl"></div>
  </div>

  
  <div class="relative z-10 w-full lg:w-1/2 flex items-center justify-center p-6 lg:-ml-24 animate__animated animate__fadeInRight">
    <div class="bg-white border-4 border-primary rounded-3xl p-8 shadow-2xl w-full max-w-lg">
      <h2 class="text-3xl font-bold text-primary mb-4">Connect With Us</h2>
      <p class="text-gray-600 mb-6">Get in touch for appointments, inquiries, or feedback.</p>
      <form class="space-y-6" method="POST">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <input
            type="text"
            name="first_name"
            placeholder="First Name"
            class="border-gray-300 rounded-xl p-3 w-full focus:outline-none focus:ring-2 focus:ring-primary"
            value="<?= isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : '' ?>"
            required
          />
          <input
            type="text"
            name="last_name"
            placeholder="Last Name"
            class="border-gray-300 rounded-xl p-3 w-full focus:outline-none focus:ring-2 focus:ring-primary"
            value="<?= isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : '' ?>"
            required
          />
        </div>
        <input
          type="email"
          name="email"
          placeholder="Email Address"
          class="border-gray-300 rounded-xl p-3 w-full focus:outline-none focus:ring-2 focus:ring-primary"
          value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
          required
        />
        <textarea
          rows="4"
          name="message"
          placeholder="Message"
          class="border-gray-300 rounded-xl p-3 w-full focus:outline-none focus:ring-2 focus:ring-primary"
          required
        ><?= isset($_POST['message']) ? htmlspecialchars($_POST['message']) : '' ?></textarea>
        <button
          type="submit"
          class="bg-primary text-white py-3 px-6 rounded-xl hover:bg-primary-dark transition-all font-semibold w-full"
        >
          Send Message
        </button>
      </form>
    </div>
  </div>
</section>

<section class="bg-black py-12">
  <div class="max-w-7xl mx-auto px-4">
    <div class="bg-gradient-to-r from-primary to-accent text-white rounded-2xl p-8">
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 text-center">
        
        <div class="bg-white text-gray-800 shadow-md rounded-2xl p-6 transform transition duration-300 hover:-translate-y-2 hover:shadow-xl">
          <i class="fas fa-phone-alt text-primary text-2xl mb-2"></i>
          <h3 class="font-semibold text-lg mb-1">Call Us</h3>
          <p><?= htmlspecialchars($clinic_info['clinic_phone'] ?? '+94 112 564 500') ?></p>
        </div>

        <div class="bg-white text-gray-800 shadow-md rounded-2xl p-6 transform transition duration-300 hover:-translate-y-2 hover:shadow-xl">
          <i class="fas fa-envelope text-primary text-2xl mb-2"></i>
          <h3 class="font-semibold text-lg mb-1">Email Us</h3>
          <p><?= htmlspecialchars($clinic_info['clinic_email'] ?? 'info@visionplus.com') ?></p>
        </div>

        <div class="bg-white text-gray-800 shadow-md rounded-2xl p-6 transform transition duration-300 hover:-translate-y-2 hover:shadow-xl">
          <i class="fas fa-map-marker-alt text-primary text-2xl mb-2"></i>
          <h3 class="font-semibold text-lg mb-1">Visit Us</h3>
          <p><?= htmlspecialchars($clinic_info['clinic_address'] ?? '123 Vision Street, Colombo') ?></p>
        </div>

      </div>
    </div>
  </div>
</section>

<?php include 'include/footer.php'; ?>


</body>
</html>