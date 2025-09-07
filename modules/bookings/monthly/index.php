<?php
require_once '../../../config/config.php';
require_once '../../../config/database.php';

requireLogin();

$page_title = 'จองห้องพักรายเดือน';

// ดึงข้อมูลห้องพัก
$rooms = $database->fetchAll("SELECT * FROM rooms ORDER BY building, room_number");

// ดึงข้อมูลลูกค้า
$customers = $database->fetchAll("SELECT * FROM customers ORDER BY name");

// ดึงข้อมูลการจองรายเดือนที่ยังใช้งานอยู่
$monthly_bookings = $database->fetchAll("
    SELECT mb.*, r.room_number, r.building, c.name as customer_name, c.phone, c.id_card
    FROM monthly_bookings mb
    JOIN rooms r ON mb.room_id = r.id
    JOIN customers c ON mb.customer_id = c.id
    WHERE mb.status = 'active'
    ORDER BY r.building, r.room_number
");

// จัดกลุ่มการจองตามห้อง
$bookings_by_room = [];
foreach ($monthly_bookings as $booking) {
    $bookings_by_room[$booking['room_id']] = $booking;
}

// ดึงข้อมูลการจองที่จะหมดอายุในเดือนนี้
$expiring_bookings = $database->fetchAll("
    SELECT mb.*, r.room_number, c.name as customer_name
    FROM monthly_bookings mb
    JOIN rooms r ON mb.room_id = r.id
    JOIN customers c ON mb.customer_id = c.id
    WHERE mb.status = 'active'
    AND mb.end_date IS NOT NULL
    AND mb.end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY mb.end_date ASC
");

include '../../../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header with Actions -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-2xl font-bold text-gray-900">จองห้องพักรายเดือน</h2>
            <button onclick="showAddMonthlyBookingForm()" 
                    class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-primary/90 transition duration-200">
                <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                เพิ่มการจองรายเดือน
            </button>
        </div>
        
        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-blue-50 p-4 rounded-lg">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 rounded-lg">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">ห้องทั้งหมด</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo count($rooms); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-green-50 p-4 rounded-lg">
                <div class="flex items-center">
                    <div class="p-2 bg-green-100 rounded-lg">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">ห้องจองรายเดือน</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo count($monthly_bookings); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-yellow-50 p-4 rounded-lg">
                <div class="flex items-center">
                    <div class="p-2 bg-yellow-100 rounded-lg">
                        <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">ห้องว่าง</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo count($rooms) - count($monthly_bookings); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-red-50 p-4 rounded-lg">
                <div class="flex items-center">
                    <div class="p-2 bg-red-100 rounded-lg">
                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">ใกล้หมดอายุ</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo count($expiring_bookings); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Room Status Grid -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">สถานะห้องพัก</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <?php foreach ($rooms as $room): ?>
                <?php 
                $booking = $bookings_by_room[$room['id']] ?? null;
                $is_booked = $booking !== null;
                ?>
                <div class="border rounded-lg p-4 <?php echo $is_booked ? 'border-yellow-300 bg-yellow-50' : 'border-gray-200 bg-white'; ?>">
                    <div class="flex justify-between items-start mb-3">
                        <div>
                            <h4 class="font-semibold text-gray-900">
                                ห้อง <?php echo htmlspecialchars($room['room_number']); ?>
                            </h4>
                            <p class="text-sm text-gray-600">
                                อาคาร <?php echo $room['building']; ?> - <?php echo $room['room_type'] === 'single' ? 'เดี่ยว' : 'คู่'; ?>
                            </p>
                            <p class="text-sm font-medium text-gray-900">
                                <?php echo formatCurrency($room['monthly_rate']); ?>/เดือน
                            </p>
                        </div>
                        
                        <div class="w-4 h-4 rounded-full <?php echo $is_booked ? 'bg-red-500' : 'bg-green-500'; ?>"></div>
                    </div>
                    
                    <?php if ($is_booked): ?>
                        <!-- Booking Details -->
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                                <span class="text-sm font-medium"><?php echo htmlspecialchars($booking['customer_name']); ?></span>
                            </div>
                            
                            <div class="flex items-center space-x-2">
                                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <span class="text-sm text-gray-600">
                                    เริ่ม: <?php echo formatDate($booking['start_date']); ?>
                                    <?php if ($booking['end_date']): ?>
                                        <br>สิ้นสุด: <?php echo formatDate($booking['end_date']); ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <div class="flex items-center space-x-2">
                                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                </svg>
                                <span class="text-sm text-gray-600">
                                    ไฟ: <?php echo $booking['electricity_start_reading']; ?> - <?php echo $booking['electricity_end_reading'] ?: 'ยังไม่อ่าน'; ?>
                                </span>
                            </div>
                            
                            <div class="flex space-x-2 mt-3">
                                <button onclick="editMonthlyBooking(<?php echo $booking['id']; ?>)" 
                                        class="flex-1 bg-blue-100 text-blue-700 px-3 py-1 rounded text-sm hover:bg-blue-200 transition duration-200">
                                    แก้ไข
                                </button>
                                <button onclick="endMonthlyBooking(<?php echo $booking['id']; ?>)" 
                                        class="flex-1 bg-red-100 text-red-700 px-3 py-1 rounded text-sm hover:bg-red-200 transition duration-200">
                                    สิ้นสุด
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Available Room -->
                        <div class="text-center py-4">
                            <p class="text-green-600 text-sm mb-2">ห้องว่าง</p>
                            <button onclick="bookMonthlyRoom(<?php echo $room['id']; ?>)" 
                                    class="bg-green-100 text-green-700 px-3 py-1 rounded text-sm hover:bg-green-200 transition duration-200">
                                จองรายเดือน
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Expiring Bookings -->
    <?php if (!empty($expiring_bookings)): ?>
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">การจองที่ใกล้หมดอายุ</h3>
        <div class="space-y-3">
            <?php foreach ($expiring_bookings as $booking): ?>
                <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg border border-red-200">
                    <div>
                        <p class="font-medium text-gray-900">
                            ห้อง <?php echo htmlspecialchars($booking['room_number']); ?> - <?php echo htmlspecialchars($booking['customer_name']); ?>
                        </p>
                        <p class="text-sm text-gray-600">
                            สิ้นสุดวันที่: <?php echo formatDate($booking['end_date']); ?>
                        </p>
                    </div>
                    <div class="flex space-x-2">
                        <button onclick="extendBooking(<?php echo $booking['id']; ?>)" 
                                class="bg-blue-100 text-blue-700 px-3 py-1 rounded text-sm hover:bg-blue-200 transition duration-200">
                            ต่ออายุ
                        </button>
                        <button onclick="endMonthlyBooking(<?php echo $booking['id']; ?>)" 
                                class="bg-red-100 text-red-700 px-3 py-1 rounded text-sm hover:bg-red-200 transition duration-200">
                            สิ้นสุด
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Monthly Booking Form Modal -->
<div id="monthlyBookingModal" class="modal">
    <div class="modal-content w-full max-w-3xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 id="monthlyBookingTitle" class="text-xl font-bold text-gray-900">เพิ่มการจองรายเดือน</h3>
            <button onclick="hideMonthlyBookingForm()" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        
        <form id="monthlyBookingForm" onsubmit="saveMonthlyBooking(event)">
            <input type="hidden" id="monthly_booking_id" name="booking_id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Customer Selection -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ลูกค้า</label>
                    <select id="monthly_customer_id" name="customer_id" required 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="">เลือกลูกค้า</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?php echo $customer['id']; ?>">
                                <?php echo htmlspecialchars($customer['name']); ?>
                                <?php if ($customer['phone']): ?>
                                    (<?php echo htmlspecialchars($customer['phone']); ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Room Selection -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ห้องพัก</label>
                    <select id="monthly_room_id" name="room_id" required 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="">เลือกห้องพัก</option>
                        <?php foreach ($rooms as $room): ?>
                            <?php if (!isset($bookings_by_room[$room['id']])): ?>
                                <option value="<?php echo $room['id']; ?>" data-rate="<?php echo $room['monthly_rate']; ?>">
                                    ห้อง <?php echo htmlspecialchars($room['room_number']); ?> 
                                    (อาคาร <?php echo $room['building']; ?> - <?php echo $room['room_type'] === 'single' ? 'เดี่ยว' : 'คู่'; ?>) 
                                    - <?php echo formatCurrency($room['monthly_rate']); ?>/เดือน
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Start Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">วันที่เริ่มเข้าพัก</label>
                    <input type="date" id="monthly_start_date" name="start_date" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- End Date (Optional) -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">วันที่สิ้นสุด (ถ้ามี)</label>
                    <input type="date" id="monthly_end_date" name="end_date"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- Monthly Rate -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ค่าเช่ารายเดือน (บาท)</label>
                    <input type="number" id="monthly_rate" name="monthly_rate" step="0.01" required
                           value="<?php echo DEFAULT_MONTHLY_RATE; ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- Deposit Amount -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ค่ามัดจำ (บาท)</label>
                    <input type="number" id="deposit_amount" name="deposit_amount" step="0.01" required
                           value="<?php echo DEFAULT_DEPOSIT; ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- Electricity Start Reading -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">เลขมิเตอร์ไฟเริ่มต้น</label>
                    <input type="number" id="electricity_start_reading" name="electricity_start_reading" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- Electricity Rate -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ค่าไฟต่อหน่วย (บาท)</label>
                    <input type="number" id="electricity_rate" name="electricity_rate" step="0.01" 
                           value="<?php echo DEFAULT_ELECTRICITY_RATE; ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- Water Rate -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ค่าน้ำเหมาจ่าย (บาท)</label>
                    <input type="number" id="water_rate" name="water_rate" step="0.01" 
                           value="<?php echo DEFAULT_WATER_RATE; ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- Payment Method -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">วิธีการชำระเงิน</label>
                    <select id="monthly_payment_method" name="payment_method" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="cash">เงินสด</option>
                        <option value="transfer">โอนเงิน</option>
                    </select>
                </div>
                
                <!-- Payment Status -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">สถานะการชำระเงิน</label>
                    <select id="monthly_payment_status" name="payment_status" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="deposit">มัดจำ</option>
                        <option value="paid">ชำระแล้ว</option>
                        <option value="pending">รอชำระ</option>
                    </select>
                </div>
            </div>
            
            <!-- Notes -->
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">หมายเหตุ</label>
                <textarea id="monthly_notes" name="notes" rows="3"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                          placeholder="หมายเหตุเพิ่มเติม (ถ้ามี)"></textarea>
            </div>
            
            <!-- Submit Buttons -->
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="hideMonthlyBookingForm()" 
                        class="px-4 py-2 text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 transition duration-200">
                    ยกเลิก
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition duration-200">
                    บันทึก
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Monthly booking functions
function showAddMonthlyBookingForm() {
    document.getElementById('monthlyBookingTitle').textContent = 'เพิ่มการจองรายเดือน';
    document.getElementById('monthlyBookingForm').reset();
    document.getElementById('monthly_booking_id').value = '';
    
    // Set default values
    document.getElementById('monthly_rate').value = '<?php echo DEFAULT_MONTHLY_RATE; ?>';
    document.getElementById('deposit_amount').value = '<?php echo DEFAULT_DEPOSIT; ?>';
    document.getElementById('electricity_rate').value = '<?php echo DEFAULT_ELECTRICITY_RATE; ?>';
    document.getElementById('water_rate').value = '<?php echo DEFAULT_WATER_RATE; ?>';
    document.getElementById('monthly_start_date').value = new Date().toISOString().split('T')[0];
    
    document.getElementById('monthlyBookingModal').classList.add('show');
}

function bookMonthlyRoom(roomId) {
    showAddMonthlyBookingForm();
    document.getElementById('monthly_room_id').value = roomId;
    
    // Update monthly rate based on selected room
    const roomSelect = document.getElementById('monthly_room_id');
    const selectedOption = roomSelect.options[roomSelect.selectedIndex];
    if (selectedOption.dataset.rate) {
        document.getElementById('monthly_rate').value = selectedOption.dataset.rate;
    }
}

function editMonthlyBooking(bookingId) {
    // Load booking data and populate form
    fetch(`get_monthly_booking.php?id=${bookingId}`)
        .then(response => response.json())
        .then(booking => {
            document.getElementById('monthlyBookingTitle').textContent = 'แก้ไขการจองรายเดือน';
            document.getElementById('monthly_booking_id').value = booking.id;
            document.getElementById('monthly_customer_id').value = booking.customer_id;
            document.getElementById('monthly_room_id').value = booking.room_id;
            document.getElementById('monthly_start_date').value = booking.start_date;
            document.getElementById('monthly_end_date').value = booking.end_date || '';
            document.getElementById('monthly_rate').value = booking.monthly_rate;
            document.getElementById('deposit_amount').value = booking.deposit_amount;
            document.getElementById('electricity_start_reading').value = booking.electricity_start_reading;
            document.getElementById('electricity_rate').value = booking.electricity_rate;
            document.getElementById('water_rate').value = booking.water_rate;
            document.getElementById('monthly_payment_method').value = booking.payment_method;
            document.getElementById('monthly_payment_status').value = booking.payment_status;
            document.getElementById('monthly_notes').value = booking.notes || '';
            
            document.getElementById('monthlyBookingModal').classList.add('show');
        })
        .catch(error => {
            RoomManager.showAlert('เกิดข้อผิดพลาดในการโหลดข้อมูล', 'error');
        });
}

function hideMonthlyBookingForm() {
    document.getElementById('monthlyBookingModal').classList.remove('show');
}

function saveMonthlyBooking(event) {
    event.preventDefault();
    
    if (!RoomManager.validateForm('monthlyBookingForm')) {
        return;
    }
    
    const formData = new FormData(document.getElementById('monthlyBookingForm'));
    
    fetch('save_monthly_booking.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            RoomManager.showAlert('บันทึกการจองเรียบร้อย', 'success');
            hideMonthlyBookingForm();
            location.reload();
        } else {
            RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
        }
    })
    .catch(error => {
        RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

function endMonthlyBooking(bookingId) {
    if (confirm('คุณต้องการสิ้นสุดการจองนี้หรือไม่?')) {
        const formData = new FormData();
        formData.append('booking_id', bookingId);
        
        fetch('end_monthly_booking.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                RoomManager.showAlert('สิ้นสุดการจองเรียบร้อย', 'success');
                location.reload();
            } else {
                RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
            }
        })
        .catch(error => {
            RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
        });
    }
}

function extendBooking(bookingId) {
    const newEndDate = prompt('กรุณาระบุวันที่สิ้นสุดใหม่ (YYYY-MM-DD):');
    if (newEndDate) {
        const formData = new FormData();
        formData.append('booking_id', bookingId);
        formData.append('new_end_date', newEndDate);
        
        fetch('extend_monthly_booking.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                RoomManager.showAlert('ต่ออายุการจองเรียบร้อย', 'success');
                location.reload();
            } else {
                RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
            }
        })
        .catch(error => {
            RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
        });
    }
}

// Update monthly rate when room is selected
document.getElementById('monthly_room_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    if (selectedOption.dataset.rate) {
        document.getElementById('monthly_rate').value = selectedOption.dataset.rate;
    }
});
</script>

<?php include '../../../includes/footer.php'; ?>

