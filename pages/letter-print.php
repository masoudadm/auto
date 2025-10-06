<?php
requireLogin();

$auth = Auth::getInstance();
$db = Database::getInstance();
$permission = Permission::getInstance();
$currentUser = $auth->getCurrentUser();

$letterId = getParam('id', 0);

// دریافت اطلاعات نامه
$letter = $db->fetchOne(
    "SELECT l.*, u.fullname as creator_name, d.name as department_name
     FROM letters l
     LEFT JOIN users u ON l.creator_id = u.id
     LEFT JOIN departments d ON l.department_id = d.id
     WHERE l.id = ?",
    [$letterId]
);

if (!$letter) {
    die('نامه یافت نشد');
}

// بررسی مجوز چاپ
if (!$letter['is_print_allowed']) {
    die('چاپ این نامه مجاز نیست');
}

// بررسی دسترسی
$hasAccess = false;
if ($letter['creator_id'] == $currentUser['id']) {
    $hasAccess = true;
} elseif ($permission->hasPermission($currentUser['id'], 'letter_view_all')) {
    $hasAccess = true;
} elseif ($permission->hasPermission($currentUser['id'], 'letter_view_department') && 
          $letter['department_id'] == $currentUser['department_id']) {
    $hasAccess = true;
}

if (!$hasAccess) {
    die('شما به این نامه دسترسی ندارید');
}

// بررسی مجوز چاپ
if (!$permission->hasPermission($currentUser['id'], 'print_simple')) {
    die('شما مجوز چاپ ندارید');
}

// دریافت پیوست‌ها
$attachments = $db->fetchAll(
    "SELECT * FROM letter_attachments WHERE letter_id = ? ORDER BY uploaded_at",
    [$letterId]
);

// دریافت امضاها
$signatures = $db->fetchAll(
    "SELECT s.*, u.fullname as user_name
     FROM signatures s
     JOIN users u ON s.user_id = u.id
     WHERE s.letter_id = ?
     ORDER BY s.signed_at",
    [$letterId]
);

// ثبت لاگ چاپ
$db->insert('print_logs', [
    'letter_id' => $letterId,
    'user_id' => $currentUser['id'],
    'print_type' => 'html',
    'ip_address' => getUserIP(),
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
]);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>چاپ نامه - <?php echo htmlspecialchars($letter['letter_number'] ?? 'بدون شماره'); ?></title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Vazirmatn', Tahoma, Arial, sans-serif;
            font-size: 14px;
            line-height: 2;
            background: white;
        }
        
        .print-container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 20mm;
            background: white;
        }
        
        .letter-header {
            text-align: center;
            border-bottom: 3px double #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .letter-header h1 {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .letter-header .org-name {
            font-size: 18px;
            color: #666;
        }
        
        .letter-info {
            margin-bottom: 30px;
        }
        
        .letter-info table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .letter-info table td {
            padding: 8px;
            border: 1px solid #ddd;
        }
        
        .letter-info table td:first-child {
            width: 150px;
            background: #f5f5f5;
            font-weight: bold;
        }
        
        .letter-subject {
            background: #f0f0f0;
            padding: 15px;
            margin-bottom: 20px;
            border-right: 4px solid #667eea;
        }
        
        .letter-subject h3 {
            margin: 0;
            font-size: 18px;
        }
        
        .letter-body {
            text-align: justify;
            margin-bottom: 30px;
            min-height: 200px;
            padding: 20px;
            border: 1px solid #eee;
        }
        
        .signatures-section {
            margin-top: 50px;
        }
        
        .signature-box {
            display: inline-block;
            width: 200px;
            text-align: center;
            margin: 20px;
            padding: 20px;
            border: 1px dashed #999;
        }
        
        .signature-box .name {
            font-weight: bold;
            margin-top: 50px;
        }
        
        .signature-box .date {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .attachments-list {
            margin-top: 30px;
            padding: 15px;
            background: #f9f9f9;
            border: 1px solid #ddd;
        }
        
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            color: rgba(200, 200, 200, 0.3);
            z-index: -1;
            pointer-events: none;
        }
        
        .footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 2px solid #333;
            font-size: 12px;
            color: #666;
        }
        
        @media print {
            body {
                background: white;
            }
            
            .no-print {
                display: none !important;
            }
            
            .print-container {
                padding: 0;
            }
            
            @page {
                size: A4;
                margin: 20mm;
            }
        }
    </style>
</head>
<body>

<!-- دکمه‌های چاپ -->
<div class="no-print" style="text-align: center; padding: 20px; background: #f5f5f5;">
    <button onclick="window.print()" class="btn btn-primary btn-lg">
        <i class="fas fa-print"></i> چاپ نامه
    </button>
    <button onclick="window.close()" class="btn btn-secondary btn-lg">
        <i class="fas fa-times"></i> بستن
    </button>
</div>

<!-- واتر مارک -->
<?php if ($letter['status'] === 'draft'): ?>
<div class="watermark">پیش‌نویس</div>
<?php endif; ?>

