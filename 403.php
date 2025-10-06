<?php
http_response_code(403);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - دسترسی غیرمجاز</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Vazirmatn', Tahoma, Arial, sans-serif;
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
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
        }
        
        .error-icon {
            font-size: 100px;
            margin-bottom: 20px;
            animation: pulse 2s ease-in-out infinite;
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
            color: #e74c3c;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            margin: 5px;
        }
        
        .btn-home:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
            color: #c0392b;
        }
        
        .warning-box {
            margin-top: 40px;
            background: rgba(255,255,255,0.15);
            padding: 20px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255,255,255,0.3);
        }
        
        .warning-box h5 {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .warning-box ul {
            list-style: none;
            padding: 0;
            text-align: right;
        }
        
        .warning-box li {
            padding: 8px 0;
            display: flex;
            align-items: center;
        }
        
        .warning-box li i {
            margin-left: 10px;
            color: #ffd700;
        }
        
        @keyframes pulse {
            0%, 100% { 
                transform: scale(1);
                opacity: 1;
            }
            50% { 
                transform: scale(1.1);
                opacity: 0.8;
            }
        }
        
        .shield-icon {
            display: inline-block;
            position: relative;
        }
        
        .shield-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 120%;
            height: 120%;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            animation: ripple 2s infinite;
        }
        
        @keyframes ripple {
            0% {
                width: 120%;
                height: 120%;
                opacity: 1;
            }
            100% {
                width: 200%;
                height: 200%;
                opacity: 0;
            }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon shield-icon">
            <i class="fas fa-shield-alt"></i>
        </div>
        
        <div class="error-code">403</div>
        
        <h1 class="error-title">دسترسی غیرمجاز!</h1>
        
        <p class="error-message">
            متأسفانه شما مجوز دسترسی به این بخش را ندارید.
            <br>
            در صورت نیاز با مدیر سیستم تماس بگیرید.
        </p>
        
        <div>
            <a href="javascript:history.back()" class="btn-home">
                <i class="fas fa-arrow-right ms-2"></i>بازگشت به صفحه قبل
            </a>
            <a href="index.php" class="btn-home">
                <i class="fas fa-home ms-2"></i>صفحه اصلی
            </a>
        </div>
        
        <div class="warning-box">
            <h5>
                <i class="fas fa-exclamation-triangle ms-2"></i>
                دلایل احتمالی:
            </h5>
            <ul>
                <li>
                    <i class="fas fa-user-lock"></i>
                    سطح دسترسی شما کافی نیست
                </li>
                <li>
                    <i class="fas fa-key"></i>
                    نقش کاربری شما این مجوز را ندارد
                </li>
                <li>
                    <i class="fas fa-clock"></i>
                    نشست شما منقضی شده است (لطفاً مجدداً وارد شوید)
                </li>
                <li>
                    <i class="fas fa-ban"></i>
                    دسترسی شما محدود شده است
                </li>
            </ul>
        </div>
        
        <div style="margin-top: 30px; opacity: 0.8;">
            <small>
                <i class="fas fa-info-circle ms-1"></i>
                برای دریافت دسترسی‌های بیشتر، با مدیر سیستم تماس بگیرید
            </small>
        </div>
    </div>
</body>
</html>