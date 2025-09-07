<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

try {
    $customer_id = $_POST['customer_id'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $id_card = trim($_POST['id_card'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $emergency_contact = trim($_POST['emergency_contact'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    // Validation
    if (!$name || !$phone || !$id_card) {
        throw new Exception('กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน');
    }
    
    // Validate ID card format (13 digits)
    if (!preg_match('/^\d{13}$/', $id_card)) {
        throw new Exception('หมายเลขบัตรประชาชนต้องเป็นตัวเลข 13 หลัก');
    }
    
    // Validate phone number
    if (!preg_match('/^[0-9\-\+\(\)\s]+$/', $phone)) {
        throw new Exception('รูปแบบเบอร์โทรไม่ถูกต้อง');
    }
    
    // Validate email if provided
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('รูปแบบอีเมลไม่ถูกต้อง');
    }
    
    // Check for duplicate ID card (exclude current customer if editing)
    $exclude_condition = $customer_id ? "AND id != ?" : "";
    $exclude_params = $customer_id ? [$id_card, $customer_id] : [$id_card];
    
    $existing_customer = $database->fetch("
        SELECT id FROM customers 
        WHERE id_card = ? 
        $exclude_condition
    ", $exclude_params);
    
    if ($existing_customer) {
        throw new Exception('หมายเลขบัตรประชาชนนี้มีอยู่ในระบบแล้ว');
    }
    
    // Check for duplicate phone (exclude current customer if editing)
    $existing_phone = $database->fetch("
        SELECT id FROM customers 
        WHERE phone = ? 
        $exclude_condition
    ", $customer_id ? [$phone, $customer_id] : [$phone]);
    
    if ($existing_phone) {
        throw new Exception('เบอร์โทรนี้มีอยู่ในระบบแล้ว');
    }
    
    $database->beginTransaction();
    
    if ($customer_id) {
        // Update existing customer
        $database->query("
            UPDATE customers SET
                name = ?,
                phone = ?,
                id_card = ?,
                email = ?,
                emergency_contact = ?,
                address = ?,
                notes = ?,
                updated_at = NOW()
            WHERE id = ?
        ", [
            $name, $phone, $id_card, $email ?: null,
            $emergency_contact ?: null, $address ?: null,
            $notes ?: null, $customer_id
        ]);
    } else {
        // Create new customer
        $database->query("
            INSERT INTO customers (
                name, phone, id_card, email, emergency_contact,
                address, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ", [
            $name, $phone, $id_card, $email ?: null,
            $emergency_contact ?: null, $address ?: null,
            $notes ?: null
        ]);
        
        $customer_id = $database->lastInsertId();
    }
    
    $database->commit();
    
    jsonResponse(true, 'บันทึกข้อมูลลูกค้าเรียบร้อย', ['customer_id' => $customer_id]);
    
} catch (Exception $e) {
    if ($database->pdo->inTransaction()) {
        $database->rollback();
    }
    
    logError($e->getMessage());
    jsonResponse(false, $e->getMessage());
}
?>

