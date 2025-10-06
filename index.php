<?php
/**
 * روتر اصلی سیستم
 */
ob_start(); // این خط را اضافه کنید
session_start();
// بارگذاری تنظیمات
require_once 'config.php';

// بارگذاری توابع کمکی
require_once INCLUDES_PATH . '/functions.php';

// دریافت صفحه درخواستی
$page = getParam('page', 'dashboard');
$action = getParam('action', 'index');

// لیست صفحات عمومی (بدون نیاز به لاگین)
$publicPages = ['login', 'forgot-password'];

// بررسی لاگین برای صفحات خصوصی
if (!in_array($page, $publicPages)) {
    requireLogin();
}

// مسیر فایل صفحه
$pagePath = PAGES_PATH . '/' . $page . '.php';

// اگر صفحه وجود نداشت
if (!file_exists($pagePath)) {
    $pagePath = PAGES_PATH . '/404.php';
}

// بارگذاری هدر (برای صفحات داخلی)
if (!in_array($page, $publicPages)) {
    require_once INCLUDES_PATH . '/header.php';
}

// بارگذاری صفحه
require_once $pagePath;

// بارگذاری فوتر (برای صفحات داخلی)
if (!in_array($page, $publicPages)) {
    require_once INCLUDES_PATH . '/footer.php';
}
