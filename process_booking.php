<?php
header('Content-Type: application/json');
require_once 'db_config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['event_id']) || !isset($input['ticket_count'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

try {
    $connection->begin_transaction();

    // 1. Verify event exists and get price
    $eventStmt = $connection->prepare("
        SELECT price, category FROM events 
        WHERE event_id = ? AND status = 'approved'
    ");
    $eventStmt->bind_param("i", $input['event_id']);
    $eventStmt->execute();
    $event = $eventStmt->get_result()->fetch_assoc();

    if (!$event) {
        throw new Exception('Event not found or not approved');
    }

    // 2. Create booking
    $insertBooking = $connection->prepare("
        INSERT INTO bookings (
            event_id, user_id, booking_date, 
            ticket_count, total_amount, status
        ) VALUES (?, ?, NOW(), ?, ?, 'pending')
    ");

    $totalAmount = $event['price'] * $input['ticket_count'];
    $insertBooking->bind_param(
        "iiid",
        $input['event_id'],
        $_SESSION['user_id'],
        $input['ticket_count'],
        $totalAmount
    );
    $insertBooking->execute();
    $bookingId = $connection->insert_id;

    $connection->commit();

    echo json_encode([
        'success' => true,
        'booking_id' => $bookingId,
        'total_amount' => $totalAmount
    ]);

} catch (Exception $e) {
    $connection->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>