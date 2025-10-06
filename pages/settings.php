<?php
requireLogin();
requirePermission('settings_view');

$db = Database::getInstance();
$errors = [];
$success = false;

if (isPost() && getParam('action') === 'update_settings') {
    $site_name = getParam('site_name', '');
    $max_file_size = getParam('max_file_size', 5242880);
    $session_timeout = getParam('session_timeout', 3600);
    
    updateSetting('site_name', $site_name);
    updateSetting('max_file_size', $max_file_size);
    updateSetting('session_timeout', $session_timeout);
    
    setFlashMessage('success', 'تنظیمات بروزرسانی شد');
    redirect('index.php?page=settings');
}

$settings = $db->fetchAll("SELECT * FROM settings ORDER BY category, setting_key");
?>

<h2 class="mb-4"><i class="fas fa-cog ms-2"></i>تنظیمات سیستم</h2>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="update_settings">
            
            <h5 class="mb-3">تنظیمات عمومی</h5>
            
            <div class="mb-3">
                <label class="form-label">نام سازمان</label>
                <input type="text" class="form-control" name="site_name" value="<?php echo getSetting('site_name'); ?>">
            </div>
            
            <hr>
            
            <h5 class="mb-3">تنظیمات آپلود</h5>
            
            <div class="mb-3">
                <label class="form-label">حداکثر حجم فایل (بایت)</label>
                <input type="number" class="form-control" name="max_file_size" value="<?php echo getSetting('max_file_size', 5242880); ?>">
                <small class="text-muted">پیش‌فرض: 5242880 (5MB)</small>
            </div>
            
            <hr>
            
            <h5 class="mb-3">تنظیمات امنیتی</h5>
            
            <div class="mb-3">
                <label class="form-label">مدت زمان نشست (ثانیه)</label>
                <input type="number" class="form-control" name="session_timeout" value="<?php echo getSetting('session_timeout', 3600); ?>">
                <small class="text-muted">پیش‌فرض: 3600 (1 ساعت)</small>
            </div>
            
            <button type="submit" class="btn btn-primary">ذخیره تنظیمات</button>
        </form>
    </div>
</div>