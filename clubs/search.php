<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$q = "%" . ($_GET['q'] ?? '') . "%";

$stmt = $pdo->prepare("

    SELECT c.id, c.name, c.description,
           (SELECT status FROM club_members WHERE club_id = c.id AND user_id = ?) as member_status
    FROM clubs c
    WHERE c.status = 'approved'
      AND c.name LIKE ?
");
$stmt->execute([$user_id, $q]);

echo json_encode($stmt->fetchAll());
