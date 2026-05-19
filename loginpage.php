<?php 
session_start(); 
include "backend/db.php"; // adjust path depending on where db.php is

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $password = $_POST["password"];

    // First check in users table
    $stmt = $conn->prepare("SELECT *, 'user' as user_type FROM users WHERE email = :e");
    $stmt->execute([":e" => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // If not found in users table, check in admins table
    if (!$user) {
        $stmt = $conn->prepare("SELECT *, 'admin' as user_type FROM admins WHERE email = :e");
        $stmt->execute([":e" => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if ($user && password_verify($password, $user["password"])) {
        // Set session variables
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["user_type"] = $user["user_type"];
        
        // Set role based on user type
        if ($user["user_type"] == "admin") {
            $_SESSION["role"] = "admin";
            // Redirect to admin dashboard
            header("Location: admin/admin_dashboard.php");
            exit();
        } else {
            $_SESSION["role"] = isset($user["role"]) ? $user["role"] : "user";
            // Redirect to user index page
            header("Location: user_dashboard.php");
            exit();
        }
    } else {
        // Stay on login page and show error message
        $error = "Incorrect email or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - EyeCare</title>
    <link href="dist/output.css" rel="stylesheet">
</head>
<body class="bg-gray-100">

    <!-- Navbar -->
    <?php include 'include/navbar.php'; ?>

    <!-- Login Form -->
    <div class="flex items-center justify-center min-h-screen bg-gray-100">
        <div class="bg-white p-8 rounded-2xl shadow-lg w-full max-w-md">
            <h2 class="text-2xl font-bold text-center text-blue-700 mb-6">Login to Your Account</h2>

            <!-- Error Message -->
            <?php if (!empty($error)): ?>
                <div class="mb-4 p-3 bg-red-500 text-red text-center rounded-lg">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <div>
                    <label class="block text-gray-700 font-medium">Email</label>
                    <input type="email" name="email" required
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                           class="w-full px-4 py-2 mt-1 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-gray-700 font-medium">Password</label>
                    <input type="password" name="password" required
                           class="w-full px-4 py-2 mt-1 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <button type="submit"
                        class="w-full bg-blue-700 text-white py-2 rounded-lg hover:bg-blue-800 transition">
                    Login
                </button>
            </form>

            <p class="text-center text-gray-600 mt-4">
                Don't have an account? 
                <a href="signuppage.php" class="text-blue-600 hover:underline">Sign Up</a>
            </p>
        </div>
    </div>
</body>
</html>