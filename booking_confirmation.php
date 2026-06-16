<?php
session_start();
require 'db_config.php';

// Check if booking_id is provided
$booking_id = isset($_GET['booking_id']) ? (int) $_GET['booking_id'] : 0;
if ($booking_id <= 0) {
    header('Location: Event_Details.php');
    exit();
}

// Fetch booking details
$stmt = $connection->prepare("
    SELECT b.*, e.event_name, e.event_date, e.location 
    FROM bookings b
    JOIN events e ON b.event_id = e.event_id
    WHERE b.booking_id = ? AND b.user_id = ?
");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();
$stmt->close();

if (!$booking) {
    header('Location: Event_Details.php');
    exit();
}

// Fetch payment details
$stmt = $connection->prepare("
    SELECT * FROM payments 
    WHERE booking_id = ?
");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch booked seats if not a concert
$booked_seats = [];
if ($booking['ticket_count'] > 0) {
    $stmt = $connection->prepare("
        SELECT seat_number FROM booked_seats 
        WHERE booking_id = ?
    ");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $booked_seats[] = $row['seat_number'];
    }
    $stmt->close();
}

// Format date
$event_date = new DateTime($booking['event_date']);
$formatted_date = $event_date->format('F j, Y \a\t g:i A');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>TicXpress - Booking Confirmation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --success-color: #4cc9f0;
            --light-bg: #f8f9fa;
            --dark-text: #212529;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--dark-text);
        }

        .confirmation-container {
            max-width: 800px;
            margin: 2rem auto;
        }

        .confirmation-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 10px 10px 0 0;
            padding: 2rem;
            text-align: center;
        }

        .confirmation-icon {
            font-size: 4rem;
            color: #4ade80;
            margin-bottom: 1rem;
        }

        .confirmation-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
        }

        .booking-details {
            background-color: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        .detail-item {
            display: flex;
            margin-bottom: 1rem;
        }

        .detail-icon {
            color: var(--primary-color);
            font-size: 1.2rem;
            width: 30px;
        }

        .btn-download {
            background: white;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-download:hover {
            background: var(--primary-color);
            color: white;
        }

        .btn-back {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }

        .ticket-badge {
            background-color: #e9f7fe;
            color: var(--primary-color);
            padding: 8px 15px;
            border-radius: 50px;
            font-weight: 500;
        }
    </style>
</head>

<body>
    <div class="container py-4">
        <div class="confirmation-container">
            <div class="confirmation-card">
                <div class="confirmation-header">
                    <i class="fas fa-check-circle confirmation-icon"></i>
                    <h2 class="mb-2">Booking Confirmed!</h2>
                    <p class="mb-0">Thank you for your purchase. Your booking is now confirmed.</p>
                </div>

                <div class="card-body">
                    <div class="text-center mb-4">
                        <span class="ticket-badge">
                            <i class="fas fa-ticket-alt me-2"></i>Booking #<?= $booking_id ?>
                        </span>
                    </div>

                    <div class="booking-details">
                        <h5 class="mb-3"><i class="fas fa-info-circle me-2"></i>Booking Details</h5>

                        <div class="detail-item">
                            <div class="detail-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Event</h6>
                                <p class="mb-0"><?= htmlspecialchars($booking['event_name']) ?></p>
                            </div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Date & Time</h6>
                                <p class="mb-0"><?= $formatted_date ?></p>
                            </div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Location</h6>
                                <p class="mb-0"><?= htmlspecialchars($booking['location']) ?></p>
                            </div>
                        </div>

                        <?php if (!empty($booked_seats)): ?>
                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-chair"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Seats</h6>
                                    <p class="mb-0"><?= implode(', ', $booked_seats) ?></p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-ticket-alt"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Tickets</h6>
                                    <p class="mb-0"><?= $booking['ticket_count'] ?> General Admission</p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="detail-item">
                            <div class="detail-icon">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Total Paid</h6>
                                <p class="mb-0">$<?= number_format($booking['total_amount'], 2) ?></p>
                            </div>
                        </div>

                        <?php if ($payment): ?>
                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-receipt"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Payment Method</h6>
                                    <p class="mb-0">
                                        <?= ucfirst($payment['method']) ?>
                                        <?php if ($payment['txn_id']): ?>
                                            (Transaction #<?= $payment['txn_id'] ?>)
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="alert alert-info">
                        <i class="fas fa-envelope me-2"></i>
                        A confirmation email has been sent to your registered email address with your ticket details.
                    </div>

                    <div class="d-flex flex-wrap justify-content-center gap-3 mt-4">
                        <button class="btn btn-download">
                            <i class="fas fa-download me-2"></i>Download Tickets
                        </button>
                        <a href="Event_Details.php" class="btn btn-back">
                            <i class="fas fa-calendar me-2"></i>Browse More Events
                        </a>
                        <a href="my_bookings.php" class="btn btn-back">
                            <i class="fas fa-list me-2"></i>View My Bookings
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>