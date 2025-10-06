<?php
requireLogin();
requirePermission('department_manage');

$db = Database::getInstance();
$errors = [];

$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name");
$users = $db->fetchAll("SELECT id, fullname, position FROM users WHERE is_active = 1 ORDER BY fullname");

if (isPost()) {
    $name = getParam('name', '');
    $code = getParam('code', '');
    $parent_id = getParam('parent_id', 0);
    $manager_id = getParam('manager_id', 0);
    $description = getParam('description', '');
    $phone = getParam('phone', '');
    $email = getParam('email', '');
    
    if (empty($name)) {
        $errors[] = 'نام واحد الزامی است';
    }
    
    if (empty($errors)) {
        $deptId = $db->insert('departments', [
            'name' => $name,
            'code' => $code,
            'parent_id' => $parent_id > 0 ? $parent_id : null,
            'manager_id' => $manager_id > 0 ? $manager_id : null,
            'description' => $description,
            'phone' => $phone,
            'email' => $email,
            'is_active' => 1
        ]);
        
        if ($deptId) {
            setFlashMessage('success', 'واحد با موفقیت ایجاد شد');
            redirect('index.php?page=departments');
        } else {
            $errors[] = 'خطا در ایجاد واحد';
        }
    }
}
?>

<h2 class="mb-4"><i class="fas fa-plus ms-2"></i>افزودن واحد جدید</h2>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <ul class="mb-0">
        <?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">نام واحد <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="name" value="<?php echo getParam('name'); ?>" required>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">کد واحد</label>
                        <input type="text" class="form-control" name="code" value="<?php echo getParam('code'); ?>">
                        <small class="text-muted">مثال: IT، HR، FIN</small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">واحد والد</label>
                        <select class="form-select" name="parent_id">
                            <option value="0">بدون والد (واحد اصلی)</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>">
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">مدیر واحد</label>
                <select class="form-select" name="manager_id">
                    <option value="0">بدون مدیر</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>">
                            <?php echo htmlspecialchars($user['fullname']); ?>
                            <?php if ($user['position']): ?>
                                - <?php echo htmlspecialchars($user['position']); ?>
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">تلفن</label>
                        <input type="text" class="form-control" name="phone" value="<?php echo getParam('phone'); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">ایمیل</label>
                        <input type="email" class="form-control" name="email" value="<?php echo getParam('email'); ?>">
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">توضیحات</label>
                <textarea class="form-control" name="description" rows="3"><?php echo getParam('description'); ?></textarea>
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save ms-2"></i>ذخیره
                </button>
                <a href="index.php?page=departments" class="btn btn-secondary">
                    <i class="fas fa-times ms-2"></i>انصراف
                </a>
            </div>
        </form>
    </div>
</div>