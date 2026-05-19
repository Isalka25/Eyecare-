<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign Up - EyeCare</title>
  <link href="dist/output.css" rel="stylesheet">
</head>
<body class="bg-gray-100">

  <!-- Navbar -->
  <?php include 'include/navbar.php'; ?>

  <!-- Signup Form -->
  <div class="flex items-center justify-center min-h-screen bg-gray-100">
    <div class="bg-white p-8 rounded-2xl shadow-lg w-full max-w-md">
      <h2 class="text-2xl font-bold text-center text-blue-700 mb-6">Create an Account</h2>

      <!-- Form -->
        <form method="POST" action="/EYEware/backend/signup.php" class="space-y-4">
        <div>
          <label class="block text-gray-700 font-medium">Username</label>
          <input type="text" name="username" required 
                 class="w-full px-4 py-2 mt-1 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <div>
          <label class="block text-gray-700 font-medium">Email</label>
          <input type="email" name="email" required 
                 class="w-full px-4 py-2 mt-1 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <div>
          <label class="block text-gray-700 font-medium">Phone Number</label>
          <input type="tel" name="phone" required placeholder="e.g. +94 77 123 4567"
                 class="w-full px-4 py-2 mt-1 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <div>
          <label class="block text-gray-700 font-medium">Password</label>
          <input type="password" name="password" required 
                 class="w-full px-4 py-2 mt-1 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <button type="submit" 
                class="w-full bg-blue-700 text-white py-2 rounded-lg hover:bg-blue-800 transition">
          Sign Up
        </button>
      </form>

      <p class="text-center text-gray-600 mt-4">
        Already have an account? 
        <a href="loginpage.php" class="text-blue-600 hover:underline">Login</a>
      </p>
    </div>
  </div>

  <!-- Popup messages -->
  <?php if (isset($_GET['error'])): ?>
    <script>
      alert("<?php echo htmlspecialchars($_GET['error']); ?>");
    </script>
  <?php endif; ?>

  <?php if (isset($_GET['success'])): ?>
    <script>
      alert("<?php echo htmlspecialchars($_GET['success']); ?>");
    </script>
  <?php endif; ?>
</body>
</html>
