<?php
session_start();
require_once '../../db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'event_host') {
    header("Location: ../../signIn_page.html");
    exit();
}

if (!isset($_GET['event_id'])) {
    die("Event ID is required.");
}

$event_id = intval($_GET['event_id']);
$host_id = $_SESSION['user_id'];

$sql = "SELECT * FROM events WHERE event_id = $event_id AND event_host_id = $host_id";
$result = $connection->query($sql);

if ($result->num_rows !== 1) {
    die("Event not found or unauthorized access.");
}

$row = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event | TicXpress</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2980b9;
            --secondary-color: #6c757d;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .form-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }
        
        .form-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .form-header h2 {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .form-label {
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .form-control, .form-select {
            padding: 10px 15px;
            border-radius: 8px;
            border: 1px solid #ced4da;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(41, 128, 185, 0.25);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            padding: 10px 25px;
            font-weight: 500;
            border-radius: 8px;
        }
        
        .btn-primary:hover {
            background-color: #1a5276;
        }
        
        .btn-secondary {
            background-color: var(--secondary-color);
            border: none;
            padding: 10px 25px;
            font-weight: 500;
            border-radius: 8px;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        
        .form-icon {
            color: var(--primary-color);
            margin-right: 8px;
        }
        
        .form-section {
            margin-bottom: 25px;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 8px;
        }
        
        .form-section h5 {
            color: var(--primary-color);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
    </style>
</head>

<body>
    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-calendar-edit me-2"></i>Edit Event</h2>
        </div>
        
        <form action="update_event.php" method="POST">
            <input type="hidden" name="event_id" value="<?= $row['event_id'] ?>">
            
            <div class="form-section">
                <h5><i class="fas fa-info-circle form-icon"></i>Basic Information</h5>
                
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label class="form-label">Event Name</label>
                        <input type="text" name="event_name" class="form-control"
                            value="<?= htmlspecialchars($row['event_name']) ?>" required>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select" required>
                            <option value="movie" <?= $row['category'] === 'movie' ? 'selected' : '' ?>>Movie</option>
                            <option value="concert" <?= $row['category'] === 'concert' ? 'selected' : '' ?>>Concert</option>
                            <option value="vip_show" <?= $row['category'] === 'vip_show' ? 'selected' : '' ?>>VIP Show</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" class="form-control" 
                            value="<?= htmlspecialchars($row['location']) ?>" required>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Date</label>
                        <input type="date" name="event_date" class="form-control"
                            value="<?= date('Y-m-d', strtotime($row['event_date'])) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Time</label>
                        <input type="time" name="event_time" class="form-control"
                            value="<?= date('H:i', strtotime($row['event_date'])) ?>" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($row['description']) ?></textarea>
                </div>
            </div>
            
            <div class="form-section">
                <h5><i class="fas fa-ticket-alt form-icon"></i>Ticket Information</h5>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Total Seats</label>
                        <input type="number" name="total_seats" class="form-control" 
                            value="<?= $row['total_seats'] ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Price ($)</label>
                        <input type="number" step="0.01" name="price" class="form-control" 
                            value="<?= $row['price'] ?>" required>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="../../host_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-times me-2"></i>Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Update Event
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>