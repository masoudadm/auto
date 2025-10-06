<?php
requireLogin();

$auth = Auth::getInstance();
$db = Database::getInstance();
$currentUser = $auth->getCurrentUser();

$type = getParam('type', 'inbox');
$search = getParam('search', '');
$status = getParam('status', '');
$page_num = getParam('page_num', 1);
$perPage = 20;

// عنوان بر اساس نوع
$titles = [
    'inbox' => 'نامه‌های وارده',
    'outbox' => 'نامه‌های صادره',
    'internal' => 'نامه‌های داخلی'
];

$title = $titles[$type] ?? 'نامه‌ها';

// شرایط جستجو
$where = ["letter_type = ?"];
$params = [$type];

// فیلتر بر اساس دسترسی
$permission = Permission::getInstance();
if (!$permission->hasPermission($currentUser['id'], 'letter_view_all')) {
    if ($permission->hasPermission($currentUser['id'], 'letter_view_department')) {
        $where[] = "(department_id = ? OR creator_id = ?)";
        $params[] = $currentUser['department_id'];
        $params[] = $currentUser['id'];
    } else {
        $where[] = "creator_id = ?";
        $params[] = $currentUser['id'];
    }
}

// جستجو
if (!empty($search)) {
    $where[] = "(subject LIKE ? OR letter_number LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

// فیلتر وضعیت
if (!empty($status)) {
    $where[] = "status = ?";
    $params[] = $status;
}

$whereClause = implode(' AND ', $where);

// شمارش کل
$total = $db->fetchColumn(
    "SELECT COUNT(*) FROM letters WHERE {$whereClause}",
    $params
);

// محاسبه صفحه‌بندی
$totalPages = ceil($total / $perPage);
$offset = ($page_num - 1) * $perPage;

// دریافت نامه‌ها
$sql = "SELECT l.*, u.fullname as creator_name, d.name as department_name
        FROM letters l
        LEFT JOIN users u ON l.creator_id = u.id
        LEFT JOIN departments d ON l.department_id = d.id
        WHERE {$whereClause}
        ORDER BY l.created_at DESC
        LIMIT {$perPage} OFFSET {$offset}";

$letters = $db->fetchAll($sql, $params);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-envelope ms-2"></i><?php echo $title; ?></h2>
    <a href="index.php?page=letter-create&type=<?php echo $type; ?>" class="btn btn-primary">
        <i class="fas fa-plus ms-2"></i>ثبت نامه جدید
    </a>
</div>

<!-- فیلترها -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="index.php" class="row g-3">
            <input type="hidden" name="page" value="letters">
            <input type="hidden" name="type" value="<?php echo $type; ?>">

            <div class="col-md-4">
                <input type="text" class="form-control" name="search"
                       placeholder="جستجو در موضوع یا شماره نامه..."
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>

            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">همه وضعیت‌ها</option>
                    <option value="draft" <?php echo ($status === 'draft') ? 'selected' : ''; ?>>پیش‌نویس</option>
                    <option value="pending" <?php echo ($status === 'pending') ? 'selected' : ''; ?>>در انتظار</option>
                    <option value="in_progress" <?php echo ($status === 'in_progress') ? 'selected' : ''; ?>>در جریان</option>
                    <option value="signed" <?php echo ($status === 'signed') ? 'selected' : ''; ?>>امضا شده</option>
                    <option value="sent" <?php echo ($status === 'sent') ? 'selected' : ''; ?>>ارسال شده</option>
                    <option value="archived" <?php echo ($status === 'archived') ? 'selected' : ''; ?>>بایگانی شده</option>
                </select>
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search ms-2"></i>جستجو
                </button>
            </div>

            <div class="col-md-2">
                <a href="index.php?page=letters&type=<?php echo $type; ?>" class="btn btn-secondary w-100">
                    <i class="fas fa-redo ms-2"></i>پاک کردن
                </a>
            </div>
        </form>
    </div>
</div>

<!-- لیست نامه‌ها -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if (empty($letters)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-inbox fa-3x mb-3"></i>
                <p>نامه‌ای یافت نشد</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th width="120">شماره نامه</th>
                            <th>موضوع</th>
                            <?php if ($type === 'inbox'): ?>
                                <th>ارسال‌کننده</th>
                            <?php elseif ($type === 'outbox'): ?>
                                <th>گیرنده</th>
                            <?php endif; ?>
                            <th>ثبت‌کننده</th>
                            <th>تاریخ</th>
                            <th width="80">اولویت</th>
                            <th width="100">وضعیت</th>
                            <th width="120">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($letters as $letter): ?>
                            <tr>
                                <td>
<strong><?php echo e($letter['...'] ?? ''); ?></strong>                                </td>
                                <td>
                                    <?php echo highlightSearch(truncate($letter['subject'], 60), $search); ?>
                                    <?php if ($letter['has_attachments']): ?>
                                        <i class="fas fa-paperclip text-muted" title="دارای پیوست"></i>
                                    <?php endif; ?>
                                </td>
                                <?php if ($type === 'inbox'): ?>
                                    <td><?php echo htmlspecialchars($letter['sender_name'] ?? '-'); ?></td>
                                <?php elseif ($type === 'outbox'): ?>
                                    <td><?php echo htmlspecialchars($letter['receiver_name'] ?? '-'); ?></td>
                                <?php endif; ?>
                                <td>
                                    <small><?php echo htmlspecialchars($letter['creator_name']); ?></small>
                                </td>
                                <td>
                                    <small><?php echo formatDate($letter['date_shamsi']); ?></small>
                                </td>
                                <td><?php echo getLetterPriorityBadge($letter['priority']); ?></td>
                                <td><?php echo getLetterStatusBadge($letter['status']); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="index.php?page=letter-view&id=<?php echo $letter['id']; ?>"
                                           class="btn btn-info" title="مشاهده">
                                            <i class="fas fa-eye"></i>
                                        </a>

                                        <?php if ($letter['creator_id'] == $currentUser['id'] && $letter['status'] === 'draft'): ?>
                                            <a href="index.php?page=letter-edit&id=<?php echo $letter['id']; ?>"
                                               class="btn btn-warning" title="ویرایش">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($letter['is_print_allowed']): ?>
                                            <a href="index.php?page=letter-print&id=<?php echo $letter['id']; ?>"
                                               class="btn btn-secondary" title="چاپ" target="_blank">
                                                <i class="fas fa-print"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- صفحه‌بندی -->
            <?php if ($totalPages > 1): ?>
                <nav class="mt-3">
                    <ul class="pagination justify-content-center">
                        <?php if ($page_num > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=letters&type=<?php echo $type; ?>&page_num=<?php echo ($page_num - 1); ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>">
                                    قبلی
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = max(1, $page_num - 2); $i <= min($totalPages, $page_num + 2); $i++): ?>
                            <li class="page-item <?php echo ($i == $page_num) ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=letters&type=<?php echo $type; ?>&page_num=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($page_num < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=letters&type=<?php echo $type; ?>&page_num=<?php echo ($page_num + 1); ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>">
                                    بعدی
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>

            <div class="text-center text-muted mt-2">
                <small>نمایش <?php echo count($letters); ?> از <?php echo number_format($total); ?> نامه</small>
            </div>
        <?php endif; ?>
    </div>
</div>
