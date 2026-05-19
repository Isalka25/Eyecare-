<?php
// Generate the correct hash for admin123
$password = "admin123";
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h3>Password Hash Generator</h3>";
echo "<strong>Password:</strong> " . $password . "<br>";
echo "<strong>Generated Hash:</strong> " . $hash . "<br><br>";

// Test the hash
if (password_verify($password, $hash)) {
    echo "✅ <span style='color: green;'>Hash verification SUCCESSFUL!</span><br>";
} else {
    echo "❌ <span style='color: red;'>Hash verification FAILED!</span><br>";
}

echo "<br><h4>SQL to update your admin table:</h4>";
echo "<pre style='background: #f5f5f5; padding: 10px;'>";
echo "UPDATE admins SET password = '" . $hash . "' WHERE email = 'admin@eyecare.com';";
echo "</pre>";

// Also test with some common hashes to see if any work
echo "<br><h4>Testing Common Hash Formats:</h4>";
$test_hashes = [
    '$2y$10$e0MYzXyjpJS7Pd6hztqhm.5ELqIh0qhQjP4A.UjjYFgFb.YKjwS2C',
    '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
];

foreach ($test_hashes as $i => $test_hash) {
    $result = password_verify($password, $test_hash) ? "✅ WORKS" : "❌ FAILS";
    echo "Hash " . ($i + 1) . ": " . $result . "<br>";
}
?>