<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

try {
    $customer_id = (int)($_GET['id'] ?? 0);
    
    if (!$customer_id) {
        throw new Exception('ไม่พบรหัสลูกค้า');
    }
    
    $customer = $database->fetch("
        SELECT * FROM customers 
        WHERE id = ?
    ", [$customer_id]);
    
    if (!$customer) {
        throw new Exception('ไม่พบข้อมูลลูกค้า');
    }
    
    echo json_encode($customer, JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    logError($e->getMessage());
    jsonResponse(false, $e->getMessage());
}
?>

