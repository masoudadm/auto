<?php
requireLogin();
requirePermission('department_manage');

$db = Database::getInstance();

$departments = $db->fetchAll(
    "SELECT d.*, u.fullname as manager_name
     FROM departments d
     LEFT JOIN users u ON d.manager_id = u.id
     ORDER BY d.name"
);

// حذف واحد
if (getParam('action') === 'delete' && isPost()) {
    $id = getParam('id', 0);
    $db->delete('departments', 'id = ?', [$id]);
    setFlashMessage('success', 'واحد حذف شد.');
    redirect('index.php?page=departments');
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-sitemap ms-2"></i>مدیریت واحدها</h2>
    <a href="index.php?page=department-add" class="btn btn-primary">
        <i class="fas fa-plus ms-2"></i>واحد جدید
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>نام واحد</th>
                        <th>کد</th>
                        <th>مدیر</th>
                        <th>تلفن</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($departments as $dept): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($dept['name']); ?></td>
                            <td><?php echo htmlspecialchars($dept['code'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($dept['manager_name'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($dept['phone'] ?? '-'); ?></td>
                            <td>
                                <?php if ($dept['is_active']): ?>
                                    <span class="badge bg-success">فعال</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">غیرفعال</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="index.php?page=department-edit&id=<?php echo $dept['id']; ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('حذف شود؟')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $dept['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>