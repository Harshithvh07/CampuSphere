<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/session.php';

requireLogin();

$stmt=$pdo->prepare("
SELECT er.*,c.name AS club_name
FROM event_requests er
JOIN clubs c ON c.id=er.club_id
JOIN club_members cm ON cm.club_id=er.club_id
WHERE er.status='pending'
AND cm.user_id=?
AND cm.role='admin'
");

$stmt->execute([$_SESSION['user_id']]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));