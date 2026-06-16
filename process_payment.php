<?php
header('Content-Type: application/json');
require_once 'db_config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['payment_method']) || !isset($input['amount'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

try {
    $connection->begin_transaction();

    // 1. Update booking status
    $updateBooking = $connection->prepare("
        UPDATE bookings 
        SET status = 'confirmed', 
            payment_method = ?,
            payment_date = NOW()
        WHERE booking_id = ? AND user_id = ?
    ");
    $updateBooking->bind_param("sii", $input['payment_method'], $input['booking_id'], $_SESSION['user_id']);
    $updateBooking->execute();

    // 2. Mark seats as booked if this is a seated event
    if (!empty($input['seat_numbers'])) {
        $updateSeats = $connection->prepare("
            UPDATE event_seats 
            SET is_booked = TRUE 
            WHERE event_id = ? AND seat_number = ?
        ");

        $insertBookedSeats = $connection->prepare("
            INSERT INTO booked_seats (booking_id, event_id, seat_number)
            VALUES (?, ?, ?)
        ");

        foreach ($input['seat_numbers'] as $seat) {
            $updateSeats->bind_param("is", $input['event_id'], $seat);
            $updateSeats->execute();

            $insertBookedSeats->bind_param("iis", $input['booking_id'], $input['event_id'], $seat);
            $insertBookedSeats->execute();
        }
    }

    // 3. Create payment record
    $txnId = 'TXN' . uniqid();
    $insertPayment = $connection->prepare("
        INSERT INTO payments (booking_id, amount, method, txn_id, status)
        VALUES (?, ?, ?, ?, 'completed')
    ");
    $insertPayment->bind_param("idss", $input['booking_id'], $input['amount'], $input['payment_method'], $txnId);
    $insertPayment->execute();

    $connection->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Payment processed successfully',
        'transaction_id' => $txnId
    ]);

} catch (Exception $e) {
    $connection->rollback();
    echo json_encode(['success' => false, 'message' => 'Payment failed: ' . $e->getMessage()]);
}
?>