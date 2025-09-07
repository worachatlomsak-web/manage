<?php
require_once '../../../config/config.php';
require_once '../../../config/database.php';

requireLogin();

$date = $_GET['date'] ?? date('Y-m-d');

// ดึงข้อมูลห้องพักทั้งหมด
$rooms = $database->fetchAll("SELECT * FROM rooms ORDER BY building, room_number");

// ดึงข้อมูลการจองในวันนี้
$bookings = $database->fetchAll("
    SELECT db.*, r.room_number, r.building, c.name as customer_name, c.phone, c.id_card
    FROM daily_bookings db
    JOIN rooms r ON db.room_id = r.id
    JOIN customers c ON db.customer_id = c.id
    WHERE ? BETWEEN db.check_in_date AND db.check_out_date
    AND db.status != 'cancelled'
    ORDER BY r.building, r.room_number
", [$date]);

// จัดกลุ่มการจองตามห้อง
$bookings_by_room = [];
foreach ($bookings as $booking) {
    $bookings_by_room[$booking['room_id']] = $booking;
}

// ดึงข้อมูลลูกค้า
$customers = $database->fetchAll("SELECT * FROM customers ORDER BY name");
?>

<div class="space-y-6">
    <!-- Quick Actions -->
    <div class="flex justify-between items-center">
        <div class="flex space-x-2">
            <button onclick="showAddBookingForm()" 
                    class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-primary/90 transition duration-200">
                <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                เพิ่มการจอง
            </button>
        </div>
        <div class="text-sm text-gray-600">
            ห้องทั้งหมด: <?php echo count($rooms); ?> | 
            ห้องที่จอง: <?php echo count($bookings); ?> | 
            ห้องว่าง: <?php echo count($rooms) - count($bookings); ?>
        </div>
    </div>
    
    <!-- Room Status Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($rooms as $room): ?>
            <?php 
            $booking = $bookings_by_room[$room['id']] ?? null;
            $is_booked = $booking !== null;
            ?>
            <div class="bg-white border rounded-lg p-4 <?php echo $is_booked ? 'border-yellow-300 bg-yellow-50' : 'border-gray-200'; ?>">
                <div class="flex justify-between items-start mb-3">
                    <div>
                        <h4 class="font-semibold text-gray-900">
                            ห้อง <?php echo htmlspecialchars($room['room_number']); ?>
                        </h4>
                        <p class="text-sm text-gray-600">
                            อาคาร <?php echo $room['building']; ?> - <?php echo $room['room_type'] === 'single' ? 'เดี่ยว' : 'คู่'; ?>
                        </p>
                        <p class="text-sm font-medium text-gray-900">
                            <?php echo formatCurrency($room['daily_rate']); ?>/วัน
                        </p>
                    </div>
                    
                    <!-- Room Status Toggle -->
                    <div class="flex items-center">
                        <label class="toggle-switch">
                            <input type="checkbox" 
                                   <?php echo $room['status'] !== 'closed' ? 'checked' : ''; ?>
                                   onchange="toggleRoomStatus(<?php echo $room['id']; ?>, '<?php echo $date; ?>', this.checked)">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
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
                                <?php echo formatDate($booking['check_in_date']); ?> - <?php echo formatDate($booking['check_out_date']); ?>
                            </span>
                        </div>
                        
                        <div class="flex items-center space-x-2">
                            <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                            <span class="text-sm font-medium text-green-600">
                                <?php echo formatCurrency($booking['total_amount']); ?>
                            </span>
                        </div>
                        
                        <div class="flex space-x-2 mt-3">
                            <button onclick="editBooking(<?php echo $booking['id']; ?>)" 
                                    class="flex-1 bg-blue-100 text-blue-700 px-3 py-1 rounded text-sm hover:bg-blue-200 transition duration-200">
                                แก้ไข
                            </button>
                            <button onclick="cancelBooking(<?php echo $booking['id']; ?>)" 
                                    class="flex-1 bg-red-100 text-red-700 px-3 py-1 rounded text-sm hover:bg-red-200 transition duration-200">
                                ยกเลิก
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Available Room -->
                    <div class="text-center py-4">
                        <?php if ($room['status'] === 'closed'): ?>
                            <p class="text-gray-500 text-sm">ห้องปิดใช้งาน</p>
                        <?php else: ?>
                            <p class="text-green-600 text-sm mb-2">ห้องว่าง</p>
                            <button onclick="bookRoom(<?php echo $room['id']; ?>, '<?php echo $date; ?>')" 
                                    class="bg-green-100 text-green-700 px-3 py-1 rounded text-sm hover:bg-green-200 transition duration-200">
                                จองห้อง
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Add/Edit Booking Form -->
<div id="bookingFormModal" class="modal">
    <div class="modal-content w-full max-w-2xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 id="bookingFormTitle" class="text-xl font-bold text-gray-900">เพิ่มการจอง</h3>
            <button onclick="hideBookingForm()" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        
        <form id="bookingForm" onsubmit="saveBooking(event)">
            <input type="hidden" id="booking_id" name="booking_id">
            <input type="hidden" id="selected_date" name="selected_date" value="<?php echo $date; ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Customer Selection -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ลูกค้า</label>
                    <select id="customer_id" name="customer_id" required 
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
                    <select id="room_id" name="room_id" required 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="">เลือกห้องพัก</option>
                        <?php foreach ($rooms as $room): ?>
                            <option value="<?php echo $room['id']; ?>" data-rate="<?php echo $room['daily_rate']; ?>">
                                ห้อง <?php echo htmlspecialchars($room['room_number']); ?> 
                                (อาคาร <?php echo $room['building']; ?> - <?php echo $room['room_type'] === 'single' ? 'เดี่ยว' : 'คู่'; ?>) 
                                - <?php echo formatCurrency($room['daily_rate']); ?>/วัน
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Check-in Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">วันที่เข้าพัก</label>
                    <input type="date" id="check_in_date" name="check_in_date" required
                           value="<?php echo $date; ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- Check-out Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">วันที่ออก</label>
                    <input type="date" id="check_out_date" name="check_out_date" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- Payment Method -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">วิธีการชำระเงิน</label>
                    <select id="payment_method" name="payment_method" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="cash">เงินสด</option>
                        <option value="transfer">โอนเงิน</option>
                    </select>
                </div>
                
                <!-- Payment Status -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">สถานะการชำระเงิน</label>
                    <select id="payment_status" name="payment_status" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="deposit">มัดจำ</option>
                        <option value="paid">ชำระแล้ว</option>
                        <option value="pending">รอชำระ</option>
                    </select>
                </div>
            </div>
            
            <!-- Total Amount Display -->
            <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                <div class="flex justify-between items-center">
                    <span class="font-medium text-gray-700">จำนวนวัน:</span>
                    <span id="total_days">1</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="font-medium text-gray-700">ราคาต่อวัน:</span>
                    <span id="rate_per_day">0.00 บาท</span>
                </div>
                <div class="flex justify-between items-center text-lg font-bold">
                    <span>ยอดรวม:</span>
                    <span id="total_amount">0.00 บาท</span>
                </div>
            </div>
            
            <!-- Notes -->
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">หมายเหตุ</label>
                <textarea id="notes" name="notes" rows="3"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                          placeholder="หมายเหตุเพิ่มเติม (ถ้ามี)"></textarea>
            </div>
            
            <!-- Submit Buttons -->
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="hideBookingForm()" 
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
// Booking form functions
function showAddBookingForm() {
    document.getElementById('bookingFormTitle').textContent = 'เพิ่มการจอง';
    document.getElementById('bookingForm').reset();
    document.getElementById('booking_id').value = '';
    document.getElementById('selected_date').value = '<?php echo $date; ?>';
    document.getElementById('check_in_date').value = '<?php echo $date; ?>';
    calculateTotal();
    document.getElementById('bookingFormModal').classList.add('show');
}

function bookRoom(roomId, date) {
    showAddBookingForm();
    document.getElementById('room_id').value = roomId;
    document.getElementById('check_in_date').value = date;
    calculateTotal();
}

function editBooking(bookingId) {
    // Load booking data and populate form
    fetch(`get_booking.php?id=${bookingId}`)
        .then(response => response.json())
        .then(booking => {
            document.getElementById('bookingFormTitle').textContent = 'แก้ไขการจอง';
            document.getElementById('booking_id').value = booking.id;
            document.getElementById('customer_id').value = booking.customer_id;
            document.getElementById('room_id').value = booking.room_id;
            document.getElementById('check_in_date').value = booking.check_in_date;
            document.getElementById('check_out_date').value = booking.check_out_date;
            document.getElementById('payment_method').value = booking.payment_method;
            document.getElementById('payment_status').value = booking.payment_status;
            document.getElementById('notes').value = booking.notes || '';
            calculateTotal();
            document.getElementById('bookingFormModal').classList.add('show');
        })
        .catch(error => {
            RoomManager.showAlert('เกิดข้อผิดพลาดในการโหลดข้อมูล', 'error');
        });
}

function hideBookingForm() {
    document.getElementById('bookingFormModal').classList.remove('show');
}

function calculateTotal() {
    const roomSelect = document.getElementById('room_id');
    const checkInDate = document.getElementById('check_in_date').value;
    const checkOutDate = document.getElementById('check_out_date').value;
    
    if (roomSelect.value && checkInDate && checkOutDate) {
        const selectedOption = roomSelect.options[roomSelect.selectedIndex];
        const dailyRate = parseFloat(selectedOption.dataset.rate || 0);
        
        const startDate = new Date(checkInDate);
        const endDate = new Date(checkOutDate);
        const timeDiff = endDate.getTime() - startDate.getTime();
        const daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1; // Include both start and end dates
        
        const totalAmount = dailyRate * daysDiff;
        
        document.getElementById('total_days').textContent = daysDiff;
        document.getElementById('rate_per_day').textContent = RoomManager.formatCurrency(dailyRate);
        document.getElementById('total_amount').textContent = RoomManager.formatCurrency(totalAmount);
    }
}

function saveBooking(event) {
    event.preventDefault();
    
    if (!RoomManager.validateForm('bookingForm')) {
        return;
    }
    
    const formData = new FormData(document.getElementById('bookingForm'));
    
    fetch('save_booking.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            RoomManager.showAlert('บันทึกการจองเรียบร้อย', 'success');
            hideBookingForm();
            // Reload day details
            openDayModal('<?php echo $date; ?>');
        } else {
            RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
        }
    })
    .catch(error => {
        RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

function cancelBooking(bookingId) {
    if (confirm('คุณต้องการยกเลิกการจองนี้หรือไม่?')) {
        const formData = new FormData();
        formData.append('booking_id', bookingId);
        
        fetch('cancel_booking.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                RoomManager.showAlert('ยกเลิกการจองเรียบร้อย', 'success');
                // Reload day details
                openDayModal('<?php echo $date; ?>');
            } else {
                RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
            }
        })
        .catch(error => {
            RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
        });
    }
}

// Event listeners
document.getElementById('room_id').addEventListener('change', calculateTotal);
document.getElementById('check_in_date').addEventListener('change', calculateTotal);
document.getElementById('check_out_date').addEventListener('change', calculateTotal);

// Set default check-out date to next day
document.getElementById('check_in_date').addEventListener('change', function() {
    const checkInDate = new Date(this.value);
    checkInDate.setDate(checkInDate.getDate() + 1);
    document.getElementById('check_out_date').value = checkInDate.toISOString().split('T')[0];
    calculateTotal();
});
</script>