<div class="print-container">
    <!-- هدر نامه -->
    <div class="letter-header">
        <h1><?php echo getSetting('site_name', 'سازمان'); ?></h1>
        <div class="org-name"><?php echo htmlspecialchars($letter['department_name'] ?? ''); ?></div>
    </div>
    
    <!-- اطلاعات نامه -->
    <div class="letter-info">
        <table>
            <tr>
                <td>شماره نامه:</td>
                <td><strong><?php echo htmlspecialchars($letter['letter_number'] ?? 'تخصیص نیافته'); ?></strong></td>
                <td>تاریخ:</td>
                <td><?php echo htmlspecialchars($letter['date_shamsi']); ?></td>
            </tr>
            <tr>
                <td>نوع نامه:</td>
                <td>
                    <?php
                    $types = ['inbox' => 'وارده', 'outbox' => 'صادره', 'internal' => 'داخلی'];
                    echo $types[$letter['letter_type']];
                    ?>
                </td>
                <td>اولویت:</td>
                <td>
                    <?php
                    $priorities = ['normal' => 'عادی', 'urgent' => 'فوری', 'very_urgent' => 'خیلی فوری'];
                    echo $priorities[$letter['priority']];
                    ?>
                </td>
            </tr>
            
            <?php if ($letter['letter_type'] === 'inbox' && $letter['sender_name']): ?>
            <tr>
                <td>ارسال‌کننده:</td>
                <td colspan="3"><?php echo htmlspecialchars($letter['sender_name']); ?>
                    <?php if ($letter['sender_organization']): ?>
                        - <?php echo htmlspecialchars($letter['sender_organization']); ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endif; ?>
            
            <?php if ($letter['letter_type'] === 'outbox' && $letter['receiver_name']): ?>
            <tr>
                <td>گیرنده:</td>
                <td colspan="3"><?php echo htmlspecialchars($letter['receiver_name']); ?>
                    <?php if ($letter['receiver_organization']): ?>
                        - <?php echo htmlspecialchars($letter['receiver_organization']); ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endif; ?>
            
            <?php if ($letter['reference_number']): ?>
            <tr>
                <td>شماره ارجاع:</td>
                <td><?php echo htmlspecialchars($letter['reference_number']); ?></td>
                <td>تاریخ ارجاع:</td>
                <td><?php echo htmlspecialchars($letter['reference_date_shamsi'] ?? '-'); ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
    
    <!-- موضوع -->
    <div class="letter-subject">
        <h3>موضوع: <?php echo htmlspecialchars($letter['subject']); ?></h3>
    </div>
    
    <!-- متن نامه -->
    <div class="letter-body">
        <?php echo nl2br(htmlspecialchars($letter['body'])); ?>
    </div>
    
    <!-- پیوست‌ها -->
    <?php if (!empty($attachments)): ?>
    <div class="attachments-list">
        <strong>پیوست‌ها:</strong>
        <ul style="margin-top: 10px;">
            <?php foreach ($attachments as $file): ?>
                <li>
                    <?php echo htmlspecialchars($file['original_name']); ?>
                    (<?php echo formatFileSize($file['file_size']); ?>)
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
    
    <!-- امضاها -->
    <?php if (!empty($signatures)): ?>
    <div class="signatures-section">
        <h4 style="margin-bottom: 20px;">امضاها:</h4>
        <?php foreach ($signatures as $sig): ?>
        <div class="signature-box">
            <?php if ($sig['signature_image'] && file_exists(SIGNATURES_UPLOAD_PATH . '/' . $sig['signature_image'])): ?>
                <img src="<?php echo SITE_URL . '/uploads/signatures/' . $sig['signature_image']; ?>" 
                     style="max-width: 150px; max-height: 80px;" alt="امضا">
            <?php else: ?>
                <div style="height: 80px; display: flex; align-items: center; justify-content: center; color: #999;">
                    امضای الکترونیکی
                </div>
            <?php endif; ?>
            
            <div class="name">
                <?php echo htmlspecialchars($sig['user_name']); ?>
                <?php if ($sig['is_via_delegation']): ?>
                    <br><small style="color: #666;">به نیابت از: <?php echo htmlspecialchars($sig['delegator_name']); ?></small>
                <?php endif; ?>
            </div>
            <div class="date">
                <?php echo PersianDate::format(strtotime($sig['signed_at']), 'Y/m/d'); ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <!-- فوتر -->
    <div class="footer">
        <table style="width: 100%; font-size: 11px;">
            <tr>
                <td>ثبت‌کننده: <?php echo htmlspecialchars($letter['creator_name']); ?></td>
                <td style="text-align: left;">تاریخ چاپ: <?php echo PersianDate::now('Y/m/d H:i'); ?></td>
            </tr>
        </table>
    </div>
</div>

<script>
// چاپ خودکار (اختیاری)
// window.onload = function() { window.print(); }
</script>

</body>
</html>