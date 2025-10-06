<?php
requireLogin();
requirePermission('delegation_create');

$auth = Auth::getInstance();
$delegation = Delegation::getInstance();
$permission = Permission::getInstance();
$db = Database::getInstance();
$currentUser = $auth->getCurrentUser();

$errors = [];
$success = false;

// دریافت لیست کاربران
$users = $db->fetchAll(
    "SELECT u.id, u.fullname, u.position, d.name as department_name
     FROM users u
     LEFT JOIN departments d ON u.department_id = d.id
     WHERE u.id != ? AND u.is_active = 1
     ORDER BY u.fullname",
    [$currentUser['id']]
);

// دریافت مجوزهای کاربر فعلی
$userPermissions = $permission->getUserPermissions($currentUser['id']);
$allPermissions = $permission->getPermissionsByCategory();

if (isPost()) {
    $data = [
        'delegator_id' => $currentUser['id'],
        'delegatee_id' => getParam('delegatee_id', 0),
        'delegation_type' => getParam('delegation_type', 'partial'),
        'start_date_shamsi' => fa2en(getParam('start_date_shamsi', '')),
        'end_date_shamsi' => fa2en(getParam('end_date_shamsi', '')),
        'auto_activate' => getParam('auto_activate', 0),
        'reason' => getParam('reason', ''),
        'notes' => getParam('notes', ''),
        'permissions' => getParam('permissions', []),
        'conditions' => []
    ];
    
    // شرایط (در صورت نیاز)
    if ($data['delegation_type'] === 'conditional') {
        $conditionTypes = getParam('condition_type', []);
        $conditionOperators = getParam('condition_operator', []);
        $conditionValues = getParam('condition_value', []);
        
        for ($i = 0; $i < count($conditionTypes); $i++) {
            if (!empty($conditionTypes[$i]) && !empty($conditionValues[$i])) {
                $data['conditions'][] = [
                    'type' => $conditionTypes[$i],
                    'operator' => $conditionOperators[$i] ?? 'equals',
                    'value' => $conditionValues[$i]
                ];
            }
        }
    }
    
    $result = $delegation->create($data);
    
    if ($result['success']) {
        setFlashMessage('success', $result['message']);
        redirect('index.php?page=delegations');
    } else {
        $errors[] = $result['message'];
    }
}
?>

<div class="mb-4">
    <h2><i class="fas fa-plus-circle ms-2"></i>ایجاد تفویض اختیار جدید</h2>
