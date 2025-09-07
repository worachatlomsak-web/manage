<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

requireLogin();

$page_title = 'จัดการลูกค้า';

// ดึงข้อมูลลูกค้าทั้งหมด
$search = $_GET['search'] ?? '';
$where_clause = '';
$params = [];

if ($search) {
    $where_clause = "WHERE name LIKE ? OR phone LIKE ? OR id_card LIKE ? OR email LIKE ?";
    $search_term = "%$search%";
    $params = [$search_term, $search_term, $search_term, $search_term];
}

$customers = $database->fetchAll("
    SELECT * FROM customers 
    $where_clause
    ORDER BY name ASC
", $params);

// สถิติลูกค้า
$total_customers = $database->fetch("SELECT COUNT(*) as count FROM customers")['count'];
$active_bookings = $database->fetch("
    SELECT COUNT(DISTINCT customer_id) as count 
    FROM (
        SELECT customer_id FROM daily_bookings WHERE status = 'confirmed'
        UNION
        SELECT customer_id FROM monthly_bookings WHERE status = 'active'
    ) as active_customers
")['count'];

include '../../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header with Search and Add Button -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">จัดการลูกค้า</h2>
                <p class="text-gray-600 mt-1">จัดการข้อมูลลูกค้าและประวัติการจอง</p>
            </div>
            
            <div class="flex flex-col md:flex-row gap-3 w-full md:w-auto">
                <!-- Search Form -->
                <form method="GET" class="flex gap-2">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="ค้นหาลูกค้า..." 
                           class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    <button type="submit" 
                            class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </button>
                </form>
                
                <button onclick="showAddCustomerForm()" 
                        class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-primary/90 transition duration-200 whitespace-nowrap">
                    <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    เพิ่มลูกค้าใหม่
                </button>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
            <div class="bg-blue-50 p-4 rounded-lg">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 rounded-lg">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">ลูกค้าทั้งหมด</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $total_customers; ?></p>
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
                        <p class="text-sm font-medium text-gray-600">ลูกค้าที่มีการจอง</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $active_bookings; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Customer List -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">รายชื่อลูกค้า</h3>
            
            <?php if (empty($customers)): ?>
                <div class="text-center py-8">
                    <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <p class="text-gray-500">ไม่พบข้อมูลลูกค้า</p>
                    <?php if ($search): ?>
                        <p class="text-sm text-gray-400 mt-1">ลองค้นหาด้วยคำอื่น หรือ <a href="?" class="text-primary hover:underline">แสดงทั้งหมด</a></p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">ชื่อ-นามสกุล</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">เบอร์โทร</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">บัตรประชาชน</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">อีเมล</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">วันที่เพิ่ม</th>
                                <th class="text-center py-3 px-4 font-semibold text-gray-700">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer): ?>
                                <tr class="border-b border-gray-100 hover:bg-gray-50">
                                    <td class="py-3 px-4">
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 bg-primary/10 rounded-full flex items-center justify-center mr-3">
                                                <span class="text-primary font-semibold text-sm">
                                                    <?php echo strtoupper(substr($customer['name'], 0, 1)); ?>
                                                </span>
                                            </div>
                                            <div>
                                                <p class="font-medium text-gray-900"><?php echo htmlspecialchars($customer['name']); ?></p>
                                                <?php if ($customer['address']): ?>
                                                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars(substr($customer['address'], 0, 50)); ?>...</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-gray-900">
                                        <?php echo htmlspecialchars($customer['phone']); ?>
                                    </td>
                                    <td class="py-3 px-4 text-gray-900">
                                        <?php echo htmlspecialchars($customer['id_card']); ?>
                                    </td>
                                    <td class="py-3 px-4 text-gray-900">
                                        <?php echo htmlspecialchars($customer['email'] ?: '-'); ?>
                                    </td>
                                    <td class="py-3 px-4 text-gray-600">
                                        <?php echo formatDate($customer['created_at']); ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex justify-center space-x-2">
                                            <button onclick="viewCustomer(<?php echo $customer['id']; ?>)" 
                                                    class="text-blue-600 hover:text-blue-800 p-1" title="ดูรายละเอียด">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </button>
                                            <button onclick="editCustomer(<?php echo $customer['id']; ?>)" 
                                                    class="text-green-600 hover:text-green-800 p-1" title="แก้ไข">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </button>
                                            <button onclick="deleteCustomer(<?php echo $customer['id']; ?>)" 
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

<!-- Customer Form Modal -->
<div id="customerModal" class="modal">
    <div class="modal-content w-full max-w-2xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 id="customerModalTitle" class="text-xl font-bold text-gray-900">เพิ่มลูกค้าใหม่</h3>
            <button onclick="hideCustomerForm()" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        
        <form id="customerForm" onsubmit="saveCustomer(event)">
            <input type="hidden" id="customer_id" name="customer_id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Name -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">ชื่อ-นามสกุล *</label>
                    <input type="text" id="customer_name" name="name" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- Phone -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">เบอร์โทร *</label>
                    <input type="tel" id="customer_phone" name="phone" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- ID Card -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">หมายเลขบัตรประชาชน *</label>
                    <input type="text" id="customer_id_card" name="id_card" required maxlength="13"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- Email -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">อีเมล</label>
                    <input type="email" id="customer_email" name="email"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- Emergency Contact -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">เบอร์ติดต่อฉุกเฉิน</label>
                    <input type="tel" id="customer_emergency_contact" name="emergency_contact"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
            </div>
            
            <!-- Address -->
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">ที่อยู่</label>
                <textarea id="customer_address" name="address" rows="3"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                          placeholder="ที่อยู่ปัจจุบัน"></textarea>
            </div>
            
            <!-- Notes -->
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">หมายเหตุ</label>
                <textarea id="customer_notes" name="notes" rows="2"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                          placeholder="หมายเหตุเพิ่มเติม (ถ้ามี)"></textarea>
            </div>
            
            <!-- Submit Buttons -->
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="hideCustomerForm()" 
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

<!-- Customer Detail Modal -->
<div id="customerDetailModal" class="modal">
    <div class="modal-content w-full max-w-4xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 id="customerDetailTitle" class="text-xl font-bold text-gray-900">รายละเอียดลูกค้า</h3>
            <button onclick="hideCustomerDetail()" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        
        <div id="customerDetailContent">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<script>
// Customer management functions
function showAddCustomerForm() {
    document.getElementById('customerModalTitle').textContent = 'เพิ่มลูกค้าใหม่';
    document.getElementById('customerForm').reset();
    document.getElementById('customer_id').value = '';
    document.getElementById('customerModal').classList.add('show');
}

function editCustomer(customerId) {
    // Load customer data and populate form
    fetch(`get_customer.php?id=${customerId}`)
        .then(response => response.json())
        .then(customer => {
            document.getElementById('customerModalTitle').textContent = 'แก้ไขข้อมูลลูกค้า';
            document.getElementById('customer_id').value = customer.id;
            document.getElementById('customer_name').value = customer.name;
            document.getElementById('customer_phone').value = customer.phone;
            document.getElementById('customer_id_card').value = customer.id_card;
            document.getElementById('customer_email').value = customer.email || '';
            document.getElementById('customer_emergency_contact').value = customer.emergency_contact || '';
            document.getElementById('customer_address').value = customer.address || '';
            document.getElementById('customer_notes').value = customer.notes || '';
            
            document.getElementById('customerModal').classList.add('show');
        })
        .catch(error => {
            RoomManager.showAlert('เกิดข้อผิดพลาดในการโหลดข้อมูล', 'error');
        });
}

function viewCustomer(customerId) {
    const modal = document.getElementById('customerDetailModal');
    const content = document.getElementById('customerDetailContent');
    
    content.innerHTML = '<div class="spinner mx-auto"></div>';
    modal.classList.add('show');
    
    // Load customer details via AJAX
    fetch(`customer_detail.php?id=${customerId}`)
        .then(response => response.text())
        .then(html => {
            content.innerHTML = html;
        })
        .catch(error => {
            content.innerHTML = '<p class="text-red-500">เกิดข้อผิดพลาดในการโหลดข้อมูล</p>';
        });
}

function hideCustomerForm() {
    document.getElementById('customerModal').classList.remove('show');
}

function hideCustomerDetail() {
    document.getElementById('customerDetailModal').classList.remove('show');
}

function saveCustomer(event) {
    event.preventDefault();
    
    if (!RoomManager.validateForm('customerForm')) {
        return;
    }
    
    const formData = new FormData(document.getElementById('customerForm'));
    
    fetch('save_customer.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            RoomManager.showAlert('บันทึกข้อมูลลูกค้าเรียบร้อย', 'success');
            hideCustomerForm();
            location.reload();
        } else {
            RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
        }
    })
    .catch(error => {
        RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

function deleteCustomer(customerId) {
    if (confirm('คุณต้องการลบข้อมูลลูกค้านี้หรือไม่? การดำเนินการนี้ไม่สามารถยกเลิกได้')) {
        const formData = new FormData();
        formData.append('customer_id', customerId);
        
        fetch('delete_customer.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                RoomManager.showAlert('ลบข้อมูลลูกค้าเรียบร้อย', 'success');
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

// Format ID card input
document.getElementById('customer_id_card').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    if (value.length > 13) {
        value = value.substring(0, 13);
    }
    e.target.value = value;
});
</script>

<?php include '../../includes/footer.php'; ?>

