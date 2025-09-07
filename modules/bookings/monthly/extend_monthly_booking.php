<?php
require_once '../../../config/config.php';
require_once '../../../config/database.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

try {
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $new_end_date = $_POST['new_end_date'] ?? '';
    
    if (!$booking_id || !$new_end_date) {
        throw new Exception('ข้อมูลไม่ครบถ้วน');
    }
    
    // Validate date format
    if (!DateTime::createFromFormat('Y-m-d', $new_end_date)) {
        throw new Exception('รูปแบบวันที่ไม่ถูกต้อง');
    }
    
    // Check if booking exists and is active
    $booking = $database->fetch("
        SELECT id, status, start_date FROM monthly_bookings 
        WHERE id = ?
    ", [$booking_id]);
    
    if (!$booking) {
        throw new Exception('ไม่พบข้อมูลการจอง');
    }
    
    if ($booking['status'] !== 'active') {
        throw new Exception('การจองนี้ไม่ได้อยู่ในสถานะใช้งาน');
    }
    
    // Validate that new end date is after start date
    $start = new DateTime($booking['start_date']);
    $end = new DateTime($new_end_date);
    
    if ($end <= $start) {
        throw new Exception('วันที่สิ้นสุดต้องมากกว่าวันที่เริ่มต้น');
    }
    
    // Update booking end date
    $database->query("
        UPDATE monthly_bookings 
        SET end_date = ?, updated_at = NOW()
        WHERE id = ?
    ", [$new_end_date, $booking_id]);
    
    jsonResponse(true, 'ต่ออายุการจองเรียบร้อย');
    
} catch (Exception $e) {
    logError($e->getMessage());
    jsonResponse(false, $e->getMessage());
}
?>

