<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

requireLogin();

$page_title = 'ตั้งค่าระบบ';

// ดึงการตั้งค่าปัจจุบัน
$settings = [];
$settings_data = $database->fetchAll("SELECT setting_key, setting_value FROM settings");
foreach ($settings_data as $setting) {
    $settings[$setting['setting_key']] = $setting['setting_value'];
}

// ค่าเริ่มต้นหากไม่มีการตั้งค่า
$default_settings = [
    'hotel_name' => 'ระบบจัดการห้องพัก',
    'hotel_address' => '',
    'hotel_phone' => '',
    'hotel_email' => '',
    'tax_id' => '',
    'daily_checkin_time' => '14:00',
    'daily_checkout_time' => '12:00',
    'currency' => 'THB',
    'timezone' => 'Asia/Bangkok',
    'notification_email' => '',
    'notification_sms' => '0',
    'backup_frequency' => 'daily',
    'receipt_template' => 'default',
    'receipt_footer' => 'ขอบคุณที่ใช้บริการ'
];

foreach ($default_settings as $key => $value) {
    if (!isset($settings[$key])) {
        $settings[$key] = $value;
    }
}

// ดึงข้อมูลผู้ใช้
$users = $database->fetchAll("SELECT id, username, full_name, email, role, is_active, created_at FROM users ORDER BY created_at DESC");

