<?php
/**
 * حذف پیوست نامه
 * مسیر: ajax/delete-attachment.php
 */

require_once '../config.php';
require_once INCLUDES_PATH . '/functions.php';

header('Content-Type: application/json; charset=utf-8');

if (!isAjax() || !isPost()) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

requireLogin();

$auth = Auth::getInstance();
$db = Database::getInstance();
$permission = Permission::getInstance();
$currentUser = $auth->getCurrentUser();

// دریافت داده‌ها
$input = json_decode(file_get_contents('php://input'), true);
$attachmentId = $input['id'] ?? 0;

if ($attachmentId <= 0) {
    echo json_encode(['success' => false, 'message' => 'شناسه نامعتبر']);
    exit;
}

// دریافت اطلاعات پیوست
$attachment = $db->fetchOne(
    "SELECT * FROM letter_attachments WHERE id = ?",
    [$attachmentId]
);

if (!$attachment) {
    echo json_encode(['success' => false, 'message' => 'پیوست یافت نشد']);
    exit;
}

// دریافت اطلاعات نامه
$letter = $db->fetchOne(
    "SELECT * FROM letters WHERE id = ?",
    [$attachment['letter_id']]
);

if (!$letter) {
    echo json_encode(['success' => false, 'message' => 'نامه یافت نشد']);
    exit;
}

// بررسی دسترسی
$canDelete = false;

if ($letter['creator_id'] == $currentUser['id'] && $letter['status'] === 'draft') {
    if ($permission->hasPermission($currentUser['id'], 'letter_edit_own')) {
        $canDelete = true;
    }
} elseif ($permission->hasPermission($currentUser['id'], 'letter_edit_all')) {
    $canDelete = true;
}

if (!$canDelete) {
    echo json_encode(['success' => false, 'message' => 'شما مجاز به حذف این پیوست نیستید']);
    exit;
}

// حذف فایل از سرور
if (file_exists($attachment['file_path'])) {
    unlink($attachment['file_path']);
}

// حذف از دیتابیس
$db->delete('letter_attachments', 'id = ?', [$attachmentId]);

// بروزرسانی تعداد پیوست‌ها
$remainingCount = $db->fetchColumn(
    "SELECT COUNT(*) FROM letter_attachments WHERE letter_id = ?",
    [$letter['id']]
);

$db->update('letters', [
    'has_attachments' => $remainingCount > 0 ? 1 : 0,
    'attachment_count' => $remainingCount
], 'id = ?', [$letter['id']]);

echo json_encode([
    'success' => true,
    'message' => 'پیوست حذف شد',
    'remaining_count' => $remainingCount
]);