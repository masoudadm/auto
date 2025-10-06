<?php
requireLogin();
requirePermission('department_manage');

$db = Database::getInstance();
$errors = [];

$deptId = getParam('id', 0);
$dept = $db->fetchOne("SELECT * FROM departments WHERE id = ?", [$deptId]);

if (!$dept) {
    setFlashMessage('error', 'واحد یافت نشد');
    redirect('index.php?page=departments');
}

$departments = $db->fetchAll("SELECT * FROM departments WHERE id != ? ORDER BY name", [$deptId]);
$users = $db->fetchAll("SELECT id, fullname FROM users WHERE is_active = 1 ORDER BY fullname");

if (isPost()) {
    $name = getParam('name', '');
    $code = getParam('code', '');
    $parent_id = getParam('parent_id', 0);
    $manager_id = getParam('manager_id', 0);
    $description = getParam('description', '');
    $phone = getParam('phone', '');
    $email = getParam('email', '');
    $is_active = getParam('is_active', 0);
    
    if (empty($name)) {
        $errors[] = 'نام واحد الزامی است';
    }
    
    if (empty($errors)) {
        $result = $db->update('departments', [
            'name' => $name,
            'code' => $code,
            'parent_id' => $parent_id > 0 ? $parent_id : null,
            'manager_id' => $manager_id > 0 ? $manager_id : null,
            'description' => $description,
            'phone' => $phone,
            'email' => $email,
            'is_active' => $is_active
        ], 'id = ?', [$deptId]);
        
        if ($result !== false) {
            setFlashMessage('success', 'واحد بروزرسانی شد');
            redirect('index.php?page=departments');
        } else {
            $errors[] = 'خطا در بروزرسانی';
        }
    }
}
?>

<h2 class="mb-4"><i class="fas fa-edit ms-2"></i>ویرایش واحد</h2>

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
                <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($dept['name']); ?>" required>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">کد واحد</label>
                        <input type="text" class="form-control" name="code" value="<?php echo htmlspecialchars($dept['code']); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">واحد والد</label>
                        <select class="form-select" name="parent_id">
                            <option value="0">بدون والد</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?php echo $d['id']; ?>" <?php echo ($d['id'] == $dept['parent_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($d['name']); ?>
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
                    <?php foreach ($users as $u): ?>
                        <option value="<?php echo $u['id']; ?>" <?php echo ($u['id'] == $dept['manager_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($u['fullname']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">تلفن</label>
                        <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($dept['phone']); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">ایمیل</label>
                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($dept['email']); ?>">
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">توضیحات</label>
                <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($dept['description']); ?></textarea>
            </div>
            
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" name="is_active" value="1" id="is_active"
                       <?php echo $dept['is_active'] ? 'checked' : ''; ?>>
                <label class="form-check-label" for="is_active">فعال</label>
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">بروزرسانی</button>
                <a href="index.php?page=departments" class="btn btn-secondary">انصراف</a>
            </div>
        </form>
    </div>
</div>