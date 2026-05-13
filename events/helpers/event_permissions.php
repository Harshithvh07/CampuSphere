<?php

function isClubAdmin($pdo, $userId, $clubId)
{
    $stmt = $pdo->prepare("
        SELECT role
        FROM club_members
        WHERE user_id=? AND club_id=? AND role='admin'
    ");

    $stmt->execute([$userId,$clubId]);

    return $stmt->fetch() ? true : false;
}