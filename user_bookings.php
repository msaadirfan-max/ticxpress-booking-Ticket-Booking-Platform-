<?php
session_start();
require 'db_config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: signIn_page.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch user's bookings with event details
$bookings = [];
$stmt = $connection->prepare("
    SELECT b.booking_id, b.booking_date, b.ticket_count, b.total_amount, b.status,
           e.event_name, e.event_date, e.location
    FROM bookings b
    JOIN events e ON b.event_id = e.event_id
    WHERE b.user_id = ?
    ORDER BY e.event_date DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$bookings = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | TicXpress</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome@6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .bookings-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 20px;
        }

        .booking-card {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            overflow: hidden;
            transition: transform 0.3s ease;
        }

        .booking-card:hover {
            transform: translateY(-5px);
        }

        .booking-header {
            background-color: #2980b9;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .booking-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .status-confirmed {
            background-color: #2ecc71;
        }

        .status-pending {
            background-color: #f39c12;
        }

        .status-cancelled {
            background-color: #e74c3c;
        }

        .booking-body {
            padding: 20px;
        }

        .event-date {
            font-size: 1.1rem;
            color: #2980b9;
            font-weight: bold;
        }

        .no-bookings {
            text-align: center;
            padding: 50px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>

    <div class="bookings-container">
        <h2 class="mb-4"><i class="fas fa-ticket-alt me-2"></i>My Bookings</h2>

        <?php if (!empty($bookings)): ?>
            <?php foreach ($bookings as $booking): ?>
                <div class="booking-card">
                    <div class="booking-header">
                        <div>
                            <h5 class="mb-0"><?= htmlspecialchars($booking['event_name']) ?></h5>
                            <small>Booking #<?= $booking['booking_id'] ?></small>
                        </div>
                        <span class="booking-status status-<?= strtolower($booking['status']) ?>">
                            <?= strtoupper($booking['status']) ?>
                        </span>
                    </div>
                    <div class="booking-body">
                        <div class="row">
                            <div class="col-md-4">
                                <p class="event-date">
                                    <i class="far fa-calendar-alt me-2"></i>
                                    <?= date('F j, Y', strtotime($booking['event_date'])) ?>
                                </p>
                                <p>
                                    <i class="fas fa-map-marker-alt me-2"></i>
                                    <?= htmlspecialchars($booking['location']) ?>
                                </p>
                            </div>
                            <div class="col-md-4">
                                <p><strong>Tickets:</strong> <?= $booking['ticket_count'] ?></p>
                                <p><strong>Total Paid:</strong> $<?= number_format($booking['total_amount'], 2) ?></p>
                            </div>
                            <div class="col-md-4">
                                <p><strong>Booked On:</strong> <?= date('F j, Y g:i A', strtotime($booking['booking_date'])) ?>
                                </p>
                                <div class="mt-3">
                               
                                    <?php if ($booking['status'] == 'CONFIRMED'): ?>
                                        <button class="btn btn-outline-danger btn-sm">
                                            <i class="fas fa-times me-1"></i> Cancel
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-bookings">
                <i class="fas fa-ticket-alt fa-4x mb-3" style="color: #ccc;"></i>
                <h3>No Bookings Found</h3>
                <p class="text-muted">You haven't made any bookings yet.</p>
                <a href="events.php" class="btn btn-primary">
                    <i class="fas fa-calendar-alt me-2"></i> Browse Events
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>