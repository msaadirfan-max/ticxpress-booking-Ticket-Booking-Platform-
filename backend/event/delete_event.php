<?php
session_start();
require_once '../../db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'event_host') {
    header("Location: ../signIn_page.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_id = intval($_POST['event_id']);
    $host_id = $_SESSION['user_id'];

    $deleteSQL = "DELETE FROM events WHERE event_id = $event_id AND event_host_id = $host_id";

    if ($connection->query($deleteSQL)) {
        header("Location: ../../host_dashboard.php?deleted=1");
    } else {
        die("Delete failed: " . $connection->error);
    }
}
?>