<?php
/**
 * کلاس مدیریت تفویض اختیارات
 */
class Delegation {
    private $db;
    private static $instance = null;
    private $activeDelegations = [];
    
    private function __construct() {
        $this->db = Database::getInstance();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * ایجاد تفویض جدید
     */
    public function create($data) {
        // اعتبارسنجی
        $validation = $this->validate($data);
        if (!$validation['success']) {
            return $validation;
        }
        
        // بررسی تفویض زنجیره‌ای
        if (DELEGATION_PREVENT_CHAIN && $this->hasActiveDelegation($data['delegatee_id'])) {
            return [
                'success' => false,
                'message' => 'کاربر مورد نظر خود تفویض فعالی دارد. تفویض زنجیره‌ای مجاز نیست.'
            ];
        }
        
        // تبدیل تاریخ شمسی به timestamp
        $startTimestamp = PersianDate::persianToTimestamp($data['start_date_shamsi']);
        $endTimestamp = PersianDate::persianToTimestamp($data['end_date_shamsi']);
        
        // شروع تراکنش
        $this->db->beginTransaction();
        
        try {
            // درج تفویض
            $delegationId = $this->db->insert('delegations', [
                'delegator_id' => $data['delegator_id'],
                'delegatee_id' => $data['delegatee_id'],
                'delegation_type' => $data['delegation_type'],
                'start_date_shamsi' => $data['start_date_shamsi'],
                'end_date_shamsi' => $data['end_date_shamsi'],
                'start_timestamp' => date('Y-m-d H:i:s', $startTimestamp),
                'end_timestamp' => date('Y-m-d H:i:s', $endTimestamp),
                'is_active' => $data['auto_activate'] ? 0 : 1,
                'auto_activate' => $data['auto_activate'],
                'reason' => $data['reason'] ?? '',
                'notes' => $data['notes'] ?? ''
            ]);
            
            if (!$delegationId) {
                throw new Exception('خطا در ایجاد تفویض');
            }
            
            // درج مجوزها
            if ($data['delegation_type'] === 'full') {
                // تفویض کامل - کپی تمام مجوزهای تفویض‌کننده
                $this->copyAllPermissions($delegationId, $data['delegator_id']);
            } else {
                // تفویض جزئی - مجوزهای انتخابی
                if (!empty($data['permissions'])) {
                    foreach ($data['permissions'] as $permissionId) {
                        $this->db->insert('delegation_permissions', [
                            'delegation_id' => $delegationId,
                            'permission_id' => $permissionId,
                            'granted' => 1
                        ]);
                    }
                }
            }
            
            // درج شرایط (در صورت وجود)
            if ($data['delegation_type'] === 'conditional' && !empty($data['conditions'])) {
                foreach ($data['conditions'] as $condition) {
                    $this->db->insert('delegation_conditions', [
                        'delegation_id' => $delegationId,
                        'condition_type' => $condition['type'],
                        'condition_operator' => $condition['operator'],
                        'condition_value' => $condition['value']
                    ]);
                }
            }
            
            // ارسال اعلان به تفویض‌گیرنده
            $this->sendDelegationNotification($delegationId, 'created');
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'تفویض اختیار با موفقیت ایجاد شد.',
                'delegation_id' => $delegationId
            ];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return [
                'success' => false,
                'message' => 'خطا در ایجاد تفویض: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * اعتبارسنجی داده‌های تفویض
     */
    private function validate($data) {
        $errors = [];
        
        // بررسی وجود فیلدهای ضروری
        if (empty($data['delegator_id'])) {
            $errors[] = 'تفویض‌کننده مشخص نشده است.';
        }
        
        if (empty($data['delegatee_id'])) {
            $errors[] = 'تفویض‌گیرنده مشخص نشده است.';
        }
        
        if ($data['delegator_id'] == $data['delegatee_id']) {
            $errors[] = 'نمی‌توانید به خودتان تفویض اختیار دهید.';
        }
        
        if (empty($data['delegation_type'])) {
            $errors[] = 'نوع تفویض مشخص نشده است.';
        }
        
        if (empty($data['start_date_shamsi'])) {
            $errors[] = 'تاریخ شروع مشخص نشده است.';
        }
        
        if (empty($data['end_date_shamsi'])) {
            $errors[] = 'تاریخ پایان مشخص نشده است.';
        }
        
        // بررسی تاریخ‌ها
        if (!empty($data['start_date_shamsi']) && !empty($data['end_date_shamsi'])) {
            $startTimestamp = PersianDate::persianToTimestamp($data['start_date_shamsi']);
            $endTimestamp = PersianDate::persianToTimestamp($data['end_date_shamsi']);
            
            if ($endTimestamp <= $startTimestamp) {
                $errors[] = 'تاریخ پایان باید بعد از تاریخ شروع باشد.';
            }
            
            // بررسی محدودیت حداکثر روز
            $diffDays = ($endTimestamp - $startTimestamp) / (60 * 60 * 24);
            if ($diffDays > DELEGATION_MAX_DAYS) {
                $errors[] = 'حداکثر مدت تفویض ' . DELEGATION_MAX_DAYS . ' روز است.';
            }
        }
        
        // بررسی دلیل تفویض
        if (DELEGATION_REQUIRE_REASON && empty($data['reason'])) {
            $errors[] = 'ذکر دلیل تفویض الزامی است.';
        }
        
        // بررسی مجوزها برای تفویض جزئی
        if ($data['delegation_type'] === 'partial' && empty($data['permissions'])) {
            $errors[] = 'در تفویض جزئی باید حداقل یک مجوز انتخاب شود.';
        }
        
        // بررسی شرایط برای تفویض شرطی
        if ($data['delegation_type'] === 'conditional' && empty($data['conditions'])) {
            $errors[] = 'در تفویض شرطی باید حداقل یک شرط تعریف شود.';
        }
        
        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => implode("\n", $errors)
            ];
        }
        
        return ['success' => true];
    }
    
    /**
     * بررسی وجود تفویض فعال برای کاربر
     */
    public function hasActiveDelegation($userId) {
        $delegation = $this->db->fetchOne(
            "SELECT id FROM delegations 
             WHERE delegator_id = ? 
             AND is_active = 1 
             AND NOW() BETWEEN start_timestamp AND end_timestamp",
            [$userId]
        );
        
        return $delegation !== null;
    }
    
    /**
     * دریافت تفویض‌های فعال کاربر (به عنوان تفویض‌کننده)
     */
    public function getActiveDelegations($userId) {
        return $this->db->fetchAll(
            "SELECT d.*, 
                    u1.fullname as delegator_name,
                    u2.fullname as delegatee_name
             FROM delegations d
             JOIN users u1 ON d.delegator_id = u1.id
             JOIN users u2 ON d.delegatee_id = u2.id
             WHERE d.delegator_id = ? 
             AND d.is_active = 1 
             AND NOW() BETWEEN d.start_timestamp AND d.end_timestamp
             ORDER BY d.created_at DESC",
            [$userId]
        );
    }
    
    /**
     * دریافت تفویض‌های دریافتی کاربر (به عنوان تفویض‌گیرنده)
     */
    public function getReceivedDelegations($userId) {
        return $this->db->fetchAll(
            "SELECT d.*, 
                    u1.fullname as delegator_name,
                    u2.fullname as delegatee_name
             FROM delegations d
             JOIN users u1 ON d.delegator_id = u1.id
             JOIN users u2 ON d.delegatee_id = u2.id
             WHERE d.delegatee_id = ? 
             AND d.is_active = 1 
             AND NOW() BETWEEN d.start_timestamp AND d.end_timestamp
             ORDER BY d.created_at DESC",
            [$userId]
        );
    }
    
    /**
     * بررسی دسترسی از طریق تفویض
     */
    public function hasPermissionViaDelegation($userId, $permissionName, $context = []) {
        // دریافت تفویض‌های فعال
        $delegations = $this->getReceivedDelegations($userId);
        
        if (empty($delegations)) {
            return false;
        }
        
        foreach ($delegations as $delegation) {
            // بررسی مجوز در تفویض
            $hasPermission = $this->db->fetchOne(
                "SELECT dp.delegation_id
                 FROM delegation_permissions dp
                 JOIN permissions p ON dp.permission_id = p.id
                 WHERE dp.delegation_id = ? 
                 AND p.name = ? 
                 AND dp.granted = 1",
                [$delegation['id'], $permissionName]
            );
            
            if ($hasPermission) {
                // اگر تفویض شرطی است، بررسی شرایط
                if ($delegation['delegation_type'] === 'conditional') {
                    if ($this->checkConditions($delegation['id'], $context)) {
                        return $delegation['id'];
                    }
                } else {
                    return $delegation['id'];
                }
            }
        }
        
        return false;
    }
    
    /**
     * بررسی شرایط تفویض
     */
    private function checkConditions($delegationId, $context) {
        $conditions = $this->db->fetchAll(
            "SELECT * FROM delegation_conditions WHERE delegation_id = ?",
            [$delegationId]
        );
        
        if (empty($conditions)) {
            return true;
        }
        
        foreach ($conditions as $condition) {
            $contextValue = $context[$condition['condition_type']] ?? null;
            
            if ($contextValue === null) {
                return false;
            }
            
            $result = $this->evaluateCondition(
                $contextValue,
                $condition['condition_operator'],
                $condition['condition_value']
            );
            
            if (!$result) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * ارزیابی شرط
     */
    private function evaluateCondition($value, $operator, $conditionValue) {
        switch ($operator) {
            case 'equals':
                return $value == $conditionValue;
            
            case 'not_equals':
                return $value != $conditionValue;
            
            case 'in':
                $values = explode(',', $conditionValue);
                return in_array($value, $values);
            
            case 'not_in':
                $values = explode(',', $conditionValue);
                return !in_array($value, $values);
            
            case 'greater':
                return $value > $conditionValue;
            
            case 'less':
                return $value < $conditionValue;
            
            default:
                return false;
        }
    }
    
    /**
     * لغو تفویض
     */
    public function revoke($delegationId, $revokedBy) {
        $delegation = $this->db->fetchOne(
            "SELECT * FROM delegations WHERE id = ?",
            [$delegationId]
        );
        
        if (!$delegation) {
            return ['success' => false, 'message' => 'تفویض یافت نشد.'];
        }
        
        // بررسی اینکه آیا کاربر مجاز به لغو است
        if ($delegation['delegator_id'] != $revokedBy) {
            // فقط مدیر سیستم می‌تواند تفویض دیگران را لغو کند
            $auth = Auth::getInstance();
            $user = $auth->getCurrentUser();
            if (!$user || $user['role_name'] !== 'super_admin') {
                return ['success' => false, 'message' => 'شما مجاز به لغو این تفویض نیستید.'];
            }
        }
        
        $result = $this->db->update(
            'delegations',
            ['is_active' => 0],
            'id = ?',
            [$delegationId]
        );
        
        if ($result) {
            // ارسال اعلان
            $this->sendDelegationNotification($delegationId, 'revoked');
            
            return ['success' => true, 'message' => 'تفویض با موفقیت لغو شد.'];
        }
        
        return ['success' => false, 'message' => 'خطا در لغو تفویض.'];
    }
    
    /**
     * ثبت لاگ اقدام تفویضی
     */
    public function logAction($delegationId, $actionType, $letterId = null, $description = '') {
        return $this->db->insert('delegation_logs', [
            'delegation_id' => $delegationId,
            'action_type' => $actionType,
            'letter_id' => $letterId,
            'description' => $description,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
    /**
     * دریافت لاگ‌های تفویض
     */
    public function getLogs($delegationId) {
        return $this->db->fetchAll(
            "SELECT dl.*, l.letter_number, l.subject
             FROM delegation_logs dl
             LEFT JOIN letters l ON dl.letter_id = l.id
             WHERE dl.delegation_id = ?
             ORDER BY dl.performed_at DESC",
            [$delegationId]
        );
    }
    
    /**
     * کپی تمام مجوزهای کاربر
     */
    private function copyAllPermissions($delegationId, $userId) {
        $permission = Permission::getInstance();
        $permissions = $permission->getUserPermissions($userId);
        
        foreach ($permissions as $permName) {
            $perm = $this->db->fetchOne(
                "SELECT id FROM permissions WHERE name = ?",
                [$permName]
            );
            
            if ($perm) {
                $this->db->insert('delegation_permissions', [
                    'delegation_id' => $delegationId,
                    'permission_id' => $perm['id'],
                    'granted' => 1
                ]);
            }
        }
    }
    
    /**
     * ارسال اعلان تفویض
     */
    private function sendDelegationNotification($delegationId, $type) {
        $delegation = $this->db->fetchOne(
            "SELECT d.*, u1.fullname as delegator_name, u2.fullname as delegatee_name
             FROM delegations d
             JOIN users u1 ON d.delegator_id = u1.id
             JOIN users u2 ON d.delegatee_id = u2.id
             WHERE d.id = ?",
            [$delegationId]
        );
        
        if (!$delegation) {
            return;
        }
        
        $messages = [
            'created' => 'تفویض اختیار جدیدی از طرف ' . $delegation['delegator_name'] . ' به شما واگذار شد.',
            'revoked' => 'تفویض اختیار از طرف ' . $delegation['delegator_name'] . ' لغو شد.'
        ];
        
        $this->db->insert('notifications', [
            'user_id' => $delegation['delegatee_id'],
            'type' => 'delegation_' . $type,
            'title' => 'تفویض اختیار',
            'message' => $messages[$type] ?? '',
            'related_delegation_id' => $delegationId
        ]);
    }
    
    /**
     * فعال‌سازی خودکار تفویض‌ها
     * این متد باید توسط Cron Job یا Task Scheduler فراخوانی شود
     */
    public function autoActivateDelegations() {
        $delegations = $this->db->fetchAll(
            "SELECT id FROM delegations 
             WHERE auto_activate = 1 
             AND is_active = 0 
             AND NOW() >= start_timestamp 
             AND NOW() <= end_timestamp"
        );
        
        foreach ($delegations as $delegation) {
            $this->db->update(
                'delegations',
                ['is_active' => 1],
                'id = ?',
                [$delegation['id']]
            );
            
            $this->sendDelegationNotification($delegation['id'], 'created');
        }
    }
    
    /**
     * غیرفعال‌سازی خودکار تفویض‌های منقضی شده
     */
    public function deactivateExpiredDelegations() {
        return $this->db->query(
            "UPDATE delegations 
             SET is_active = 0 
             WHERE is_active = 1 
             AND NOW() > end_timestamp"
        );
    }
    
    private function __clone() {}
    private function __wakeup() {}
}