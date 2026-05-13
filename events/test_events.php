<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/session.php';

requireLogin();

$userId=$_SESSION['user_id'];

$clubs=$pdo->query("SELECT id,name FROM clubs")->fetchAll();

$requests=$pdo->query("
SELECT er.*,c.name club_name
FROM event_requests er
JOIN clubs c ON c.id=er.club_id
")->fetchAll();

$events=$pdo->query("
SELECT e.*,c.name club_name
FROM events e
JOIN clubs c ON c.id=e.club_id
")->fetchAll();

$registrations=$pdo->query("
SELECT r.*,u.name user_name,e.title
FROM event_registrations r
JOIN users u ON u.id=r.user_id
JOIN events e ON e.id=r.event_id
")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
<title>Event Module Test</title>
<style>
body{font-family:Arial;background:#f4f6f8;padding:20px}
section{background:#fff;padding:20px;margin-bottom:20px;border-radius:8px}
input,select,textarea{width:100%;margin:5px 0;padding:6px}
button{padding:6px 10px;background:#4f46e5;color:white;border:none}
</style>
</head>

<body>

<h1>Events Module Testing</h1>

<section>

<h2>Request Event</h2>

<form method="POST" action="request_event.php">

<select name="club_id">
<?php foreach($clubs as $c): ?>
<option value="<?=$c['id']?>"><?=$c['name']?></option>
<?php endforeach ?>
</select>

<input name="title" placeholder="Event title">

<textarea name="description"></textarea>

<select name="event_type">
<option>Workshop</option>
<option>Seminar</option>
<option>Competition</option>
<option>Cultural</option>
<option>Sports</option>
<option>Talk</option>
<option>Other</option>
</select>

<select name="badge">
<option>Academic</option>
<option>Social</option>
<option>Competitive</option>
<option>Cultural</option>
<option>Career</option>
<option>General</option>
</select>

<input type="date" name="event_date">
<input type="time" name="start_time">
<input type="time" name="end_time">

<input name="venue" placeholder="Venue">

<input name="max_participants" placeholder="Max participants">

<button>Submit Request</button>

</form>

</section>

<section>

<h2>Event Requests</h2>

<?php foreach($requests as $r): ?>

<p>
<b><?=$r['title']?></b> (<?=$r['club_name']?>)
</p>

<form method="POST" action="approve_event.php">
<input type="hidden" name="request_id" value="<?=$r['id']?>">
<button name="action" value="approve">Approve</button>
<button name="action" value="reject">Reject</button>
</form>

<?php endforeach ?>

</section>

<section>

<h2>Events</h2>

<?php foreach($events as $e): ?>

<p>

<b><?=$e['title']?></b>

<form method="POST" action="register_event.php">
<input type="hidden" name="event_id" value="<?=$e['id']?>">
<button>Register</button>
</form>

</p>

<?php endforeach ?>

</section>

<section>

<h2>Registrations</h2>

<?php foreach($registrations as $r): ?>

<p><?=$r['user_name']?> → <?=$r['title']?> (<?=$r['status']?>)</p>

<form method="POST" action="manage_registration.php">

<input type="hidden" name="event_id" value="<?=$r['event_id']?>">
<input type="hidden" name="user_id" value="<?=$r['user_id']?>">

<button name="action" value="accept">Accept</button>
<button name="action" value="reject">Reject</button>

</form>

<?php endforeach ?>

</section>

</body>
</html>