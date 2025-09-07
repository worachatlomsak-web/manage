<?php
require_once '../../../config/config.php';
require_once '../../../config/database.php';

requireLogin();

$page_title = 'จองห้องพักรายวัน';

// ดึงข้อมูลห้องพัก
$rooms = $database->fetchAll("SELECT * FROM rooms ORDER BY building, room_number");

// ดึงข้อมูลลูกค้า
$customers = $database->fetchAll("SELECT * FROM customers ORDER BY name");

// ตั้งค่าเดือนและปีปัจจุบัน
$current_month = $_GET['month'] ?? date('n');
$current_year = $_GET['year'] ?? date('Y');

// คำนวณวันแรกและวันสุดท้ายของเดือน
$first_day = mktime(0, 0, 0, $current_month, 1, $current_year);
$last_day = mktime(0, 0, 0, $current_month + 1, 0, $current_year);
$days_in_month = date('t', $first_day);
$start_day_of_week = date('w', $first_day); // 0 = Sunday

// ดึงข้อมูลการจองในเดือนนี้
$bookings = $database->fetchAll("
    SELECT db.*, r.room_number, c.name as customer_name
    FROM daily_bookings db
    JOIN rooms r ON db.room_id = r.id
    JOIN customers c ON db.customer_id = c.id
    WHERE (
        (db.check_in_date <= ? AND db.check_out_date >= ?) OR
        (db.check_in_date >= ? AND db.check_in_date <= ?)
    ) AND db.status != 'cancelled'
", [
    date('Y-m-t', $last_day),
    date('Y-m-01', $first_day),
    date('Y-m-01', $first_day),
    date('Y-m-t', $last_day)
]);

// จัดกลุ่มการจองตามวันที่
$booking_by_date = [];
foreach ($bookings as $booking) {
    $start = new DateTime($booking['check_in_date']);
    $end = new DateTime($booking['check_out_date']);
    
    while ($start <= $end) {
        $date_key = $start->format('Y-m-d');
        if (!isset($booking_by_date[$date_key])) {
            $booking_by_date[$date_key] = [];
        }
        $booking_by_date[$date_key][] = $booking;
        $start->add(new DateInterval('P1D'));
    }
}

