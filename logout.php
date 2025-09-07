<?php
require_once 'config/config.php';

// ลบ session ทั้งหมด
session_destroy();

// redirect ไปหน้า login
redirect(SITE_URL . '/login.php');
?>

