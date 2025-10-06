<?php
requireLogin();
requirePermission('report_letters');

$db = Database::getInstance();

$stats = [
    'total_letters' => $db->fetchColumn("SELECT COUNT(*) FROM letters"),
    'total_users' => $db->fetchColumn("SELECT COUNT(*) FROM users WHERE is_active = 1"),
    'total_delegations' => $db->fetchColumn("SELECT COUNT(*) FROM delegations WHERE is_active = 1"),
    'pending_letters' => $db->fetchColumn("SELECT COUNT(*) FROM letters WHERE status = 'pending'")
];
?>

<h2 class="mb-4"><i class="fas fa-chart-bar ms-2"></i>گزارش‌ها</h2>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <h3><?php echo e(number_format($stats['total_letters'])); ?></h3>
                <p class="mb-0">کل نامه‌ها</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <h3><?php echo e(number_format($stats['total_users'])); ?></h3>
                <p class="mb-0">کاربران فعال</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <h3><?php echo e(number_format($stats['total_delegations'])); ?></h3>
                <p class="mb-0">تفویض‌های فعال</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <h3><?php echo e(number_format($stats['pending_letters'])); ?></h3>
                <p class="mb-0">نامه‌های در انتظار</p>
            </div>
        </div>
    </div>
</div>