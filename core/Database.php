<?php
/**
 * کلاس مدیریت دیتابیس
 * نسخه نهایی با رفع مشکل UPDATE
 */
class Database {
    private static $instance = null;
    private $conn;
    private $lastQuery;
    
    private function __construct() {
        try {
            $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($this->conn->connect_error) {
                throw new Exception("خطا در اتصال به دیتابیس: " . $this->conn->connect_error);
            }
            
            $this->conn->set_charset(DB_CHARSET);
            
        } catch (Exception $e) {
            $this->logError($e->getMessage());
            die("خطا در اتصال به دیتابیس. لطفاً تنظیمات را بررسی کنید.");
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function query($sql, $params = []) {
        $this->lastQuery = $sql;
        
        if (empty($params)) {
            $result = $this->conn->query($sql);
            if (!$result) {
                $this->logError("Query Error: " . $this->conn->error . " | SQL: " . $sql);
            }
            return $result;
        }
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            $this->logError("Prepare Error: " . $this->conn->error . " | SQL: " . $sql);
            return false;
        }
        
        if (!empty($params)) {
            $types = $this->getParamTypes($params);
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        
        if ($stmt->error) {
            $this->logError("Execute Error: " . $stmt->error . " | SQL: " . $sql);
            return false;
        }
        
        $result = $stmt->get_result();
        $stmt->close();
        
        return $result;
    }
    
    private function getParamTypes($params) {
        $types = '';
        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } elseif (is_null($param)) {
                $types .= 's'; // NULL را به عنوان string می‌فرستیم
            } else {
                $types .= 's';
            }
        }
        return $types;
    }
    
    public function fetchAll($sql, $params = []) {
        $result = $this->query($sql, $params);
        $rows = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
        }
        
        return $rows;
    }
    
    public function fetchOne($sql, $params = []) {
        $result = $this->query($sql, $params);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    }
    
    public function fetchColumn($sql, $params = []) {
        $result = $this->query($sql, $params);
        
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_row();
            return $row[0] ?? null;
        }
        
        return null;
    }
    
    public function insert($table, $data) {
        // حذف مقادیر NULL و empty از آرایه
        $cleanData = [];
        foreach ($data as $key => $value) {
            if ($value !== null && $value !== '') {
                $cleanData[$key] = $value;
            }
        }
        
        if (empty($cleanData)) {
            $this->logError("Insert Error: No data to insert in table {$table}");
            return false;
        }
        
        $fields = array_keys($cleanData);
        $values = array_values($cleanData);
        
        $fieldsList = '`' . implode('`, `', $fields) . '`';
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        
        $sql = "INSERT INTO {$table} ({$fieldsList}) VALUES ({$placeholders})";
        
        try {
            $stmt = $this->conn->prepare($sql);
            
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->conn->error);
            }
            
            if (!empty($values)) {
                $types = $this->getParamTypes($values);
                $stmt->bind_param($types, ...$values);
            }
            
            $result = $stmt->execute();
            
            if (!$result) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $lastId = $this->conn->insert_id;
            $stmt->close();
            
            return $lastId;
            
        } catch (Exception $e) {
            $this->logError("Insert Exception in {$table}: " . $e->getMessage());
            $this->logError("SQL: " . $sql);
            $this->logError("Fields: " . implode(', ', $fields));
            $this->logError("Data: " . json_encode($cleanData, JSON_UNESCAPED_UNICODE));
            return false;
        }
    }
    
    public function update($table, $data, $where, $whereParams = []) {
        if (empty($data)) {
            $this->logError("Update Error: No data to update in table {$table}");
            return false;
        }
        
        $setParts = [];
        $values = [];
        
        foreach ($data as $field => $value) {
            $setParts[] = "`{$field}` = ?";
            $values[] = $value;
        }
        
        $setClause = implode(', ', $setParts);
        $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        
        $allParams = array_merge($values, $whereParams);
        
        try {
            $stmt = $this->conn->prepare($sql);
            
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->conn->error);
            }
            
            if (!empty($allParams)) {
                $types = $this->getParamTypes($allParams);
                $stmt->bind_param($types, ...$allParams);
            }
            
            $result = $stmt->execute();
            
            if (!$result) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $affectedRows = $stmt->affected_rows;
            $stmt->close();
            
            return true;
            
        } catch (Exception $e) {
            $this->logError("Update Exception in {$table}: " . $e->getMessage());
            $this->logError("SQL: " . $sql);
            $this->logError("Set Clause: " . $setClause);
            $this->logError("Where: " . $where);
            $this->logError("Data: " . json_encode($data, JSON_UNESCAPED_UNICODE));
            $this->logError("Where Params: " . json_encode($whereParams, JSON_UNESCAPED_UNICODE));
            $this->logError("All Params: " . json_encode($allParams, JSON_UNESCAPED_UNICODE));
            $this->logError("Types: " . $this->getParamTypes($allParams));
            return false;
        }
    }
    
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        
        try {
            $result = $this->query($sql, $params);
            
            if ($result === false) {
                $this->logError("Delete Error in {$table}: " . $this->conn->error);
                return false;
            }
            
            return true;
            
        } catch (Exception $e) {
            $this->logError("Delete Exception in {$table}: " . $e->getMessage());
            return false;
        }
    }
    
    public function escape($string) {
        return $this->conn->real_escape_string($string);
    }
    
    public function getLastId() {
        return $this->conn->insert_id;
    }
    
    public function getAffectedRows() {
        return $this->conn->affected_rows;
    }
    
    public function beginTransaction() {
        return $this->conn->begin_transaction();
    }
    
    public function commit() {
        return $this->conn->commit();
    }
    
    public function rollback() {
        return $this->conn->rollback();
    }
    
    public function getLastQuery() {
        return $this->lastQuery;
    }
    
    private function logError($message) {
        $logFile = defined('LOGS_PATH') ? LOGS_PATH . '/database_errors.log' : 'logs/database_errors.log';
        
        // اطمینان از وجود پوشه logs
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$message}\n";
        error_log($logMessage, 3, $logFile);
    }
    
    public function __destruct() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
    
    private function __clone() {}
    private function __wakeup() {}
}