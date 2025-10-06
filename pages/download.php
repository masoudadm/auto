<?php
require_once 'config.php';
require_once INCLUDES_PATH . '/functions.php';

requireLogin();

$fileId = getParam('id', 0);
$db = Database::getInstance();

$file = $db->fetchOne(
    "SELECT * FROM letter_attachments WHERE id = ?",
    [$fileId]
);

if (!$file) {
    die('فایل یافت نشد');
}

// بررسی دسترسی به نامه
$auth = Auth::getInstance();
$permission = Permission::getInstance();
$currentUser = $auth->getCurrentUser();

$letter = $db->fetchOne("SELECT * FROM letters WHERE id = ?", [$file['letter_id']]);

$hasAccess = false;
if ($letter['creator_id'] == $currentUser['id']) {
    $hasAccess = true;
} elseif ($permission->hasPermission($currentUser['id'], 'download_attachments')) {
    $hasAccess = true;
}

if (!$hasAccess) {
    die('شما به این فایل دسترسی ندارید');
}

// دانلود فایل
if (file_exists($file['file_path'])) {
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $file['original_name'] . '"');
    header('Content-Length: ' . filesize($file['file_path']));
    readfile($file['file_path']);
    exit;
} else {
    die('فایل در سرور یافت نشد');
}