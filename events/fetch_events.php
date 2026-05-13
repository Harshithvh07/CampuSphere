<?php
require_once __DIR__.'/../config/database.php';

$stmt=$pdo->query("
SELECT e.*,c.name AS club_name
FROM events e
JOIN clubs c ON c.id=e.club_id
WHERE e.status='active'
ORDER BY e.event_date ASC
");

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));