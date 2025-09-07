<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

requireLogin();

$page_title = 'สั่งงานแม่บ้าน';

// ดึงข้อมูลงานแม่บ้าน
$status_filter = $_GET['status'] ?? '';
$room_filter = $_GET['room'] ?? '';
$date_filter = $_GET['date'] ?? date('Y-m-d');

$where_conditions = [];
$params = [];

if ($status_filter) {
    $where_conditions[] = "ht.status = ?";
    $params[] = $status_filter;
}

if ($room_filter) {
    $where_conditions[] = "r.id = ?";
    $params[] = $room_filter;
}

if ($date_filter) {
    $where_conditions[] = "DATE(ht.task_date) = ?";
    $params[] = $date_filter;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

$tasks = $database->fetchAll("
    SELECT ht.*, r.room_number, r.building
    FROM housekeeping_tasks ht
    LEFT JOIN rooms r ON ht.room_id = r.id
    $where_clause
    ORDER BY ht.task_date DESC, ht.created_at DESC
", $params);

// ดึงข้อมูลห้องพัก
$rooms = $database->fetchAll("SELECT id, room_number, building FROM rooms ORDER BY building, room_number");

// ดึงข้อมูลประเภทงาน
$task_types = $database->fetchAll("SELECT * FROM housekeeping_task_types ORDER BY task_name");

// สถิติงานแม่บ้าน
$total_tasks = $database->fetch("SELECT COUNT(*) as count FROM housekeeping_tasks WHERE DATE(task_date) = ?", [$date_filter])['count'];
$completed_tasks = $database->fetch("SELECT COUNT(*) as count FROM housekeeping_tasks WHERE DATE(task_date) = ? AND status = 'completed'", [$date_filter])['count'];
$pending_tasks = $database->fetch("SELECT COUNT(*) as count FROM housekeeping_tasks WHERE DATE(task_date) = ? AND status = 'pending'", [$date_filter])['count'];
$in_progress_tasks = $database->fetch("SELECT COUNT(*) as count FROM housekeeping_tasks WHERE DATE(task_date) = ? AND status = 'in_progress'", [$date_filter])['count'];

include '../../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header with Filters -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">สั่งงานแม่บ้าน</h2>
                <p class="text-gray-600 mt-1">จัดการงานทำความสะอาดและบำรุงรักษาห้องพัก</p>
            </div>
            
            <button onclick="showCreateTaskForm()" 
                    class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-primary/90 transition duration-200 whitespace-nowrap">
                <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                สร้างงานใหม่
            </button>
        </div>
        
        <!-- Filters -->
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">วันที่</label>
                <input type="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ห้อง</label>
                <select name="room" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    <option value="">ห้องทั้งหมด</option>
                    <?php foreach ($rooms as $room): ?>
                        <option value="<?php echo $room['id']; ?>" <?php echo $room_filter == $room['id'] ? 'selected' : ''; ?>>
                            ห้อง <?php echo $room['room_number']; ?> (<?php echo $room['building']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    <option value="">สถานะทั้งหมด</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>รอดำเนินการ</option>
                    <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>กำลังดำเนินการ</option>
                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>เสร็จสิ้น</option>
                </select>
            </div>
            
            <div class="flex items-end gap-2">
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">งานทั้งหมด</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $total_tasks; ?></p>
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
                        <p class="text-sm font-medium text-gray-600">รอดำเนินการ</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $pending_tasks; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-orange-50 p-4 rounded-lg">
                <div class="flex items-center">
                    <div class="p-2 bg-orange-100 rounded-lg">
                        <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">กำลังดำเนินการ</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $in_progress_tasks; ?></p>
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
                        <p class="text-sm font-medium text-gray-600">เสร็จสิ้น</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $completed_tasks; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Task List -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">รายการงานแม่บ้าน</h3>
            
            <?php if (empty($tasks)): ?>
                <div class="text-center py-8">
                    <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                    <p class="text-gray-500">ไม่พบงานแม่บ้าน</p>
                    <?php if ($status_filter || $room_filter || $date_filter !== date('Y-m-d')): ?>
                        <p class="text-sm text-gray-400 mt-1">ลองปรับเงื่อนไขการค้นหา หรือ <a href="?" class="text-primary hover:underline">แสดงวันนี้</a></p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($tasks as $task): ?>
                        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition duration-200">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h4 class="font-semibold text-gray-900">ห้อง <?php echo htmlspecialchars($task['room_number']); ?></h4>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($task['building']); ?></p>
                                </div>
                                
                                <?php
                                $status_classes = [
                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                    'in_progress' => 'bg-orange-100 text-orange-800',
                                    'completed' => 'bg-green-100 text-green-800'
                                ];
                                $status_texts = [
                                    'pending' => 'รอดำเนินการ',
                                    'in_progress' => 'กำลังดำเนินการ',
                                    'completed' => 'เสร็จสิ้น'
                                ];
                                ?>
                                <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $status_classes[$task['status']]; ?>">
                                    <?php echo $status_texts[$task['status']]; ?>
                                </span>
                            </div>
                            
                            <div class="mb-3">
                                <p class="text-sm text-gray-600 mb-1">งานที่ต้องทำ:</p>
                                <p class="text-sm text-gray-900"><?php echo htmlspecialchars($task['tasks'] ?? 'ไม่ระบุ'); ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <p class="text-sm text-gray-600">วันที่กำหนด: <?php echo formatDate($task['task_date']); ?></p>
                                <?php if ($task['completed_at']): ?>
                                    <p class="text-sm text-green-600">เสร็จสิ้นเมื่อ: <?php echo formatDateTime($task['completed_at']); ?></p>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($task['notes']): ?>
                                <div class="mb-3">
                                    <p class="text-sm text-gray-600 mb-1">หมายเหตุ:</p>
                                    <p class="text-sm text-gray-900"><?php echo htmlspecialchars($task['notes']); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="flex justify-end space-x-2">
                                <?php if ($task['status'] === 'pending'): ?>
                                    <button onclick="startTask(<?php echo $task['id']; ?>)" 
                                            class="text-orange-600 hover:text-orange-800 text-sm" title="เริ่มงาน">
                                        เริ่มงาน
                                    </button>
                                <?php elseif ($task['status'] === 'in_progress'): ?>
                                    <button onclick="completeTask(<?php echo $task['id']; ?>)" 
                                            class="text-green-600 hover:text-green-800 text-sm" title="เสร็จสิ้น">
                                        เสร็จสิ้น
                                    </button>
                                <?php endif; ?>
                                
                                <button onclick="editTask(<?php echo $task['id']; ?>)" 
                                        class="text-blue-600 hover:text-blue-800 text-sm" title="แก้ไข">
                                    แก้ไข
                                </button>
                                
                                <?php if ($task['status'] === 'completed'): ?>
                                    <button onclick="printTaskReport(<?php echo $task['id']; ?>)" 
                                            class="text-purple-600 hover:text-purple-800 text-sm" title="พิมพ์รายงาน">
                                        พิมพ์
                                    </button>
                                <?php endif; ?>
                                
                                <button onclick="deleteTask(<?php echo $task['id']; ?>)" 
                                        class="text-red-600 hover:text-red-800 text-sm" title="ลบ">
                                    ลบ
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Create Task Modal -->
<div id="createTaskModal" class="modal">
    <div class="modal-content w-full max-w-2xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 id="taskModalTitle" class="text-xl font-bold text-gray-900">สร้างงานแม่บ้านใหม่</h3>
            <button onclick="hideCreateTaskForm()" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        
        <form id="createTaskForm" onsubmit="saveTask(event)">
            <input type="hidden" id="task_id" name="task_id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Room -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ห้อง *</label>
                    <select id="task_room_id" name="room_id" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="">เลือกห้อง</option>
                        <?php foreach ($rooms as $room): ?>
                            <option value="<?php echo $room['id']; ?>">
                                ห้อง <?php echo $room['room_number']; ?> (<?php echo $room['building']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Scheduled Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">วันที่กำหนด *</label>
                    <input type="date" id="task_date" name="task_date" required
                           value="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
            </div>
            
            <!-- Task Types -->
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">ประเภทงาน *</label>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                    <?php foreach ($task_types as $type): ?>
                        <label class="flex items-center">
                            <input type="checkbox" name="task_type_ids[]" value="<?php echo $type['id']; ?>"
                                   class="rounded border-gray-300 text-primary focus:ring-primary">
                            <span class="ml-2 text-sm text-gray-700"><?php echo htmlspecialchars($type['task_name']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Notes -->
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">หมายเหตุ</label>
                <textarea id="task_notes" name="notes" rows="3"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                          placeholder="หมายเหตุเพิ่มเติม (ถ้ามี)"></textarea>
            </div>
            
            <!-- Submit Buttons -->
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="hideCreateTaskForm()" 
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
// Housekeeping task management functions
function showCreateTaskForm() {
    document.getElementById('taskModalTitle').textContent = 'สร้างงานแม่บ้านใหม่';
    document.getElementById('createTaskForm').reset();
    document.getElementById('task_id').value = '';
    document.getElementById('task_date').value = '<?php echo date('Y-m-d'); ?>';
    document.getElementById('createTaskModal').classList.add('show');
}

function hideCreateTaskForm() {
    document.getElementById('createTaskModal').classList.remove('show');
}

function editTask(taskId) {
    // Load task data and populate form
    fetch(`get_task.php?id=${taskId}`)
        .then(response => response.json())
        .then(task => {
            document.getElementById('taskModalTitle').textContent = 'แก้ไขงานแม่บ้าน';
            document.getElementById('task_id').value = task.id;
            document.getElementById('task_room_id').value = task.room_id;
            document.getElementById('task_date').value = task.task_date;
            document.getElementById('task_notes').value = task.notes || '';
            
            // Check task types
            const taskTypeIds = task.task_type_ids.split(',');
            document.querySelectorAll('input[name="task_type_ids[]"]').forEach(checkbox => {
                checkbox.checked = taskTypeIds.includes(checkbox.value);
            });
            
            document.getElementById('createTaskModal').classList.add('show');
        })
        .catch(error => {
            RoomManager.showAlert('เกิดข้อผิดพลาดในการโหลดข้อมูล', 'error');
        });
}

function saveTask(event) {
    event.preventDefault();
    
    if (!RoomManager.validateForm('createTaskForm')) {
        return;
    }
    
    // Check if at least one task type is selected
    const checkedTypes = document.querySelectorAll('input[name="task_type_ids[]"]:checked');
    if (checkedTypes.length === 0) {
        RoomManager.showAlert('กรุณาเลือกประเภทงานอย่างน้อย 1 รายการ', 'error');
        return;
    }
    
    const formData = new FormData(document.getElementById('createTaskForm'));
    
    fetch('save_task.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            RoomManager.showAlert('บันทึกงานแม่บ้านเรียบร้อย', 'success');
            hideCreateTaskForm();
            location.reload();
        } else {
            RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
        }
    })
    .catch(error => {
        RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

function startTask(taskId) {
    if (confirm('เริ่มดำเนินการงานนี้?')) {
        updateTaskStatus(taskId, 'in_progress');
    }
}

function completeTask(taskId) {
    if (confirm('ยืนยันการเสร็จสิ้นงานนี้?')) {
        updateTaskStatus(taskId, 'completed');
    }
}

function updateTaskStatus(taskId, status) {
    const formData = new FormData();
    formData.append('task_id', taskId);
    formData.append('status', status);
    
    fetch('update_task_status.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            RoomManager.showAlert('อัปเดตสถานะงานเรียบร้อย', 'success');
            location.reload();
        } else {
            RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
        }
    })
    .catch(error => {
        RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

function deleteTask(taskId) {
    if (confirm('คุณต้องการลบงานนี้หรือไม่? การดำเนินการนี้ไม่สามารถยกเลิกได้')) {
        const formData = new FormData();
        formData.append('task_id', taskId);
        
        fetch('delete_task.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                RoomManager.showAlert('ลบงานเรียบร้อย', 'success');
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

function printTaskReport(taskId) {
    window.open(`print_task_report.php?id=${taskId}`, '_blank');
}
</script>

<?php include '../../includes/footer.php'; ?>

