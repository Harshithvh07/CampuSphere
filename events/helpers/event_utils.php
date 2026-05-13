<?php
function formatEvent($row) {
    return [
        'id' => $row['id'],
        'title' => $row['title'],
        'club' => $row['club_name'],
        'date' => $row['event_date'],
        'time' => $row['start_time'] . ' - ' . $row['end_time'],
        'venue' => $row['venue'],
        'type' => $row['event_type'],
        'badge' => $row['badge']
    ];
}
