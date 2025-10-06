<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - صفحه یافت نشد</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Vazirmatn', Tahoma, Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .error-container {
            text-align: center;
            color: white;
            max-width: 600px;
            padding: 40px;
        }
        
        .error-code {
            font-size: 150px;
            font-weight: bold;
            line-height: 1;
            text-shadow: 5px 5px 10px rgba(0,0,0,0.3);
            animation: float 3s ease-in-out infinite;
        }
        
        .error-icon {
            font-size: 100px;
            margin-bottom: 20px;
            animation: shake 2s ease-in-out infinite;
        }
        
        .error-title {
            font-size: 32px;
            margin: 20px 0;
            font-weight: bold;
        }
        
        .error-message {
            font-size: 18px;
            margin-bottom: 30px;
            opacity: 0.9;
        }
        
        .btn-home {
            background: white;
            color: #667eea;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .btn-home:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
            color: #764ba2;
        }
        
        .suggestions {
            margin-top: 40px;
            text-align: right;
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }
        
        .suggestions h5 {
            margin-bottom: 15px;
        }
        
        .suggestions ul {
            list-style: none;
            padding: 0;
        }
        
        .suggestions li {
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .suggestions li:last-child {
            border-bottom: none;
        }
        
        .suggestions a {
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .suggestions a:hover {
            padding-right: 10px;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
        
        @keyframes shake {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(-5deg); }
            75% { transform: rotate(5deg); }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon">
            <i class="fas fa-search"></i>
        </div>
        
        <div class="error-code">404</div>
        
        <h1 class="error-title">صفحه مورد نظر یافت نشد!</h1>
        
        <p class="error-message">
            متأسفانه صفحه‌ای که به دنبال آن هستید وجود ندارد یا منتقل شده است.
        </p>
        
        <a href="<?php echo SITE_URL; ?>/index.php" class="btn-home">
            <i class="fas fa-home ms-2"></i>بازگشت به صفحه اصلی
        </a>
        
        <div class="suggestions">
            <h5><i class="fas fa-lightbulb ms-2"></i>پیشنهادات:</h5>
            <ul>
                <li>
                    <i class="fas fa-chevron-left ms-2"></i>
                    <a href="<?php echo SITE_URL; ?>/index.php?page=dashboard">داشبورد</a>
                </li>
                <li>
                    <i class="fas fa-chevron-left ms-2"></i>
                    <a href="<?php echo SITE_URL; ?>/index.php?page=letters&type=outbox">نامه‌های صادره</a>
                </li>
                <li>
                    <i class="fas fa-chevron-left ms-2"></i>
                    <a href="<?php echo SITE_URL; ?>/index.php?page=letters&type=inbox">نامه‌های وارده</a>
                </li>
                <li>
                    <i class="fas fa-chevron-left ms-2"></i>
                    <a href="<?php echo SITE_URL; ?>/index.php?page=profile">پروفایل کاربری</a>
                </li>
            </ul>
        </div>
    </div>
</body>
</html>