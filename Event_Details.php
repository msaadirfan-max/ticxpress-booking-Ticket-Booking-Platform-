<?php
session_start();
require 'db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
  header('Location: signIn_page.php');
  exit();
}

// Get customer name
$customerName = 'Customer';
$stmt = $connection->prepare("SELECT full_name FROM users WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
  $row = $result->fetch_assoc();
  $customerName = htmlspecialchars($row['full_name'] ?? 'Customer');
}
$stmt->close();

// Fetch all approved events
$events = [];
$stmt = $connection->prepare("
    SELECT event_id, event_name, description, category, location, 
           event_date, total_seats, price 
    FROM events 
    WHERE status = 'approved'
    ORDER BY event_date ASC
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $events[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TicXpress - Events</title>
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

    .btn-book {
      background: var(--primary-color);
      color: white;
      border: none;
      border-radius: 50px;
      padding: 8px 20px;
      transition: all 0.3s;
    }

    .btn-book:hover {
      background: #1a5276;
      transform: translateY(-2px);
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
        <a href="Event_Details.php" class="active">
          <i class="fas fa-calendar-alt"></i>
          <span>Events</span>
        </a>
      </li>
      <li>
        <a href="profile_page.php">
          <i class="fas fa-user"></i>
          <span>Profile</span>
        </a>
      </li>
      <li>
        <a href="user_bookings.php">
          <i class="fas fa-list"></i>
          <span>My Bookings</span>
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
        <h2 class="mb-0">Available Events</h2>
        <button class="btn btn-primary d-lg-none" id="sidebarToggle">
          <i class="fas fa-bars"></i>
        </button>
      </div>

      <div class="row" id="eventsContainer">
        <?php foreach ($events as $event): ?>
          <?php
          $eventDate = new DateTime($event['event_date']);
          $formattedDate = $eventDate->format('M j, Y g:i A');
          $categoryIcon = '';

          switch ($event['category']) {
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
                <h5 class="card-title"><?= htmlspecialchars($event['event_name']) ?></h5>
                <p class="text-muted small mb-2">
                  <i class="fas fa-calendar me-1"></i> <?= $formattedDate ?>
                </p>
                <p class="text-muted small mb-2">
                  <i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($event['location']) ?>
                </p>
                <p class="card-text text-muted small mb-3">
                  <?= htmlspecialchars(substr($event['description'], 0, 100)) ?>...
                </p>
              </div>
              <div class="card-footer bg-white border-0">
                <div class="d-flex justify-content-between align-items-center">
                  <span class="fw-bold">$<?= number_format($event['price'], 2) ?></span>
                  <a href="Event_Booking_Page.php?event_id=<?= $event['event_id'] ?>" class="btn btn-sm btn-book">
                    Book Now
                  </a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Toggle sidebar on mobile
    document.getElementById('sidebarToggle').addEventListener('click', function () {
      document.querySelector('.sidebar').classList.toggle('active');
    });
  </script>
</body>

</html>