</div>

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
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="delegatee_id" class="form-label">انتخاب تفویض‌گیرنده <span class="text-danger">*</span></label>
                        <select class="form-select" id="delegatee_id" name="delegatee_id" required>
                            <option value="">انتخاب کنید...</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>">
                                    <?php echo htmlspecialchars($user['fullname']); ?>
                                    <?php if ($user['position']): ?>
                                        - <?php echo htmlspecialchars($user['position']); ?>
                                    <?php endif; ?>
                                    <?php if ($user['department_name']): ?>
                                        (<?php echo htmlspecialchars($user['department_name']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="delegation_type" class="form-label">نوع تفویض <span class="text-danger">*</span></label>
                        <select class="form-select" id="delegation_type" name="delegation_type" required>
                            <option value="partial">جزئی (انتخاب مجوزها)</option>
                            <option value="full">کامل (تمام مجوزها)</option>
                            <option value="conditional">شرطی (با شرایط خاص)</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="start_date_shamsi" class="form-label">تاریخ شروع <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="start_date_shamsi" name="start_date_shamsi" 
                               placeholder="مثال: 1403/08/15" value="<?php echo PersianDate::now('Y/m/d'); ?>" required>
                        <small class="text-muted">فرمت: سال/ماه/روز (1403/08/15)</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="end_date_shamsi" class="form-label">تاریخ پایان <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="end_date_shamsi" name="end_date_shamsi" 
                               placeholder="مثال: 1403/09/15" required>
                        <small class="text-muted">حداکثر <?php echo DELEGATION_MAX_DAYS; ?> روز</small>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="reason" class="form-label">
                    دلیل تفویض 
                    <?php if (DELEGATION_REQUIRE_REASON): ?>
                        <span class="text-danger">*</span>
                    <?php endif; ?>
                </label>
                <textarea class="form-control" id="reason" name="reason" rows="3" 
                          <?php echo DELEGATION_REQUIRE_REASON ? 'required' : ''; ?>
                          placeholder="مثال: مرخصی استعلاجی، سفر کاری، ..."></textarea>
            </div>
            
            <div class="mb-3">
                <label for="notes" class="form-label">یادداشت‌ها (اختیاری)</label>
                <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
            </div>
            
            <!-- مجوزها -->
            <div id="permissions-section" class="mb-3">
                <label class="form-label">انتخاب مجوزها</label>
                
                <?php foreach ($allPermissions as $category => $perms): ?>
                    <div class="card mb-2">
                        <div class="card-header">
                            <strong><?php echo ucfirst($category); ?></strong>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($perms as $perm): ?>
                                    <?php if (in_array($perm['name'], $userPermissions)): ?>
                                        <div class="col-md-6">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" 
                                                       name="permissions[]" value="<?php echo $perm['id']; ?>" 
                                                       id="perm_<?php echo $perm['id']; ?>">
                                                <label class="form-check-label" for="perm_<?php echo $perm['id']; ?>">
                                                    <?php echo htmlspecialchars($perm['display_name']); ?>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- شرایط -->
            <div id="conditions-section" class="mb-3" style="display: none;">
                <label class="form-label">شرایط تفویض</label>
                <div id="conditions-container">
                    <div class="row mb-2 condition-row">
                        <div class="col-md-3">
                            <select class="form-select" name="condition_type[]">
                                <option value="">نوع شرط...</option>
                                <option value="letter_type">نوع نامه</option>
                                <option value="department">واحد</option>
                                <option value="confidentiality">سطح محرمانگی</option>
                                <option value="priority">اولویت</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="condition_operator[]">
                                <option value="equals">برابر با</option>
                                <option value="not_equals">مخالف با</option>
                                <option value="in">یکی از</option>
                                <option value="not_in">هیچ‌کدام از</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="text" class="form-control" name="condition_value[]" placeholder="مقدار...">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-danger btn-sm remove-condition">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-secondary" id="add-condition">
                    <i class="fas fa-plus"></i> افزودن شرط
                </button>
            </div>
            
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="auto_activate" name="auto_activate" value="1">
                <label class="form-check-label" for="auto_activate">
                    فعال‌سازی خودکار در تاریخ شروع
                </label>
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save ms-2"></i>ایجاد تفویض
                </button>
                <a href="index.php?page=delegations" class="btn btn-secondary">
                    <i class="fas fa-times ms-2"></i>انصراف
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('delegation_type').addEventListener('change', function() {
    const permissionsSection = document.getElementById('permissions-section');
    const conditionsSection = document.getElementById('conditions-section');
    
    if (this.value === 'full') {
        permissionsSection.style.display = 'none';
        conditionsSection.style.display = 'none';
    } else if (this.value === 'conditional') {
        permissionsSection.style.display = 'block';
        conditionsSection.style.display = 'block';
    } else {
        permissionsSection.style.display = 'block';
        conditionsSection.style.display = 'none';
    }
});

// افزودن شرط جدید
document.getElementById('add-condition').addEventListener('click', function() {
    const container = document.getElementById('conditions-container');
    const template = container.querySelector('.condition-row').cloneNode(true);
    template.querySelectorAll('input, select').forEach(el => el.value = '');
    container.appendChild(template);
});

// حذف شرط
document.addEventListener('click', function(e) {
    if (e.target.closest('.remove-condition')) {
        const rows = document.querySelectorAll('.condition-row');
        if (rows.length > 1) {
            e.target.closest('.condition-row').remove();
        }
    }
});
</script>