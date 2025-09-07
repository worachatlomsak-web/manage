<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

requireLogin();

$page_title = 'จัดการเอกสาร';

// ดึงข้อมูลเอกสาร
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(title LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category) {
    $where_conditions[] = "category = ?";
    $params[] = $category;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

$documents = $database->fetchAll("
    SELECT * FROM documents 
    $where_clause
    ORDER BY created_at DESC
", $params);

// สถิติเอกสาร
$total_documents = $database->fetch("SELECT COUNT(*) as count FROM documents")['count'];
$categories_count = $database->fetchAll("
    SELECT category, COUNT(*) as count 
    FROM documents 
    GROUP BY category 
    ORDER BY count DESC
");

include '../../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">จัดการเอกสาร</h2>
                <p class="text-gray-600 mt-1">จัดเก็บและจัดการเอกสารที่จำเป็นสำหรับการดำเนินงาน</p>
            </div>
            
            <button onclick="showUploadForm()" 
                    class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-primary/90 transition duration-200 whitespace-nowrap">
                <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                </svg>
                อัปโหลดเอกสาร
            </button>
        </div>
        
        <!-- Search and Filters -->
        <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ค้นหา</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                       placeholder="ชื่อเอกสาร หรือรายละเอียด">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">หมวดหมู่</label>
                <select name="category" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    <option value="">หมวดหมู่ทั้งหมด</option>
                    <option value="contract" <?php echo $category === 'contract' ? 'selected' : ''; ?>>สัญญา</option>
                    <option value="invoice" <?php echo $category === 'invoice' ? 'selected' : ''; ?>>ใบเสร็จ</option>
                    <option value="report" <?php echo $category === 'report' ? 'selected' : ''; ?>>รายงาน</option>
                    <option value="policy" <?php echo $category === 'policy' ? 'selected' : ''; ?>>นโยบาย</option>
                    <option value="form" <?php echo $category === 'form' ? 'selected' : ''; ?>>แบบฟอร์ม</option>
                    <option value="other" <?php echo $category === 'other' ? 'selected' : ''; ?>>อื่นๆ</option>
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">เอกสารทั้งหมด</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $total_documents; ?></p>
                    </div>
                </div>
            </div>
            
            <?php foreach (array_slice($categories_count, 0, 3) as $cat): ?>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="flex items-center">
                        <div class="p-2 bg-gray-100 rounded-lg">
                            <svg class="w-6 h-6 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">
                                <?php 
                                $category_names = [
                                    'contract' => 'สัญญา',
                                    'invoice' => 'ใบเสร็จ',
                                    'report' => 'รายงาน',
                                    'policy' => 'นโยบาย',
                                    'form' => 'แบบฟอร์ม',
                                    'other' => 'อื่นๆ'
                                ];
                                echo $category_names[$cat['category']] ?? $cat['category'];
                                ?>
                            </p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $cat['count']; ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Documents Grid -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">รายการเอกสาร</h3>
            
            <?php if (empty($documents)): ?>
                <div class="text-center py-8">
                    <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <p class="text-gray-500">ไม่พบเอกสาร</p>
                    <?php if ($search || $category): ?>
                        <p class="text-sm text-gray-400 mt-1">ลองปรับเงื่อนไขการค้นหา หรือ <a href="?" class="text-primary hover:underline">แสดงทั้งหมด</a></p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($documents as $doc): ?>
                        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition duration-200">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex items-center">
                                    <?php
                                    $file_extension = strtolower(pathinfo($doc['file_name'], PATHINFO_EXTENSION));
                                    $icon_class = 'text-gray-600';
                                    $icon_bg = 'bg-gray-100';
                                    
                                    switch ($file_extension) {
                                        case 'pdf':
                                            $icon_class = 'text-red-600';
                                            $icon_bg = 'bg-red-100';
                                            break;
                                        case 'doc':
                                        case 'docx':
                                            $icon_class = 'text-blue-600';
                                            $icon_bg = 'bg-blue-100';
                                            break;
                                        case 'xls':
                                        case 'xlsx':
                                            $icon_class = 'text-green-600';
                                            $icon_bg = 'bg-green-100';
                                            break;
                                    }
                                    ?>
                                    <div class="p-2 <?php echo $icon_bg; ?> rounded-lg mr-3">
                                        <svg class="w-6 h-6 <?php echo $icon_class; ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <h4 class="font-semibold text-gray-900 text-sm"><?php echo htmlspecialchars($doc['title']); ?></h4>
                                        <p class="text-xs text-gray-500"><?php echo strtoupper($file_extension); ?></p>
                                    </div>
                                </div>
                                
                                <?php
                                $category_names = [
                                    'contract' => 'สัญญา',
                                    'invoice' => 'ใบเสร็จ',
                                    'report' => 'รายงาน',
                                    'policy' => 'นโยบาย',
                                    'form' => 'แบบฟอร์ม',
                                    'other' => 'อื่นๆ'
                                ];
                                $category_colors = [
                                    'contract' => 'bg-purple-100 text-purple-800',
                                    'invoice' => 'bg-green-100 text-green-800',
                                    'report' => 'bg-blue-100 text-blue-800',
                                    'policy' => 'bg-yellow-100 text-yellow-800',
                                    'form' => 'bg-pink-100 text-pink-800',
                                    'other' => 'bg-gray-100 text-gray-800'
                                ];
                                ?>
                                <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $category_colors[$doc['category']] ?? 'bg-gray-100 text-gray-800'; ?>">
                                    <?php echo $category_names[$doc['category']] ?? $doc['category']; ?>
                                </span>
                            </div>
                            
                            <?php if ($doc['description']): ?>
                                <p class="text-sm text-gray-600 mb-3"><?php echo htmlspecialchars($doc['description']); ?></p>
                            <?php endif; ?>
                            
                            <div class="text-xs text-gray-500 mb-3">
                                <p>อัปโหลดเมื่อ: <?php echo formatDateTime($doc['created_at']); ?></p>
                                <p>ขนาดไฟล์: <?php echo formatFileSize($doc['file_size']); ?></p>
                            </div>
                            
                            <div class="flex justify-between items-center">
                                <div class="flex space-x-2">
                                    <button onclick="viewDocument(<?php echo $doc['id']; ?>)" 
                                            class="text-blue-600 hover:text-blue-800 text-sm" title="ดู">
                                        ดู
                                    </button>
                                    <button onclick="downloadDocument(<?php echo $doc['id']; ?>)" 
                                            class="text-green-600 hover:text-green-800 text-sm" title="ดาวน์โหลด">
                                        ดาวน์โหลด
                                    </button>
                                    <button onclick="editDocument(<?php echo $doc['id']; ?>)" 
                                            class="text-orange-600 hover:text-orange-800 text-sm" title="แก้ไข">
                                        แก้ไข
                                    </button>
                                </div>
                                
                                <button onclick="deleteDocument(<?php echo $doc['id']; ?>)" 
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

<!-- Upload Document Modal -->
<div id="uploadModal" class="modal">
    <div class="modal-content w-full max-w-2xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 id="uploadModalTitle" class="text-xl font-bold text-gray-900">อัปโหลดเอกสาร</h3>
            <button onclick="hideUploadForm()" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        
        <form id="uploadForm" onsubmit="uploadDocument(event)" enctype="multipart/form-data">
            <input type="hidden" id="document_id" name="document_id">
            
            <div class="space-y-4">
                <!-- File Upload -->
                <div id="fileUploadSection">
                    <label class="block text-sm font-medium text-gray-700 mb-2">ไฟล์เอกสาร *</label>
                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
                        <input type="file" id="document_file" name="document_file" accept=".pdf,.doc,.docx,.xls,.xlsx" 
                               class="hidden" onchange="handleFileSelect(this)">
                        <div id="fileDropArea" onclick="document.getElementById('document_file').click()">
                            <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                            </svg>
                            <p class="text-gray-600">คลิกเพื่อเลือกไฟล์ หรือลากไฟล์มาวางที่นี่</p>
                            <p class="text-sm text-gray-500 mt-1">รองรับไฟล์ PDF, Word, Excel</p>
                        </div>
                        <div id="fileInfo" class="hidden">
                            <p class="text-sm text-gray-600" id="fileName"></p>
                            <p class="text-xs text-gray-500" id="fileSize"></p>
                        </div>
                    </div>
                </div>
                
                <!-- Title -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ชื่อเอกสาร *</label>
                    <input type="text" id="document_title" name="title" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                           placeholder="ชื่อเอกสาร">
                </div>
                
                <!-- Category -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">หมวดหมู่ *</label>
                    <select id="document_category" name="category" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="">เลือกหมวดหมู่</option>
                        <option value="contract">สัญญา</option>
                        <option value="invoice">ใบเสร็จ</option>
                        <option value="report">รายงาน</option>
                        <option value="policy">นโยบาย</option>
                        <option value="form">แบบฟอร์ม</option>
                        <option value="other">อื่นๆ</option>
                    </select>
                </div>
                
                <!-- Description -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">รายละเอียด</label>
                    <textarea id="document_description" name="description" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"
                              placeholder="รายละเอียดเอกสาร (ถ้ามี)"></textarea>
                </div>
            </div>
            
            <!-- Submit Buttons -->
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="hideUploadForm()" 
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
// Document management functions
function showUploadForm() {
    document.getElementById('uploadModalTitle').textContent = 'อัปโหลดเอกสาร';
    document.getElementById('uploadForm').reset();
    document.getElementById('document_id').value = '';
    document.getElementById('fileUploadSection').style.display = 'block';
    document.getElementById('fileInfo').classList.add('hidden');
    document.getElementById('fileDropArea').style.display = 'block';
    document.getElementById('uploadModal').classList.add('show');
}

function hideUploadForm() {
    document.getElementById('uploadModal').classList.remove('show');
}

function handleFileSelect(input) {
    const file = input.files[0];
    if (file) {
        document.getElementById('fileName').textContent = file.name;
        document.getElementById('fileSize').textContent = formatFileSize(file.size);
        document.getElementById('fileDropArea').style.display = 'none';
        document.getElementById('fileInfo').classList.remove('hidden');
        
        // Auto-fill title if empty
        if (!document.getElementById('document_title').value) {
            const nameWithoutExt = file.name.replace(/\.[^/.]+$/, "");
            document.getElementById('document_title').value = nameWithoutExt;
        }
    }
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function uploadDocument(event) {
    event.preventDefault();
    
    if (!RoomManager.validateForm('uploadForm')) {
        return;
    }
    
    const formData = new FormData(document.getElementById('uploadForm'));
    
    fetch('upload_document.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            RoomManager.showAlert('บันทึกเอกสารเรียบร้อย', 'success');
            hideUploadForm();
            location.reload();
        } else {
            RoomManager.showAlert('เกิดข้อผิดพลาด: ' + result.message, 'error');
        }
    })
    .catch(error => {
        RoomManager.showAlert('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

function viewDocument(documentId) {
    window.open(`view_document.php?id=${documentId}`, '_blank');
}

function downloadDocument(documentId) {
    window.open(`download_document.php?id=${documentId}`, '_blank');
}

function editDocument(documentId) {
    // Load document data and populate form
    fetch(`get_document.php?id=${documentId}`)
        .then(response => response.json())
        .then(doc => {
            document.getElementById('uploadModalTitle').textContent = 'แก้ไขเอกสาร';
            document.getElementById('document_id').value = doc.id;
            document.getElementById('document_title').value = doc.title;
            document.getElementById('document_category').value = doc.category;
            document.getElementById('document_description').value = doc.description || '';
            document.getElementById('fileUploadSection').style.display = 'none';
            
            document.getElementById('uploadModal').classList.add('show');
        })
        .catch(error => {
            RoomManager.showAlert('เกิดข้อผิดพลาดในการโหลดข้อมูล', 'error');
        });
}

function deleteDocument(documentId) {
    if (confirm('คุณต้องการลบเอกสารนี้หรือไม่? การดำเนินการนี้ไม่สามารถยกเลิกได้')) {
        const formData = new FormData();
        formData.append('document_id', documentId);
        
        fetch('delete_document.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                RoomManager.showAlert('ลบเอกสารเรียบร้อย', 'success');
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

// Drag and drop functionality
document.addEventListener('DOMContentLoaded', function() {
    const dropArea = document.getElementById('fileDropArea');
    
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, preventDefaults, false);
    });
    
    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    ['dragenter', 'dragover'].forEach(eventName => {
        dropArea.addEventListener(eventName, highlight, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, unhighlight, false);
    });
    
    function highlight(e) {
        dropArea.classList.add('border-primary', 'bg-primary/5');
    }
    
    function unhighlight(e) {
        dropArea.classList.remove('border-primary', 'bg-primary/5');
    }
    
    dropArea.addEventListener('drop', handleDrop, false);
    
    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        
        if (files.length > 0) {
            document.getElementById('document_file').files = files;
            handleFileSelect(document.getElementById('document_file'));
        }
    }
});
</script>

<?php include '../../includes/footer.php'; ?>

