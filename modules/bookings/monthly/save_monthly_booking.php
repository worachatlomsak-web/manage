<?php
require_once '../../../config/config.php';
require_once '../../../config/database.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

try {
    $booking_id = $_POST['booking_id'] ?? '';
    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $room_id = (int)($_POST['room_id'] ?? 0);
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? null;
    $monthly_rate = (float)($_POST['monthly_rate'] ?? 0);
    $deposit_amount = (float)($_POST['deposit_amount'] ?? 0);
    $electricity_start_reading = (int)($_POST['electricity_start_reading'] ?? 0);
    $electricity_rate = (float)($_POST['electricity_rate'] ?? 0);
    $water_rate = (float)($_POST['water_rate'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $payment_status = $_POST['payment_status'] ?? 'pending';
    $notes = $_POST['notes'] ?? '';
    
    // Validation
    if (!$customer_id || !$room_id || !$start_date || !$monthly_rate) {
        throw new Exception('กรุณากรอกข้อมูลให้ครบถ้วน');
    }
    
    // Validate dates if end_date is provided
    if ($end_date) {
        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        
        if ($end <= $start) {
            throw new Exception('วันที่สิ้นสุดต้องมากกว่าวันที่เริ่มต้น');
        }
    }
    
    // Check for existing active booking for this room (exclude current booking if editing)
    $exclude_condition = $booking_id ? "AND id != ?" : "";
    $exclude_params = $booking_id ? [$room_id, $booking_id] : [$room_id];
    
    $existing_booking = $database->fetch("
        SELECT id FROM monthly_bookings 
        WHERE room_id = ? 
        AND status = 'active'
        $exclude_condition
    ", $exclude_params);
    
    if ($existing_booking) {
        throw new Exception('ห้องนี้มีการจองรายเดือนที่ยังใช้งานอยู่แล้ว');
    }
    
    $database->beginTransaction();
    
    if ($booking_id) {
        // Update existing booking
        $database->query("
            UPDATE monthly_bookings SET
                customer_id = ?,
                room_id = ?,
                start_date = ?,
                end_date = ?,
                monthly_rate = ?,
                deposit_amount = ?,
                electricity_start_reading = ?,
                electricity_rate = ?,
                water_rate = ?,
                payment_method = ?,
                payment_status = ?,
                notes = ?,
                updated_at = NOW()
            WHERE id = ?
        ", [
            $customer_id, $room_id, $start_date, $end_date,
            $monthly_rate, $deposit_amount, $electricity_start_reading,
            $electricity_rate, $water_rate, $payment_method, $payment_status,
            $notes, $booking_id
        ]);
    } else {
        // Create new booking
        $database->query("
            INSERT INTO monthly_bookings (
                customer_id, room_id, start_date, end_date,
                monthly_rate, deposit_amount, electricity_start_reading,
                electricity_rate, water_rate, payment_method, payment_status,
                notes, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ", [
            $customer_id, $room_id, $start_date, $end_date,
            $monthly_rate, $deposit_amount, $electricity_start_reading,
            $electricity_rate, $water_rate, $payment_method, $payment_status,
            $notes
        ]);
        
        $booking_id = $database->lastInsertId();
    }
    
    $database->commit();
    
    jsonResponse(true, 'บันทึกการจองเรียบร้อย', ['booking_id' => $booking_id]);
    
} catch (Exception $e) {
    if ($database->pdo->inTransaction()) {
        $database->rollback();
    }
    
    logError($e->getMessage());
    jsonResponse(false, $e->getMessage());
}
?>

