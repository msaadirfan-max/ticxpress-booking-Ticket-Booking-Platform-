<?php
session_start();
require_once '../../db_config.php';



// Check for success message from previous operation
$success = isset($_GET['success']) ? $_GET['success'] : null;
$message = isset($_GET['message']) ? urldecode($_GET['message']) : null;

// Validate event ID
if (!isset($_GET['event_id'])) {
    die("Event ID missing.");
}

$eventId = intval($_GET['event_id']);

// Fetch event data with error handling
try {
    $stmt = $connection->prepare("SELECT e.*, u.full_name 
                                FROM events e 
                                JOIN users u ON e.event_host_id = u.user_id 
                                WHERE e.event_id = ?");
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        die("Event not found.");
    }
    $event = $result->fetch_assoc();
    $stmt->close();
} catch (Exception $e) {
    die("Error fetching event data: " . $e->getMessage());
}

// Format dates
$eventDate = new DateTime($event['event_date']);
$formattedDate = $eventDate->format('F j, Y');
$formattedTime = $eventDate->format('g:i A');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TicXpress - View Event - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --success-color: #1cc88a;
            --danger-color: #e74a3b;
            --warning-color: #f6c23e;
        }
        
        body {
            background-color: #f8f9fc;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container {
            max-width: 900px;
        }
        
        .card {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            overflow: hidden;
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            padding: 1.25rem;
        }
        
        .detail-item {
            margin-bottom: 1.25rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e3e6f0;
        }
        
        .detail-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .detail-label {
            font-weight: 600;
            color: #5a5c69;
            margin-bottom: 0.25rem;
        }
        
        .detail-value {
            font-size: 1.1rem;
        }
        
        .status-badge {
            font-size: 0.875rem;
            padding: 0.35rem 0.75rem;
            border-radius: 0.35rem;
        }
        
        .action-btn {
            min-width: 120px;
        }
        
        .description-box {
            background-color: #f8f9fc;
            border-radius: 0.35rem;
            padding: 1rem;
            border-left: 3px solid var(--primary-color);
        }
        
        /* Notification styles */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            animation: slideIn 0.5s forwards;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); }
            to { transform: translateX(0); }
        }
        
        .fade-out {
            animation: fadeOut 0.5s forwards;
        }
        
        @keyframes fadeOut {
            to { opacity: 0; }
        }
    </style>
</head>

<body>
    <!-- Success Notification -->
    <?php if ($success && $message): ?>
    <div class="notification alert alert-<?= $success === 'true' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" onclick="dismissNotification(this)"></button>
    </div>
    <?php endif; ?>

    <div class="container py-5">
        <!-- Header Section -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h3 mb-0 text-gray-800">
                <i class="bi bi-calendar-event me-2"></i>Event Details
            </h2>
            <a href="../../admin_dashboard.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
        
        <!-- Main Event Card -->
        <div class="card mb-4">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="h5 mb-0"><?= htmlspecialchars($event['event_name']) ?></h3>
                    <span class="status-badge badge 
                        <?= $event['status'] === 'approved' ? 'bg-success' :
                           ($event['status'] === 'pending' ? 'bg-warning text-dark' : 'bg-danger') ?>">
                        <?= ucfirst($event['status']) ?>
                    </span>
                </div>
            </div>
            
            <div class="card-body">
                <div class="row">
                    <!-- Left Column -->
                    <div class="col-md-6">
                        <div class="detail-item">
                            <div class="detail-label"><i class="bi bi-calendar me-2"></i>Date & Time</div>
                            <div class="detail-value">
                                <?= $formattedDate ?> at <?= $formattedTime ?>
                            </div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label"><i class="bi bi-geo-alt me-2"></i>Location</div>
                            <div class="detail-value"><?= htmlspecialchars($event['location']) ?></div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label"><i class="bi bi-person me-2"></i>Organizer</div>
                            <div class="detail-value"><?= htmlspecialchars($event['full_name']) ?></div>
                        </div>
                    </div>
                    
                    <!-- Right Column -->
                    <div class="col-md-6">
                        <div class="detail-item">
                            <div class="detail-label"><i class="bi bi-tag me-2"></i>Category</div>
                            <div class="detail-value"><?= ucfirst(htmlspecialchars($event['category'])) ?></div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label"><i class="bi bi-ticket-perforated me-2"></i>Ticket Information</div>
                            <div class="detail-value">
                                <div class="d-flex justify-content-between">
                                    <span>Price:</span>
                                    <span class="fw-bold">$<?= number_format($event['price'], 2) ?></span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Available Seats:</span>
                                    <span class="fw-bold"><?= $event['total_seats'] ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Description Section -->
                <div class="mt-4">
                    <div class="detail-label"><i class="bi bi-card-text me-2"></i>Description</div>
                    <div class="description-box">
                        <?= nl2br(htmlspecialchars($event['description'] ?: 'No description provided.')) ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="d-flex flex-wrap gap-3">
            <a href="edit_event.php?event_id=<?= $eventId ?>" class="btn btn-primary action-btn">
                <i class="bi bi-pencil me-1"></i> Edit Event
            </a>
            
            <?php if ($event['status'] === 'pending'): ?>
                <form action="update_event_status.php" method="POST" class="d-inline">
                    <input type="hidden" name="event_id" value="<?= $eventId ?>">
                    <input type="hidden" name="status" value="approved">
                    <button type="submit" class="btn btn-success action-btn">
                        <i class="bi bi-check-circle me-1"></i> Approve
                    </button>
                </form>
                <form action="update_event_status.php" method="POST" class="d-inline">
                    <input type="hidden" name="event_id" value="<?= $eventId ?>">
                    <input type="hidden" name="status" value="rejected">
                    <button type="submit" class="btn btn-danger action-btn">
                        <i class="bi bi-x-circle me-1"></i> Reject
                    </button>
                </form>
            <?php endif; ?>
            
            <?php if ($event['status'] === 'approved'): ?>
                <form action="update_event_status.php" method="POST" class="d-inline">
                    <input type="hidden" name="event_id" value="<?= $eventId ?>">
                    <input type="hidden" name="status" value="rejected">
                    <button type="submit" class="btn btn-warning action-btn">
                        <i class="bi bi-slash-circle me-1"></i> Revoke Approval
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Dismiss notification after 5 seconds or when clicked
        function dismissNotification(element) {
            const notification = element.closest('.notification');
            notification.classList.add('fade-out');
            setTimeout(() => notification.remove(), 500);
        }
        
        // Auto-dismiss notifications after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const notifications = document.querySelectorAll('.notification');
            notifications.forEach(notification => {
                setTimeout(() => {
                    notification.classList.add('fade-out');
                    setTimeout(() => notification.remove(), 500);
                }, 5000);
            });
        });
    </script>
</body>
</html>