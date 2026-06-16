<?php
session_start();
require_once '../../db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'event_host') {
    header("Location: ../../signIn_page.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_host_id = $_SESSION['user_id'];
    $event_name = $_POST['event_name'];
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];
    $location = $_POST['location'];
    $description = $_POST['description'] ?? '';
    $category = $_POST['category'];
    $total_seats = intval($_POST['total_seats']);
    $price = floatval($_POST['price']);

    // Combine date and time
    $datetime = $event_date . ' ' . $event_time;

    // Start transaction
    $connection->begin_transaction();

    try {
        // Step 1: Insert the event into events table
        $stmt = $connection->prepare("INSERT INTO events (
            event_host_id, 
            event_name, 
            event_date, 
            location, 
            description, 
            category, 
            total_seats, 
            price, 
            status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");

        $stmt->bind_param(
            "isssssid",
            $event_host_id,
            $event_name,
            $datetime,
            $location,
            $description,
            $category,
            $total_seats,
            $price
        );

        if (!$stmt->execute()) {
            throw new Exception("Failed to create event: " . $stmt->error);
        }

        $event_id = $connection->insert_id;

        // Step 2: Insert seats into event_seats table
        $seat_stmt = $connection->prepare("INSERT INTO event_seats (
            event_id, 
            seat_number, 
            is_booked
        ) VALUES (?, ?, FALSE)");

        for ($i = 1; $i <= $total_seats; $i++) {
            $seat_number = 'S' . str_pad($i, 3, '0', STR_PAD_LEFT); // S001, S002, ...
            $seat_stmt->bind_param("is", $event_id, $seat_number);

            if (!$seat_stmt->execute()) {
                throw new Exception("Failed to create seat: " . $seat_stmt->error);
            }
        }

        // Commit transaction
        $connection->commit();

        // Redirect with success message
        $_SESSION['success_message'] = "Event created successfully! Waiting for admin approval.";
        header("Location: ../../host_dashboard.php");
        exit();

    } catch (Exception $e) {
        $connection->rollback();

        // Store error message in session
        $_SESSION['error_message'] = "Error creating event: " . $e->getMessage();
        header("Location: ../../host_dashboard.php");
        exit();
    }
} else {
    // If not POST request, redirect
    header("Location: ../../host_dashboard.php");
    exit();
}