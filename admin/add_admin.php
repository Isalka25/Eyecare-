<?php 
session_start(); 
include $_SERVER['DOCUMENT_ROOT'].'/EYEware/backend/db.php';

// Only allow logged-in admins
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit();
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    // Basic validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } else {
        // Hash the password
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        // Insert into admins table
        $stmt = $conn->prepare("INSERT INTO admins (username, email, password) VALUES (:u, :e, :p)");
        try {
            $stmt->execute([
                ":u" => $username,
                ":e" => $email,
                ":p" => $hashed
            ]);
            $success = "Admin added successfully!";
        } catch (PDOException $ex) {
            $error = "Error: " . $ex->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Admin</title>
<link href="../dist/output.css" rel="stylesheet"> <!-- Tailwind CSS -->
</head>
<body class="bg-gray-100">

<!-- Navbar at the top -->
<?php include('../include/admin_navbar.php'); ?>

<!-- Centered Add Admin form -->
<div class="flex items-center justify-center min-h-screen">
    <div class="bg-white p-10 rounded-2xl shadow-xl w-full max-w-md mx-4">
        <h2 class="text-3xl font-extrabold mb-8 text-center text-gray-800">Add Admin</h2>

        <?php if (!empty($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
            <div>
                <label class="block mb-2 font-semibold text-gray-700">Username</label>
                <input type="text" name="username" placeholder="Enter username"
                       class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" required>
            </div>

            <div>
                <label class="block mb-2 font-semibold text-gray-700">Email</label>
                <input type="email" name="email" placeholder="Enter email"
                       class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" required>
            </div>

            <div>
                <label class="block mb-2 font-semibold text-gray-700">Password</label>
                <input type="password" name="password" placeholder="Enter password"
                       class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" required>
            </div>

            <button type="submit"
                    class="w-full bg-blue-600 text-white p-3 rounded-lg hover:bg-blue-700 font-semibold transition">
                Add Admin
            </button>
        </form>
    </div>
</div>

</body>
</html>
