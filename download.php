<?php
/**
 * فایل دانلود پیوست‌ها
 * مسیر: /download.php
 */

require_once 'config.php';
require_once INCLUDES_PATH . '/functions.php';

// بررسی لاگین
requireLogin();

$fileId = getParam('id', 0);

if ($fileId <= 0) {
    die('شناسه فایل نامعتبر است');
}

$db = Database::getInstance();
$auth = Auth::getInstance();
$permission = Permission::getInstance();
$currentUser = $auth->getCurrentUser();

// دریافت اطلاعات فایل
$file = $db->fetchOne(
    "SELECT * FROM letter_attachments WHERE id = ?",
    [$fileId]
);

if (!$file) {
    die('فایل یافت نشد');
}

// دریافت اطلاعات نامه
$letter = $db->fetchOne(
    "SELECT * FROM letters WHERE id = ?",
    [$file['letter_id']]
);

if (!$letter) {
    die('نامه مرتبط با این فایل یافت نشد');
}

// بررسی دسترسی به نامه و فایل
$hasAccess = false;

// سازنده نامه
if ($letter['creator_id'] == $currentUser['id']) {
    $hasAccess = true;
}

// دسترسی به همه نامه‌ها
if ($permission->hasPermission($currentUser['id'], 'letter_view_all')) {
    $hasAccess = true;
}

// دسترسی به نامه‌های واحد
if ($permission->hasPermission($currentUser['id'], 'letter_view_department')) {
    if ($letter['department_id'] == $currentUser['department_id']) {
        $hasAccess = true;
    }
}

// بررسی دسترسی دانلود
if ($hasAccess) {
    if (!$permission->hasPermission($currentUser['id'], 'download_attachments')) {
        $hasAccess = false;
    }
}

// بررسی تفویض
if (!$hasAccess) {
    $delegation = Delegation::getInstance();
    $delegationId = $delegation->hasPermissionViaDelegation($currentUser['id'], 'download_attachments');
    if ($delegationId) {
        $hasAccess = true;
    }
}

if (!$hasAccess) {
    die('شما به این فایل دسترسی ندارید');
}

// بررسی وجود فایل در سرور
if (!file_exists($file['file_path'])) {
    logError("File not found on server: " . $file['file_path']);
    die('فایل در سرور یافت نشد. لطفاً با مدیر سیستم تماس بگیرید.');
}

// ثبت لاگ دانلود (اختیاری)
$db->insert('activity_logs', [
    'user_id' => $currentUser['id'],
    'action' => 'download_attachment',
    'table_name' => 'letter_attachments',
    'record_id' => $fileId,
    'ip_address' => getUserIP(),
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
]);

// تنظیم هدرها برای دانلود
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($file['original_name']) . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($file['file_path']));

// پاک کردن بافر خروجی
ob_clean();
flush();

// ارسال فایل
readfile($file['file_path']);

exit;