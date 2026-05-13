<?php
require "../config/database.php";
require "../config/session.php";
requireLogin();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT 
        c.id,
        u.id AS other_id,
        u.name,
        u.profile_img,
        cl.name AS club_name,
        (
            SELECT m.message
            FROM messages m
            WHERE m.conversation_id = c.id
            ORDER BY m.created_at ASC
            LIMIT 1
        ) AS first_message
    FROM conversations c
    JOIN users u 
        ON u.id = IF(c.user_one = ?, c.user_two, c.user_one)
    LEFT JOIN clubs cl ON cl.id = u.club_id
    WHERE (c.user_one = ? OR c.user_two = ?)
      AND c.status = 'accepted'
    ORDER BY c.created_at DESC
");

$stmt->execute([$user_id, $user_id, $user_id]);
echo json_encode($stmt->fetchAll());
