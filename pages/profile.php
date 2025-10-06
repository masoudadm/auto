<?php
requireLogin();

$auth = Auth::getInstance();
$db = Database::getInstance();
$currentUser = $auth->getCurrentUser();

$errors = [];
$success = false;

if (isPost() && getParam('action') === 'update_profile') {
    $fullname = getParam('fullname', '');
    $email = getParam('email', '');
    $phone = getParam('phone', '');
    
    if (empty($fullname)) {
        $errors[] = 'نام و نام خانوادگی الزامی است';
    }
    
    if (empty($errors)) {
        $result = $db->update('users', [
            'fullname' => $fullname,
            'email' => $email,
            'phone' => $phone
        ], 'id = ?', [$currentUser['id']]);
        
        if ($result) {
            setFlashMessage('success', 'اطلاعات با موفقیت بروزرسانی شد');
            redirect('index.php?page=profile');
        }
    }
}

if (isPost() && getParam('action') === 'change_password') {
    $old_password = getParam('old_password', '');
    $new_password = getParam('new_password', '');
    $confirm_password = getParam('confirm_password', '');
    
    if (empty($old_password) || empty($new_password)) {
        $errors[] = 'تمام فیلدها الزامی است';
    } elseif ($new_password !== $confirm_password) {
        $errors[] = 'رمز عبور جدید و تکرار آن مطابقت ندارند';
    } elseif (strlen($new_password) < 6) {
        $errors[] = 'رمز عبور باید حداقل 6 کاراکتر باشد';
    } else {
        $result = $auth->changePassword($currentUser['id'], $old_password, $new_password);
        if ($result['success']) {
            setFlashMessage('success', $result['message']);
            redirect('index.php?page=profile');
        } else {
            $errors[] = $result['message'];
        }
    }
}

$currentUser = $auth->getCurrentUser();
?>

<h2 class="mb-4"><i class="fas fa-user ms-2"></i>پروفایل کاربری</h2>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <ul class="mb-0">
        <?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-light">
                <h5 class="mb-0">اطلاعات شخصی</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="mb-3">
                        <label class="form-label">نام کاربری</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($currentUser['username']); ?>" disabled>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">نام و نام خانوادگی</label>
                        <input type="text" class="form-control" name="fullname" value="<?php echo htmlspecialchars($currentUser['fullname']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">ایمیل</label>
                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($currentUser['email']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">تلفن</label>
                        <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($currentUser['phone']); ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">بروزرسانی اطلاعات</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-light">
                <h5 class="mb-0">تغییر رمز عبور</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="mb-3">
                        <label class="form-label">رمز عبور فعلی</label>
                        <input type="password" class="form-control" name="old_password" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">رمز عبور جدید</label>
                        <input type="password" class="form-control" name="new_password" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">تکرار رمز عبور جدید</label>
                        <input type="password" class="form-control" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-warning">تغییر رمز عبور</button>
                </form>
            </div>
        </div>
    </div>
</div>