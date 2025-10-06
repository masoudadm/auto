<?php
requireLogin();
requirePermission('user_create');

$db = Database::getInstance();
$errors = [];

$roles = $db->fetchAll("SELECT * FROM roles ORDER BY level DESC");
$departments = $db->fetchAll("SELECT * FROM departments WHERE is_active = 1 ORDER BY name");

if (isPost()) {
    $username = getParam('username', '');
    $password = getParam('password', '');
    $fullname = getParam('fullname', '');
    $position = getParam('position', '');
    $department_id = getParam('department_id', 0);
    $role_id = getParam('role_id', 0);
    $email = getParam('email', '');
    $phone = getParam('phone', '');
    $has_signature = getParam('has_signature', 0);
    $signature_level = getParam('signature_level', 0);
    
    // اعتبارسنجی
    if (empty($username) || empty($password) || empty($fullname) || empty($role_id)) {
        $errors[] = 'فیلدهای ضروری را پر کنید';
    }
    
    if (strlen($password) < 6) {
        $errors[] = 'رمز عبور باید حداقل 6 کاراکتر باشد';
    }
    
    // چک تکراری نبودن نام کاربری
    $exists = $db->fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
    if ($exists) {
        $errors[] = 'این نام کاربری قبلاً استفاده شده است';
    }
    
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $userId = $db->insert('users', [
            'username' => $username,
            'password' => $hashedPassword,
            'fullname' => $fullname,
            'position' => $position,
            'department_id' => $department_id > 0 ? $department_id : null,
            'role_id' => $role_id,
            'email' => $email,
            'phone' => $phone,
            'has_signature' => $has_signature,
            'signature_level' => $signature_level,
            'is_active' => 1
        ]);
        
        if ($userId) {
            setFlashMessage('success', 'کاربر با موفقیت ایجاد شد');
            redirect('index.php?page=users');
        } else {
            $errors[] = 'خطا در ایجاد کاربر';
        }
    }
}
?>

<h2 class="mb-4"><i class="fas fa-user-plus ms-2"></i>افزودن کاربر جدید</h2>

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
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">نام کاربری <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="username" value="<?php echo getParam('username'); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">رمز عبور <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="password" required>
                        <small class="text-muted">حداقل 6 کاراکتر</small>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">نام و نام خانوادگی <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="fullname" value="<?php echo getParam('fullname'); ?>" required>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">سمت</label>
                        <input type="text" class="form-control" name="position" value="<?php echo getParam('position'); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">واحد</label>
                        <select class="form-select" name="department_id">
                            <option value="0">بدون واحد</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>">
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">نقش <span class="text-danger">*</span></label>
                        <select class="form-select" name="role_id" required>
                            <option value="">انتخاب کنید</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>">
                                    <?php echo htmlspecialchars($role['display_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">ایمیل</label>
                        <input type="email" class="form-control" name="email" value="<?php echo getParam('email'); ?>">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">تلفن</label>
                        <input type="text" class="form-control" name="phone" value="<?php echo getParam('phone'); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3 form-check mt-4">
                        <input type="checkbox" class="form-check-input" name="has_signature" value="1" id="has_signature">
                        <label class="form-check-label" for="has_signature">حق امضا دارد</label>
                    </div>
                </div>
            </div>
            
            <div class="mb-3" id="signature_level_div" style="display:none;">
                <label class="form-label">سطح امضا (1 تا 5)</label>
                <input type="number" class="form-control" name="signature_level" min="1" max="5" value="1">
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save ms-2"></i>ذخیره
                </button>
                <a href="index.php?page=users" class="btn btn-secondary">
                    <i class="fas fa-times ms-2"></i>انصراف
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('has_signature').addEventListener('change', function() {
    document.getElementById('signature_level_div').style.display = this.checked ? 'block' : 'none';
});
</script>