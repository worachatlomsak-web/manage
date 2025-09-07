<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

try {
    $customer_id = (int)($_POST['customer_id'] ?? 0);
    
    if (!$customer_id) {
        throw new Exception('ไม่พบรหัสลูกค้า');
    }
    
    // Check if customer exists
    $customer = $database->fetch("
        SELECT id FROM customers 
        WHERE id = ?
    ", [$customer_id]);
    
    if (!$customer) {
        throw new Exception('ไม่พบข้อมูลลูกค้า');
    }
    
    // Check if customer has active bookings
    $active_daily_bookings = $database->fetch("
        SELECT COUNT(*) as count FROM daily_bookings 
        WHERE customer_id = ? AND status = 'confirmed'
    ", [$customer_id])['count'];
    
    $active_monthly_bookings = $database->fetch("
        SELECT COUNT(*) as count FROM monthly_bookings 
        WHERE customer_id = ? AND status = 'active'
    ", [$customer_id])['count'];
    
    if ($active_daily_bookings > 0 || $active_monthly_bookings > 0) {
        throw new Exception('ไม่สามารถลบลูกค้าที่มีการจองที่ยังใช้งานอยู่ได้');
    }
    
    // Delete customer
    $database->query("DELETE FROM customers WHERE id = ?", [$customer_id]);
    
    jsonResponse(true, 'ลบข้อมูลลูกค้าเรียบร้อย');
    
} catch (Exception $e) {
    logError($e->getMessage());
    jsonResponse(false, $e->getMessage());
}
?>

