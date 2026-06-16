<?php
require '../../db_config.php';
session_start();
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false]);
    exit();
}
$id = intval($_POST['user_id']);
$role = $_POST['role'];
if (!in_array($role, ['event_host', 'customer', 'admin']))
    exit(json_encode(['success' => false, 'message' => 'Invalid role']));
$sql = "UPDATE users SET role='{$connection->real_escape_string($role)}' WHERE user_id=$id";
echo json_encode(['success' => $connection->query($sql)]);
?>