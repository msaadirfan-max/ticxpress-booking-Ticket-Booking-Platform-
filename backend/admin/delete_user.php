<?php
require '../../db_config.php';
session_start();
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false]);
    exit();
}
$id = intval($_POST['user_id']);
$sql = "DELETE FROM users WHERE user_id=$id";
echo json_encode(['success' => $connection->query($sql)]);
?>