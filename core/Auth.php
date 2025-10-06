<?php
/**
 * کلاس مدیریت احراز هویت و نشست
 */
class Auth {
    private $db;
    private static $instance = null;
    private $currentUser = null;
    
    private function __construct() {
        $this->db = Database::getInstance();
        $this->checkSession();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * ورود کاربر
     */
    public function login($username, $password, $remember = false) {
        // بررسی محدودیت تلاش ناموفق
        if ($this->isLoginLocked($username)) {
            return [
                'success' => false,
                'message' => 'حساب کاربری به دلیل تلاش‌های ناموفق قفل شده است. لطفاً بعداً تلاش کنید.'
            ];
        }
        
        // جستجوی کاربر
        $user = $this->db->fetchOne(
            "SELECT * FROM users WHERE username = ? AND is_active = 1",
            [$username]
        );
        
        if (!$user) {
            $this->recordFailedLogin($username);
            return [
                'success' => false,
                'message' => 'نام کاربری یا رمز عبور اشتباه است.'
            ];
        }
        
        // بررسی رمز عبور
        if (!password_verify($password, $user['password'])) {
            $this->recordFailedLogin($username);
            return [
                'success' => false,
                'message' => 'نام کاربری یا رمز عبور اشتباه است.'
            ];
        }
        
        // ورود موفق
        $this->clearFailedLogins($username);
        $this->createSession($user);
        $this->updateLastLogin($user['id']);
        
        // لاگ ورود
        $this->logActivity($user['id'], 'login', 'users', $user['id']);
        
        return [
            'success' => true,
            'message' => 'ورود با موفقیت انجام شد.',
            'user' => $user
        ];
    }
    
    /**
     * خروج کاربر
     */
    public function logout() {
        if ($this->isLoggedIn()) {
            $this->logActivity($this->getCurrentUserId(), 'logout', 'users', $this->getCurrentUserId());
        }
        
        $_SESSION = [];
        
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        session_destroy();
        
        return true;
    }
    
    /**
     * بررسی ورود کاربر
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
    }
    
    /**
     * دریافت کاربر فعلی
     */
    public function getCurrentUser() {
        if ($this->currentUser === null && $this->isLoggedIn()) {
            $this->currentUser = $this->db->fetchOne(
                "SELECT u.*, r.name as role_name, r.display_name as role_display_name, 
                        r.level as role_level, d.name as department_name
                 FROM users u
                 LEFT JOIN roles r ON u.role_id = r.id
                 LEFT JOIN departments d ON u.department_id = d.id
                 WHERE u.id = ? AND u.is_active = 1",
                [$_SESSION['user_id']]
            );
        }
        return $this->currentUser;
    }
    
    /**
     * دریافت ID کاربر فعلی
     */
    public function getCurrentUserId() {
        return $_SESSION['user_id'] ?? 0;
    }
    
    /**
     * ایجاد نشست
     */
    private function createSession($user) {
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['department_id'] = $user['department_id'];
        $_SESSION['last_activity'] = time();
        $_SESSION['ip_address'] = $this->getIpAddress();
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    }
    
    /**
     * بررسی نشست
     */
    private function checkSession() {
        if (!$this->isLoggedIn()) {
            return;
        }
        
        // بررسی timeout
        if (isset($_SESSION['last_activity'])) {
            $elapsed = time() - $_SESSION['last_activity'];
            if ($elapsed > SESSION_TIMEOUT) {
                $this->logout();
                return;
            }
        }
        
        $_SESSION['last_activity'] = time();
        
        // بررسی IP و User Agent
        $currentIp = $this->getIpAddress();
        $currentAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $currentIp) {
            $this->logout();
            return;
        }
        
        if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $currentAgent) {
            $this->logout();
            return;
        }
    }
    
    /**
     * بروزرسانی آخرین ورود
     */
    private function updateLastLogin($userId) {
        $this->db->update(
            'users',
            [
                'last_login' => date('Y-m-d H:i:s'),
                'last_login_ip' => $this->getIpAddress()
            ],
            'id = ?',
            [$userId]
        );
    }
    
    /**
     * ثبت ورود ناموفق
     */
    private function recordFailedLogin($username) {
        if (!isset($_SESSION['login_attempts'])) {
            $_SESSION['login_attempts'] = [];
        }
        
        if (!isset($_SESSION['login_attempts'][$username])) {
            $_SESSION['login_attempts'][$username] = [
                'count' => 0,
                'last_attempt' => time()
            ];
        }
        
        $_SESSION['login_attempts'][$username]['count']++;
        $_SESSION['login_attempts'][$username]['last_attempt'] = time();
    }
    
    /**
     * بررسی قفل بودن ورود
     */
    private function isLoginLocked($username) {
        if (!isset($_SESSION['login_attempts'][$username])) {
            return false;
        }
        
        $attempts = $_SESSION['login_attempts'][$username];
        
        if ($attempts['count'] >= LOGIN_MAX_ATTEMPTS) {
            $elapsed = time() - $attempts['last_attempt'];
            if ($elapsed < LOGIN_LOCK_TIME) {
                return true;
            } else {
                unset($_SESSION['login_attempts'][$username]);
            }
        }
        
        return false;
    }
    
    /**
     * پاک کردن تلاش‌های ناموفق
     */
    private function clearFailedLogins($username) {
        if (isset($_SESSION['login_attempts'][$username])) {
            unset($_SESSION['login_attempts'][$username]);
        }
    }
    
    /**
     * تغییر رمز عبور
     */
    public function changePassword($userId, $oldPassword, $newPassword) {
        $user = $this->db->fetchOne("SELECT password FROM users WHERE id = ?", [$userId]);
        
        if (!$user) {
            return ['success' => false, 'message' => 'کاربر یافت نشد.'];
        }
        
        if (!password_verify($oldPassword, $user['password'])) {
            return ['success' => false, 'message' => 'رمز عبور فعلی اشتباه است.'];
        }
        
        if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
            return [
                'success' => false,
                'message' => 'رمز عبور باید حداقل ' . PASSWORD_MIN_LENGTH . ' کاراکتر باشد.'
            ];
        }
        
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $result = $this->db->update(
            'users',
            ['password' => $hashedPassword],
            'id = ?',
            [$userId]
        );
        
        if ($result) {
            $this->logActivity($userId, 'change_password', 'users', $userId);
            return ['success' => true, 'message' => 'رمز عبور با موفقیت تغییر کرد.'];
        }
        
        return ['success' => false, 'message' => 'خطا در تغییر رمز عبور.'];
    }
    
    /**
     * دریافت IP کاربر
     */
    private function getIpAddress() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }
    }
    
    /**
     * ثبت فعالیت
     */
    private function logActivity($userId, $action, $tableName = null, $recordId = null) {
        $this->db->insert('activity_logs', [
            'user_id' => $userId,
            'action' => $action,
            'table_name' => $tableName,
            'record_id' => $recordId,
            'ip_address' => $this->getIpAddress(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
    private function __clone() {}
    private function __wakeup() {}
}