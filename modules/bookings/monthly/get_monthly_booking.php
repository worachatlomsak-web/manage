<?php
require_once '../../../config/config.php';
require_once '../../../config/database.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

try {
    $booking_id = (int)($_GET['id'] ?? 0);
    
    if (!$booking_id) {
        throw new Exception('ไม่พบรหัสการจอง');
    }
    
    $booking = $database->fetch("
        SELECT * FROM monthly_bookings 
        WHERE id = ?
    ", [$booking_id]);
    
    if (!$booking) {
        throw new Exception('ไม่พบข้อมูลการจอง');
    }
    
    echo json_encode($booking, JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    logError($e->getMessage());
    jsonResponse(false, $e->getMessage());
}
?>

