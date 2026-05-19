<?php
$dsn = "pgsql:host=localhost;port=5432;dbname=eyeware_db;";
$user = "postgres"; // change if different
$pass = "123456";

try {
    $conn = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}
?>
