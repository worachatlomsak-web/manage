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
    
    // Check if booking exists and is active
    $booking = $database->fetch("
        SELECT id, status FROM monthly_bookings 
        WHERE id = ?
    ", [$booking_id]);
    
    if (!$booking) {
        throw new Exception('ไม่พบข้อมูลการจอง');
    }
    
    if ($booking['status'] !== 'active') {
        throw new Exception('การจองนี้ไม่ได้อยู่ในสถานะใช้งาน');
    }
    
    // Update booking status to ended
    $database->query("
        UPDATE monthly_bookings 
        SET status = 'ended', 
            end_date = CURDATE(),
            updated_at = NOW()
        WHERE id = ?
    ", [$booking_id]);
    
    jsonResponse(true, 'สิ้นสุดการจองเรียบร้อย');
    
} catch (Exception $e) {
    logError($e->getMessage());
    jsonResponse(false, $e->getMessage());
}
?>

