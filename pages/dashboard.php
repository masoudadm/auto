<?php
requireLogin();

$auth = Auth::getInstance();
$currentUser = $auth->getCurrentUser();
$db = Database::getInstance();

// آمار کلی
$stats = [
    'total_letters' => $db->fetchColumn("SELECT COUNT(*) FROM letters WHERE creator_id = ?", [$currentUser['id']]),
    'pending_letters' => $db->fetchColumn("SELECT COUNT(*) FROM letters WHERE creator_id = ? AND status = 'pending'", [$currentUser['id']]),
    'inbox_letters' => $db->fetchColumn("SELECT COUNT(*) FROM letters WHERE letter_type = 'inbox' AND department_id = ?", [$currentUser['department_id']]),
    'active_delegations' => $db->fetchColumn("SELECT COUNT(*) FROM delegations WHERE delegator_id = ? AND is_active = 1", [$currentUser['id']])
];

// آخرین نامه‌ها
$recentLetters = $db->fetchAll(
    "SELECT * FROM letters
     WHERE creator_id = ?
     ORDER BY created_at DESC
     LIMIT 5",
    [$currentUser['id']]
);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-home ms-2"></i>داشبورد</h2>
    <span class="text-muted"><?php echo PersianDate::format(time(), 'l، d F Y'); ?></span>
</div>

<!-- کارت‌های آمار -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">کل نامه‌ها</h6>
                        <h3 class="mb-0"><?php echo number_format($stats['total_letters']); ?></h3>
                    </div>
                    <div class="bg-primary bg-opacity-10 p-3 rounded">
                        <i class="fas fa-file-alt fa-2x text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">در انتظار</h6>
                        <h3 class="mb-0"><?php echo number_format($stats['pending_letters']); ?></h3>
                    </div>
                    <div class="bg-warning bg-opacity-10 p-3 rounded">
                        <i class="fas fa-clock fa-2x text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">نامه‌های وارده</h6>
                        <h3 class="mb-0"><?php echo number_format($stats['inbox_letters']); ?></h3>
                    </div>
                    <div class="bg-success bg-opacity-10 p-3 rounded">
                        <i class="fas fa-inbox fa-2x text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">تفویض‌های فعال</h6>
                        <h3 class="mb-0"><?php echo number_format($stats['active_delegations']); ?></h3>
                    </div>
                    <div class="bg-info bg-opacity-10 p-3 rounded">
                        <i class="fas fa-user-shield fa-2x text-info"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- آخرین نامه‌ها -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="fas fa-list ms-2"></i>آخرین نامه‌ها</h5>
    </div>
    <div class="card-body">
        <?php if (empty($recentLetters)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-inbox fa-3x mb-3"></i>
                <p>هنوز نامه‌ای ثبت نشده است</p>
                <a href="index.php?page=letter-create" class="btn btn-primary">
                    <i class="fas fa-plus ms-2"></i>ثبت نامه جدید
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>شماره نامه</th>
                            <th>موضوع</th>
                            <th>نوع</th>
                            <th>وضعیت</th>
                            <th>تاریخ</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentLetters as $letter): ?>
                            <tr>
<td><?php echo htmlspecialchars($letter['letter_number'] ?? ''); ?></td>                                <td><?php echo truncate($letter['subject'], 50); ?></td>
                                <td>
                                    <?php
                                    $types = ['inbox' => 'وارده', 'outbox' => 'صادره', 'internal' => 'داخلی'];
                                    echo $types[$letter['letter_type']];
                                    ?>
                                </td>
                                <td><?php echo getLetterStatusBadge($letter['status']); ?></td>
                                <td><?php echo formatDate($letter['date_shamsi']); ?></td>
                                <td>
                                    <a href="index.php?page=letter-view&id=<?php echo $letter['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
