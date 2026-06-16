<?php
session_start();
require_once '../../db_config.php';

// Uncomment this in production after testing
// if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
//     header("Location: ../../../signIn_page.html");
//     exit();
// }

// Check for success message from URL parameters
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

// Format date and time
$eventDate = new DateTime($event['event_date']);
$formattedDate = $eventDate->format('F j, Y');
$formattedTime = $eventDate->format('g:i A');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TicXpress - Update Event Status - Admin</title>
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
            max-width: 800px;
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

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            animation: slideIn 0.5s forwards;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
            }

            to {
                transform: translateX(0);
            }
        }

        .fade-out {
            animation: fadeOut 0.5s forwards;
        }

        @keyframes fadeOut {
            to {
                opacity: 0;
            }
        }
    </style>
</head>

<body>
    <!-- Success Notification -->
    <?php if ($success && $message): ?>
        <div class="notification alert alert-<?= $success === 'true' ? 'success' : 'danger' ?> alert-dismissible fade show"
            role="alert">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" onclick="dismissNotification(this)"></button>
        </div>
    <?php endif; ?>

    <div class="container py-5">
        <!-- Header Section -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h3 mb-0 text-gray-800">
                <i class="bi bi-toggles me-2"></i>Update Event Status
            </h2>
            <a href="view_event.php?event_id=<?= $eventId ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Event
            </a>
        </div>

        <!-- Event Info Card -->
        <div class="card mb-4">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="h5 mb-0"><?= htmlspecialchars($event['event_name']) ?></h3>
                    <span class="status-badge badge 
                        <?= $event['status'] === 'approved' ? 'bg-success' :
                            ($event['status'] === 'pending' ? 'bg-warning text-dark' : 'bg-danger') ?>">
                        Current: <?= ucfirst($event['status']) ?>
                    </span>
                </div>
            </div>

            <div class="card-body">
                <div class="row">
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
                    </div>

                    <div class="col-md-6">
                        <div class="detail-item">
                            <div class="detail-label"><i class="bi bi-person me-2"></i>Organizer</div>
                            <div class="detail-value"><?= htmlspecialchars($event['full_name']) ?></div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label"><i class="bi bi-tag me-2"></i>Category</div>
                            <div class="detail-value"><?= ucfirst(htmlspecialchars($event['category'])) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status Update Form -->
        <div class="card">
            <div class="card-header">
                <h3 class="h5 mb-0">Change Event Status</h3>
            </div>

            <div class="card-body">
                <form action="update_event_status.php" method="POST" id="statusForm">
                    <input type="hidden" name="event_id" value="<?= $eventId ?>">

                    <div class="mb-4">
                        <label class="form-label mb-3">Select New Status</label>
                        <div class="d-flex flex-column gap-2">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="statusPending"
                                    value="pending" <?= $event['status'] === 'pending' ? 'checked' : '' ?> required>
                                <label class="form-check-label" for="statusPending">
                                    <span class="badge bg-warning text-dark">Pending</span>
                                </label>
                            </div>

                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="statusApproved"
                                    value="approved" <?= $event['status'] === 'approved' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="statusApproved">
                                    <span class="badge bg-success">Approved</span>
                                </label>
                            </div>

                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="statusRejected"
                                    value="rejected" <?= $event['status'] === 'rejected' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="statusRejected">
                                    <span class="badge bg-danger">Rejected</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="bi bi-save me-1"></i> Update Status
                    </button>
                </form>
            </div>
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

        // Show notification function
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `notification alert alert-${type} alert-dismissible fade show`;
            notification.role = 'alert';
            notification.innerHTML = `
                ${message}
                <button type="button" class="btn-close" onclick="dismissNotification(this)"></button>
            `;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.classList.add('fade-out');
                setTimeout(() => notification.remove(), 500);
            }, 5000);
        }

        // Form submission handler
        document.getElementById('statusForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const form = e.target;
            const submitBtn = document.getElementById('submitBtn');
            const originalBtnText = submitBtn.innerHTML;

            // Disable button and show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Updating...';

            // Submit form normally (not using fetch API)
            form.submit();
        });

        // Auto-dismiss notifications after 5 seconds
        document.addEventListener('DOMContentLoaded', function () {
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