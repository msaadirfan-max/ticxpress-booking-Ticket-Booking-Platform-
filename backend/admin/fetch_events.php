<?php
require '../../db_config.php';
session_start();
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$sql = "SELECT e.event_id, e.event_name, e.event_date, e.status, u.full_name AS organizer_name
        FROM events e
        JOIN users u ON e.event_host_id = u.user_id";
$res = $connection->query($sql);
$events = [];
while ($row = $res->fetch_assoc())
    $events[] = $row;
echo json_encode(['success' => true, 'events' => $events]);
?>