include '../../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">ตั้งค่าระบบ</h2>
        <p class="text-gray-600">จัดการการตั้งค่าทั่วไป ผู้ใช้งาน และการแจ้งเตือน</p>
    </div>
    
    <!-- Settings Tabs -->
    <div class="bg-white rounded-lg shadow">
        <div class="border-b border-gray-200">
            <nav class="-mb-px flex space-x-8 px-6" aria-label="Tabs">
                <button onclick="showTab('general')" id="tab-general" 
                        class="tab-button active border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    การตั้งค่าทั่วไป
                </button>
                <button onclick="showTab('users')" id="tab-users" 
                        class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    จัดการผู้ใช้
                </button>
                <button onclick="showTab('receipt')" id="tab-receipt" 
                        class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    ตั้งค่าใบเสร็จ
                </button>
                <button onclick="showTab('notifications')" id="tab-notifications" 
                        class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    การแจ้งเตือน
                </button>
            </nav>
        </div>
        
        <!-- General Settings Tab -->
        <div id="content-general" class="tab-content p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">ข้อมูลทั่วไป</h3>
            
            <form id="generalSettingsForm" onsubmit="saveSettings(event, 'general')">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">ชื่อโรงแรม/ที่พัก</label>
                        <input type="text" name="hotel_name" value="<?php echo htmlspecialchars($settings['hotel_name']); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">เลขประจำตัวผู้เสียภาษี</label>
                        <input type="text" name="tax_id" value="<?php echo htmlspecialchars($settings['tax_id']); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">ที่อยู่</label>
                        <textarea name="hotel_address" rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"><?php echo htmlspecialchars($settings['hotel_address']); ?></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">เบอร์โทรศัพท์</label>
                        <input type="tel" name="hotel_phone" value="<?php echo htmlspecialchars($settings['hotel_phone']); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">อีเมล</label>
                        <input type="email" name="hotel_email" value="<?php echo htmlspecialchars($settings['hotel_email']); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">เวลาเช็คอิน (รายวัน)</label>
                        <input type="time" name="daily_checkin_time" value="<?php echo htmlspecialchars($settings['daily_checkin_time']); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">เวลาเช็คเอาท์ (รายวัน)</label>
                        <input type="time" name="daily_checkout_time" value="<?php echo htmlspecialchars($settings['daily_checkout_time']); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">สกุลเงิน</label>
                        <select name="currency" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                            <option value="THB" <?php echo $settings['currency'] === 'THB' ? 'selected' : ''; ?>>บาท (THB)</option>
                            <option value="USD" <?php echo $settings['currency'] === 'USD' ? 'selected' : ''; ?>>ดอลลาร์ (USD)</option>
                            <option value="EUR" <?php echo $settings['currency'] === 'EUR' ? 'selected' : ''; ?>>ยูโร (EUR)</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">เขตเวลา</label>
                        <select name="timezone" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                            <option value="Asia/Bangkok" <?php echo $settings['timezone'] === 'Asia/Bangkok' ? 'selected' : ''; ?>>เอเชีย/กรุงเทพ</option>
                            <option value="Asia/Singapore" <?php echo $settings['timezone'] === 'Asia/Singapore' ? 'selected' : ''; ?>>เอเชีย/สิงคโปร์</option>
                            <option value="UTC" <?php echo $settings['timezone'] === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                        </select>
                    </div>
                </div>
                
                <div class="flex justify-end mt-6">
                    <button type="submit" 
                            class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-primary/90 transition duration-200">
                        บันทึกการตั้งค่า
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Users Management Tab -->
        <div id="content-users" class="tab-content p-6 hidden">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-900">จัดการผู้ใช้งาน</h3>
                <button onclick="showCreateUserForm()" 
                        class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-primary/90 transition duration-200">
                    <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    เพิ่มผู้ใช้
                </button>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">ชื่อผู้ใช้</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">ชื่อ-นามสกุล</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">อีเมล</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">บทบาท</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">สถานะ</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">วันที่สร้าง</th>
                            <th class="text-center py-3 px-4 font-semibold text-gray-700">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr class="border-b border-gray-100 hover:bg-gray-50">
                                <td class="py-3 px-4 text-gray-900"><?php echo htmlspecialchars($user['username']); ?></td>
                                <td class="py-3 px-4 text-gray-900"><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td class="py-3 px-4 text-gray-900"><?php echo htmlspecialchars($user['email']); ?></td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $user['role'] === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'; ?>">
                                        <?php echo $user['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'พนักงาน'; ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $user['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                        <?php echo $user['is_active'] ? 'ใช้งาน' : 'ปิดใช้งาน'; ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-900"><?php echo formatDate($user['created_at']); ?></td>
                                <td class="py-3 px-4 text-center">
                                    <div class="flex justify-center space-x-2">
                                        <button onclick="editUser(<?php echo $user['id']; ?>)" 
                                                class="text-blue-600 hover:text-blue-800 text-sm">
                                            แก้ไข
                                        </button>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <button onclick="toggleUserStatus(<?php echo $user['id']; ?>, <?php echo $user['is_active'] ? 'false' : 'true'; ?>)" 
                                                    class="text-orange-600 hover:text-orange-800 text-sm">
                                                <?php echo $user['is_active'] ? 'ปิดใช้งาน' : 'เปิดใช้งาน'; ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Receipt Settings Tab -->
        <div id="content-receipt" class="tab-content p-6 hidden">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">ตั้งค่าใบเสร็จ</h3>
            
            <form id="receiptSettingsForm" onsubmit="saveSettings(event, 'receipt')">
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">แม่แบบใบเสร็จ</label>
                        <select name="receipt_template" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                            <option value="default" <?php echo $settings['receipt_template'] === 'default' ? 'selected' : ''; ?>>แม่แบบมาตรฐาน</option>
                            <option value="modern" <?php echo $settings['receipt_template'] === 'modern' ? 'selected' : ''; ?>>แม่แบบทันสมัย</option>
                            <option value="minimal" <?php echo $settings['receipt_template'] === 'minimal' ? 'selected' : ''; ?>>แม่แบบเรียบง่าย</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">ข้อความท้ายใบเสร็จ</label>
                        <textarea name="receipt_footer" rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                                  placeholder="ข้อความที่จะแสดงท้ายใบเสร็จ"><?php echo htmlspecialchars($settings['receipt_footer']); ?></textarea>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-medium text-gray-900 mb-2">ตัวอย่างใบเสร็จ</h4>
                        <div class="bg-white border border-gray-200 rounded p-4 text-sm">
                            <div class="text-center mb-4">
                                <h5 class="font-bold"><?php echo htmlspecialchars($settings['hotel_name']); ?></h5>
                                <p class="text-gray-600"><?php echo htmlspecialchars($settings['hotel_address']); ?></p>
                                <p class="text-gray-600">โทร: <?php echo htmlspecialchars($settings['hotel_phone']); ?></p>
                            </div>
                            <div class="border-t border-b border-gray-200 py-2 my-4">
                                <p><strong>ใบเสร็จรับเงิน</strong></p>
                                <p>เลขที่: INV-2024-001</p>
                                <p>วันที่: <?php echo date('d/m/Y'); ?></p>
                            </div>
                            <div class="mb-4">
                                <p>ลูกค้า: นาย ตัวอย่าง ทดสอบ</p>
                                <p>ห้อง: 201</p>
                                <p>ระยะเวลา: 1 คืน</p>
                            </div>
                            <div class="border-t border-gray-200 pt-2">
                                <div class="flex justify-between">
                                    <span>ยอดรวม:</span>
                                    <span>1,000.00 บาท</span>
                                </div>
                            </div>
                            <div class="text-center mt-4 text-gray-600">
                                <?php echo htmlspecialchars($settings['receipt_footer']); ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end mt-6">
                    <button type="submit" 
                            class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-primary/90 transition duration-200">
                        บันทึกการตั้งค่า
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Notifications Settings Tab -->
        <div id="content-notifications" class="tab-content p-6 hidden">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">การแจ้งเตือน</h3>
            
            <form id="notificationSettingsForm" onsubmit="saveSettings(event, 'notifications')">
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">อีเมลสำหรับการแจ้งเตือน</label>
                        <input type="email" name="notification_email" value="<?php echo htmlspecialchars($settings['notification_email']); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                               placeholder="email@example.com">
                    </div>
                    
                    <div>
                        <label class="flex items-center">
                            <input type="checkbox" name="notification_sms" value="1" <?php echo $settings['notification_sms'] ? 'checked' : ''; ?>
                                   class="rounded border-gray-300 text-primary focus:ring-primary">
                            <span class="ml-2 text-sm text-gray-700">เปิดใช้งานการแจ้งเตือนผ่าน SMS</span>
                        </label>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">ความถี่ในการสำรองข้อมูล</label>
                        <select name="backup_frequency" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                            <option value="daily" <?php echo $settings['backup_frequency'] === 'daily' ? 'selected' : ''; ?>>รายวัน</option>
                            <option value="weekly" <?php echo $settings['backup_frequency'] === 'weekly' ? 'selected' : ''; ?>>รายสัปดาห์</option>
                            <option value="monthly" <?php echo $settings['backup_frequency'] === 'monthly' ? 'selected' : ''; ?>>รายเดือน</option>
                        </select>
                    </div>
                    
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <h4 class="font-medium text-blue-900 mb-2">การแจ้งเตือนที่เปิดใช้งาน</h4>
                        <ul class="text-sm text-blue-800 space-y-1">
                            <li>• การจองใหม่</li>
                            <li>• การยกเลิกการจอง</li>
                            <li>• การชำระเงิน</li>
                            <li>• งานแม่บ้านที่ครบกำหนด</li>
                            <li>• การสำรองข้อมูลอัตโนมัติ</li>
                        </ul>
                    </div>
                </div>
                
                <div class="flex justify-end mt-6">
                    <button type="submit" 
                            class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-primary/90 transition duration-200">
                        บันทึกการตั้งค่า
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Create/Edit User Modal -->
<div id="userModal" class="modal">
    <div class="modal-content w-full max-w-lg p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 id="userModalTitle" class="text-xl font-bold text-gray-900">เพิ่มผู้ใช้ใหม่</h3>
            <button onclick="hideUserForm()" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        
        <form id="userForm" onsubmit="saveUser(event)">
            <input type="hidden" id="user_id" name="user_id">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ชื่อผู้ใช้ *</label>
                    <input type="text" id="user_username" name="username" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ชื่อ-นามสกุล *</label>
                    <input type="text" id="user_full_name" name="full_name" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">อีเมล *</label>
                    <input type="email" id="user_email" name="email" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">บทบาท *</label>
                    <select id="user_role" name="role" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="staff">พนักงาน</option>
                        <option value="admin">ผู้ดูแลระบบ</option>
                    </select>
                </div>
                
                <div id="passwordSection">
                    <label class="block text-sm font-medium text-gray-700 mb-2">รหัสผ่าน *</label>
                    <input type="password" id="user_password" name="password"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    <p class="text-xs text-gray-500 mt-1">รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร</p>
                </div>
            </div>
            
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="hideUserForm()" 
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
// Tab management
function showTab(tabName) {
    // Hide all tab contents
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.add('hidden');
    });
    
    // Remove active class from all tab buttons
    document.querySelectorAll('.tab-button').forEach(button => {
        button.classList.remove('active', 'border-primary', 'text-primary');
        button.classList.add('border-transparent', 'text-gray-500');
    });
    
    // Show selected tab content
    document.getElementById(`content-${tabName}`).classList.remove('hidden');
    
    // Add active class to selected tab button
    const activeButton = document.getElementById(`tab-${tabName}`);
    activeButton.classList.add('active', 'border-primary', 'text-primary');
    activeButton.classList.remove('border-transparent', 'text-gray-500');
}

