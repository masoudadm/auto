<?php
/**
 * کلاس مدیریت مجوزها و دسترسی‌ها
 */
class Permission {
    private $db;
    private static $instance = null;
    private $userPermissions = [];
    private $rolePermissions = [];
    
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
     * بررسی دسترسی کاربر
     */
    public function hasPermission($userId, $permissionName) {
        // دریافت مجوزهای کاربر (کش شده)
        if (!isset($this->userPermissions[$userId])) {
            $this->loadUserPermissions($userId);
        }
        
        return in_array($permissionName, $this->userPermissions[$userId]);
    }
    
    /**
     * بررسی چند مجوز (OR)
     */
    public function hasAnyPermission($userId, $permissions) {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($userId, $permission)) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * بررسی چند مجوز (AND)
     */
    public function hasAllPermissions($userId, $permissions) {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($userId, $permission)) {
                return false;
            }
        }
        return true;
    }
    
    /**
     * بارگذاری مجوزهای کاربر
     */
    private function loadUserPermissions($userId) {
        $permissions = [];
        
        // مجوزهای نقش
        $rolePerms = $this->db->fetchAll(
            "SELECT DISTINCT p.name
             FROM users u
             JOIN role_permissions rp ON u.role_id = rp.role_id
             JOIN permissions p ON rp.permission_id = p.id
             WHERE u.id = ?",
            [$userId]
        );
        
        foreach ($rolePerms as $perm) {
            $permissions[] = $perm['name'];
        }
        
        // مجوزهای خاص کاربر
        $userPerms = $this->db->fetchAll(
            "SELECT p.name, up.granted
             FROM user_permissions up
             JOIN permissions p ON up.permission_id = p.id
             WHERE up.user_id = ?",
            [$userId]
        );
        
        foreach ($userPerms as $perm) {
            if ($perm['granted'] == 1) {
                if (!in_array($perm['name'], $permissions)) {
                    $permissions[] = $perm['name'];
                }
            } else {
                // سلب مجوز
                $key = array_search($perm['name'], $permissions);
                if ($key !== false) {
                    unset($permissions[$key]);
                }
            }
        }
        
        $this->userPermissions[$userId] = $permissions;
    }
    
    /**
     * اعطای مجوز به کاربر
     */
    public function grantPermission($userId, $permissionName, $grantedBy) {
        $permission = $this->db->fetchOne(
            "SELECT id FROM permissions WHERE name = ?",
            [$permissionName]
        );
        
        if (!$permission) {
            return false;
        }
        
        // حذف مجوز قبلی اگر وجود داشته باشد
        $this->db->delete(
            'user_permissions',
            'user_id = ? AND permission_id = ?',
            [$userId, $permission['id']]
        );
        
        // اضافه کردن مجوز جدید
        $result = $this->db->insert('user_permissions', [
            'user_id' => $userId,
            'permission_id' => $permission['id'],
            'granted' => 1,
            'granted_by' => $grantedBy
        ]);
        
        // پاک کردن کش
        unset($this->userPermissions[$userId]);
        
        return $result !== false;
    }
    
    /**
     * سلب مجوز از کاربر
     */
    public function revokePermission($userId, $permissionName, $grantedBy) {
        $permission = $this->db->fetchOne(
            "SELECT id FROM permissions WHERE name = ?",
            [$permissionName]
        );
        
        if (!$permission) {
            return false;
        }
        
        // حذف مجوز قبلی
        $this->db->delete(
            'user_permissions',
            'user_id = ? AND permission_id = ?',
            [$userId, $permission['id']]
        );
        
        // اضافه کردن سلب مجوز
        $result = $this->db->insert('user_permissions', [
            'user_id' => $userId,
            'permission_id' => $permission['id'],
            'granted' => 0,
            'granted_by' => $grantedBy
        ]);
        
        // پاک کردن کش
        unset($this->userPermissions[$userId]);
        
        return $result !== false;
    }
    
    /**
     * دریافت تمام مجوزهای کاربر
     */
    public function getUserPermissions($userId) {
        if (!isset($this->userPermissions[$userId])) {
            $this->loadUserPermissions($userId);
        }
        return $this->userPermissions[$userId];
    }
    
    /**
     * دریافت مجوزهای نقش
     */
    public function getRolePermissions($roleId) {
        if (!isset($this->rolePermissions[$roleId])) {
            $permissions = $this->db->fetchAll(
                "SELECT p.name
                 FROM role_permissions rp
                 JOIN permissions p ON rp.permission_id = p.id
                 WHERE rp.role_id = ?",
                [$roleId]
            );
            
            $this->rolePermissions[$roleId] = array_column($permissions, 'name');
        }
        
        return $this->rolePermissions[$roleId];
    }
    
    /**
     * بررسی دسترسی بر اساس سطح نقش
     */
    public function checkRoleLevel($userId, $requiredLevel) {
        $user = $this->db->fetchOne(
            "SELECT r.level
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE u.id = ?",
            [$userId]
        );
        
        return $user && $user['level'] >= $requiredLevel;
    }
    
    /**
     * دریافت همه مجوزها
     */
    public function getAllPermissions($category = null) {
        $sql = "SELECT * FROM permissions WHERE 1=1";
        $params = [];
        
        if ($category) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        
        $sql .= " ORDER BY category, display_name";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * دریافت دسته‌بندی مجوزها
     */
    public function getPermissionsByCategory() {
        $permissions = $this->getAllPermissions();
        $categorized = [];
        
        foreach ($permissions as $perm) {
            $category = $perm['category'] ?? 'other';
            if (!isset($categorized[$category])) {
                $categorized[$category] = [];
            }
            $categorized[$category][] = $perm;
        }
        
        return $categorized;
    }
    
    private function __clone() {}
    private function __wakeup() {}
}