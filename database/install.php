<?php
/**
 * Database Installation Script
 * ระบบจัดการห้องพัก
 */

require_once __DIR__ . '/../config/config.php';

// ตั้งค่าการเชื่อมต่อฐานข้อมูลสำหรับการติดตั้ง
$host = 'localhost';
$username = 'root';
$password = '';
$db_name = 'room_management';

try {
    // เชื่อมต่อ MySQL โดยไม่ระบุฐานข้อมูล
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // สร้างฐานข้อมูล
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ สร้างฐานข้อมูล '$db_name' เรียบร้อยแล้ว<br>";
    
    // เชื่อมต่อกับฐานข้อมูลที่สร้างใหม่
    $pdo->exec("USE `$db_name`");
    
    // อ่านและรันไฟล์ migration
    $migrationFiles = glob(__DIR__ . '/migrations/*.sql');
    sort($migrationFiles);
    
    foreach ($migrationFiles as $file) {
        $sql = file_get_contents($file);
        if ($sql) {
            $pdo->exec($sql);
            echo "✓ รันไฟล์ " . basename($file) . " เรียบร้อยแล้ว<br>";
        }
    }
    
    // อ่านและรันไฟล์ seed
    $seedFiles = glob(__DIR__ . '/seeds/*.sql');
    sort($seedFiles);
    
    foreach ($seedFiles as $file) {
        $sql = file_get_contents($file);
        if ($sql) {
            $pdo->exec($sql);
            echo "✓ รันไฟล์ " . basename($file) . " เรียบร้อยแล้ว<br>";
        }
    }
    
    echo "<br><strong>🎉 ติดตั้งฐานข้อมูลเสร็จสิ้น!</strong><br>";
    echo "<a href='../index.php'>ไปยังหน้าแรก</a>";
    
} catch (PDOException $e) {
    die("❌ เกิดข้อผิดพลาด: " . $e->getMessage());
}
?>

