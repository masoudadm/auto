<?php
function redirect($url) {
    if (!headers_sent()) {
        header("Location: " . $url);
        exit;
    } else {
        echo "<script>window.location.href='{$url}';</script>";
        exit;
    }
}
function e($string) {
    if ($string === null || $string === '') {
        return '';
    }
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}
/**
 * پاکسازی ورودی
 */
function sanitize($data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = sanitize($value);
        }
        return $data;
    }

    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * نمایش پیام‌های Flash
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

function displayFlashMessage() {
    $message = getFlashMessage();
    if ($message) {
        $types = [
            'success' => 'alert-success',
            'error' => 'alert-danger',
            'warning' => 'alert-warning',
            'info' => 'alert-info'
        ];
        $class = $types[$message['type']] ?? 'alert-info';

        echo "<div class='alert {$class} alert-dismissible fade show' role='alert'>";
        echo htmlspecialchars($message['message']);
        echo "<button type='button' class='btn-close' data-bs-dismiss='alert'></button>";
        echo "</div>";
    }
}

/**
 * بررسی لاگین
 */
function requireLogin() {
    $auth = Auth::getInstance();
    if (!$auth->isLoggedIn()) {
        setFlashMessage('warning', 'لطفاً ابتدا وارد سیستم شوید.');
        redirect('index.php?page=login');
    }
}

/**
 * بررسی مجوز
 */
function requirePermission($permissionName) {
    requireLogin();

    $auth = Auth::getInstance();
    $permission = Permission::getInstance();
    $userId = $auth->getCurrentUserId();

    if (!$permission->hasPermission($userId, $permissionName)) {
        // بررسی تفویض
        $delegation = Delegation::getInstance();
        $delegationId = $delegation->hasPermissionViaDelegation($userId, $permissionName);

        if (!$delegationId) {
            setFlashMessage('error', 'شما به این بخش دسترسی ندارید.');
            redirect('index.php?page=dashboard');
        }
    }
}

/**
 * فرمت سایز فایل
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' Bytes';
    }
}

/**
 * تولید شماره نامه (اصلاح شده - بدون race condition)
 */
function generateLetterNumber($type = 'outbox') {
    $db = Database::getInstance();
    $year = PersianDate::format(time(), 'Y');

    // استفاده از transaction برای جلوگیری از race condition
    $db->beginTransaction();

    try {
        // شمارنده امسال با قفل
        $count = $db->fetchColumn(
            "SELECT COUNT(*) FROM letters
             WHERE letter_type = ?
             AND letter_number IS NOT NULL
             AND date_shamsi LIKE ?
             FOR UPDATE",
            [$type, $year . '%']
        );

        $number = ($count ?? 0) + 1;

        $prefix = LETTER_NUMBER_PREFIX;
        $typeCode = [
            'inbox' => 'IN',
            'outbox' => 'OUT',
            'internal' => 'INT'
        ];

        $letterNumber = $prefix . '-' . ($typeCode[$type] ?? 'GEN') . '-' . $year . '-' . str_pad($number, 5, '0', STR_PAD_LEFT);

        $db->commit();

        return $letterNumber;

    } catch (Exception $e) {
        $db->rollback();

        // در صورت خطا، یک شماره یونیک با timestamp تولید کن
        $typeCode = [
            'inbox' => 'IN',
            'outbox' => 'OUT',
            'internal' => 'INT'
        ];
        return LETTER_NUMBER_PREFIX . '-' . ($typeCode[$type] ?? 'GEN') . '-' . $year . '-' . time();
    }
}

/**
 * آپلود فایل
 */
function uploadFile($file, $destination, $allowedTypes = null) {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'خطای نامعتبر'];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['success' => false, 'message' => 'حجم فایل بیش از حد مجاز است'];
        case UPLOAD_ERR_NO_FILE:
            return ['success' => false, 'message' => 'فایلی انتخاب نشده است'];
        default:
            return ['success' => false, 'message' => 'خطای ناشناخته در آپلود'];
    }

    // بررسی حجم
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'حجم فایل بیش از ' . formatFileSize(MAX_FILE_SIZE) . ' است'];
    }

    // بررسی پسوند
    $allowedExts = $allowedTypes ?? ALLOWED_EXTENSIONS;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExts)) {
        return ['success' => false, 'message' => 'فرمت فایل مجاز نیست'];
    }

    // تولید نام یکتا
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $filepath = $destination . '/' . $filename;

    // اطمینان از وجود پوشه
    if (!is_dir($destination)) {
        mkdir($destination, 0755, true);
    }

    // انتقال فایل
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => false, 'message' => 'خطا در ذخیره فایل'];
    }

    return [
        'success' => true,
        'filename' => $filename,
        'filepath' => $filepath,
        'original_name' => $file['name'],
        'size' => $file['size'],
        'extension' => $ext
    ];
}

/**
 * حذف فایل
 */
function deleteFile($filepath) {
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}

/**
 * تبدیل عدد انگلیسی به فارسی
 */
function en2fa($string) {
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    return str_replace($english, $persian, $string);
}

/**
 * تبدیل عدد فارسی به انگلیسی
 */
function fa2en($string) {
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    return str_replace($persian, $english, $string);
}

/**
 * فرمت نمایش تاریخ
 */
function formatDate($date, $format = 'Y/m/d') {
    if (empty($date)) {
        return '-';
    }

    if (is_numeric($date)) {
        return PersianDate::format($date, $format);
    }

    $timestamp = strtotime($date);
    if ($timestamp) {
        return PersianDate::format($timestamp, $format);
    }

    return $date;
}