include '../../../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header with Month Navigation -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-2xl font-bold text-gray-900">ปฏิทินการจองห้องพัก</h2>
            <div class="flex items-center space-x-4">
                <a href="?month=<?php echo $current_month == 1 ? 12 : $current_month - 1; ?>&year=<?php echo $current_month == 1 ? $current_year - 1 : $current_year; ?>"
                   class="p-2 text-gray-600 hover:text-gray-900">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                </a>
                <h3 class="text-xl font-semibold text-gray-800">
                    <?php 
                    $thai_months = [
                        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
                        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
                        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
                    ];
                    echo $thai_months[$current_month] . ' ' . ($current_year + 543);
                    ?>
                </h3>
                <a href="?month=<?php echo $current_month == 12 ? 1 : $current_month + 1; ?>&year=<?php echo $current_month == 12 ? $current_year + 1 : $current_year; ?>"
                   class="p-2 text-gray-600 hover:text-gray-900">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
        </div>
        
        <!-- Legend -->
        <div class="flex items-center space-x-6 text-sm">
            <div class="flex items-center space-x-2">
                <div class="w-4 h-4 bg-green-500 rounded-full"></div>
                <span>ว่าง</span>
            </div>
            <div class="flex items-center space-x-2">
                <div class="w-4 h-4 bg-yellow-500 rounded-full"></div>
                <span>มีการจอง</span>
            </div>
            <div class="flex items-center space-x-2">
                <div class="w-4 h-4 bg-orange-500 rounded-full"></div>
                <span>ใกล้เต็ม</span>
            </div>
            <div class="flex items-center space-x-2">
                <div class="w-4 h-4 bg-red-500 rounded-full"></div>
                <span>เต็ม</span>
            </div>
        </div>
    </div>
    
    <!-- Calendar -->
    <div class="bg-white rounded-lg shadow p-6">
        <!-- Day Headers -->
        <div class="grid grid-cols-7 gap-1 mb-2">
            <?php 
            $day_names = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
            foreach ($day_names as $day): 
            ?>
                <div class="p-3 text-center font-semibold text-gray-700 bg-gray-100 rounded">
                    <?php echo $day; ?>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Calendar Days -->
        <div class="calendar">
            <?php
            // Empty cells for days before the first day of the month
            for ($i = 0; $i < $start_day_of_week; $i++) {
                echo '<div class="calendar-day other-month"></div>';
            }
            
            // Days of the month
            for ($day = 1; $day <= $days_in_month; $day++) {
                $date = sprintf('%04d-%02d-%02d', $current_year, $current_month, $day);
                $is_today = $date === date('Y-m-d');
                $bookings_today = $booking_by_date[$date] ?? [];
                
                // Calculate room status
                $total_rooms = count($rooms);
                $booked_rooms = count($bookings_today);
                $status_class = 'available';
                
                if ($booked_rooms > 0) {
                    $occupancy_rate = $booked_rooms / $total_rooms;
                    if ($occupancy_rate >= 1) {
                        $status_class = 'full';
                    } elseif ($occupancy_rate >= 0.8) {
                        $status_class = 'nearly-full';
                    } else {
                        $status_class = 'booked';
                    }
                }
                
                $day_classes = 'calendar-day';
                if ($is_today) $day_classes .= ' today';
                ?>
                <div class="<?php echo $day_classes; ?>" 
                     onclick="openDayModal('<?php echo $date; ?>')"
                     data-date="<?php echo $date; ?>">
                    <div class="flex justify-between items-start">
                        <span class="font-medium"><?php echo $day; ?></span>
                        <div class="room-status <?php echo $status_class; ?>"></div>
                    </div>
                    <?php if (!empty($bookings_today)): ?>
                        <div class="mt-1 space-y-1">
                            <?php foreach (array_slice($bookings_today, 0, 2) as $booking): ?>
                                <div class="text-xs bg-blue-100 text-blue-800 px-1 py-0.5 rounded truncate">
                                    <?php echo htmlspecialchars($booking['room_number']); ?>
                                </div>
                            <?php endforeach; ?>
                            <?php if (count($bookings_today) > 2): ?>
                                <div class="text-xs text-gray-500">+<?php echo count($bookings_today) - 2; ?> อื่นๆ</div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php
            }
            ?>
        </div>
    </div>
</div>

<!-- Day Detail Modal -->
<div id="dayModal" class="modal">
    <div class="modal-content w-full max-w-4xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 id="modalTitle" class="text-xl font-bold text-gray-900"></h3>
            <button onclick="hideDayModal()" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        
        <div id="modalContent">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<script>
// Calendar functionality
function openDayModal(date) {
    const modal = document.getElementById('dayModal');
    const title = document.getElementById('modalTitle');
    const content = document.getElementById('modalContent');
    
    // Format date for display
    const dateObj = new Date(date);
    const thaiDate = dateObj.toLocaleDateString('th-TH', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    
    title.textContent = `รายละเอียดวันที่ ${thaiDate}`;
    content.innerHTML = '<div class="spinner mx-auto"></div>';
    
    modal.classList.add('show');
    
    // Load day details via AJAX
    fetch(`day_details.php?date=${date}`)
        .then(response => response.text())
        .then(html => {
            content.innerHTML = html;
        })
        .catch(error => {
            content.innerHTML = '<p class="text-red-500">เกิดข้อผิดพลาดในการโหลดข้อมูล</p>';
        });
}

function hideDayModal() {
    const modal = document.getElementById('dayModal');
    modal.classList.remove('show');
}

// Room status toggle
function toggleRoomStatus(roomId, date, isOpen) {
    const data = new FormData();
    data.append('room_id', roomId);
    data.append('date', date);
    data.append('is_open', isOpen ? '1' : '0');
    
    fetch('toggle_room_status.php', {
        method: 'POST',
        body: data
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            RoomManager.showAlert('อัปเดตสถานะห้องเรียบร้อย', 'success');
        } else {
            RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
        }
    })
    .catch(error => {
        RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}
</script>

<?php include '../../../includes/footer.php'; ?>

