<?php
header('Content-Type: application/json');
require_once 'db_config.php';

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if ($booking_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit;
}

try {
    $stmt = $connection->prepare("
        SELECT p.payment_id, p.payment_status, p.payment_method, p.amount,
               b.status as booking_status, b.booking_date,
               TIMESTAMPDIFF(MINUTE, b.booking_date, NOW()) as minutes_passed
        FROM payments p
        JOIN bookings b ON p.booking_id = b.booking_id
        WHERE p.booking_id = ?
    ");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Payment not found']);
        exit;
    }

    $payment = $result->fetch_assoc();
    $minutes_passed = (int)($payment['minutes_passed'] ?? 0);
    $booking_status = $payment['booking_status'];

    $was_cancelled = false;

    if ($booking_status === 'pending' && $minutes_passed > 10) {
        $cancel_stmt = $connection->prepare("
            UPDATE bookings SET status = 'cancelled'
            WHERE booking_id = ? AND status = 'pending'
        ");
        $cancel_stmt->bind_param("i", $booking_id);
        $cancel_stmt->execute();

        $booking_status = 'cancelled';
        $was_cancelled = true;
    }

    echo json_encode([
        'success' => true,
        'payment' => [
            'payment_id'     => $payment['payment_id'],
            'payment_status' => $payment['payment_status'],
            'payment_method' => $payment['payment_method'],
            'amount'         => $payment['amount'],
            'booking_status' => $booking_status,
            'booking_date'   => $payment['booking_date'],
            'minutes_passed' => $minutes_passed,
        ],
        'is_expired' => $was_cancelled
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error checking payment status: ' . $e->getMessage()
    ]);
}
?>
