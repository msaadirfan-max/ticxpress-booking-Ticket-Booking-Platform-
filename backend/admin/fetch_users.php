<?php
require '../../db_config.php';
session_start();
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false]);
    exit();
}
$sql = "SELECT user_id, full_name, email, role FROM users";
$res = $connection->query($sql);
$users = [];
while ($u = $res->fetch_assoc())
    $users[] = $u;
echo json_encode(['success' => true, 'users' => $users]);
?>