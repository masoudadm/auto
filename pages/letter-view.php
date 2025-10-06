<?php
requireLogin();

$auth = Auth::getInstance();
$db = Database::getInstance();
$permission = Permission::getInstance();
$delegation = Delegation::getInstance();
$currentUser = $auth->getCurrentUser();

$letterId = getParam('id', 0);

// دریافت اطلاعات نامه
$letter = $db->fetchOne(
    "SELECT l.*, u.fullname as creator_name, d.name as department_name
     FROM letters l
     LEFT JOIN users u ON l.creator_id = u.id
     LEFT JOIN departments d ON l.department_id = d.id
     WHERE l.id = ?",
    [$letterId]
);

if (!$letter) {
    setFlashMessage('error', 'نامه مورد نظر یافت نشد.');
    redirect('index.php?page=dashboard');
}

// بررسی دسترسی
$hasAccess = false;
if ($letter['creator_id'] == $currentUser['id']) {
    $hasAccess = true;
} elseif ($permission->hasPermission($currentUser['id'], 'letter_view_all')) {
    $hasAccess = true;
} elseif ($permission->hasPermission($currentUser['id'], 'letter_view_department') && 
          $letter['department_id'] == $currentUser['department_id']) {
    $hasAccess = true;
} else {
    // بررسی از طریق تفویض
    $delegationId = $delegation->hasPermissionViaDelegation($currentUser['id'], 'letter_view_department');
    if ($delegationId) {
        $hasAccess = true;
    }
}

if (!$hasAccess) {
    setFlashMessage('error', 'شما به این نامه دسترسی ندارید.');
    redirect('index.php?page=dashboard');
}

// دریافت پیوست‌ها
$attachments = $db->fetchAll(
    "SELECT * FROM letter_attachments WHERE letter_id = ? ORDER BY uploaded_at",
    [$letterId]
);

// دریافت گردش نامه
$workflow = $db->fetchAll(
    "SELECT w.*, u1.fullname as from_user_name, u2.fullname as to_user_name
     FROM letter_workflow w
     LEFT JOIN users u1 ON w.from_user_id = u1.id
     LEFT JOIN users u2 ON w.to_user_id = u2.id
     WHERE w.letter_id = ?
     ORDER BY w.created_at DESC",
    [$letterId]
);

// دریافت امضاها
$signatures = $db->fetchAll(
    "SELECT s.*, u.fullname as user_name
     FROM signatures s
     JOIN users u ON s.user_id = u.id
     WHERE s.letter_id = ?
     ORDER BY s.signed_at",
    [$letterId]
);

// عملیات امضا
if (getParam('action') === 'sign' && isPost()) {
    requirePermission('letter_sign');
    
    $notes = getParam('notes', '');
    
    // بررسی تفویض
    $isViaDelegation = false;
    $delegationId = null;
    $delegatorName = null;
    
    if (!$permission->hasPermission($currentUser['id'], 'letter_sign')) {
        $delegationId = $delegation->hasPermissionViaDelegation($currentUser['id'], 'letter_sign');
        if ($delegationId) {
            $isViaDelegation = true;
            $delInfo = $db->fetchOne(
                "SELECT d.*, u.fullname as delegator_name
                 FROM delegations d
                 JOIN users u ON d.delegator_id = u.id
                 WHERE d.id = ?",
                [$delegationId]
            );
            $delegatorName = $delInfo['delegator_name'];
        }
    }
    
    $db->beginTransaction();
    
    try {
        // درج امضا
        $db->insert('signatures', [
            'letter_id' => $letterId,
            'user_id' => $currentUser['id'],
            'signature_level' => $currentUser['signature_level'],
            'signature_type' => 'electronic',
            'is_via_delegation' => $isViaDelegation ? 1 : 0,
            'delegation_id' => $delegationId,
            'delegator_name' => $delegatorName,
            'notes' => $notes,
            'ip_address' => getUserIP()
        ]);
        
        // بروزرسانی وضعیت نامه
        $db->update('letters', [
            'status' => 'signed'
        ], 'id = ?', [$letterId]);
        
        // ثبت در گردش نامه
        $db->insert('letter_workflow', [
            'letter_id' => $letterId,
            'from_user_id' => $currentUser['id'],
            'action_type' => 'sign',
            'notes' => $notes,
            'is_via_delegation' => $isViaDelegation ? 1 : 0,
            'delegation_id' => $delegationId,
            'status' => 'done',
            'performed_at' => date('Y-m-d H:i:s')
        ]);
        
        // لاگ تفویض
        if ($isViaDelegation) {
            $delegation->logAction($delegationId, 'sign', $letterId, 'امضای نامه شماره ' . $letter['letter_number']);
        }
        
        $db->commit();
        
        setFlashMessage('success', 'نامه با موفقیت امضا شد.');
        redirect('index.php?page=letter-view&id=' . $letterId);
        
    } catch (Exception $e) {
        $db->rollback();
        setFlashMessage('error', 'خطا در امضای نامه: ' . $e->getMessage());
    }
}

