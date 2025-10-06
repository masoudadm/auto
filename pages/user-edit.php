<?php
requireLogin();
requirePermission('user_edit');

$db = Database::getInstance();
$auth = Auth::getInstance();
$currentUser = $auth->getCurrentUser();
$errors = [];

$userId = getParam('id', 0);
$user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);

if (!$user) {
    setFlashMessage('error', 'کاربر یافت نشد');
    redirect('index.php?page=users');
}

$roles = $db->fetchAll("SELECT * FROM roles ORDER BY level DESC");
$departments = $db->fetchAll("SELECT * FROM departments WHERE is_active = 1 ORDER BY name");

if (isPost()) {
    $fullname = getParam('fullname', '');
    $position = getParam('position', '');
    $department_id = getParam('department_id', 0);
    $role_id = getParam('role_id', 0);
    $email = getParam('email', '');
    $phone = getParam('phone', '');
    $has_signature = getParam('has_signature', 0);
    $signature_level = getParam('signature_level', 0);
    $is_active = getParam('is_active', 0);
    $new_password = getParam('new_password', '');
    
    if (empty($fullname)) {
        $errors[] = 'نام و نام خانوادگی الزامی است';
    }
    
    if (empty($errors)) {
        $updateData = [
            'fullname' => $fullname,
            'position' => $position,
            'department_id' => $department_id > 0 ? $department_id : null,
            'role_id' => $role_id,
            'email' => $email,
            'phone' => $phone,
            'has_signature' => $has_signature,
            'signature_level' => $signature_level,
            'is_active' => $is_active
        ];
        
        // تغییر رمز عبور (اختیاری)
        if (!empty($new_password)) {
            if (strlen($new_password) < 6) {
                $errors[] = 'رمز عبور باید حداقل 6 کاراکتر باشد';
            } else {
                $updateData['password'] = password_hash($new_password, PASSWORD_DEFAULT);
            }
        }
        
        if (empty($errors)) {
            $result = $db->update('users', $updateData, 'id = ?', [$userId]);
            
            if ($result !== false) {
                setFlashMessage('success', 'اطلاعات کاربر بروزرسانی شد');
                redirect('index.php?page=users');
            } else {
                $errors[] = 'خطا در بروزرسانی';
            }
        }
    }
}
?>

<h2 class="mb-4"><i class="fas fa-user-edit ms-2"></i>ویرایش کاربر</h2>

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
                <label class="form-label">نام کاربری</label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                <small class="text-muted">نام کاربری قابل تغییر نیست</small>
            </div>
            
            <div class="mb-3">
                <label class="form-label">نام و نام خانوادگی <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">سمت</label>
                        <input type="text" class="form-control" name="position" value="<?php echo htmlspecialchars($user['position']); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">واحد</label>
                        <select class="form-select" name="department_id">
                            <option value="0">بدون واحد</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>" <?php echo ($dept['id'] == $user['department_id']) ? 'selected' : ''; ?>>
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
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>" <?php echo ($role['id'] == $user['role_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($role['display_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">ایمیل</label>
                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">تلفن</label>
                        <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">رمز عبور جدید (اختیاری)</label>
                        <input type="password" class="form-control" name="new_password">
                        <small class="text-muted">برای تغییر رمز عبور، رمز جدید را وارد کنید</small>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" name="has_signature" value="1" id="has_signature" 
                               <?php echo $user['has_signature'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="has_signature">حق امضا دارد</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" name="is_active" value="1" id="is_active"
                               <?php echo $user['is_active'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_active">فعال</label>
                    </div>
                </div>
            </div>
            
            <div class="mb-3" id="signature_level_div" style="display:<?php echo $user['has_signature'] ? 'block' : 'none'; ?>;">
                <label class="form-label">سطح امضا</label>
                <input type="number" class="form-control" name="signature_level" min="1" max="5" value="<?php echo $user['signature_level']; ?>">
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">بروزرسانی</button>
                <a href="index.php?page=users" class="btn btn-secondary">انصراف</a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('has_signature').addEventListener('change', function() {
    document.getElementById('signature_level_div').style.display = this.checked ? 'block' : 'none';
});
</script>