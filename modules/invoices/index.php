<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

requireLogin();

$page_title = 'จัดการใบเสร็จ';

// ดึงข้อมูลใบเสร็จทั้งหมด
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(i.invoice_number LIKE ? OR c.name LIKE ? OR r.room_number LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if ($status_filter) {
    $where_conditions[] = "i.status = ?";
    $params[] = $status_filter;
}

if ($date_from) {
    $where_conditions[] = "DATE(i.created_at) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where_conditions[] = "DATE(i.created_at) <= ?";
    $params[] = $date_to;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

$invoices = $database->fetchAll("
    SELECT i.*, c.name as customer_name, r.room_number,
           CASE 
               WHEN i.booking_type = 'daily' THEN 'รายวัน'
               WHEN i.booking_type = 'monthly' THEN 'รายเดือน'
               ELSE 'อื่นๆ'
           END as booking_type_text
    FROM invoices i
    LEFT JOIN customers c ON i.customer_id = c.id
    LEFT JOIN rooms r ON i.room_id = r.id
    $where_clause
    ORDER BY i.created_at DESC
", $params);

// สถิติใบเสร็จ
$total_invoices = $database->fetch("SELECT COUNT(*) as count FROM invoices")['count'];
$paid_invoices = $database->fetch("SELECT COUNT(*) as count FROM invoices WHERE status = 'paid'")['count'];
$pending_invoices = $database->fetch("SELECT COUNT(*) as count FROM invoices WHERE status = 'pending'")['count'];
$total_amount = $database->fetch("SELECT SUM(total_amount) as total FROM invoices WHERE status = 'paid'")['total'] ?? 0;

include '../../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header with Filters -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">จัดการใบเสร็จ</h2>
                <p class="text-gray-600 mt-1">จัดการใบเสร็จและการชำระเงิน</p>
            </div>
            
            <button onclick="showCreateInvoiceForm()" 
                    class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-primary/90 transition duration-200 whitespace-nowrap">
                <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                สร้างใบเสร็จใหม่
            </button>
        </div>
        
        <!-- Filters -->
        <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
            <div>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="ค้นหาใบเสร็จ..." 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
            </div>
            
            <div>
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    <option value="">สถานะทั้งหมด</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>รอชำระ</option>
                    <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>ชำระแล้ว</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>ยกเลิก</option>
                </select>
            </div>
            
            <div>
                <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
            </div>
            
            <div>
                <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
            </div>
            
            <div class="flex gap-2">
                <button type="submit" 
                        class="flex-1 bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                    ค้นหา
                </button>
                <a href="?" 
                   class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                    รีเซ็ต
                </a>
            </div>
        </form>
        
        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-blue-50 p-4 rounded-lg">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 rounded-lg">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">ใบเสร็จทั้งหมด</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $total_invoices; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-green-50 p-4 rounded-lg">
                <div class="flex items-center">
                    <div class="p-2 bg-green-100 rounded-lg">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">ชำระแล้ว</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $paid_invoices; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-yellow-50 p-4 rounded-lg">
                <div class="flex items-center">
                    <div class="p-2 bg-yellow-100 rounded-lg">
                        <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">รอชำระ</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $pending_invoices; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-purple-50 p-4 rounded-lg">
                <div class="flex items-center">
                    <div class="p-2 bg-purple-100 rounded-lg">
                        <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">ยอดรวม</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($total_amount); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Invoice List -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">รายการใบเสร็จ</h3>
            
            <?php if (empty($invoices)): ?>
                <div class="text-center py-8">
                    <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <p class="text-gray-500">ไม่พบใบเสร็จ</p>
                    <?php if ($search || $status_filter || $date_from || $date_to): ?>
                        <p class="text-sm text-gray-400 mt-1">ลองปรับเงื่อนไขการค้นหา หรือ <a href="?" class="text-primary hover:underline">แสดงทั้งหมด</a></p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">เลขที่ใบเสร็จ</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">ลูกค้า</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">ห้อง</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">ประเภท</th>
                                <th class="text-right py-3 px-4 font-semibold text-gray-700">จำนวนเงิน</th>
                                <th class="text-center py-3 px-4 font-semibold text-gray-700">สถานะ</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">วันที่</th>
                                <th class="text-center py-3 px-4 font-semibold text-gray-700">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoices as $invoice): ?>
                                <tr class="border-b border-gray-100 hover:bg-gray-50">
                                    <td class="py-3 px-4">
                                        <span class="font-medium text-gray-900"><?php echo htmlspecialchars($invoice['invoice_number']); ?></span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="text-gray-900"><?php echo htmlspecialchars($invoice['customer_name']); ?></span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="text-gray-900"><?php echo htmlspecialchars($invoice['room_number']); ?></span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="text-gray-600"><?php echo $invoice['booking_type_text']; ?></span>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <span class="font-medium text-gray-900"><?php echo formatCurrency($invoice['total_amount']); ?></span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <?php
                                        $status_classes = [
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            'paid' => 'bg-green-100 text-green-800',
                                            'cancelled' => 'bg-red-100 text-red-800'
                                        ];
                                        $status_texts = [
                                            'pending' => 'รอชำระ',
                                            'paid' => 'ชำระแล้ว',
                                            'cancelled' => 'ยกเลิก'
                                        ];
                                        ?>
                                        <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $status_classes[$invoice['status']]; ?>">
                                            <?php echo $status_texts[$invoice['status']]; ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-gray-600">
                                        <?php echo formatDate($invoice['created_at']); ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex justify-center space-x-2">
                                            <button onclick="viewInvoice(<?php echo $invoice['id']; ?>)" 
                                                    class="text-blue-600 hover:text-blue-800 p-1" title="ดูใบเสร็จ">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </button>
                                            <button onclick="printInvoice(<?php echo $invoice['id']; ?>)" 
                                                    class="text-green-600 hover:text-green-800 p-1" title="พิมพ์">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                                </svg>
                                            </button>
                                            <?php if ($invoice['status'] === 'pending'): ?>
                                                <button onclick="markAsPaid(<?php echo $invoice['id']; ?>)" 
                                                        class="text-purple-600 hover:text-purple-800 p-1" title="ทำเครื่องหมายว่าชำระแล้ว">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                </button>
                                            <?php endif; ?>
                                            <button onclick="deleteInvoice(<?php echo $invoice['id']; ?>)" 
                                                    class="text-red-600 hover:text-red-800 p-1" title="ลบ">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Create Invoice Modal -->
<div id="createInvoiceModal" class="modal">
    <div class="modal-content w-full max-w-3xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-gray-900">สร้างใบเสร็จใหม่</h3>
            <button onclick="hideCreateInvoiceForm()" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        
        <form id="createInvoiceForm" onsubmit="saveInvoice(event)">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Booking Type -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ประเภทการจอง</label>
                    <select id="booking_type" name="booking_type" required onchange="loadBookings()"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="">เลือกประเภทการจอง</option>
                        <option value="daily">รายวัน</option>
                        <option value="monthly">รายเดือน</option>
                    </select>
                </div>
                
                <!-- Booking Selection -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">การจอง</label>
                    <select id="booking_id" name="booking_id" required onchange="loadBookingDetails()"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="">เลือกการจอง</option>
                    </select>
                </div>
            </div>
            
            <!-- Booking Details (will be populated) -->
            <div id="bookingDetails" class="mt-4 p-4 bg-gray-50 rounded-lg" style="display: none;">
                <!-- Details will be loaded here -->
            </div>
            
            <!-- Invoice Items -->
            <div class="mt-6">
                <h4 class="text-lg font-semibold text-gray-900 mb-4">รายการค่าใช้จ่าย</h4>
                <div id="invoiceItems">
                    <!-- Items will be added here -->
                </div>
                <button type="button" onclick="addInvoiceItem()" 
                        class="mt-2 text-primary hover:text-primary/80 text-sm">
                    + เพิ่มรายการ
                </button>
            </div>
            
            <!-- Total -->
            <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                <div class="flex justify-between items-center text-lg font-bold">
                    <span>ยอดรวมทั้งสิ้น:</span>
                    <span id="totalAmount">0.00 บาท</span>
                </div>
            </div>
            
            <!-- Submit Buttons -->
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="hideCreateInvoiceForm()" 
                        class="px-4 py-2 text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 transition duration-200">
                    ยกเลิก
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition duration-200">
                    สร้างใบเสร็จ
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Invoice management functions
function showCreateInvoiceForm() {
    document.getElementById('createInvoiceForm').reset();
    document.getElementById('bookingDetails').style.display = 'none';
    document.getElementById('invoiceItems').innerHTML = '';
    document.getElementById('totalAmount').textContent = '0.00 บาท';
    document.getElementById('createInvoiceModal').classList.add('show');
}

function hideCreateInvoiceForm() {
    document.getElementById('createInvoiceModal').classList.remove('show');
}

function loadBookings() {
    const bookingType = document.getElementById('booking_type').value;
    const bookingSelect = document.getElementById('booking_id');
    
    bookingSelect.innerHTML = '<option value="">เลือกการจอง</option>';
    
    if (!bookingType) return;
    
    fetch(`get_bookings.php?type=${bookingType}`)
        .then(response => response.json())
        .then(bookings => {
            bookings.forEach(booking => {
                const option = document.createElement('option');
                option.value = booking.id;
                option.textContent = `${booking.customer_name} - ห้อง ${booking.room_number}`;
                bookingSelect.appendChild(option);
            });
        })
        .catch(error => {
            RoomManager.showAlert('เกิดข้อผิดพลาดในการโหลดข้อมูลการจอง', 'error');
        });
}

function loadBookingDetails() {
    const bookingType = document.getElementById('booking_type').value;
    const bookingId = document.getElementById('booking_id').value;
    
    if (!bookingType || !bookingId) return;
    
    fetch(`get_booking_details.php?type=${bookingType}&id=${bookingId}`)
        .then(response => response.json())
        .then(booking => {
            const detailsDiv = document.getElementById('bookingDetails');
            detailsDiv.innerHTML = `
                <h5 class="font-semibold mb-2">รายละเอียดการจอง</h5>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div><strong>ลูกค้า:</strong> ${booking.customer_name}</div>
                    <div><strong>ห้อง:</strong> ${booking.room_number}</div>
                    <div><strong>วันที่เข้าพัก:</strong> ${booking.check_in_date || booking.start_date}</div>
                    <div><strong>วันที่ออก:</strong> ${booking.check_out_date || booking.end_date || 'ไม่ระบุ'}</div>
                </div>
            `;
            detailsDiv.style.display = 'block';
            
            // Add default items based on booking type
            addDefaultInvoiceItems(booking, bookingType);
        })
        .catch(error => {
            RoomManager.showAlert('เกิดข้อผิดพลาดในการโหลดรายละเอียดการจอง', 'error');
        });
}

function addDefaultInvoiceItems(booking, bookingType) {
    const itemsDiv = document.getElementById('invoiceItems');
    itemsDiv.innerHTML = '';
    
    if (bookingType === 'daily') {
        addInvoiceItem('ค่าห้องพัก', booking.total_amount || 0);
    } else if (bookingType === 'monthly') {
        addInvoiceItem('ค่าเช่าห้อง', booking.monthly_rate || 0);
        if (booking.electricity_usage > 0) {
            addInvoiceItem('ค่าไฟฟ้า', booking.electricity_usage * booking.electricity_rate);
        }
        if (booking.water_rate > 0) {
            addInvoiceItem('ค่าน้ำ', booking.water_rate);
        }
    }
    
    calculateTotal();
}

function addInvoiceItem(description = '', amount = 0) {
    const itemsDiv = document.getElementById('invoiceItems');
    const itemIndex = itemsDiv.children.length;
    
    const itemDiv = document.createElement('div');
    itemDiv.className = 'flex gap-4 mb-2';
    itemDiv.innerHTML = `
        <input type="text" name="items[${itemIndex}][description]" value="${description}" 
               placeholder="รายการ" required
               class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
        <input type="number" name="items[${itemIndex}][amount]" value="${amount}" 
               placeholder="จำนวนเงิน" step="0.01" required onchange="calculateTotal()"
               class="w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
        <button type="button" onclick="removeInvoiceItem(this)" 
                class="text-red-600 hover:text-red-800 p-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
            </svg>
        </button>
    `;
    
    itemsDiv.appendChild(itemDiv);
    calculateTotal();
}

function removeInvoiceItem(button) {
    button.parentElement.remove();
    calculateTotal();
}

function calculateTotal() {
    const amountInputs = document.querySelectorAll('input[name*="[amount]"]');
    let total = 0;
    
    amountInputs.forEach(input => {
        total += parseFloat(input.value) || 0;
    });
    
    document.getElementById('totalAmount').textContent = RoomManager.formatCurrency(total);
}

function saveInvoice(event) {
    event.preventDefault();
    
    if (!RoomManager.validateForm('createInvoiceForm')) {
        return;
    }
    
    const formData = new FormData(document.getElementById('createInvoiceForm'));
    
    fetch('save_invoice.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            RoomManager.showAlert('สร้างใบเสร็จเรียบร้อย', 'success');
            hideCreateInvoiceForm();
            location.reload();
        } else {
            RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
        }
    })
    .catch(error => {
        RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

function viewInvoice(invoiceId) {
    window.open(`view_invoice.php?id=${invoiceId}`, '_blank');
}

function printInvoice(invoiceId) {
    window.open(`print_invoice.php?id=${invoiceId}`, '_blank');
}

function markAsPaid(invoiceId) {
    if (confirm('ยืนยันการชำระเงินสำหรับใบเสร็จนี้?')) {
        const formData = new FormData();
        formData.append('invoice_id', invoiceId);
        
        fetch('mark_as_paid.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                RoomManager.showAlert('อัปเดตสถานะการชำระเงินเรียบร้อย', 'success');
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

function deleteInvoice(invoiceId) {
    if (confirm('คุณต้องการลบใบเสร็จนี้หรือไม่? การดำเนินการนี้ไม่สามารถยกเลิกได้')) {
        const formData = new FormData();
        formData.append('invoice_id', invoiceId);
        
        fetch('delete_invoice.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                RoomManager.showAlert('ลบใบเสร็จเรียบร้อย', 'success');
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
</script>

<?php include '../../includes/footer.php'; ?>

