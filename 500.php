<?php
http_response_code(500);

// لاگ خطا
if (isset($_SERVER['REQUEST_URI'])) {
    $errorLog = date('Y-m-d H:i:s') . ' - 500 Error on: ' . $_SERVER['REQUEST_URI'] . "\n";
    if (defined('LOGS_PATH') && is_dir(LOGS_PATH)) {
        error_log($errorLog, 3, LOGS_PATH . '/500_errors.log');
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - خطای سرور</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Vazirmatn', Tahoma, Arial, sans-serif;
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        .error-container {
            text-align: center;
            color: white;
            max-width: 700px;
            padding: 40px;
            position: relative;
            z-index: 2;
        }
        
        .error-code {
            font-size: 150px;
            font-weight: bold;
            line-height: 1;
            text-shadow: 5px 5px 10px rgba(0,0,0,0.3);
            animation: glitch 3s infinite;
        }
        
        .error-icon {
            font-size: 100px;
            margin-bottom: 20px;
            animation: spin 4s linear infinite;
        }
        
        .error-title {
            font-size: 32px;
            margin: 20px 0;
            font-weight: bold;
        }
        
        .error-message {
            font-size: 18px;
            margin-bottom: 30px;
            opacity: 0.95;
            line-height: 1.8;
        }
        
        .btn-home {
            background: white;
            color: #f39c12;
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
            color: #e67e22;
        }
        
        .info-box {
            margin-top: 40px;
            background: rgba(255,255,255,0.15);
            padding: 25px;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255,255,255,0.3);
            text-align: right;
        }
        
        .info-box h5 {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        
        .info-box ul {
            list-style: none;
            padding: 0;
        }
        
        .info-box li {
            padding: 10px 0;
            display: flex;
            align-items: flex-start;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .info-box li:last-child {
            border-bottom: none;
        }
        
        .info-box li i {
            margin-left: 15px;
            margin-top: 5px;
            color: #ffd700;
            font-size: 18px;
        }
        
        .support-info {
            margin-top: 30px;
            padding: 20px;
            background: rgba(0,0,0,0.2);
            border-radius: 10px;
        }
        
        .support-info i {
            color: #ffd700;
        }
        
        /* Animated background */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            opacity: 0.1;
        }
        
        .bg-animation span {
            position: absolute;
            display: block;
            width: 20px;
            height: 20px;
            background: white;
            animation: move 25s infinite linear;
            bottom: -150px;
        }
        
        .bg-animation span:nth-child(1) {
            left: 25%;
            width: 80px;
            height: 80px;
            animation-delay: 0s;
        }
        
        .bg-animation span:nth-child(2) {
            left: 10%;
            width: 20px;
            height: 20px;
            animation-delay: 2s;
            animation-duration: 12s;
        }
        
        .bg-animation span:nth-child(3) {
            left: 70%;
            width: 20px;
            height: 20px;
            animation-delay: 4s;
        }
        
        .bg-animation span:nth-child(4) {
            left: 40%;
            width: 60px;
            height: 60px;
            animation-delay: 0s;
            animation-duration: 18s;
        }
        
        .bg-animation span:nth-child(5) {
            left: 65%;
            width: 20px;
            height: 20px;
            animation-delay: 0s;
        }
        
        @keyframes move {
            0% {
                transform: translateY(0) rotate(0deg);
                opacity: 1;
                border-radius: 0;
            }
            100% {
                transform: translateY(-1000px) rotate(720deg);
                opacity: 0;
                border-radius: 50%;
            }
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @keyframes glitch {
            0%, 90%, 100% {
                transform: translate(0);
            }
            92% {
                transform: translate(-2px, 2px);
            }
            94% {
                transform: translate(2px, -2px);
            }
            96% {
                transform: translate(-2px, -2px);
            }
            98% {
                transform: translate(2px, 2px);
            }
        }
        
        .refresh-timer {
            margin-top: 20px;
            font-size: 14px;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <span></span>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
    </div>

    <div class="error-container">
        <div class="error-icon">
            <i class="fas fa-cog"></i>
        </div>
        
        <div class="error-code">500</div>
        
        <h1 class="error-title">خطای سرور داخلی!</h1>
        
        <p class="error-message">
            متأسفانه یک خطای غیرمنتظره در سرور رخ داده است.
            <br>
            تیم پشتیبانی ما در حال بررسی و رفع مشکل هستند.
            <br>
            لطفاً چند لحظه دیگر مجدداً تلاش کنید.
        </p>
        
        <div>
            <a href="javascript:location.reload()" class="btn-home">
                <i class="fas fa-sync-alt ms-2"></i>تلاش مجدد
            </a>
            <a href="javascript:history.back()" class="btn-home">
                <i class="fas fa-arrow-right ms-2"></i>بازگشت
            </a>
            <a href="index.php" class="btn-home">
                <i class="fas fa-home ms-2"></i>صفحه اصلی
            </a>
        </div>
        
        <div class="info-box">
            <h5>
                <i class="fas fa-tools ms-2"></i>
                اقدامات پیشنهادی:
            </h5>
            <ul>
                <li>
                    <i class="fas fa-redo"></i>
                    <span>صفحه را مجدداً بارگذاری کنید (F5 یا Ctrl+R)</span>
                </li>
                <li>
                    <i class="fas fa-broom"></i>
                    <span>کش مرورگر خود را پاک کنید</span>
                </li>
                <li>
                    <i class="fas fa-clock"></i>
                    <span>چند دقیقه صبر کنید و دوباره امتحان کنید</span>
                </li>
                <li>
                    <i class="fas fa-browser"></i>
                    <span>از مرورگر دیگری استفاده کنید</span>
                </li>
                <li>
                    <i class="fas fa-sign-out-alt"></i>
                    <span>از سیستم خارج شوید و مجدداً وارد شوید</span>
                </li>
            </ul>
        </div>
        
        <div class="support-info">
            <p style="margin: 0; font-size: 16px;">
                <i class="fas fa-headset ms-2"></i>
                اگر مشکل همچنان ادامه دارد، با پشتیبانی تماس بگیرید
            </p>
            <p style="margin: 10px 0 0 0; font-size: 14px; opacity: 0.9;">
                <i class="fas fa-info-circle ms-1"></i>
                کد خطا: 500 | زمان: <?php echo date('Y-m-d H:i:s'); ?>
            </p>
        </div>
        
        <div class="refresh-timer" id="timer">
            <i class="fas fa-hourglass-half ms-1"></i>
            بارگذاری خودکار در <span id="countdown">30</span> ثانیه...
        </div>
    </div>
    
    <script>
        // Auto refresh countdown
        let timeLeft = 30;
        const countdownEl = document.getElementById('countdown');
        const timerEl = document.getElementById('timer');
        
        const countdown = setInterval(() => {
            timeLeft--;
            countdownEl.textContent = timeLeft;
            
            if (timeLeft <= 0) {
                clearInterval(countdown);
                timerEl.innerHTML = '<i class="fas fa-spinner fa-spin ms-1"></i> در حال بارگذاری مجدد...';
                setTimeout(() => {
                    location.reload();
                }, 1000);
            }
        }, 1000);
        
        // Stop countdown if user interac