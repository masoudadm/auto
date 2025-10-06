<?php
require_once 'config.php';
require_once INCLUDES_PATH . '/functions.php';

if (function_exists('e')) {
    echo "✅ تابع e() وجود دارد<br>";
    echo "تست 1: " . e("سلام") . "<br>";
    echo "تست 2 (null): " . e(null) . "<br>";
    echo "✅ همه چیز OK است!";
} else {
    echo "❌ تابع e() یافت نشد!";
}