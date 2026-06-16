<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'event_host') {
  header("Location: signIn_page.html");
  exit();
}

$hostId = $_SESSION['user_id'];

// Update status of events where date has passed
$updateSQL = "UPDATE events 
              SET status = 'ended' 
              WHERE event_date < NOW() AND status = 'approved'";
$connection->query($updateSQL);

// Fetch Approved & Upcoming Events
$approved = $connection->query("SELECT * FROM events WHERE event_host_id=$hostId AND status='approved' AND event_date > NOW()");

// Fetch Pending or Rejected & Upcoming Events
$pending_rejected = $connection->query("SELECT * FROM events WHERE event_host_id=$hostId AND status IN ('pending','rejected') AND event_date > NOW()");

// Fetch Ended or Ignored or Rejected & Past Events
$past = $connection->query("SELECT * FROM events WHERE event_host_id=$hostId AND (status='ended' OR (status IN ('pending','rejected') AND event_date < NOW()))");
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TicXpress - Host Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --sidebar-width: 250px;
      --primary-color: #2980b9;
      --sidebar-bg: #2c3e50;
      --sidebar-text: #ecf0f1;
    }

    body {
      font-family: 'Segoe UI', sans-serif;
      background-color: #f8f9fa;
      margin-left: var(--sidebar-width);
    }

    /* Sidebar Styles */
    .sidebar {
      position: fixed;
      top: 0;
      left: 0;
      width: var(--sidebar-width);
      height: 100vh;
      background: var(--sidebar-bg);
      color: var(--sidebar-text);
      padding: 20px 0;
      z-index: 1000;
      transition: all 0.3s;
    }

    .sidebar-brand {
      padding: 0 20px 20px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      margin-bottom: 20px;
    }

    .sidebar-brand h3 {
      color: white;
      font-weight: 600;
    }

    .sidebar-menu {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .sidebar-menu li a {
      display: flex;
      align-items: center;
      padding: 12px 20px;
      color: var(--sidebar-text);
      text-decoration: none;
      transition: all 0.3s;
    }

    .sidebar-menu li a:hover,
    .sidebar-menu li a.active {
      background: rgba(255, 255, 255, 0.1);
      color: white;
    }

    .sidebar-menu li a i {
      margin-right: 10px;
      width: 20px;
      text-align: center;
    }

    /* Main Content */
    .main-content {
      padding: 20px;
    }

    /* Event Cards */
    .event-card {
      transition: all 0.3s;
      margin-bottom: 20px;
      border: none;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      border-radius: 10px;
      overflow: hidden;
    }

    .event-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    .event-image {
      height: 180px;
      background: linear-gradient(135deg, var(--primary-color), #6dd5fa);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
    }

    .event-image i {
      font-size: 3rem;
    }

    .btn-primary {
      background: var(--primary-color);
      border: none;
    }

    .btn-primary:hover {
      background: #1a5276;
    }

    .status-badge {
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: bold;
      color: white;
    }

    .status-approved {
      background-color: #2ecc71;
    }

    .status-pending {
      background-color: #f39c12;
    }

    .status-rejected {
      background-color: #e74c3c;
    }

    .status-ended {
      background-color: #7f8c8d;
    }

    /* Stats Cards */
    .stat-card {
      border: none;
      border-radius: 10px;
      color: white;
      padding: 15px;
      margin-bottom: 20px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    /* Responsive */
    @media (max-width: 992px) {
      body {
        margin-left: 0;
      }

      .sidebar {
        transform: translateX(-100%);
      }

      .sidebar.active {
        transform: translateX(0);
      }
    }
  </style>
</head>

<body>
  <!-- Sidebar Navigation -->
  <nav class="sidebar">
    <div class="sidebar-brand">
      <h3>TicXpress</h3>
    </div>
    <ul class="sidebar-menu">
      <li>
        <a href="#" class="active">
          <i class="fas fa-tachometer-alt"></i>
          <span>Dashboard</span>
        </a>
      </li>
      <li>
        <a href="profile_page.php">
          <i class="fas fa-user"></i>
          <span>Profile</span>
        </a>
      </li>
      <li>
        <a href="logout.php">
          <i class="fas fa-sign-out-alt"></i>
          <span>Logout</span>
        </a>
      </li>
    </ul>
  </nav>

  <!-- Main Content -->
  <div class="main-content">
    <div class="container-fluid">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">Host Dashboard</h2>
        <div>
          <button class="btn btn-outline-secondary me-2" onclick="location.reload()">
            <i class="fas fa-sync-alt"></i> Refresh
          </button>
          <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createEventModal">
            <i class="fas fa-plus-circle"></i> Create Event
          </button>
        </div>
      </div>

      <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
          Event deleted successfully.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php elseif (isset($_GET['updated'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
          Event updated successfully.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <!-- Stats Cards -->
      <div class="row mb-4">
        <div class="col-md-3">
          <div class="stat-card" style="background: linear-gradient(135deg, #2980b9, #6dd5fa);">
            <h5 class="card-title">Upcoming Events</h5>
            <p class="card-text display-6"><?= $approved->num_rows ?></p>
          </div>
        </div>
        <div class="col-md-3">
          <div class="stat-card" style="background: linear-gradient(135deg, #f39c12, #f1c40f);">
            <h5 class="card-title">Pending Events</h5>
            <p class="card-text display-6"><?= $pending_rejected->num_rows ?></p>
          </div>
        </div>
        <div class="col-md-3">
          <div class="stat-card" style="background: linear-gradient(135deg, #7f8c8d, #95a5a6);">
            <h5 class="card-title">Past Events</h5>
            <p class="card-text display-6"><?= $past->num_rows ?></p>
          </div>
        </div>
        <div class="col-md-3">
          <div class="stat-card" style="background: linear-gradient(135deg, #2ecc71, #27ae60);">
            <h5 class="card-title">Total Events</h5>
            <p class="card-text display-6">
              <?= $approved->num_rows + $pending_rejected->num_rows + $past->num_rows ?>
            </p>
          </div>
        </div>
      </div>

      <!-- Approved Events Section -->
      <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body">
          <h3 class="h5 mb-3">
            <i class="fas fa-check-circle text-success me-2"></i>Approved & Upcoming Events
          </h3>
          <div class="row">
            <?php if ($approved->num_rows):
              while ($row = $approved->fetch_assoc()):
                $eventDate = new DateTime($row['event_date']);
                $categoryIcon = '';
                switch ($row['category']) {
                  case 'movie':
                    $categoryIcon = 'fas fa-film';
                    break;
                  case 'concert':
                    $categoryIcon = 'fas fa-music';
                    break;
                  case 'vip_show':
                    $categoryIcon = 'fas fa-star';
                    break;
                  default:
                    $categoryIcon = 'fas fa-calendar-alt';
                }
                ?>
                <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                  <div class="card event-card h-100">
                    <div class="event-image">
                      <i class="<?= $categoryIcon ?>"></i>
                    </div>
                    <div class="card-body">
                      <div class="d-flex justify-content-between align-items-start">
                        <h5 class="card-title"><?= htmlspecialchars($row['event_name']) ?></h5>
                        <span class="status-badge status-approved">Approved</span>
                      </div>
                      <p class="text-muted small mb-2">
                        <i class="fas fa-calendar me-1"></i> <?= $eventDate->format('M j, Y g:i A') ?>
                      </p>
                      <p class="text-muted small mb-2">
                        <i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($row['location']) ?>
                      </p>
                      <p class="card-text text-muted small mb-3">
                        <?= htmlspecialchars(substr($row['description'], 0, 100)) ?>...
                      </p>
                    </div>
                    <div class="card-footer bg-white border-0">
                      <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold">$<?= number_format($row['price'], 2) ?></span>
                        <div class="btn-group">
                          <a href="backend/event/edit_event.php?event_id=<?= $row['event_id'] ?>"
                            class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-edit"></i>
                          </a>
                          <form action="backend/event/delete_event.php" method="POST"
                            onsubmit="return confirm('Are you sure you want to delete this event?');">
                            <input type="hidden" name="event_id" value="<?= $row['event_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                              <i class="fas fa-trash"></i>
                            </button>
                          </form>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endwhile; else: ?>
              <div class="col-12">
                <div class="alert alert-info">No approved events found.</div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Pending/Rejected Events Section -->
      <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body">
          <h3 class="h5 mb-3">
            <i class="fas fa-clock text-warning me-2"></i>Pending/Rejected Events
          </h3>
          <div class="row">
            <?php if ($pending_rejected->num_rows):
              while ($row = $pending_rejected->fetch_assoc()):
                $eventDate = new DateTime($row['event_date']);
                $categoryIcon = '';
                switch ($row['category']) {
                  case 'movie':
                    $categoryIcon = 'fas fa-film';
                    break;
                  case 'concert':
                    $categoryIcon = 'fas fa-music';
                    break;
                  case 'vip_show':
                    $categoryIcon = 'fas fa-star';
                    break;
                  default:
                    $categoryIcon = 'fas fa-calendar-alt';
                }
                $statusBadge = $row['status'] === 'pending' ? 'status-pending' : 'status-rejected';
                $statusText = ucfirst($row['status']);
                ?>
                <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                  <div class="card event-card h-100">
                    <div class="event-image">
                      <i class="<?= $categoryIcon ?>"></i>
                    </div>
                    <div class="card-body">
                      <div class="d-flex justify-content-between align-items-start">
                        <h5 class="card-title"><?= htmlspecialchars($row['event_name']) ?></h5>
                        <span class="status-badge <?= $statusBadge ?>"><?= $statusText ?></span>
                      </div>
                      <p class="text-muted small mb-2">
                        <i class="fas fa-calendar me-1"></i> <?= $eventDate->format('M j, Y g:i A') ?>
                      </p>
                      <p class="text-muted small mb-2">
                        <i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($row['location']) ?>
                      </p>
                      <p class="card-text text-muted small mb-3">
                        <?= htmlspecialchars(substr($row['description'], 0, 100)) ?>...
                      </p>
                    </div>
                    <div class="card-footer bg-white border-0">
                      <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold">$<?= number_format($row['price'], 2) ?></span>
                        <div class="btn-group">
                          <a href="backend/event/edit_event.php?event_id=<?= $row['event_id'] ?>"
                            class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-edit"></i>
                          </a>
                          <form action="backend/event/delete_event.php" method="POST"
                            onsubmit="return confirm('Are you sure you want to delete this event?');">
                            <input type="hidden" name="event_id" value="<?= $row['event_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                              <i class="fas fa-trash"></i>
                            </button>
                          </form>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endwhile; else: ?>
              <div class="col-12">
                <div class="alert alert-info">No pending or rejected events found.</div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Past Events Section -->
      <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body">
          <h3 class="h5 mb-3">
            <i class="fas fa-history text-secondary me-2"></i>Past Events
          </h3>
          <div class="row">
            <?php if ($past->num_rows):
              while ($row = $past->fetch_assoc()):
                $eventDate = new DateTime($row['event_date']);
                $categoryIcon = '';
                switch ($row['category']) {
                  case 'movie':
                    $categoryIcon = 'fas fa-film';
                    break;
                  case 'concert':
                    $categoryIcon = 'fas fa-music';
                    break;
                  case 'vip_show':
                    $categoryIcon = 'fas fa-star';
                    break;
                  default:
                    $categoryIcon = 'fas fa-calendar-alt';
                }
                $statusBadge = $row['status'] === 'ended' ? 'status-ended' : 'status-rejected';
                $statusText = ucfirst($row['status']);
                ?>
                <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                  <div class="card event-card h-100">
                    <div class="event-image">
                      <i class="<?= $categoryIcon ?>"></i>
                    </div>
                    <div class="card-body">
                      <div class="d-flex justify-content-between align-items-start">
                        <h5 class="card-title"><?= htmlspecialchars($row['event_name']) ?></h5>
                        <span class="status-badge <?= $statusBadge ?>"><?= $statusText ?></span>
                      </div>
                      <p class="text-muted small mb-2">
                        <i class="fas fa-calendar me-1"></i> <?= $eventDate->format('M j, Y g:i A') ?>
                      </p>
                      <p class="text-muted small mb-2">
                        <i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($row['location']) ?>
                      </p>
                      <p class="card-text text-muted small mb-3">
                        <?= htmlspecialchars(substr($row['description'], 0, 100)) ?>...
                      </p>
                    </div>
                    <div class="card-footer bg-white border-0">
                      <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold">$<?= number_format($row['price'], 2) ?></span>
                        <div class="btn-group">
                          <a href="backend/event/edit_event.php?event_id=<?= $row['event_id'] ?>"
                            class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-edit"></i>
                          </a>
                          <form action="backend/event/delete_event.php" method="POST"
                            onsubmit="return confirm('Are you sure you want to delete this event?');">
                            <input type="hidden" name="event_id" value="<?= $row['event_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                              <i class="fas fa-trash"></i>
                            </button>
                          </form>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endwhile; else: ?>
              <div class="col-12">
                <div class="alert alert-info">No past events found.</div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Create Event Modal -->
  <div class="modal fade" id="createEventModal" tabindex="-1" aria-labelledby="createEventModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Create New Event</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form action="backend/event/create_event.php" method="POST">
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label class="form-label">Event Name</label>
                  <input type="text" class="form-control" name="event_name" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Event Date</label>
                  <input type="date" class="form-control" name="event_date" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Event Time</label>
                  <input type="time" class="form-control" name="event_time" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Location</label>
                  <input type="text" class="form-control" name="location" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label class="form-label">Category</label>
                  <select name="category" class="form-control" required>
                    <option value="" disabled selected>Select Category</option>
                    <option value="movie">Movie</option>
                    <option value="concert">Concert</option>
                    <option value="vip_show">VIP Show</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Total Seats</label>
                  <input type="number" class="form-control" name="total_seats" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Ticket Price</label>
                  <input type="number" step="0.01" class="form-control" name="price" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Description</label>
                  <textarea class="form-control" name="description" rows="3"></textarea>
                </div>
              </div>
            </div>
            <div class="text-end mt-3">
              <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary">Create Event</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Toggle sidebar on mobile
    document.addEventListener('DOMContentLoaded', function () {
      const sidebarToggle = document.createElement('button');
      sidebarToggle.className = 'btn btn-primary d-lg-none';
      sidebarToggle.innerHTML = '<i class="fas fa-bars"></i>';
      sidebarToggle.style.position = 'fixed';
      sidebarToggle.style.bottom = '20px';
      sidebarToggle.style.right = '20px';
      sidebarToggle.style.zIndex = '1050';
      sidebarToggle.onclick = function () {
        document.querySelector('.sidebar').classList.toggle('active');
      };
      document.body.appendChild(sidebarToggle);
    });
  </script>
</body>

</html>