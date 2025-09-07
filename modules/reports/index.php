<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

requireLogin();

$page_title = 'รายงาน';

// ตัวแปรสำหรับฟิลเตอร์
$report_type = $_GET['type'] ?? 'daily';
$date_from = $_GET['date_from'] ?? date('Y-m-d');
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$month = $_GET['month'] ?? date('Y-m');

// ข้อมูลรายงานรายวัน
if ($report_type === 'daily') {
    // รายรับจากการจองรายวัน
    $daily_income = $database->fetch("
        SELECT COALESCE(SUM(total_amount), 0) as total
        FROM invoices 
        WHERE booking_type = 'daily' 
        AND status = 'paid'
        AND DATE(created_at) BETWEEN ? AND ?
    ", [$date_from, $date_to])['total'];
    
    // จำนวนการจองรายวัน
    $daily_bookings = $database->fetch("
        SELECT COUNT(*) as count
        FROM daily_bookings 
        WHERE DATE(check_in_date) BETWEEN ? AND ?
        AND status = 'confirmed'
    ", [$date_from, $date_to])['count'];
    
    // อัตราการเข้าพักรายวัน
    $total_rooms = $database->fetch("SELECT COUNT(*) as count FROM rooms")['count'];
    $occupancy_rate = $total_rooms > 0 ? round(($daily_bookings / $total_rooms) * 100, 2) : 0;
}

// ข้อมูลรายงานรายเดือน
if ($report_type === 'monthly') {
    // รายรับจากการจองรายเดือน
    $monthly_income = $database->fetch("
        SELECT COALESCE(SUM(total_amount), 0) as total
        FROM invoices 
        WHERE booking_type = 'monthly' 
        AND status = 'paid'
        AND DATE_FORMAT(created_at, '%Y-%m') = ?
    ", [$month])['total'];
    
    // จำนวนการจองรายเดือน
    $monthly_bookings = $database->fetch("
        SELECT COUNT(*) as count
        FROM monthly_bookings 
        WHERE DATE_FORMAT(start_date, '%Y-%m') = ?
        AND status = 'active'
    ", [$month])['count'];
    
    // รายจ่าย
    $monthly_expenses = $database->fetch("
        SELECT COALESCE(SUM(amount), 0) as total
        FROM expenses 
        WHERE DATE_FORMAT(expense_date, '%Y-%m') = ?
    ", [$month])['total'];
}

// รายการรายรับ-รายจ่าย
$transactions = [];
if ($report_type === 'daily') {
    // รายรับรายวัน
    $income_transactions = $database->fetchAll("
        SELECT 'รายรับ' as type, 'การจองรายวัน' as description, 
               total_amount as amount, created_at as date
        FROM invoices 
        WHERE booking_type = 'daily' 
        AND status = 'paid'
        AND DATE(created_at) BETWEEN ? AND ?
        ORDER BY created_at DESC
    ", [$date_from, $date_to]);
    
    $transactions = array_merge($transactions, $income_transactions);
} else {
    // รายรับรายเดือน
    $income_transactions = $database->fetchAll("
        SELECT 'รายรับ' as type, 'การจองรายเดือน' as description, 
               total_amount as amount, created_at as date
        FROM invoices 
        WHERE booking_type = 'monthly' 
        AND status = 'paid'
        AND DATE_FORMAT(created_at, '%Y-%m') = ?
        ORDER BY created_at DESC
    ", [$month]);
    
    // รายจ่าย
    $expense_transactions = $database->fetchAll("
        SELECT 'รายจ่าย' as type, description, 
               amount, expense_date as date
        FROM expenses 
        WHERE DATE_FORMAT(expense_date, '%Y-%m') = ?
        ORDER BY expense_date DESC
    ", [$month]);
    
    $transactions = array_merge($transactions, $income_transactions, $expense_transactions);
}

include '../../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header with Report Type Selection -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">รายงาน</h2>
                <p class="text-gray-600 mt-1">รายงานรายรับ-รายจ่าย และสถิติการดำเนินงาน</p>
            </div>
            
            <div class="flex gap-2">
                <button onclick="printReport()" 
                        class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition duration-200">
                    <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                    </svg>
                    พิมพ์รายงาน
                </button>
                <button onclick="showAddExpenseForm()" 
                        class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-primary/90 transition duration-200">
                    <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    เพิ่มรายจ่าย
                </button>
            </div>
        </div>
        
        <!-- Report Type and Date Filters -->
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ประเภทรายงาน</label>
                <select name="type" onchange="this.form.submit()" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    <option value="daily" <?php echo $report_type === 'daily' ? 'selected' : ''; ?>>รายวัน</option>
                    <option value="monthly" <?php echo $report_type === 'monthly' ? 'selected' : ''; ?>>รายเดือน</option>
                </select>
            </div>
            
            <?php if ($report_type === 'daily'): ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">วันที่เริ่มต้น</label>
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">วันที่สิ้นสุด</label>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
            <?php else: ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">เดือน/ปี</label>
                    <input type="month" name="month" value="<?php echo htmlspecialchars($month); ?>" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                <div></div>
            <?php endif; ?>
            
            <div class="flex items-end">
                <button type="submit" 
                        class="w-full bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                    ดูรายงาน
                </button>
            </div>
        </form>
    </div>
    
    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php if ($report_type === 'daily'): ?>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-lg">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">รายรับรายวัน</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($daily_income); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-lg">
                        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">จำนวนการจอง</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $daily_bookings; ?> ครั้ง</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-lg">
                        <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">อัตราการเข้าพัก</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $occupancy_rate; ?>%</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-lg">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">รายรับรายเดือน</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($monthly_income); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-red-100 rounded-lg">
                        <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">รายจ่าย</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($monthly_expenses); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-lg">
                        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">กำไรสุทธิ</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($monthly_income - $monthly_expenses); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Transactions Table -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">รายการรายรับ-รายจ่าย</h3>
            
            <?php if (empty($transactions)): ?>
                <div class="text-center py-8">
                    <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                    </svg>
                    <p class="text-gray-500">ไม่พบรายการ</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">วันที่</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">ประเภท</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700">รายละเอียด</th>
                                <th class="text-right py-3 px-4 font-semibold text-gray-700">จำนวนเงิน</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $transaction): ?>
                                <tr class="border-b border-gray-100 hover:bg-gray-50">
                                    <td class="py-3 px-4 text-gray-900">
                                        <?php echo formatDate($transaction['date']); ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $transaction['type'] === 'รายรับ' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                            <?php echo $transaction['type']; ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-gray-900">
                                        <?php echo htmlspecialchars($transaction['description']); ?>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <span class="font-medium <?php echo $transaction['type'] === 'รายรับ' ? 'text-green-600' : 'text-red-600'; ?>">
                                            <?php echo ($transaction['type'] === 'รายรับ' ? '+' : '-') . formatCurrency($transaction['amount']); ?>
                                        </span>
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

<!-- Add Expense Modal -->
<div id="addExpenseModal" class="modal">
    <div class="modal-content w-full max-w-lg p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-gray-900">เพิ่มรายจ่าย</h3>
            <button onclick="hideAddExpenseForm()" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        
        <form id="addExpenseForm" onsubmit="saveExpense(event)">
            <div class="space-y-4">
                <!-- Description -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">รายละเอียด *</label>
                    <input type="text" id="expense_description" name="description" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                           placeholder="เช่น ค่าไฟฟ้า, ค่าน้ำ, ค่าซ่อมแซม">
                </div>
                
                <!-- Amount -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">จำนวนเงิน *</label>
                    <input type="number" id="expense_amount" name="amount" step="0.01" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                           placeholder="0.00">
                </div>
                
                <!-- Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">วันที่ *</label>
                    <input type="date" id="expense_date" name="expense_date" required
                           value="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <!-- Category -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">หมวดหมู่</label>
                    <select id="expense_category" name="category"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="">เลือกหมวดหมู่</option>
                        <option value="utilities">สาธารณูปโภค</option>
                        <option value="maintenance">ซ่อมแซม</option>
                        <option value="supplies">วัสดุสิ้นเปลือง</option>
                        <option value="marketing">การตลาด</option>
                        <option value="other">อื่นๆ</option>
                    </select>
                </div>
                
                <!-- Notes -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">หมายเหตุ</label>
                    <textarea id="expense_notes" name="notes" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                              placeholder="หมายเหตุเพิ่มเติม (ถ้ามี)"></textarea>
                </div>
            </div>
            
            <!-- Submit Buttons -->
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="hideAddExpenseForm()" 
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
// Report functions
function printReport() {
    const reportType = '<?php echo $report_type; ?>';
    const dateFrom = '<?php echo $date_from; ?>';
    const dateTo = '<?php echo $date_to; ?>';
    const month = '<?php echo $month; ?>';
    
    let url = `print_report.php?type=${reportType}`;
    if (reportType === 'daily') {
        url += `&date_from=${dateFrom}&date_to=${dateTo}`;
    } else {
        url += `&month=${month}`;
    }
    
    window.open(url, '_blank');
}

function showAddExpenseForm() {
    document.getElementById('addExpenseForm').reset();
    document.getElementById('expense_date').value = '<?php echo date('Y-m-d'); ?>';
    document.getElementById('addExpenseModal').classList.add('show');
}

function hideAddExpenseForm() {
    document.getElementById('addExpenseModal').classList.remove('show');
}

function saveExpense(event) {
    event.preventDefault();
    
    if (!RoomManager.validateForm('addExpenseForm')) {
        return;
    }
    
    const formData = new FormData(document.getElementById('addExpenseForm'));
    
    fetch('save_expense.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            RoomManager.showAlert('บันทึกรายจ่ายเรียบร้อย', 'success');
            hideAddExpenseForm();
            location.reload();
        } else {
            RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
        }
    })
    .catch(error => {
        RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}
</script>

<?php include '../../includes/footer.php'; ?>