// عملیات ارجاع
if (getParam('action') === 'forward' && isPost()) {
    requirePermission('letter_forward');
    
    $toUserId = getParam('to_user_id', 0);
    $notes = getParam('forward_notes', '');
    
    if ($toUserId > 0) {
        $db->insert('letter_workflow', [
            'letter_id' => $letterId,
            'from_user_id' => $currentUser['id'],
            'to_user_id' => $toUserId,
            'action_type' => 'forward',
            'notes' => $notes,
            'status' => 'pending'
        ]);
        
        // ارسال اعلان
        sendNotification(
            $toUserId,
            'letter_forwarded',
            'نامه جدید ارجاع شده',
            'نامه ' . $letter['letter_number'] . ' به شما ارجاع شد.',
            'index.php?page=letter-view&id=' . $letterId,
            $letterId
        );
        
        setFlashMessage('success', 'نامه با موفقیت ارجاع شد.');
        redirect('index.php?page=letter-view&id=' . $letterId);
    }
}
?>

<div class="mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h2><i class="fas fa-file-alt ms-2"></i>مشاهده نامه</h2>
        <div class="btn-group">
            <?php if ($letter['is_print_allowed']): ?>
                <a href="index.php?page=letter-print&id=<?php echo $letterId; ?>" 
                   class="btn btn-secondary" target="_blank">
                    <i class="fas fa-print ms-2"></i>چاپ
                </a>
            <?php endif; ?>
            
            <?php if ($letter['creator_id'] == $currentUser['id'] && $letter['status'] === 'draft'): ?>
                <a href="index.php?page=letter-edit&id=<?php echo $letterId; ?>" class="btn btn-warning">
                    <i class="fas fa-edit ms-2"></i>ویرایش
                </a>
            <?php endif; ?>
            
            <a href="index.php?page=letters&type=<?php echo $letter['letter_type']; ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-right ms-2"></i>بازگشت
            </a>
        </div>
    </div>
</div>

