<?php
function isAdmin($pdo, $user_id, $club_id) {
    $stmt = $pdo->prepare("
        SELECT 1 FROM club_members
        WHERE user_id = ? AND club_id = ? AND role = 'admin' AND status='approved'
    ");
    $stmt->execute([$user_id, $club_id]);
    return $stmt->fetch() ? true : false;
}
