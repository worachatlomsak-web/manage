<?php
require_once '../../../config/config.php';
require_once '../../../config/database.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

try {
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    
    if (!$booking_id) {
        throw new Exception('ไม่พบรหัสการจอง');
    }
    
    // Check if booking exists
    $booking = $database->fetch("
        SELECT id, status FROM daily_bookings 
        WHERE id = ?
    ", [$booking_id]);
    
    if (!$booking) {
        throw new Exception('ไม่พบข้อมูลการจอง');
    }
    
    if ($booking['status'] === 'cancelled') {
        throw new Exception('การจองนี้ถูกยกเลิกแล้ว');
    }
    
    // Update booking status to cancelled
    $database->query("
        UPDATE daily_bookings 
        SET status = 'cancelled', updated_at = NOW()
        WHERE id = ?
    ", [$booking_id]);
    
    jsonResponse(true, 'ยกเลิกการจองเรียบร้อย');
    
} catch (Exception $e) {
    logError($e->getMessage());
    jsonResponse(false, $e->getMessage());
}
?>

