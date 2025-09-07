<?php
/**
 * General Configuration
 * ระบบจัดการห้องพัก
 */

// เริ่ม session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// ตั้งค่า timezone
date_default_timezone_set('Asia/Bangkok');

// ตั้งค่าการแสดงข้อผิดพลาด
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ตั้งค่าเว็บไซต์
define('SITE_NAME', 'ระบบจัดการห้องพัก');
define('SITE_URL', 'http://localhost/room-management-system');
define('BASE_PATH', '/var/www/html/room-management-system');
define('UPLOAD_PATH', BASE_PATH . '/assets/uploads');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// ตั้งค่าการเข้ารหัส
define('ENCRYPTION_KEY', 'your-secret-key-here');

// ตั้งค่าการแจ้งเตือน
define('ENABLE_NOTIFICATIONS', true);

// ตั้งค่าการพิมพ์
define('PRINT_PAPER_SIZE', 'A5');
define('PRINT_ORIENTATION', 'landscape'); // landscape หรือ portrait

// ตั้งค่าค่าเริ่มต้น
define('DEFAULT_DAILY_RATES', [
    'B_single' => 400,
    'B_double' => 600,
    'A_single' => 500,
    'A_double' => 500
]);

define('DEFAULT_MONTHLY_RATE', 5000);
define('DEFAULT_DEPOSIT', 2000);
define('DEFAULT_ELECTRICITY_RATE', 7);
define('DEFAULT_WATER_RATE', 200);

// ฟังก์ชันช่วยเหลือ
function formatCurrency($amount) {
    return number_format($amount, 2) . ' บาท';
}

function formatDate($date, $format = 'd/m/Y') {
    return date($format, strtotime($date));
}

function formatDateTime($datetime, $format = 'd/m/Y H:i') {
    return date($format, strtotime($datetime));
}

function generateInvoiceNumber($prefix = 'INV') {
    return $prefix . date('Ymd') . sprintf('%04d', rand(1, 9999));
}

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    return preg_match('/^[0-9]{9,10}$/', $phone);
}

function validateIdCard($id_card) {
    return preg_match('/^[0-9]{13}$/', $id_card);
}

// ฟังก์ชันการจัดการข้อผิดพลาด
function logError($message, $file = '', $line = '') {
    $log = date('Y-m-d H:i:s') . " - Error: $message";
    if ($file) $log .= " in $file";
    if ($line) $log .= " on line $line";
    $log .= PHP_EOL;
    
    error_log($log, 3, BASE_PATH . '/logs/error.log');
}

// สร้างโฟลเดอร์ logs ถ้ายังไม่มี
if (!file_exists(BASE_PATH . '/logs')) {
    mkdir(BASE_PATH . '/logs', 0755, true);
}

// ฟังก์ชันการตอบกลับ JSON
function jsonResponse($success = true, $message = '', $data = null, $errors = []) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
        'errors' => $errors
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ฟังก์ชันการ redirect
function redirect($url) {
    header("Location: $url");
    exit;
}

// ฟังก์ชันการตรวจสอบการเข้าสู่ระบบ
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        redirect(SITE_URL . '/login.php');
    }
}

// ฟังก์ชันการตรวจสอบสิทธิ์
function requireRole($role) {
    requireLogin();
    if ($_SESSION['user_role'] !== $role && $_SESSION['user_role'] !== 'admin') {
        die('Access denied');
    }
}
?>

