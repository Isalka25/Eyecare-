<?php
session_start();
include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"];
    $email = $_POST["email"];
    $phone = $_POST["phone"];
    $password = password_hash($_POST["password"], PASSWORD_DEFAULT);

    try {
        // Check for duplicate email
        $check = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = :e");
        $check->execute([":e" => $email]);
        if ($check->fetchColumn() > 0) {
            header("Location: /EYEware/signuppage.php?error=Email is already registered");
            exit();
        }

        // Insert new user
        $stmt = $conn->prepare(
            "INSERT INTO users (username, email, password, phone) VALUES (:u, :e, :p, :n)"
        );
        $stmt->execute([":u" => $username, ":e" => $email, ":p" => $password, ":n" => $phone]);

        // Success
        header("Location: /EYEware/index.php.php?success=Account created successfully!");
        exit();

    } catch (PDOException $e) {
        // fallback for DB errors
        header("Location: /EYEware/signuppage.php?error=" . urlencode($e->getMessage()));
        exit();
    }
}
