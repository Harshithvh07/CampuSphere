<?php
require_once __DIR__ . "/../config/database.php";

/**
 * Check if user is approved member of club
 */
function isClubMember(PDO $pdo, int $userId, int $clubId): bool {
    $stmt = $pdo->prepare("
        SELECT 1 FROM club_members 
        WHERE user_id = ? AND club_id = ? AND status = 'approved'
    ");
    $stmt->execute([$userId, $clubId]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Check if user is admin of club
 */
function isClubAdmin(PDO $pdo, int $userId, int $clubId): bool {
    $stmt = $pdo->prepare("
        SELECT 1 FROM clubs 
        WHERE id = ? AND created_by = ?
    ");
    $stmt->execute([$clubId, $userId]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Fetch all club IDs user belongs to
 */
function getUserClubIds(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare("
        SELECT club_id FROM club_members 
        WHERE user_id = ? AND status = 'approved'
    ");
    $stmt->execute([$userId]);
    return array_column($stmt->fetchAll(), 'club_id');
}
