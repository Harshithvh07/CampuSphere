<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request");
}

$name = trim($_POST['name']);
$desc = trim($_POST['description']);

if (!$name) {
    die("❌ Club name required");
}

/* 🔒 DUPLICATE CLUB CHECK (case-insensitive) */
$stmt = $pdo->prepare("
    SELECT id FROM clubs WHERE LOWER(name) = LOWER(?)
");
$stmt->execute([$name]);

if ($stmt->fetch()) {
    die("❌ Club already exists");
}

try {
    $pdo->beginTransaction();

    /* Create club */
    $stmt = $pdo->prepare("
        INSERT INTO clubs (name, description, created_by, status)
        VALUES (?, ?, ?, 'approved')
    ");
    $stmt->execute([$name, $desc, $user_id]);

    $club_id = $pdo->lastInsertId();

    /* Add creator as admin */
    $stmt = $pdo->prepare("
        INSERT INTO club_members (club_id, user_id, role, status)
        VALUES (?, ?, 'admin', 'approved')
    ");
    $stmt->execute([$club_id, $user_id]);

    $pdo->commit();

    echo "✅ Club created successfully";

} catch (Exception $e) {
    $pdo->rollBack();
    die("❌ Error creating club");
}
