<?php
require_once 'config/config.php';
require_once 'config/database.php';

// ตรวจสอบการเข้าสู่ระบบ
requireLogin();

$page_title = 'แดชบอร์ด';

// ดึงข้อมูลสถิติ
try {
    // จำนวนห้องทั้งหมด
    $total_rooms = $database->fetch("SELECT COUNT(*) as count FROM rooms")['count'];
    
    // จำนวนห้องที่มีผู้เข้าพัก
    $occupied_rooms = $database->fetch("
        SELECT COUNT(DISTINCT r.id) as count 
        FROM rooms r 
        LEFT JOIN daily_bookings db ON r.id = db.room_id AND db.status = 'checked_in'
        LEFT JOIN monthly_bookings mb ON r.id = mb.room_id AND mb.status = 'active'
        WHERE db.id IS NOT NULL OR mb.id IS NOT NULL
    ")['count'];
    
    // รายได้วันนี้
    $today_income = $database->fetch("
        SELECT COALESCE(SUM(total_amount), 0) as income 
        FROM invoices 
        WHERE DATE(created_at) = CURDATE() AND payment_status = 'paid'
    ")['income'];
    
    // อัตราการเข้าพัก
    $occupancy_rate = $total_rooms > 0 ? round(($occupied_rooms / $total_rooms) * 100, 1) : 0;
    
    // การจองล่าสุด
    $recent_bookings = $database->fetchAll("
        SELECT 'daily' as type, db.id, c.name as customer_name, r.room_number, 
               db.check_in_date as date, db.total_amount as amount, db.status
        FROM daily_bookings db
        JOIN customers c ON db.customer_id = c.id
        JOIN rooms r ON db.room_id = r.id
        WHERE db.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        
        UNION ALL
        
        SELECT 'monthly' as type, mb.id, c.name as customer_name, r.room_number,
               mb.start_date as date, mb.monthly_rate as amount, mb.status
        FROM monthly_bookings mb
        JOIN customers c ON mb.customer_id = c.id
        JOIN rooms r ON mb.room_id = r.id
        WHERE mb.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        
        ORDER BY date DESC
        LIMIT 5
    ");
    
    // ห้องที่ต้องทำความสะอาด
    $cleaning_rooms = $database->fetchAll("
        SELECT r.room_number, ht.status, ht.task_date
        FROM housekeeping_tasks ht
        JOIN rooms r ON ht.room_id = r.id
        WHERE ht.status IN ('pending', 'in_progress')
        ORDER BY ht.task_date ASC
        LIMIT 5
    ");
    
} catch (Exception $e) {
    logError($e->getMessage());
    $total_rooms = $occupied_rooms = $today_income = $occupancy_rate = 0;
    $recent_bookings = $cleaning_rooms = [];
}

include 'includes/header.php';
?>

<div class="space-y-6">
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- ห้องทั้งหมด -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-2 bg-blue-100 rounded-lg">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">ห้องทั้งหมด</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo $total_rooms; ?></p>
                </div>
            </div>
        </div>
        
        <!-- ห้องมีผู้เข้าพัก -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-2 bg-green-100 rounded-lg">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                    </svg>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">ห้องมีผู้เข้าพัก</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo $occupied_rooms; ?></p>
                </div>
            </div>
        </div>
        
        <!-- รายได้วันนี้ -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-2 bg-yellow-100 rounded-lg">
                    <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                    </svg>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">รายได้วันนี้</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($today_income); ?></p>
                </div>
            </div>
        </div>
        
        <!-- อัตราการเข้าพัก -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-2 bg-purple-100 rounded-lg">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">อัตราการเข้าพัก</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo $occupancy_rate; ?>%</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">การดำเนินการด่วน</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="<?php echo SITE_URL; ?>/modules/bookings/daily/add.php" 
               class="flex items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition duration-200">
                <svg class="w-8 h-8 text-blue-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                <div>
                    <p class="font-medium text-gray-900">จองรายวัน</p>
                    <p class="text-sm text-gray-600">เพิ่มการจองใหม่</p>
                </div>
            </a>
            
            <a href="<?php echo SITE_URL; ?>/modules/bookings/monthly/add.php" 
               class="flex items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition duration-200">
                <svg class="w-8 h-8 text-green-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
                <div>
                    <p class="font-medium text-gray-900">จองรายเดือน</p>
                    <p class="text-sm text-gray-600">เพิ่มการจองใหม่</p>
                </div>
            </a>
            
            <a href="<?php echo SITE_URL; ?>/modules/customers/add.php" 
               class="flex items-center p-4 bg-yellow-50 rounded-lg hover:bg-yellow-100 transition duration-200">
                <svg class="w-8 h-8 text-yellow-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                </svg>
                <div>
                    <p class="font-medium text-gray-900">ลูกค้าใหม่</p>
                    <p class="text-sm text-gray-600">เพิ่มข้อมูลลูกค้า</p>
                </div>
            </a>
            
            <a href="<?php echo SITE_URL; ?>/modules/invoices/generate.php" 
               class="flex items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition duration-200">
                <svg class="w-8 h-8 text-purple-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <div>
                    <p class="font-medium text-gray-900">สร้างใบเสร็จ</p>
                    <p class="text-sm text-gray-600">ออกใบเสร็จใหม่</p>
                </div>
            </a>
        </div>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- การจองล่าสุด -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">การจองล่าสุด</h2>
            <div class="space-y-3">
                <?php if (empty($recent_bookings)): ?>
                    <p class="text-gray-500 text-center py-4">ไม่มีการจองล่าสุด</p>
                <?php else: ?>
                    <?php foreach ($recent_bookings as $booking): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div>
                                <p class="font-medium text-gray-900"><?php echo htmlspecialchars($booking['customer_name']); ?></p>
                                <p class="text-sm text-gray-600">ห้อง <?php echo htmlspecialchars($booking['room_number']); ?> - <?php echo $booking['type'] === 'daily' ? 'รายวัน' : 'รายเดือน'; ?></p>
                                <p class="text-xs text-gray-500"><?php echo formatDate($booking['date']); ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-medium text-gray-900"><?php echo formatCurrency($booking['amount']); ?></p>
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                    <?php echo $booking['status'] === 'confirmed' || $booking['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                    <?php echo $booking['status']; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- งานทำความสะอาด -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">งานทำความสะอาด</h2>
            <div class="space-y-3">
                <?php if (empty($cleaning_rooms)): ?>
                    <p class="text-gray-500 text-center py-4">ไม่มีงานทำความสะอาดที่รอดำเนินการ</p>
                <?php else: ?>
                    <?php foreach ($cleaning_rooms as $room): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div>
                                <p class="font-medium text-gray-900">ห้อง <?php echo htmlspecialchars($room['room_number']); ?></p>
                                <p class="text-sm text-gray-600"><?php echo formatDate($room['task_date']); ?></p>
                            </div>
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                <?php echo $room['status'] === 'pending' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                <?php echo $room['status'] === 'pending' ? 'รอดำเนินการ' : 'กำลังดำเนินการ'; ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