// Settings management
function saveSettings(event, type) {
    event.preventDefault();
    
    const formId = type + 'SettingsForm';
    if (!RoomManager.validateForm(formId)) {
        return;
    }
    
    const formData = new FormData(document.getElementById(formId));
    formData.append('type', type);
    
    fetch('save_settings.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            RoomManager.showAlert('บันทึกการตั้งค่าเรียบร้อย', 'success');
            if (type === 'receipt') {
                location.reload(); // Reload to update receipt preview
            }
        } else {
            RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
        }
    })
    .catch(error => {
        RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

// User management
function showCreateUserForm() {
    document.getElementById('userModalTitle').textContent = 'เพิ่มผู้ใช้ใหม่';
    document.getElementById('userForm').reset();
    document.getElementById('user_id').value = '';
    document.getElementById('passwordSection').style.display = 'block';
    document.getElementById('user_password').required = true;
    document.getElementById('userModal').classList.add('show');
}

function hideUserForm() {
    document.getElementById('userModal').classList.remove('show');
}

function editUser(userId) {
    fetch(`get_user.php?id=${userId}`)
        .then(response => response.json())
        .then(user => {
            document.getElementById('userModalTitle').textContent = 'แก้ไขผู้ใช้';
            document.getElementById('user_id').value = user.id;
            document.getElementById('user_username').value = user.username;
            document.getElementById('user_full_name').value = user.full_name;
            document.getElementById('user_email').value = user.email;
            document.getElementById('user_role').value = user.role;
            document.getElementById('passwordSection').style.display = 'none';
            document.getElementById('user_password').required = false;
            
            document.getElementById('userModal').classList.add('show');
        })
        .catch(error => {
            RoomManager.showAlert('เกิดข้อผิดพลาดในการโหลดข้อมูล', 'error');
        });
}

function saveUser(event) {
    event.preventDefault();
    
    if (!RoomManager.validateForm('userForm')) {
        return;
    }
    
    const formData = new FormData(document.getElementById('userForm'));
    
    fetch('save_user.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            RoomManager.showAlert('บันทึกข้อมูลผู้ใช้เรียบร้อย', 'success');
            hideUserForm();
            location.reload();
        } else {
            RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
        }
    })
    .catch(error => {
        RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

function toggleUserStatus(userId, newStatus) {
    const action = newStatus === 'true' ? 'เปิดใช้งาน' : 'ปิดใช้งาน';
    
    if (confirm(`คุณต้องการ${action}ผู้ใช้นี้หรือไม่?`)) {
        const formData = new FormData();
        formData.append('user_id', userId);
        formData.append('is_active', newStatus);
        
        fetch('toggle_user_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                RoomManager.showAlert(`${action}ผู้ใช้เรียบร้อย`, 'success');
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

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    showTab('general');
});
</script>

<?php include '../../includes/footer.php'; ?>

