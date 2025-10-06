<?php
/**
 * اسکریپت ریست رمز ادمین
 * بعد از استفاده حتماً این فایل را حذف کنید!
 */

// تنظیمات دیتابیس را مستقیم وارد کنید
$db_host = 'localhost';
$db_user = 'admin_auto';
$db_pass = 'Qaz!@#wsx123';
$db_name = 'admin_auto';

try {
    // اتصال به دیتابیس
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

    if ($conn->connect_error) {
        die("خطا در اتصال: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");

    // تولید هش رمز جدید
    $newPassword = password_hash('admin123', PASSWORD_DEFAULT);

    // بروزرسانی رمز
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->bind_param("s", $newPassword);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo "<h2 style='color:green;'>✓ رمز عبور با موفقیت تغییر یافت!</h2>";
            echo "<p><strong>نام کاربری:</strong> admin</p>";
            echo "<p><strong>رمز عبور جدید:</strong> admin123</p>";
            echo "<hr>";
            echo "<p style='color:red;'><strong>هشدار:</strong> این فایل را الان حذف کنید!</p>";
            echo "<a href='index.php?page=login' style='display:inline-block; padding:10px 20px; background:#667eea; color:white; text-decoration:none; border-radius:5px;'>ورود به سیستم</a>";
        } else {
            echo "<h2 style='color:orange;'>کاربر admin یافت نشد!</h2>";

            // ایجاد کاربر جدید
            echo "<p>در حال ایجاد کاربر admin...</p>";

            $insertStmt = $conn->prepare("INSERT INTO users (username, password, fullname, role_id, has_signature, signature_level, is_active) VALUES ('admin', ?, 'مدیر سیستم', 1, 1, 5, 1)");
            $insertStmt->bind_param("s", $newPassword);

            if ($insertStmt->execute()) {
                echo "<h2 style='color:green;'>✓ کاربر admin ایجاد شد!</h2>";
                echo "<p><strong>نام کاربری:</strong> admin</p>";
                echo "<p><strong>رمز عبور:</strong> admin123</p>";
            } else {
                echo "<h2 style='color:red;'>خطا: " . $insertStmt->error . "</h2>";
            }

            $insertStmt->close();
        }
    } else {
        echo "<h2 style='color:red;'>خطا در بروزرسانی: " . $stmt->error . "</h2>";
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo "<h2 style='color:red;'>خطا: " . $e->getMessage() . "</h2>";
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>ریست رمز عبور</title>
    <style>
        body { font-family: Tahoma; padding: 50px; background: #f5f5f5; }
    </style>
</head>
<body>
</body>
</html>
