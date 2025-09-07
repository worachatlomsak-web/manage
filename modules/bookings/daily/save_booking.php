<?php
require_once '../../../config/config.php';
require_once '../../../config/database.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

try {
    $booking_id = $_POST['booking_id'] ?? '';
    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $room_id = (int)($_POST['room_id'] ?? 0);
    $check_in_date = $_POST['check_in_date'] ?? '';
    $check_out_date = $_POST['check_out_date'] ?? '';
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $payment_status = $_POST['payment_status'] ?? 'pending';
    $notes = $_POST['notes'] ?? '';
    
    // Validation
    if (!$customer_id || !$room_id || !$check_in_date || !$check_out_date) {
        throw new Exception('กรุณากรอกข้อมูลให้ครบถ้วน');
    }
    
    // Validate dates
    $check_in = new DateTime($check_in_date);
    $check_out = new DateTime($check_out_date);
    
    if ($check_out <= $check_in) {
        throw new Exception('วันที่ออกต้องมากกว่าวันที่เข้าพัก');
    }
    
    // Calculate total days and amount
    $total_days = $check_out->diff($check_in)->days + 1;
    
    // Get room rate
    $room = $database->fetch("SELECT daily_rate FROM rooms WHERE id = ?", [$room_id]);
    if (!$room) {
        throw new Exception('ไม่พบข้อมูลห้องพัก');
    }
    
    $rate_per_day = $room['daily_rate'];
    $total_amount = $rate_per_day * $total_days;
    
    // Check for room availability (exclude current booking if editing)
    $exclude_condition = $booking_id ? "AND id != ?" : "";
    $exclude_params = $booking_id ? [$room_id, $check_in_date, $check_out_date, $booking_id] : [$room_id, $check_in_date, $check_out_date];
    
    $existing_booking = $database->fetch("
        SELECT id FROM daily_bookings 
        WHERE room_id = ? 
        AND status != 'cancelled'
        AND (
            (check_in_date <= ? AND check_out_date >= ?) OR
            (check_in_date <= ? AND check_out_date >= ?) OR
            (check_in_date >= ? AND check_out_date <= ?)
        )
        $exclude_condition
    ", array_merge([$room_id, $check_in_date, $check_in_date, $check_out_date, $check_out_date, $check_in_date, $check_out_date], $booking_id ? [$booking_id] : []));
    
    if ($existing_booking) {
        throw new Exception('ห้องนี้มีการจองในช่วงเวลาดังกล่าวแล้ว');
    }
    
    $database->beginTransaction();
    
    if ($booking_id) {
        // Update existing booking
        $database->query("
            UPDATE daily_bookings SET
                customer_id = ?,
                room_id = ?,
                check_in_date = ?,
                check_out_date = ?,
                total_days = ?,
                rate_per_day = ?,
                total_amount = ?,
                payment_method = ?,
                payment_status = ?,
                notes = ?,
                updated_at = NOW()
            WHERE id = ?
        ", [
            $customer_id, $room_id, $check_in_date, $check_out_date,
            $total_days, $rate_per_day, $total_amount,
            $payment_method, $payment_status, $notes, $booking_id
        ]);
    } else {
        // Create new booking
        $database->query("
            INSERT INTO daily_bookings (
                customer_id, room_id, check_in_date, check_out_date,
                total_days, rate_per_day, total_amount,
                payment_method, payment_status, notes, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed')
        ", [
            $customer_id, $room_id, $check_in_date, $check_out_date,
            $total_days, $rate_per_day, $total_amount,
            $payment_method, $payment_status, $notes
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