/**
 * زمان نسبی (مثلاً: 2 ساعت پیش)
 */
function timeAgo($datetime) {
    $timestamp = is_numeric($datetime) ? $datetime : strtotime($datetime);
    $diff = time() - $timestamp;

    if ($diff < 60) {
        return 'لحظاتی پیش';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' دقیقه پیش';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' ساعت پیش';
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        return $days . ' روز پیش';
    } else {
        return formatDate($timestamp);
    }
}

/**
 * برش متن
 */
function truncate($text, $length = 100, $suffix = '...') {
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length) . $suffix;
}

/**
 * هایلایت کلمات جستجو
 */
function highlightSearch($text, $search) {
    if (empty($search)) {
        return $text;
    }

    $pattern = '/' . preg_quote($search, '/') . '/ui';
    return preg_replace($pattern, '<mark>$0</mark>', $text);
}

/**
 * دریافت آواتار کاربر
 */
function getUserAvatar($user, $size = 48) {
    if (!empty($user['avatar']) && file_exists(AVATARS_UPLOAD_PATH . '/' . $user['avatar'])) {
        return SITE_URL . '/uploads/avatars/' . $user['avatar'];
    }

    // آواتار پیش‌فرض با حرف اول نام
    $initial = mb_substr($user['fullname'], 0, 1);
    return "https://ui-avatars.com/api/?name=" . urlencode($initial) . "&size={$size}&background=random";
}

/**
 * نمایش وضعیت نامه
 */
function getLetterStatusBadge($status) {
    $badges = [
        'draft' => '<span class="badge bg-secondary">پیش‌نویس</span>',
        'pending' => '<span class="badge bg-warning">در انتظار</span>',
        'in_progress' => '<span class="badge bg-info">در جریان</span>',
        'signed' => '<span class="badge bg-primary">امضا شده</span>',
        'sent' => '<span class="badge bg-success">ارسال شده</span>',
        'archived' => '<span class="badge bg-dark">بایگانی شده</span>',
        'rejected' => '<span class="badge bg-danger">رد شده</span>'
    ];

    return $badges[$status] ?? '<span class="badge bg-light">نامشخص</span>';
}

/**
 * نمایش اولویت نامه
 */
function getLetterPriorityBadge($priority) {
    $badges = [
        'normal' => '<span class="badge bg-secondary">عادی</span>',
        'urgent' => '<span class="badge bg-warning">فوری</span>',
        'very_urgent' => '<span class="badge bg-danger">خیلی فوری</span>'
    ];

    return $badges[$priority] ?? '<span class="badge bg-light">نامشخص</span>';
}

/**
 * لاگ خطا
 */
function logError($message, $file = 'errors.log') {
    $logFile = LOGS_PATH . '/' . $file;
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] {$message}\n";
    error_log($logMessage, 3, $logFile);
}

/**
 * دریافت IP کاربر
 */
function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}

/**
 * ارسال اعلان
 */
function sendNotification($userId, $type, $title, $message, $link = null, $relatedLetterId = null) {
    $db = Database::getInstance();
    return $db->insert('notifications', [
        'user_id' => $userId,
        'type' => $type,
        'title' => $title,
        'message' => $message,
        'link' => $link,
        'related_letter_id' => $relatedLetterId
    ]);
}

/**
 * دریافت تعداد اعلان‌های خوانده نشده
 */
function getUnreadNotificationsCount($userId) {
    $db = Database::getInstance();
    return $db->fetchColumn(
        "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0",
        [$userId]
    );
}

/**
 * نمایش خطا در محیط توسعه
 */
function debugDump($var, $die = false) {
    echo '<pre style="direction:ltr; text-align:left; background:#f5f5f5; padding:10px; border:1px solid #ddd;">';
    var_dump($var);
    echo '</pre>';
    if ($die) die();
}

/**
 * چک کردن AJAX
 */
function isAjax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

/**
 * پاسخ JSON
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * بررسی نوع درخواست
 */
function isPost() {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function isGet() {
    return $_SERVER['REQUEST_METHOD'] === 'GET';
}

/**
 * دریافت پارامتر از GET/POST (اصلاح شده)
 */
function getParam($key, $default = null, $method = 'REQUEST') {
    $data = $_REQUEST;

    if ($method === 'GET') {
        $data = $_GET;
    } elseif ($method === 'POST') {
        $data = $_POST;
    }

    // بررسی دقیق‌تر - حتی اگر مقدار 0 یا رشته خالی باشد برگردان
    if (array_key_exists($key, $data)) {
        return sanitize($data[$key]);
    }

    return $default;
}

/**
 * تولید رشته تصادفی
 */
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * اعتبارسنجی ایمیل
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * اعتبارسنجی شماره موبایل
 */
function isValidMobile($mobile) {
    return preg_match('/^09[0-9]{9}$/', $mobile);
}

/**
 * دریافت تنظیمات
 */
function getSetting($key, $default = null) {
    static $settings = [];

    if (empty($settings)) {
        $db = Database::getInstance();
        $rows = $db->fetchAll("SELECT setting_key, setting_value FROM settings");
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }

    return $settings[$key] ?? $default;
}

/**
 * بروزرسانی تنظیمات
 */
function updateSetting($key, $value) {
    $db = Database::getInstance();
    $exists = $db->fetchOne("SELECT id FROM settings WHERE setting_key = ?", [$key]);

    if ($exists) {
        return $db->update('settings', ['setting_value' => $value], 'setting_key = ?', [$key]);
    } else {
        return $db->insert('settings', ['setting_key' => $key, 'setting_value' => $value]);
    }
}
