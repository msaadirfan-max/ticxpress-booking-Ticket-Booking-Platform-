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

// Get event ID
$eventId = isset($_GET['event_id']) ? (int) $_GET['event_id'] : 0;
if ($eventId <= 0) {
  header('Location: Event_Details.php');
  exit();
}

// Fetch event details
$event = [];
$stmt = $connection->prepare("
    SELECT event_id, event_name, description, category, location, 
           event_date, total_seats, price 
    FROM events 
    WHERE event_id = ? AND status = 'approved'
");
$stmt->bind_param("i", $eventId);
$stmt->execute();
$result = $stmt->get_result();
$event = $result->fetch_assoc();
$stmt->close();

if (!$event) {
  header('Location: Event_Details.php');
  exit();
}

// Fetch available seats if not a concert
$availableSeats = [];
if ($event['category'] !== 'concert') {
  // First check if seats exist for this event
  $checkSeats = $connection->prepare("SELECT COUNT(*) FROM event_seats WHERE event_id = ?");
  $checkSeats->bind_param("i", $eventId);
  $checkSeats->execute();
  $seatCount = $checkSeats->get_result()->fetch_row()[0];
  $checkSeats->close();

  // If no seats exist, generate them
  if ($seatCount == 0) {
    if (!generateEventSeats($connection, $eventId, $event['total_seats'])) {
      die("Failed to generate seats for this event");
    }
  }

  // Now fetch available seats
  $stmt = $connection->prepare("SELECT seat_number FROM event_seats WHERE event_id = ? AND is_booked = 0");
  $stmt->bind_param("i", $eventId);
  $stmt->execute();
  $result = $stmt->get_result();
  while ($row = $result->fetch_assoc()) {
    $availableSeats[] = $row['seat_number'];
  }
  $stmt->close();
}
if ($event['category'] !== 'concert') {
  $stmt = $connection->prepare("
        SELECT seat_number 
        FROM event_seats 
        WHERE event_id = ? AND is_booked = 0
    ");
  $stmt->bind_param("i", $eventId);
  $stmt->execute();
  $result = $stmt->get_result();
  while ($row = $result->fetch_assoc()) {
    $availableSeats[] = $row['seat_number'];
  }
  $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TicXpress - Book Event</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --sidebar-width: 250px;
      --primary-color: #2980b9;
      --secondary-color: #6dd5fa;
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
      padding: 30px;
    }

    /* Booking Card */
    .booking-card {
      border: none;
      border-radius: 10px;
      box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
    }

    .booking-header {
      background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
      color: white;
      border-radius: 10px 10px 0 0 !important;
    }

    /* Seat Selection */
    .seat-map-container {
      background: #f8f9fa;
      border-radius: 8px;
      padding: 20px;
      margin: 20px 0;
    }

    .seat {
      width: 40px;
      height: 40px;
      margin: 5px;
      border: 2px solid #ddd;
      border-radius: 5px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-weight: 500;
      transition: all 0.2s;
      pointer-events: auto;
      user-select: none;
    }

    .seat.available {
      background: #e8f5e9;
      border-color: #28a745;
      color: #28a745;
    }

    .seat.selected {
      background: var(--primary-color);
      border-color: var(--primary-color);
      color: white;
      transform: scale(1.1);
    }

    .seat.booked {
      background: #f8d7da;
      border-color: #dc3545;
      color: #dc3545;
      cursor: not-allowed;
      pointer-events: none;
    }

    .stage-indicator {
      background: #343a40;
      color: white;
      padding: 10px;
      border-radius: 5px;
      display: inline-block;
      margin-bottom: 20px;
    }

    /* Legend */
    .legend {
      display: flex;
      justify-content: center;
      gap: 20px;
      margin-bottom: 20px;
    }

    .legend-item {
      display: flex;
      align-items: center;
      gap: 5px;
    }

    /* Proceed Button */
    .btn-proceed {
      background: var(--primary-color);
      color: white;
      border: none;
      padding: 12px 30px;
      border-radius: 50px;
      font-weight: 500;
      transition: all 0.3s;
    }

    .btn-proceed:hover {
      background: #1a5276;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .btn-proceed:disabled {
      background: #6c757d;
      transform: none;
      box-shadow: none;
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

      .seat {
        width: 35px;
        height: 35px;
        font-size: 14px;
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
        <a href="Event_Details.php">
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
    <div class="container">
      <button class="btn btn-primary d-lg-none mb-4" id="sidebarToggle">
        <i class="fas fa-bars"></i> Menu
      </button>

      <div class="card booking-card">
        <div class="card-header booking-header">
          <h4 class="mb-0 text-white">
            <i class="fas fa-ticket-alt me-2"></i>
            Book Event: <?= htmlspecialchars($event['event_name']) ?>
          </h4>
        </div>
        <div class="card-body">
          <?php if ($event['category'] === 'concert'): ?>
            <div class="alert alert-info">
              <i class="fas fa-info-circle me-2"></i>
              This is a general admission concert. No seat selection required.
            </div>

            <div class="mb-4">
              <h5><i class="fas fa-ticket me-2"></i>Number of Tickets</h5>
              <div class="d-flex align-items-center gap-3">
                <input type="number" class="form-control" id="ticketQuantity" min="1" max="10" value="1"
                  style="max-width: 100px;">
                <small class="text-muted">Max 10 tickets per booking</small>
              </div>
            </div>
          <?php else: ?>
            <h5 class="mb-3"><i class="fas fa-chair me-2"></i>Select Your Seats</h5>

            <div class="legend">
              <div class="legend-item">
                <div class="seat available"></div>
                <span>Available</span>
              </div>
              <div class="legend-item">
                <div class="seat selected"></div>
                <span>Selected</span>
              </div>
              <div class="legend-item">
                <div class="seat booked"></div>
                <span>Booked</span>
              </div>
            </div>

            <div class="seat-map-container">
              <div class="text-center">
                <div class="stage-indicator">
                  <i class="fas fa-tv me-2"></i>STAGE / SCREEN
                </div>
              </div>
              <div id="seatMap" class="text-center"></div>
            </div>
          <?php endif; ?>

          <div class="border-top pt-4 mt-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
              <h5 class="mb-0">Total Amount:</h5>
              <h3 class="mb-0 text-primary">$<span id="totalAmount">0.00</span></h3>
            </div>

            <button id="proceedToPayment" class="btn btn-proceed btn-lg w-100" disabled>
              <i class="fas fa-credit-card me-2"></i>Proceed to Payment
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const eventData = <?= json_encode($event) ?>;
      const availableSeats = <?= json_encode($availableSeats) ?>;
      let selectedSeats = [];

      // Debug output
      console.log("Event Data:", eventData);
      console.log("Available Seats:", availableSeats);



      function toggleSeat(seatNumber, seatElement) {
        console.log("Toggling seat:", seatNumber);
        if (seatElement.classList.contains("selected")) {
          seatElement.classList.remove("selected");
          seatElement.classList.add("available");
          selectedSeats = selectedSeats.filter(s => s !== seatNumber);
        } else {
          if (selectedSeats.length >= 6) {
            alert("You can select maximum 6 seats per booking.");
            return;
          }
          seatElement.classList.remove("available");
          seatElement.classList.add("selected");
          selectedSeats.push(seatNumber);
        }
        console.log("Currently selected seats:", selectedSeats);
        updateBookingSummary();
      }

      function updateBookingSummary() {
        const ticketCount = selectedSeats.length;
        const totalAmount = ticketCount * parseFloat(eventData.price);
        document.getElementById("totalAmount").textContent = totalAmount.toFixed(2);
        document.getElementById("proceedToPayment").disabled = ticketCount === 0;
        console.log("Updated booking summary - Selected:", ticketCount, "Total:", totalAmount);
      }



      // Event listeners
      document.getElementById('proceedToPayment').addEventListener('click', proceedToPayment);
      if (eventData.category === 'concert') {
        document.getElementById('ticketQuantity').addEventListener('input', updateBookingSummary);
      }


      function generateSeatMap() {
        const seatMap = document.getElementById("seatMap");
        console.log("Generating seat map for event:", eventData.event_id);
        console.log("Total seats:", eventData.total_seats);
        console.log("Available seats:", availableSeats);

        seatMap.innerHTML = "";
        const rows = Math.ceil(eventData.total_seats / 10);

        for (let row = 1; row <= rows; row++) {
          const rowDiv = document.createElement("div");
          rowDiv.className = "mb-2";

          const rowLabel = document.createElement("span");
          rowLabel.className = "me-2 fw-bold";
          rowLabel.textContent = String.fromCharCode(64 + row);
          rowDiv.appendChild(rowLabel);

          for (let seat = 1; seat <= 10; seat++) {
            const seatNumber = `${String.fromCharCode(64 + row)}${seat}`;
            if (((row - 1) * 10 + seat) > eventData.total_seats) break;

            const seatElement = document.createElement("div");
            seatElement.className = "seat";
            seatElement.textContent = seat;
            seatElement.dataset.seat = seatNumber;

            // Debug each seat
            console.log(`Creating seat ${seatNumber}`, {
              available: availableSeats.includes(seatNumber),
              index: availableSeats.indexOf(seatNumber)
            });

            if (availableSeats.includes(seatNumber)) {
              seatElement.classList.add("available");
              seatElement.addEventListener("click", function () {
                console.log("Click event fired for seat:", seatNumber);
                toggleSeat(seatNumber, this); // Use 'this' to reference the element
              });
            } else {
              seatElement.classList.add("booked");
              console.log(`Seat ${seatNumber} is booked`);
            }

            rowDiv.appendChild(seatElement);
          }
          seatMap.appendChild(rowDiv);
        }
      }

      function updateBookingSummary() {
        const isConcert = eventData.category === 'concert';
        const ticketCount = isConcert
          ? parseInt(document.getElementById("ticketQuantity").value) || 0
          : selectedSeats.length;

        const totalAmount = ticketCount * parseFloat(eventData.price);
        document.getElementById("totalAmount").textContent = totalAmount.toFixed(2);

        document.getElementById("proceedToPayment").disabled = ticketCount === 0;
      }


      // Initialize
      generateSeatMap();
      updateBookingSummary();
      // Update booking summary

      async function proceedToPayment() {
        const btn = this;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Processing...';

        const bookingData = {
          event_id: eventData.event_id,
          user_id: <?= $_SESSION['user_id'] ?>,
          ticket_count: eventData.category === 'concert'
            ? parseInt(document.getElementById("ticketQuantity").value)
            : selectedSeats.length,
          total_amount: document.getElementById("totalAmount").textContent,
          selected_seats: selectedSeats
        };

        try {
          const response = await fetch('process_booking.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(bookingData)
          });

          const result = await response.json();

          if (result.success) {
            // Store booking details in session for payment page
            sessionStorage.setItem('booking_details', JSON.stringify({
              event_id: eventData.event_id,
              event_name: eventData.event_name,
              selected_seats: selectedSeats,
              ticket_count: bookingData.ticket_count,
              total_amount: bookingData.total_amount
            }));
            sessionStorage.setItem('booking_id', result.booking_id);

            // Redirect to payment
            window.location.href = 'payment_methods.html';
          } else {
            throw new Error(result.message || 'Booking failed');
          }
        } catch (error) {
          alert('Booking failed: ' + error.message);
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-credit-card me-2"></i>Proceed to Payment';
        }
      }
    });
  </script>
</body>

</html>