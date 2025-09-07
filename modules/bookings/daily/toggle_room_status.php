<?php
require_once '../../../config/config.php';
require_once '../../../config/database.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

try {
    $room_id = (int)($_POST['room_id'] ?? 0);
    $date = $_POST['date'] ?? '';
    $is_open = $_POST['is_open'] === '1';
    
    if (!$room_id || !$date) {
        throw new Exception('ข้อมูลไม่ครบถ้วน');
    }
    
    // Check if room exists
    $room = $database->fetch("SELECT id FROM rooms WHERE id = ?", [$room_id]);
    if (!$room) {
        throw new Exception('ไม่พบข้อมูลห้องพัก');
    }
    
    // Update room status
    $new_status = $is_open ? 'available' : 'closed';
    
    $database->query("
        UPDATE rooms 
        SET status = ?, updated_at = NOW()
        WHERE id = ?
    ", [$new_status, $room_id]);
    
    jsonResponse(true, 'อัปเดตสถานะห้องเรียบร้อย');
    
} catch (Exception $e) {
    logError($e->getMessage());
    jsonResponse(false, $e->getMessage());
}
?>

