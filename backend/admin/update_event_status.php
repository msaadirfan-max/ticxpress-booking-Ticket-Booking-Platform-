<?php
session_start();
require_once '../../db_config.php';

// Check admin session
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // Redirect with error message
    header('Location: ../../admin_dashboard.php?success=false&message=' . urlencode('Unauthorized access'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input
    $eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);

    if (!$eventId || !in_array($status, ['pending', 'approved', 'rejected'])) {
        // Redirect with error message
        $redirectUrl = isset($_POST['redirect_to']) ? $_POST['redirect_to'] : '../../admin_dashboard.php';
        header('Location: ' . $redirectUrl . '?success=false&message=' . urlencode('Invalid input data'));
        exit();
    }

    try {
        // Update only the status field
        $stmt = $connection->prepare("UPDATE events SET status = ? WHERE event_id = ?");
        $stmt->bind_param("si", $status, $eventId);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                // Success - redirect to view_event.php
                $successMessage = 'Event status updated successfully to ' . ucfirst($status);
                header('Location: view_event.php?event_id=' . $eventId . '&success=true&message=' . urlencode($successMessage));
            } else {
                // No changes - redirect with warning
                $warningMessage = 'No changes made - event may not exist or status unchanged';
                header('Location: view_event.php?event_id=' . $eventId . '&success=false&message=' . urlencode($warningMessage));
            }
        } else {
            throw new Exception("Database update failed");
        }

        $stmt->close();
    } catch (Exception $e) {
        // Error - redirect with error message
        $errorMessage = 'Error updating event: ' . $e->getMessage();
        header('Location: view_event.php?event_id=' . $eventId . '&success=false&message=' . urlencode($errorMessage));
    }
} else {
    // Invalid method - redirect to dashboard
    header('Location: ../../admin_dashboard.php?success=false&message=' . urlencode('Invalid request method'));
}
?>