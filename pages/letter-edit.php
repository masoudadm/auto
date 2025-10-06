<?php
requireLogin();

$auth = Auth::getInstance();
$db = Database::getInstance();
$permission = Permission::getInstance();
$currentUser = $auth->getCurrentUser();

$letterId = getParam('id', 0);
$errors = [];

// دریافت اطلاعات نامه
$letter = $db->fetchOne(
    "SELECT * FROM letters WHERE id = ?",
    [$letterId]
);

if (!$letter) {
    setFlashMessage('error', 'نامه یافت نشد');
    redirect('index.php?page=letters');
}

// بررسی دسترسی ویرایش
$canEdit = false;

if ($letter['creator_id'] == $currentUser['id'] && $letter['status'] === 'draft') {
    // سازنده می‌تواند پیش‌نویس خود را ویرایش کند
    if ($permission->hasPermission($currentUser['id'], 'letter_edit_own')) {
        $canEdit = true;
    }
} elseif ($permission->hasPermission($currentUser['id'], 'letter_edit_all')) {
    // مدیر می‌تواند همه نامه‌ها را ویرایش کند
    $canEdit = true;
}

if (!$canEdit) {
    setFlashMessage('error', 'شما مجاز به ویرایش این نامه نیستید');
    redirect('index.php?page=letter-view&id=' . $letterId);
}

// پردازش فرم ویرایش
if (isPost()) {
    $letterData = [
        'subject' => trim(getParam('subject', '')),
        'body' => trim(getParam('body', '')),
        'priority' => getParam('priority', 'normal'),
        'confidentiality' => getParam('confidentiality', 'normal'),
        'status' => getParam('save_as_draft', 0) ? 'draft' : 'pending'
    ];
    
    // تاریخ
    $date_shamsi = trim(fa2en(getParam('date_shamsi', '')));
    if (!empty($date_shamsi)) {
        $letterData['date_shamsi'] = $date_shamsi;
    }
    
    // واحد سازمانی
    $department_id = getParam('department_id', 0);
    if ($department_id > 0) {
        $letterData['department_id'] = $department_id;
    } else {
        $letterData['department_id'] = null;
    }
    
    // فیلدهای مربوط به نوع نامه
    if ($letter['letter_type'] === 'inbox') {
        $sender_name = trim(getParam('sender_name', ''));
        $sender_org = trim(getParam('sender_organization', ''));
        
        $letterData['sender_name'] = !empty($sender_name) ? $sender_name : null;
        $letterData['sender_organization'] = !empty($sender_org) ? $sender_org : null;
        
    } elseif ($letter['letter_type'] === 'outbox') {
        $receiver_name = trim(getParam('receiver_name', ''));
        $receiver_org = trim(getParam('receiver_organization', ''));
        
        $letterData['receiver_name'] = !empty($receiver_name) ? $receiver_name : null;
        $letterData['receiver_organization'] = !empty($receiver_org) ? $receiver_org : null;
    }
    
    // فیلدهای اختیاری
    $reference_number = trim(getParam('reference_number', ''));
    $letterData['reference_number'] = !empty($reference_number) ? $reference_number : null;
    
    $reference_date = trim(fa2en(getParam('reference_date_shamsi', '')));
    $letterData['reference_date_shamsi'] = !empty($reference_date) ? $reference_date : null;
    
    $deadline = trim(fa2en(getParam('deadline_shamsi', '')));
    $letterData['deadline_shamsi'] = !empty($deadline) ? $deadline : null;
    
    // اعتبارسنجی
    if (empty($letterData['subject'])) {
        $errors[] = 'موضوع نامه الزامی است';
    }
    
    if (empty($letterData['body'])) {
        $errors[] = 'متن نامه الزامی است';
    }
    
    // ذخیره تغییرات
    if (empty($errors)) {
        $db->beginTransaction();
        
        try {
            // اگر از draft به pending تبدیل شد، شماره نامه تولید کن
            if ($letter['status'] === 'draft' && $letterData['status'] !== 'draft' && empty($letter['letter_number'])) {
                $letterData['letter_number'] = generateLetterNumber($letter['letter_type']);
            }
            
            // بروزرسانی نامه
            $result = $db->update('letters', $letterData, 'id = ?', [$letterId]);
            
            if ($result === false) {
                throw new Exception('خطا در بروزرسانی نامه در دیتابیس');
            }
            
            // آپلود فایل‌های جدید
            if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
                $uploadCount = 0;
                
                foreach ($_FILES['attachments']['name'] as $key => $filename) {
                    if ($_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
                        $file = [
                            'name' => $_FILES['attachments']['name'][$key],
                            'type' => $_FILES['attachments']['type'][$key],
                            'tmp_name' => $_FILES['attachments']['tmp_name'][$key],
                            'error' => $_FILES['attachments']['error'][$key],
                            'size' => $_FILES['attachments']['size'][$key]
                        ];
                        
                        $uploadResult = uploadFile($file, LETTERS_UPLOAD_PATH);
                        
                        if ($uploadResult['success']) {
                            $db->insert('letter_attachments', [
                                'letter_id' => $letterId,
                                'filename' => $uploadResult['filename'],
                                'original_name' => $uploadResult['original_name'],
                                'file_size' => $uploadResult['size'],
                                'file_type' => $uploadResult['extension'],
                                'file_path' => $uploadResult['filepath'],
                                'uploaded_by' => $currentUser['id']
                            ]);
                            
                            $uploadCount++;
                        }
                    }
                }
                
                // بروزرسانی تعداد پیوست‌ها
                if ($uploadCount > 0) {
                    $totalAttachments = $db->fetchColumn(
                        "SELECT COUNT(*) FROM letter_attachments WHERE letter_id = ?",
                        [$letterId]
                    );
                    
                    $db->update('letters', [
                        'has_attachments' => 1,
                        'attachment_count' => $totalAttachments
                    ], 'id = ?', [$letterId]);
                }
            }
            
            // ثبت در گردش نامه
            $db->insert('letter_workflow', [
                'letter_id' => $letterId,
                'from_user_id' => $currentUser['id'],
                'action_type' => 'forward',
                'notes' => 'ویرایش نامه',
                'status' => 'done',
                'performed_at' => date('Y-m-d H:i:s')
            ]);
            
            $db->commit();
            
            setFlashMessage('success', 'نامه با موفقیت بروزرسانی شد');
            redirect('index.php?page=letter-view&id=' . $letterId);
            
        } catch (Exception $e) {
            $db->rollback();
            $errors[] = 'خطا در بروزرسانی نامه: ' . $e->getMessage();
            logError('Letter Edit Error: ' . $e->getMessage());
        }
    }
}

