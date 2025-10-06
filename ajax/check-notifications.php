<?php
requireLogin();

$auth = Auth::getInstance();
$db = Database::getInstance();
$currentUser = $auth->getCurrentUser();

// علامت‌گذاری به عنوان خوانده شده
if (getParam('action') === 'mark_read' && isPost()) {
    $notifId = getParam('id', 0);
    if ($notifId > 0) {
        $db->update('notifications', [
            'is_read' => 1,
            'read_at' => date('Y-m-d H:i:s')
        ], 'id = ? AND user_id = ?', [$notifId, $currentUser['id']]);
        
        if (isAjax()) {
            jsonResponse(['success' => true]);
        }
        setFlashMessage('success', 'اعلان به عنوان خوانده شده علامت زده شد');
        redirect('index.php?page=notifications');
    }
}

// علامت‌گذاری همه به عنوان خوانده شده
if (getParam('action') === 'mark_all_read' && isPost()) {
    $db->query(
        "UPDATE notifications SET is_read = 1, read_at = ? WHERE user_id = ? AND is_read = 0",
        [date('Y-m-d H:i:s'), $currentUser['id']]
    );
    
    setFlashMessage('success', 'همه اعلان‌ها به عنوان خوانده شده علامت زده شدند');
    redirect('index.php?page=notifications');
}

// حذف اعلان
if (getParam('action') === 'delete' && isPost()) {
    $notifId = getParam('id', 0);
    if ($notifId > 0) {
        $db->delete('notifications', 'id = ? AND user_id = ?', [$notifId, $currentUser['id']]);
        setFlashMessage('success', 'اعلان حذف شد');
        redirect('index.php?page=notifications');
    }
}

// حذف همه اعلان‌های خوانده شده
if (getParam('action') === 'delete_read' && isPost()) {
    $db->delete('notifications', 'user_id = ? AND is_read = 1', [$currentUser['id']]);
    setFlashMessage('success', 'اعلان‌های خوانده شده حذف شدند');
    redirect('index.php?page=notifications');
}

// فیلتر
$filter = getParam('filter', 'all'); // all, unread, read

$whereClause = "user_id = ?";
$params = [$currentUser['id']];

if ($filter === 'unread') {
    $whereClause .= " AND is_read = 0";
} elseif ($filter === 'read') {
    $whereClause .= " AND is_read = 1";
}

// دریافت اعلان‌ها
$notifications = $db->fetchAll(
    "SELECT n.*, l.letter_number, l.subject as letter_subject
     FROM notifications n
     LEFT JOIN letters l ON n.related_letter_id = l.id
     WHERE {$whereClause}
     ORDER BY n.created_at DESC
     LIMIT 100",
    $params
);

// آمار
$unreadCount = $db->fetchColumn(
    "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0",
    [$currentUser['id']]
);

$totalCount = $db->fetchColumn(
    "SELECT COUNT(*) FROM notifications WHERE user_id = ?",
    [$currentUser['id']]
);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="fas fa-bell ms-2"></i>اعلان‌ها
        <?php if ($unreadCount > 0): ?>
            <span class="badge bg-danger"><?php echo $unreadCount; ?></span>
        <?php endif; ?>
    </h2>
    
    <div class="btn-group">
        <?php if ($unreadCount > 0): ?>
        <form method="POST" class="d-inline">
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="btn btn-outline-primary">
                <i class="fas fa-check-double ms-2"></i>علامت همه به عنوان خوانده شده
            </button>
        </form>
        <?php endif; ?>
        
        <form method="POST" class="d-inline" onsubmit="return confirm('آیا از حذف اعلان‌های خوانده شده اطمینان دارید؟')">
            <input type="hidden" name="action" value="delete_read">
            <button type="submit" class="btn btn-outline-danger">
                <i class="fas fa-trash ms-2"></i>حذف خوانده شده‌ها
            </button>
        </form>
    </div>
</div>

