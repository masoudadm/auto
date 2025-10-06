<?php
requireLogin();
requirePermission('letter_create');

$auth = Auth::getInstance();
$db = Database::getInstance();
$permission = Permission::getInstance();
$delegation = Delegation::getInstance();
$currentUser = $auth->getCurrentUser();

$type = getParam('type', 'outbox');
$errors = [];
$uploadedFiles = [];

// پردازش فرم
if (isPost()) {
    $letterData = [
        'letter_type' => getParam('letter_type', $type),
        'subject' => getParam('subject', ''),
        'body' => getParam('body', ''),
        'priority' => getParam('priority', 'normal'),
        'confidentiality' => getParam('confidentiality', 'normal'),
        'creator_id' => $currentUser['id'],
        'status' => getParam('save_as_draft', 0) ? 'draft' : 'pending'
    ];

    // تاریخ (الزامی)
    $date_shamsi = fa2en(getParam('date_shamsi', ''));
    if (empty($date_shamsi)) {
        $date_shamsi = PersianDate::now('Y/m/d');
    }
    $letterData['date_shamsi'] = $date_shamsi;

    // واحد سازمانی
    $department_id = getParam('department_id', 0);
    if ($department_id > 0) {
        $letterData['department_id'] = $department_id;
    } elseif ($currentUser['department_id']) {
        $letterData['department_id'] = $currentUser['department_id'];
    }

    // فیلدهای اختیاری
    $reference_number = getParam('reference_number', '');
    if (!empty($reference_number)) {
        $letterData['reference_number'] = $reference_number;
    }

    $reference_date = fa2en(getParam('reference_date_shamsi', ''));
    if (!empty($reference_date)) {
        $letterData['reference_date_shamsi'] = $reference_date;
    }

    $deadline = fa2en(getParam('deadline_shamsi', ''));
    if (!empty($deadline)) {
        $letterData['deadline_shamsi'] = $deadline;
    }

    // فیلدهای مربوط به نوع نامه
    if ($letterData['letter_type'] === 'inbox') {
        $sender_name = getParam('sender_name', '');
        $sender_org = getParam('sender_organization', '');

        if (!empty($sender_name)) {
            $letterData['sender_name'] = $sender_name;
        }
        if (!empty($sender_org)) {
            $letterData['sender_organization'] = $sender_org;
        }
    } elseif ($letterData['letter_type'] === 'outbox') {
        $receiver_name = getParam('receiver_name', '');
        $receiver_org = getParam('receiver_organization', '');

        if (!empty($receiver_name)) {
            $letterData['receiver_name'] = $receiver_name;
        }
        if (!empty($receiver_org)) {
            $letterData['receiver_organization'] = $receiver_org;
        }
    }

    // اعتبارسنجی
    if (empty($letterData['subject'])) {
        $errors[] = 'موضوع نامه الزامی است';
    }

    if (empty($letterData['body'])) {
        $errors[] = 'متن نامه الزامی است';
    }

    // ذخیره در دیتابیس
    if (empty($errors)) {
        $db->beginTransaction();

        try {
            // تولید شماره نامه (فقط برای غیر از draft)
            if ($letterData['status'] !== 'draft') {
                $letterData['letter_number'] = generateLetterNumber($letterData['letter_type']);
            }

            // درج نامه
            $letterId = $db->insert('letters', $letterData);

            if (!$letterId) {
                throw new Exception('خطا در ذخیره نامه در دیتابیس');
            }

            // آپلود فایل‌ها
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
                    $db->update('letters', [
                        'has_attachments' => 1,
                        'attachment_count' => $uploadCount
                    ], 'id = ?', [$letterId]);
                }
            }

            // ثبت در گردش نامه
            $db->insert('letter_workflow', [
                'letter_id' => $letterId,
                'from_user_id' => $currentUser['id'],
                'action_type' => 'forward',
                'notes' => 'ثبت نامه جدید',
                'status' => 'done',
                'performed_at' => date('Y-m-d H:i:s')
            ]);

            $db->commit();

            if ($letterData['status'] === 'draft') {
                setFlashMessage('success', 'نامه به عنوان پیش‌نویس ذخیره شد');
            } else {
                setFlashMessage('success', 'نامه با موفقیت ثبت شد');
            }

            redirect('index.php?page=letter-view&id=' . $letterId);

        } catch (Exception $e) {
            $db->rollback();
            $errors[] = 'خطا در ثبت نامه: ' . $e->getMessage();
            logError('Letter Create Error: ' . $e->getMessage());
        }
    }
}