// دریافت لیست واحدها
$departments = $db->fetchAll(
    "SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name"
);

// دریافت پیوست‌های موجود
$attachments = $db->fetchAll(
    "SELECT * FROM letter_attachments WHERE letter_id = ? ORDER BY uploaded_at",
    [$letterId]
);
?>

<div class="mb-4">
    <h2>
        <i class="fas fa-edit ms-2"></i>
        ویرایش نامه
        <?php 
        $typeNames = ['inbox' => 'وارده', 'outbox' => 'صادره', 'internal' => 'داخلی'];
        echo $typeNames[$letter['letter_type']];
        ?>
    </h2>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <strong>خطاها:</strong>
    <ul class="mb-0">
        <?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <div class="row">
        <!-- ستون راست -->
        <div class="col-md-8">
            <!-- شماره نامه -->
            <?php if (!empty($letter['letter_number'])): ?>
            <div class="alert alert-info">
                <strong>شماره نامه:</strong> <?php echo htmlspecialchars($letter['letter_number']); ?>
            </div>
            <?php endif; ?>
            
            <!-- موضوع -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">موضوع نامه</h5>
                </div>
                <div class="card-body">
                    <input type="text" class="form-control" name="subject" 
                           placeholder="موضوع نامه را وارد کنید" 
                           value="<?php echo htmlspecialchars($letter['subject']); ?>" required>
                </div>
            </div>
            
            <!-- متن نامه -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">متن نامه</h5>
                </div>
                <div class="card-body">
                    <textarea class="form-control" name="body" rows="15" 
                              placeholder="متن نامه را وارد کنید" required><?php echo htmlspecialchars($letter['body']); ?></textarea>
                </div>
            </div>
            
            <!-- اطلاعات ارسال‌کننده/گیرنده -->
            <?php if ($letter['letter_type'] === 'inbox'): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">اطلاعات ارسال‌کننده</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">نام ارسال‌کننده</label>
                        <input type="text" class="form-control" name="sender_name"
                               value="<?php echo htmlspecialchars($letter['sender_name'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">سازمان ارسال‌کننده</label>
                        <input type="text" class="form-control" name="sender_organization"
                               value="<?php echo htmlspecialchars($letter['sender_organization'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            <?php elseif ($letter['letter_type'] === 'outbox'): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">اطلاعات گیرنده</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">نام گیرنده</label>
                        <input type="text" class="form-control" name="receiver_name"
                               value="<?php echo htmlspecialchars($letter['receiver_name'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">سازمان گیرنده</label>
                        <input type="text" class="form-control" name="receiver_organization"
                               value="<?php echo htmlspecialchars($letter['receiver_organization'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- پیوست‌های موجود -->
            <?php if (!empty($attachments)): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-paperclip ms-2"></i>پیوست‌های موجود
                    </h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach ($attachments as $file): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-file ms-2"></i>
                                <strong><?php echo htmlspecialchars($file['original_name']); ?></strong>
                                <small class="text-muted">(<?php echo formatFileSize($file['file_size']); ?>)</small>
                            </div>
                            <div>
                                <a href="<?php echo SITE_URL . '/download.php?id=' . $file['id']; ?>" 
                                   class="btn btn-sm btn-primary">
                                    <i class="fas fa-download"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-danger" 
                                        onclick="deleteAttachment(<?php echo $file['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- پیوست‌های جدید -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-paperclip ms-2"></i>افزودن پیوست جدید
                    </h5>
                </div>
                <div class="card-body">
                    <input type="file" class="form-control" name="attachments[]" multiple>
                    <small class="text-muted d-block mt-2">
                        حداکثر حجم هر فایل: <?php echo formatFileSize(MAX_FILE_SIZE); ?>
                        <br>
                        فرمت‌های مجاز: <?php echo implode(', ', ALLOWED_EXTENSIONS); ?>
                    </small>
                </div>
            </div>
        </div>
        
        <!-- ستون چپ -->
        <div class="col-md-4">
            <!-- تنظیمات -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">تنظیمات</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">تاریخ نامه</label>
                        <input type="text" class="form-control" name="date_shamsi" 
                               value="<?php echo htmlspecialchars($letter['date_shamsi']); ?>" 
                               placeholder="1403/01/01" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">واحد سازمانی</label>
                        <select class="form-select" name="department_id">
                            <option value="0">انتخاب کنید</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"
                                        <?php echo ($dept['id'] == $letter['department_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">اولویت</label>
                        <select class="form-select" name="priority">
                            <option value="normal" <?php echo ($letter['priority'] === 'normal') ? 'selected' : ''; ?>>عادی</option>
                            <option value="urgent" <?php echo ($letter['priority'] === 'urgent') ? 'selected' : ''; ?>>فوری</option>
                            <option value="very_urgent" <?php echo ($letter['priority'] === 'very_urgent') ? 'selected' : ''; ?>>خیلی فوری</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">سطح محرمانگی</label>
                        <select class="form-select" name="confidentiality">
                            <option value="normal" <?php echo ($letter['confidentiality'] === 'normal') ? 'selected' : ''; ?>>عادی</option>
                            <option value="confidential" <?php echo ($letter['confidentiality'] === 'confidential') ? 'selected' : ''; ?>>محرمانه</option>
                            <option value="secret" <?php echo ($letter['confidentiality'] === 'secret') ? 'selected' : ''; ?>>خیلی محرمانه</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- ارجاع -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">اطلاعات ارجاع</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">شماره ارجاع</label>
                        <input type="text" class="form-control" name="reference_number"
                               value="<?php echo htmlspecialchars($letter['reference_number'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">تاریخ ارجاع</label>
                        <input type="text" class="form-control" name="reference_date_shamsi"
                               placeholder="1403/01/01"
                               value="<?php echo htmlspecialchars($letter['reference_date_shamsi'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">مهلت پاسخ</label>
                        <input type="text" class="form-control" name="deadline_shamsi"
                               placeholder="1403/01/15"
                               value="<?php echo htmlspecialchars($letter['deadline_shamsi'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            
            <!-- دکمه‌های عملیات -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-save ms-2"></i>بروزرسانی نامه
                    </button>
                    
                    <?php if ($letter['status'] === 'draft'): ?>
                    <button type="submit" name="save_as_draft" value="1" class="btn btn-secondary w-100 mb-2">
                        <i class="fas fa-file-alt ms-2"></i>ذخیره پیش‌نویس
                    </button>
                    <?php endif; ?>
                    
                    <a href="index.php?page=letter-view&id=<?php echo $letterId; ?>" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times ms-2"></i>انصراف
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
function deleteAttachment(id) {
    if (confirm('آیا از حذف این پیوست اطمینان دارید؟')) {
        fetch('ajax/delete-attachment.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: id})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('خطا در حذف پیوست');
            }
        });
    }
}
</script>

<style>
.card {
    transition: all 0.3s ease;
}
.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
}
</style>