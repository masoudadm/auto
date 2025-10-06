<?php
requireLogin();

$auth = Auth::getInstance();
$db = Database::getInstance();
$delegation = Delegation::getInstance();
$currentUser = $auth->getCurrentUser();

$delegationId = getParam('id', 0);

$del = $db->fetchOne(
    "SELECT d.*, 
            u1.fullname as delegator_name,
            u2.fullname as delegatee_name
     FROM delegations d
     JOIN users u1 ON d.delegator_id = u1.id
     JOIN users u2 ON d.delegatee_id = u2.id
     WHERE d.id = ?",
    [$delegationId]
);

if (!$del) {
    setFlashMessage('error', 'تفویض یافت نشد');
    redirect('index.php?page=delegations');
}

// بررسی دسترسی
if ($del['delegator_id'] != $currentUser['id'] && 
    $del['delegatee_id'] != $currentUser['id'] &&
    $currentUser['role_name'] !== 'super_admin') {
    setFlashMessage('error', 'شما به این تفویض دسترسی ندارید');
    redirect('index.php?page=delegations');
}

// دریافت مجوزها
$permissions = $db->fetchAll(
    "SELECT p.display_name
     FROM delegation_permissions dp
     JOIN permissions p ON dp.permission_id = p.id
     WHERE dp.delegation_id = ? AND dp.granted = 1",
    [$delegationId]
);

// دریافت شرایط
$conditions = $db->fetchAll(
    "SELECT * FROM delegation_conditions WHERE delegation_id = ?",
    [$delegationId]
);

// دریافت لاگ‌ها
$logs = $delegation->getLogs($delegationId);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-user-shield ms-2"></i>جزئیات تفویض</h2>
    <a href="index.php?page=delegations" class="btn btn-secondary">
        <i class="fas fa-arrow-right ms-2"></i>بازگشت
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-light">
        <h5 class="mb-0">اطلاعات تفویض</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <td width="150"><strong>تفویض‌کننده:</strong></td>
                        <td><?php echo htmlspecialchars($del['delegator_name']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>تفویض‌گیرنده:</strong></td>
                        <td><?php echo htmlspecialchars($del['delegatee_name']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>نوع تفویض:</strong></td>
                        <td>
                            <?php
                            $types = ['full' => 'کامل', 'partial' => 'جزئی', 'conditional' => 'شرطی'];
                            echo $types[$del['delegation_type']];
                            ?>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <td width="150"><strong>تاریخ شروع:</strong></td>
                        <td><?php echo htmlspecialchars($del['start_date_shamsi']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>تاریخ پایان:</strong></td>
                        <td><?php echo htmlspecialchars($del['end_date_shamsi']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>وضعیت:</strong></td>
                        <td>
                            <?php if ($del['is_active']): ?>
                                <span class="badge bg-success">فعال</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">غیرفعال</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        
        <?php if ($del['reason']): ?>
            <hr>
            <div>
                <strong>دلیل تفویض:</strong>
                <p class="mt-2"><?php echo nl2br(htmlspecialchars($del['reason'])); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if ($del['notes']): ?>
            <hr>
            <div>
                <strong>یادداشت‌ها:</strong>
                <p class="mt-2"><?php echo nl2br(htmlspecialchars($del['notes'])); ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($permissions)): ?>
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-light">
        <h5 class="mb-0">مجوزهای تفویض شده</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <?php foreach ($permissions as $perm): ?>
                <div class="col-md-6 mb-2">
                    <i class="fas fa-check-circle text-success ms-2"></i>
                    <?php echo htmlspecialchars($perm['display_name']); ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($conditions)): ?>
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-light">
        <h5 class="mb-0">شرایط تفویض</h5>
    </div>
    <div class="card-body">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>نوع شرط</th>
                    <th>عملگر</th>
                    <th>مقدار</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($conditions as $cond): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($cond['condition_type']); ?></td>
                        <td><?php echo htmlspecialchars($cond['condition_operator']); ?></td>
                        <td><?php echo htmlspecialchars($cond['condition_value']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($logs)): ?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-light">
        <h5 class="mb-0">لاگ فعالیت‌ها</h5>
    </div>
    <div class="card-body">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>نوع اقدام</th>
                    <th>نامه</th>
                    <th>توضیحات</th>
                    <th>زمان</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($log['action_type']); ?></td>
                        <td>
                            <?php if ($log['letter_number']): ?>
                                <a href="index.php?page=letter-view&id=<?php echo $log['letter_id']; ?>">
                                    <?php echo htmlspecialchars($log['letter_number']); ?>
                                </a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($log['description']); ?></td>
                        <td><?php echo PersianDate::format(strtotime($log['performed_at']), 'Y/m/d H:i'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>