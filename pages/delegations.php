<?php
requireLogin();

$auth = Auth::getInstance();
$delegation = Delegation::getInstance();
$currentUser = $auth->getCurrentUser();

$view = getParam('view', 'my');

if ($view === 'received') {
    $delegations = $delegation->getReceivedDelegations($currentUser['id']);
    $title = 'تفویض‌های دریافتی';
} else {
    $delegations = $delegation->getActiveDelegations($currentUser['id']);
    $title = 'تفویض‌های من';
}

// لغو تفویض
if (getParam('action') === 'revoke' && isPost()) {
    $delegationId = getParam('id', 0);
    $result = $delegation->revoke($delegationId, $currentUser['id']);
    
    if ($result['success']) {
        setFlashMessage('success', $result['message']);
    } else {
        setFlashMessage('error', $result['message']);
    }
    
    redirect('index.php?page=delegations');
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-user-shield ms-2"></i><?php echo $title; ?></h2>
    <a href="index.php?page=delegation-create" class="btn btn-primary">
        <i class="fas fa-plus ms-2"></i>تفویض جدید
    </a>
</div>

<!-- تب‌ها -->
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?php echo ($view === 'my') ? 'active' : ''; ?>" href="index.php?page=delegations&view=my">
            تفویض‌های من
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo ($view === 'received') ? 'active' : ''; ?>" href="index.php?page=delegations&view=received">
            تفویض‌های دریافتی
        </a>
    </li>
</ul>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if (empty($delegations)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-user-shield fa-3x mb-3"></i>
                <p>تفویض فعالی وجود ندارد</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <?php if ($view === 'my'): ?>
                                <th>تفویض‌گیرنده</th>
                            <?php else: ?>
                                <th>تفویض‌کننده</th>
                            <?php endif; ?>
                            <th>نوع تفویض</th>
                            <th>تاریخ شروع</th>
                            <th>تاریخ پایان</th>
                            <th>دلیل</th>
                            <th>وضعیت</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($delegations as $del): ?>
                            <tr>
                                <td>
                                    <?php 
                                    $name = ($view === 'my') ? $del['delegatee_name'] : $del['delegator_name'];
                                    echo htmlspecialchars($name);
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    $types = [
                                        'full' => '<span class="badge bg-primary">کامل</span>',
                                        'partial' => '<span class="badge bg-info">جزئی</span>',
                                        'conditional' => '<span class="badge bg-warning">شرطی</span>'
                                    ];
                                    echo $types[$del['delegation_type']];
                                    ?>
                                </td>
                                <td><?php echo htmlspecialchars($del['start_date_shamsi']); ?></td>
                                <td><?php echo htmlspecialchars($del['end_date_shamsi']); ?></td>
                                <td><?php echo truncate($del['reason'], 50); ?></td>
                                <td>
                                    <?php if ($del['is_active']): ?>
                                        <span class="badge bg-success">فعال</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">غیرفعال</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="index.php?page=delegation-view&id=<?php echo $del['id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($view === 'my' && $del['is_active']): ?>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('آیا از لغو این تفویض اطمینان دارید؟');">
                                            <input type="hidden" name="action" value="revoke">
                                            <input type="hidden" name="id" value="<?php echo $del['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="fas fa-times"></i> لغو
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>