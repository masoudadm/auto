<?php
/**
 * فایل تنظیمات سیستم اتوماسیون اداری
 * نسخه: 1.0
 */

// شروع Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تنظیمات خطا (در محیط تولید باید خاموش شود)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/php_errors.log');

// تنظیمات دیتابیس
define('DB_HOST', 'localhost');
define('DB_USER', 'admin_auto');
define('DB_PASS', 'Qaz!@#wsx123');
define('DB_NAME', 'admin_auto');
define('DB_CHARSET', 'utf8mb4');

// تنظیمات سایت
define('SITE_URL', 'http://localhost/office_automation');
define('BASE_PATH', __DIR__);
define('SITE_NAME', 'سیستم اتوماسیون اداری');

// مسیرها
define('CORE_PATH', BASE_PATH . '/core');
define('INCLUDES_PATH', BASE_PATH . '/includes');
define('PAGES_PATH', BASE_PATH . '/pages');
define('LIBRARIES_PATH', BASE_PATH . '/libraries');
define('ASSETS_PATH', BASE_PATH . '/assets');
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('LOGS_PATH', BASE_PATH . '/logs');

// مسیرهای آپلود
define('LETTERS_UPLOAD_PATH', UPLOAD_PATH . '/letters');
define('SIGNATURES_UPLOAD_PATH', UPLOAD_PATH . '/signatures');
define('AVATARS_UPLOAD_PATH', UPLOAD_PATH . '/avatars');
define('TEMPLATES_UPLOAD_PATH', UPLOAD_PATH . '/templates');

// تنظیمات فایل
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'zip', 'rar']);

// تنظیمات امنیتی
define('SESSION_TIMEOUT', 3600); // 1 ساعت
define('PASSWORD_MIN_LENGTH', 6);
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCK_TIME', 900); // 15 دقیقه

// تنظیمات نامه
define('LETTER_NUMBER_PREFIX', 'LTR');
define('LETTER_NUMBER_YEAR_FORMAT', 'Y'); // سال شمسی

// تنظیمات تفویض
define('DELEGATION_MAX_DAYS', 90); // حداکثر 90 روز
define('DELEGATION_REQUIRE_REASON', true);
define('DELEGATION_PREVENT_CHAIN', true); // جلوگیری از تفویض زنجیره‌ای

// تنظیمات زمان
date_default_timezone_set('Asia/Tehran');
define('PERSIAN_CALENDAR', true);

// تنظیمات چاپ
define('PRINT_WATERMARK_TEXT', 'کپی');
define('PDF_MARGIN_TOP', 15);
define('PDF_MARGIN_BOTTOM', 15);
define('PDF_MARGIN_LEFT', 10);
define('PDF_MARGIN_RIGHT', 10);

// توکن امنیتی
if (!defined('CSRF_TOKEN_NAME')) {
    define('CSRF_TOKEN_NAME', 'csrf_token');
}

// ایجاد توکن CSRF
if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
    $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
}

// تابع دریافت توکن
function getCsrfToken() {
    return $_SESSION[CSRF_TOKEN_NAME] ?? '';
}

// تابع بررسی توکن
function verifyCsrfToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

// ایجاد پوشه‌های مورد نیاز
$directories = [
    UPLOAD_PATH,
    LETTERS_UPLOAD_PATH,
    SIGNATURES_UPLOAD_PATH,
    AVATARS_UPLOAD_PATH,
    TEMPLATES_UPLOAD_PATH,
    LOGS_PATH
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// بارگذاری کلاس‌های هسته
spl_autoload_register(function ($class) {
    $file = CORE_PATH . '/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});