<!-- اطلاعات نامه -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-light">
        <h5 class="mb-0">اطلاعات نامه</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <table class="table table-borderless table-sm">
                    <tr>
                        <td width="150"><strong>شماره نامه:</strong></td>
                        <td><?php echo htmlspecialchars($letter['letter_number'] ?? 'تخصیص نیافته'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>نوع نامه:</strong></td>
                        <td>
                            <?php
                            $types = ['inbox' => 'وارده', 'outbox' => 'صادره', 'internal' => 'داخلی'];
                            echo $types[$letter['letter_type']];
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>تاریخ:</strong></td>
                        <td><?php echo formatDate($letter['date_shamsi']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>ثبت‌کننده:</strong></td>
                        <td><?php echo htmlspecialchars($letter['creator_name']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>واحد:</strong></td>
                        <td><?php echo htmlspecialchars($letter['department_name'] ?? '-'); ?></td>
                    </tr>
                </table>
            </div>
            
            <div class="col-md-6">
                <table class="table table-borderless table-sm">
                    <tr>
                        <td width="150"><strong>وضعیت:</strong></td>
                        <td><?php echo getLetterStatusBadge($letter['status']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>اولویت:</strong></td>
                        <td><?php echo getLetterPriorityBadge($letter['priority']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>محرمانگی:</strong></td>
                        <td>
                            <?php
                            $conf = ['normal' => 'عادی', 'confidential' => 'محرمانه', 'secret' => 'خیلی محرمانه'];
                            echo $conf[$letter['confidentiality']];
                            ?>
                        </td>
                    </tr>
                    <?php if ($letter['reference_number']): ?>
                        <tr>
                            <td><strong>شماره ارجاع:</strong></td>
                            <td><?php echo htmlspecialchars($letter['reference_number']); ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($letter['deadline_shamsi']): ?>
                        <tr>
                            <td><strong>مهلت:</strong></td>
                            <td><?php echo formatDate($letter['deadline_shamsi']); ?></td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
        
        <?php if ($letter['letter_type'] === 'inbox' && $letter['sender_name']): ?>
            <hr>
            <div class="row">
                <div class="col-md-6">
                    <strong>ارسال‌کننده:</strong> <?php echo htmlspecialchars($letter['sender_name']); ?>
                </div>
                <div class="col-md-6">
                    <strong>سازمان:</strong> <?php echo htmlspecialchars($letter['sender_organization'] ?? '-'); ?>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($letter['letter_type'] === 'outbox' && $letter['receiver_name']): ?>
            <hr>
            <div class="row">
                <div class="col-md-6">
                    <strong>گیرنده:</strong> <?php echo htmlspecialchars($letter['receiver_name']); ?>
                </div>
                <div class="col-md-6">
                    <strong>سازمان:</strong> <?php echo htmlspecialchars($letter['receiver_organization'] ?? '-'); ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- موضوع و متن -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-light">
        <h5 class="mb-0">موضوع</h5>
    </div>
    <div class="card-body">
        <h5><?php echo htmlspecialchars($letter['subject']); ?></h5>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-light">
        <h5 class="mb-0">متن نامه</h5>
    </div>
    <div class="card-body">
        <div style="white-space: pre-wrap; line-height: 2;">
            <?php echo nl2br(htmlspecialchars($letter['body'])); ?>
        </div>
    </div>
</div>

<!-- پیوست‌ها -->
<?php if (!empty($attachments)): ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-light">
            <h5 class="mb-0">
                <i class="fas fa-paperclip ms-2"></i>پیوست‌ها (<?php echo count($attachments); ?>)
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
                        <a href="<?php echo SITE_URL . '/download.php?id=' . $file['id']; ?>" 
                           class="btn btn-sm btn-primary">
                            <i class="fas fa-download"></i> دانلود
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- امضاها -->
<?php if (!empty($signatures)): ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-light">
            <h5 class="mb-0">
                <i class="fas fa-signature ms-2"></i>امضاها
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>امضا کننده</th>
                            <th>سطح امضا</th>
                            <th>تاریخ و زمان</th>
                            <th>یادداشت</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($signatures as $sig): ?>
                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($sig['user_name']); ?>
                                    <?php if ($sig['is_via_delegation']): ?>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-user-shield"></i>
                                            به نیابت از: <?php echo htmlspecialchars($sig['delegator_name']); ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td>سطح <?php echo $sig['signature_level']; ?></td>
                                <td><?php echo PersianDate::format(strtotime($sig['signed_at']), 'Y/m/d H:i'); ?></td>
                                <td><?php echo htmlspecialchars($sig['notes'] ?? '-'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- گردش نامه -->
<?php if (!empty($workflow)): ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-light">
            <h5 class="mb-0">
                <i class="fas fa-exchange-alt ms-2"></i>گردش نامه
            </h5>
        </div>
        <div class="card-body">
            <div class="timeline">
                <?php foreach ($workflow as $wf): ?>
                    <div class="timeline-item">
                        <div class="timeline-marker"></div>
                        <div class="timeline-content">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <strong>
                                        <?php
                                        $actions = [
                                            'forward' => 'ارجاع',
                                            'sign' => 'امضا',
                                            'approve' => 'تایید',
                                            'reject' => 'رد',
                                            'inform' => 'اطلاع',
                                            'comment' => 'نظر'
                                        ];
                                        echo $actions[$wf['action_type']] ?? $wf['action_type'];
                                        ?>
                                    </strong>
                                    از: <?php echo htmlspecialchars($wf['from_user_name'] ?? '-'); ?>
                                    <?php if ($wf['to_user_name']): ?>
                                        به: <?php echo htmlspecialchars($wf['to_user_name']); ?>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <?php echo timeAgo(strtotime($wf['created_at'])); ?>
                                </small>
                            </div>
                            <?php if ($wf['notes']): ?>
                                <p class="mb-0 mt-2 text-muted">
                                    <i class="fas fa-comment ms-2"></i>
                                    <?php echo htmlspecialchars($wf['notes']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- عملیات -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-light">
        <h5 class="mb-0">عملیات</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <!-- امضا -->
            <?php if ($currentUser['has_signature'] && $letter['status'] !== 'signed'): ?>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h6><i class="fas fa-signature ms-2"></i>امضای نامه</h6>
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="sign">
                                <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                                <div class="mb-2">
                                    <textarea class="form-control" name="notes" rows="2" placeholder="یادداشت (اختیاری)"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary w-100" 
                                        onclick="return confirm('آیا از امضای این نامه اطمینان دارید؟')">
                                    <i class="fas fa-signature ms-2"></i>امضای نامه
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- ارجاع -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h6><i class="fas fa-share ms-2"></i>ارجاع نامه</h6>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="forward">
                            <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                            <div class="mb-2">
                                <select class="form-select" name="to_user_id" required>
                                    <option value="">انتخاب کاربر...</option>
                                    <?php
                                    $users = $db->fetchAll(
                                        "SELECT id, fullname, position FROM users 
                                         WHERE id != ? AND is_active = 1 
                                         ORDER BY fullname",
                                        [$currentUser['id']]
                                    );
                                    foreach ($users as $u):
                                    ?>
                                        <option value="<?php echo $u['id']; ?>">
                                            <?php echo htmlspecialchars($u['fullname']); ?>
                                            <?php if ($u['position']): ?>
                                                - <?php echo htmlspecialchars($u['position']); ?>
                                            <?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2">
                                <textarea class="form-control" name="forward_notes" rows="2" placeholder="یادداشت (اختیاری)"></textarea>
                            </div>
                            <button type="submit" class="btn btn-info w-100">
                                <i class="fas fa-share ms-2"></i>ارجاع نامه
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding: 0;
}
.timeline-item {
    position: relative;
    padding: 0 0 20px 30px;
    border-right: 2px solid #e2e8f0;
}
.timeline-item:last-child {
    border-right: 0;
    padding-bottom: 0;
}
.timeline-marker {
    position: absolute;
    right: -6px;
    top: 0;
    width: 12px;
    height: 12px;
    background: #6a11cb;
    border-radius: 50%;
}
.timeline-content {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
}
</style>