<?php
require "../config/database.php";
require "../config/session.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Invalid request");
}

$name       = $_POST['name'] ?? '';
$email      = $_POST['email'] ?? '';
$password   = $_POST['password'] ?? '';
$degree     = $_POST['degree'] ?? '';
$batch_year = $_POST['batch_year'] ?? '';

if (!$name || !$email || !$password || !$degree || !$batch_year) {
    die("All fields are required");
}

/* Only allow @kristujayanti.com emails */
if (!preg_match('/^[a-zA-Z0-9._%+-]+@kristujayanti\.com$/', $email)) {
    die("Only @kristujayanti.com emails are allowed");
}

/* Check existing email */
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);

if ($stmt->fetch()) {
    die("Email already registered");
}

/* Insert user */
$hashed = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("
    INSERT INTO users (name, email, password, degree, batch_year)
    VALUES (?, ?, ?, ?, ?)
");

$stmt->execute([$name, $email, $hashed, $degree, $batch_year]);

header("Location: ../index.php");
exit;