// دریافت لیست واحدها
$departments = $db->fetchAll(
    "SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name"
);
?>

<div class="mb-4">
    <h2>
        <i class="fas fa-plus-circle ms-2"></i>
        ثبت نامه
        <?php
        $typeNames = ['inbox' => 'وارده', 'outbox' => 'صادره', 'internal' => 'داخلی'];
        echo $typeNames[$type];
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
    <input type="hidden" name="letter_type" value="<?php echo htmlspecialchars($type); ?>">

    <div class="row">
        <!-- ستون راست -->
        <div class="col-md-8">
            <!-- موضوع -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">موضوع نامه</h5>
                </div>
                <div class="card-body">
                    <input type="text" class="form-control" name="subject"
                           placeholder="موضوع نامه را وارد کنید"
                           value="<?php echo htmlspecialchars(getParam('subject') ?? ''); ?>" required>
                </div>
            </div>

            <!-- متن نامه -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">متن نامه</h5>
                </div>
                <div class="card-body">
                    <textarea class="form-control" name="body" rows="15"
                              placeholder="متن نامه را وارد کنید" required><?php echo htmlspecialchars(getParam('body') ?? ''); ?></textarea>
                </div>
            </div>

            <!-- اطلاعات ارسال‌کننده/گیرنده -->
            <?php if ($type === 'inbox'): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">اطلاعات ارسال‌کننده</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">نام ارسال‌کننده</label>
                        <input type="text" class="form-control" name="sender_name"
                               value="<?php echo htmlspecialchars(getParam('sender_name') ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">سازمان ارسال‌کننده</label>
                        <input type="text" class="form-control" name="sender_organization"
                               value="<?php echo htmlspecialchars(getParam('sender_organization') ?? ''); ?>">
                    </div>
                </div>
            </div>
            <?php elseif ($type === 'outbox'): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">اطلاعات گیرنده</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">نام گیرنده</label>
                        <input type="text" class="form-control" name="receiver_name"
                               value="<?php echo htmlspecialchars(getParam('receiver_name') ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">سازمان گیرنده</label>
                        <input type="text" class="form-control" name="receiver_organization"
                               value="<?php echo htmlspecialchars(getParam('receiver_organization') ?? ''); ?>">
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- پیوست‌ها -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-paperclip ms-2"></i>پیوست‌ها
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
                               value="<?php echo PersianDate::now('Y/m/d'); ?>"
                               placeholder="1403/01/01" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">واحد سازمانی</label>
                        <select class="form-select" name="department_id">
                            <option value="0">انتخاب کنید</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"
                                        <?php echo ($dept['id'] == $currentUser['department_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">اولویت</label>
                        <select class="form-select" name="priority">
                            <option value="normal">عادی</option>
                            <option value="urgent">فوری</option>
                            <option value="very_urgent">خیلی فوری</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">سطح محرمانگی</label>
                        <select class="form-select" name="confidentiality">
                            <option value="normal">عادی</option>
                            <option value="confidential">محرمانه</option>
                            <option value="secret">خیلی محرمانه</option>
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
                               value="<?php echo htmlspecialchars(getParam('reference_number') ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">تاریخ ارجاع</label>
                        <input type="text" class="form-control" name="reference_date_shamsi"
                               placeholder="1403/01/01"
                               value="<?php echo htmlspecialchars(getParam('reference_date_shamsi') ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">مهلت پاسخ</label>
                        <input type="text" class="form-control" name="deadline_shamsi"
                               placeholder="1403/01/15"
                               value="<?php echo htmlspecialchars(getParam('deadline_shamsi') ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- دکمه‌های عملیات -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-save ms-2"></i>ثبت نامه
                    </button>

                    <button type="submit" name="save_as_draft" value="1" class="btn btn-secondary w-100 mb-2">
                        <i class="fas fa-file-alt ms-2"></i>ذخیره پیش‌نویس
                    </button>

                    <a href="index.php?page=letters&type=<?php echo $type; ?>" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times ms-2"></i>انصراف
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<style>
.card {
    transition: all 0.3s ease;
}
.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
}
</style>