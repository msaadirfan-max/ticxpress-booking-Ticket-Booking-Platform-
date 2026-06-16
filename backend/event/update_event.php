<?php
session_start();
require_once '../../db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'event_host') {
    header("Location: ../../signIn_page.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_id = intval($_POST['event_id']);
    $host_id = $_SESSION['user_id'];

    $event_name = mysqli_real_escape_string($connection, $_POST['event_name']);
    $location = mysqli_real_escape_string($connection, $_POST['location']);
    $description = mysqli_real_escape_string($connection, $_POST['description']);
    $category = $_POST['category'];
    $total_seats = intval($_POST['total_seats']);
    $price = floatval($_POST['price']);
    $datetime = $_POST['event_date'] . ' ' . $_POST['event_time'];

    $updateSQL = "UPDATE events SET 
      event_name = '$event_name',
      location = '$location',
      description = '$description',
      category = '$category',
      total_seats = $total_seats,
      price = $price,
      event_date = '$datetime'
    WHERE event_id = $event_id AND event_host_id = $host_id";

    if ($connection->query($updateSQL)) {
        header("Location: ../../host_dashboard.php?updated=1");
    } else {
        die("Update failed: " . $connection->error);
    }
}
?>