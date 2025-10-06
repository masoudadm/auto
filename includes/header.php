<?php
$auth = Auth::getInstance();
$currentUser = $auth->getCurrentUser();
$unreadNotifications = getUnreadNotificationsCount($currentUser['id']);

// بررسی تفویض‌های فعال
$delegation = Delegation::getInstance();
$activeDelegations = $delegation->getActiveDelegations($currentUser['id']);
$receivedDelegations = $delegation->getReceivedDelegations($currentUser['id']);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo getSetting('site_name', SITE_NAME); ?></title>
    
    <!-- Bootstrap RTL -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Vazir Font -->
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    
    <style>
        body {
            font-family: 'Vazirmatn', Tahoma, Arial, sans-serif;
            background-color: #f8f9fa;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 5px 0;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .delegation-alert {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 12px;
            border-radius: 8px;
            margin: 10px 0;
        }
    </style>
</head>
<body>

<!-- Top Navbar -->
<nav class="navbar navbar-expand-lg navbar-light mb-0">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="index.php?page=dashboard">
            <i class="fas fa-building"></i>
            <?php echo getSetting('site_name', SITE_NAME); ?>
        </a>
        
        <div class="ms-auto d-flex align-items-center">
            <!-- اعلان‌ها -->
            <div class="dropdown me-3">
                <button class="btn btn-link position-relative" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-bell fa-lg text-secondary"></i>
                    <?php if ($unreadNotifications > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo $unreadNotifications; ?>
                        </span>
                    <?php endif; ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" style="min-width: 300px;">
                    <li><h6 class="dropdown-header">اعلان‌ها</h6></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="index.php?page=notifications">مشاهده همه</a></li>
                </ul>
            </div>
            
            <!-- منوی کاربر -->
            <div class="dropdown">
                <button class="btn btn-link text-decoration-none dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <img src="<?php echo getUserAvatar($currentUser, 32); ?>" class="rounded-circle" width="32" height="32" alt="">
                    <span class="ms-2"><?php echo htmlspecialchars($currentUser['fullname']); ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="index.php?page=profile"><i class="fas fa-user ms-2"></i>پروفایل</a></li>
                    <li><a class="dropdown-item" href="index.php?page=settings"><i class="fas fa-cog ms-2"></i>تنظیمات</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="index.php?page=logout"><i class="fas fa-sign-out-alt ms-2"></i>خروج</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-2 px-0 sidebar">
            <div class="p-3">
                <div class="text-center mb-4">
                    <img src="<?php echo getUserAvatar($currentUser, 80); ?>" class="rounded-circle" width="80" height="80" alt="">
                    <h6 class="mt-2 mb-0"><?php echo htmlspecialchars($currentUser['fullname']); ?></h6>
                    <small class="text-white-50"><?php echo htmlspecialchars($currentUser['role_display_name']); ?></small>
                </div>
                
                <!-- هشدار تفویض -->
                <?php if (!empty($receivedDelegations)): ?>
                    <div class="delegation-alert">
                        <i class="fas fa-exclamation-triangle"></i>
                        <small>شما <?php echo count($receivedDelegations); ?> تفویض اختیار فعال دارید</small>
                    </div>
                <?php endif; ?>
                
                <nav class="nav flex-column">
                    <a class="nav-link <?php echo ($page == 'dashboard') ? 'active' : ''; ?>" href="index.php?page=dashboard">
                        <i class="fas fa-home ms-2"></i> داشبورد
                    </a>
                    
                    <hr class="my-2" style="border-color: rgba(255,255,255,0.2);">
                    
                    <h6 class="sidebar-heading px-3 mt-3 mb-1 text-white-50">نامه‌ها</h6>
                    <a class="nav-link" href="index.php?page=letters&type=inbox">
                        <i class="fas fa-inbox ms-2"></i> نامه‌های وارده
                    </a>
                    <a class="nav-link" href="index.php?page=letters&type=outbox">
                        <i class="fas fa-paper-plane ms-2"></i> نامه‌های صادره
                    </a>
                    <a class="nav-link" href="index.php?page=letters&type=internal">
                        <i class="fas fa-exchange-alt ms-2"></i> نامه‌های داخلی
                    </a>
                    <a class="nav-link" href="index.php?page=letter-create">
                        <i class="fas fa-plus-circle ms-2"></i> ثبت نامه جدید
                    </a>
                    
                    <hr class="my-2" style="border-color: rgba(255,255,255,0.2);">
                    
                    <h6 class="sidebar-heading px-3 mt-3 mb-1 text-white-50">تفویض اختیار</h6>
                    <a class="nav-link" href="index.php?page=delegations">
                        <i class="fas fa-user-shield ms-2"></i> تفویض‌های من
                    </a>
                    <a class="nav-link" href="index.php?page=delegations&view=received">
                        <i class="fas fa-hand-holding ms-2"></i> تفویض‌های دریافتی
                    </a>
                    <a class="nav-link" href="index.php?page=delegation-create">
                        <i class="fas fa-plus-circle ms-2"></i> تفویض جدید
                    </a>
                    
                    <?php if ($currentUser['role_name'] == 'super_admin' || $currentUser['role_name'] == 'department_manager'): ?>
                    <hr class="my-2" style="border-color: rgba(255,255,255,0.2);">
                    
                    <h6 class="sidebar-heading px-3 mt-3 mb-1 text-white-50">مدیریت</h6>
                    <a class="nav-link" href="index.php?page=users">
                        <i class="fas fa-users ms-2"></i> کاربران
                    </a>
                    <a class="nav-link" href="index.php?page=departments">
                        <i class="fas fa-sitemap ms-2"></i> واحدها
                    </a>
                    <a class="nav-link" href="index.php?page=reports">
                        <i class="fas fa-chart-bar ms-2"></i> گزارش‌ها
                    </a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 px-4 py-3">
            <?php displayFlashMessage(); ?>