<!-- فیلترها -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="btn-group w-100" role="group">
            <a href="index.php?page=notifications&filter=all" 
               class="btn <?php echo ($filter === 'all') ? 'btn-primary' : 'btn-outline-primary'; ?>">
                همه (<?php echo $totalCount; ?>)
            </a>
            <a href="index.php?page=notifications&filter=unread" 
               class="btn <?php echo ($filter === 'unread') ? 'btn-primary' : 'btn-outline-primary'; ?>">
                خوانده نشده (<?php echo $unreadCount; ?>)
            </a>
            <a href="index.php?page=notifications&filter=read" 
               class="btn <?php echo ($filter === 'read') ? 'btn-primary' : 'btn-outline-primary'; ?>">
                خوانده شده (<?php echo ($totalCount - $unreadCount); ?>)
            </a>
        </div>
    </div>
</div>

<!-- لیست اعلان‌ها -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (empty($notifications)): ?>
            <div class="text-center p-5">
                <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                <p class="text-muted">اعلانی وجود ندارد</p>
            </div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($notifications as $notif): ?>
                <div class="list-group-item list-group-item-action <?php echo $notif['is_read'] ? '' : 'bg-light'; ?>">
                    <div class="d-flex w-100 justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center mb-2">
                                <!-- آیکون بر اساس نوع -->
                                <?php
                                $icons = [
                                    'letter_forwarded' => 'fa-share text-info',
                                    'letter_signed' => 'fa-signature text-success',
                                    'letter_approved' => 'fa-check-circle text-success',
                                    'letter_rejected' => 'fa-times-circle text-danger',
                                    'delegation_created' => 'fa-user-shield text-warning',
                                    'delegation_expired' => 'fa-clock text-muted',
                                    'system' => 'fa-info-circle text-primary'
                                ];
                                $icon = $icons[$notif['type']] ?? 'fa-bell text-secondary';
                                ?>
                                <i class="fas <?php echo $icon; ?> ms-2"></i>
                                
                                <h6 class="mb-0">
                                    <?php echo htmlspecialchars($notif['title']); ?>
                                    <?php if (!$notif['is_read']): ?>
                                        <span class="badge bg-danger">جدید</span>
                                    <?php endif; ?>
                                </h6>
                            </div>
                            
                            <p class="mb-2 text-muted">
                                <?php echo htmlspecialchars($notif['message']); ?>
                            </p>
                            
                            <?php if ($notif['letter_number']): ?>
                                <small class="text-muted">
                                    <i class="fas fa-file-alt ms-1"></i>
                                    نامه شماره: <?php echo htmlspecialchars($notif['letter_number']); ?>
                                    <?php if ($notif['letter_subject']): ?>
                                        - <?php echo truncate($notif['letter_subject'], 50); ?>
                                    <?php endif; ?>
                                </small>
                            <?php endif; ?>
                            
                            <div class="mt-2">
                                <small class="text-muted">
                                    <i class="fas fa-clock ms-1"></i>
                                    <?php echo timeAgo(strtotime($notif['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                        
                        <div class="btn-group-vertical ms-3">
                            <?php if ($notif['link']): ?>
                                <a href="<?php echo htmlspecialchars($notif['link']); ?>" 
                                   class="btn btn-sm btn-outline-primary"
                                   onclick="markAsRead(<?php echo $notif['id']; ?>)">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (!$notif['is_read']): ?>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="id" value="<?php echo $notif['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success" title="علامت به عنوان خوانده شده">
                                    <i class="fas fa-check"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            
                            <form method="POST" class="d-inline" onsubmit="return confirm('حذف شود؟')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $notif['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function markAsRead(notifId) {
    fetch('index.php?page=notifications', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'action=mark_read&id=' + notifId
    });
}

// بروزرسانی خودکار هر 30 ثانیه
setInterval(function() {
    fetch('ajax/check-notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.unread_count > 0) {
                // بروزرسانی badge در منو
                const badge = document.querySelector('.notification-badge');
                if (badge) {
                    badge.textContent = data.unread_count;
                    badge.style.display = 'inline-block';
                }
            }
        });
}, 30000);
</script>

<style>
.list-group-item {
    transition: all 0.3s ease;
}

.list-group-item:hover {
    transform: translateX(-5px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.list-group-item.bg-light {
    border-right: 4px solid #667eea;
}
</style>