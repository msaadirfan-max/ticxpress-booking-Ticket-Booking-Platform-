<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Include database configuration
require_once 'db_config.php';

try {
    // Get event ID from query parameter
    $event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
    
    if ($event_id <= 0) {
        throw new Exception('Invalid event ID provided');
    }

    // First, check if the event exists and get total seats
    $event_sql = "SELECT total_seats, category FROM events WHERE event_id = ?";
    $event_stmt = $connection->prepare($event_sql);
    $event_stmt->bind_param("i", $event_id);
    $event_stmt->execute();
    $event_result = $event_stmt->get_result();
    
    if ($event_result->num_rows === 0) {
        throw new Exception('Event not found');
    }
    
    $event_data = $event_result->fetch_assoc();
    $total_seats = (int)$event_data['total_seats'];
    $category = $event_data['category'];
    
    // For concerts, return empty seats array as they don't use seat selection
    if ($category === 'concert') {
        echo json_encode([
            'success' => true,
            'seats' => [],
            'message' => 'Concert events do not use seat selection'
        ]);
        $connection->close();
        exit(0);
    }

    // Check if seats are already generated for this event
    $seats_sql = "SELECT seat_number, is_booked FROM seats WHERE event_id = ? ORDER BY seat_number";
    $seats_stmt = $connection->prepare($seats_sql);
    $seats_stmt->bind_param("i", $event_id);
    $seats_stmt->execute();
    $seats_result = $seats_stmt->get_result();
    
    $seats = [];
    
    if ($seats_result->num_rows === 0) {
        // Generate seats for this event (first time)
        generateSeatsForEvent($connection, $event_id, $total_seats);
        
        // Fetch the newly created seats
        $seats_stmt->execute();
        $seats_result = $seats_stmt->get_result();
    }
    
    // Fetch all seats
    while ($row = $seats_result->fetch_assoc()) {
        $seats[] = [
            'seat_number' => $row['seat_number'],
            'is_booked' => (bool)$row['is_booked']
        ];
    }

    // Return success response
    echo json_encode([
        'success' => true,
        'seats' => $seats,
        'total_seats' => $total_seats,
        'message' => 'Seats retrieved successfully'
    ]);

} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'seats' => []
    ]);
}

// Function to generate seats for an event
function generateSeatsForEvent($connection, $event_id, $total_seats) {
    try {
        $connection->autocommit(false); // Start transaction
        
        $seatsPerRow = 10;
        $rows = ceil($total_seats / $seatsPerRow);
        
        $insert_sql = "INSERT INTO seats (event_id, seat_number, is_booked) VALUES (?, ?, 0)";
        $insert_stmt = $connection->prepare($insert_sql);
        
        for ($row = 1; $row <= $rows; $row++) {
            for ($seat = 1; $seat <= $seatsPerRow; $seat++) {
                $seatNumber = chr(64 + $row) . $seat; // A1, A2, B1, B2, etc.
                $currentSeatIndex = ($row - 1) * $seatsPerRow + $seat;
                
                if ($currentSeatIndex > $total_seats) break;
                
                $insert_stmt->bind_param("is", $event_id, $seatNumber);
                $insert_stmt->execute();
            }
            
            if ($row * $seatsPerRow >= $total_seats) break;
        }
        
        $connection->commit(); // Commit transaction
        $connection->autocommit(true);
        
    } catch (Exception $e) {
        $connection->rollback(); // Rollback on error
        $connection->autocommit(true);
        throw new Exception('Error generating seats: ' . $e->getMessage());
    }
}

// Close the database connection
$connection->close();
?>