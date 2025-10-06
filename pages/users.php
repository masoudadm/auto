<?php
requireLogin();
requirePermission('user_view');

$db = Database::getInstance();
$auth = Auth::getInstance();
$currentUser = $auth->getCurrentUser();

$users = $db->fetchAll(
    "SELECT u.*, r.display_name as role_name, d.name as department_name
     FROM users u
     LEFT JOIN roles r ON u.role_id = r.id
     LEFT JOIN departments d ON u.department_id = d.id
     ORDER BY u.created_at DESC"
);

// حذف کاربر
if (getParam('action') === 'delete' && isPost()) {
    $userId = getParam('id', 0);
    if ($userId != $currentUser['id']) {
        $db->delete('users', 'id = ?', [$userId]);
        setFlashMessage('success', 'کاربر حذف شد.');
        redirect('index.php?page=users');
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-users ms-2"></i>مدیریت کاربران</h2>
    <a href="index.php?page=user-add" class="btn btn-primary">
        <i class="fas fa-plus ms-2"></i>کاربر جدید
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>نام و نام خانوادگی</th>
                        <th>نام کاربری</th>
                        <th>نقش</th>
                        <th>واحد</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['fullname']); ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['role_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['department_name'] ?? '-'); ?></td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <span class="badge bg-success">فعال</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">غیرفعال</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="index.php?page=user-edit&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($user['id'] != $currentUser['id']): ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('حذف شود؟')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>