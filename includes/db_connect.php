<?php
/**
 * Database Connection Class
 * Handles all database operations using PDO
 */

class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    private $pdo;
    private $error;

    /**
     * Database connection
     */
    public function __construct() {
        $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset}"
        ];

        try {
            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            error_log("Database connection failed: " . $this->error);
            die("Database connection failed. Please try again later.");
        }
    }

    /**
     * Get PDO instance
     */
    public function getPDO() {
        return $this->pdo;
    }

    /**
     * Prepare and execute query
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Query failed: " . $e->getMessage() . " SQL: " . $sql);
            throw new Exception("Query execution failed");
        }
    }

    /**
     * Fetch single record
     */
    public function fetch($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }

    /**
     * Fetch multiple records
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Insert record and return ID
     */
    public function insert($sql, $params = []) {
        $this->query($sql, $params);
        return $this->pdo->lastInsertId();
    }

    /**
     * Update/Delete records and return affected rows
     */
    public function execute($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public function commit() {
        return $this->pdo->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback() {
        return $this->pdo->rollback();
    }

    /**
     * Check if table exists
     */
    public function tableExists($table) {
        $sql = "SHOW TABLES LIKE ?";
        $stmt = $this->query($sql, [$table]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Get table columns
     */
    public function getTableColumns($table) {
        $sql = "DESCRIBE `{$table}`";
        return $this->fetchAll($sql);
    }

    /**
     * Escape string for LIKE queries
     */
    public function escapeLike($string) {
        return str_replace(['%', '_'], ['\\%', '\\_'], $string);
    }

    /**
     * Build WHERE clause from array
     */
    public function buildWhereClause($conditions, $operator = 'AND') {
        if (empty($conditions)) {
            return '';
        }

        $clauses = [];
        foreach ($conditions as $key => $value) {
            if (is_array($value)) {
                $placeholders = str_repeat('?,', count($value) - 1) . '?';
                $clauses[] = "`{$key}` IN ({$placeholders})";
            } elseif (is_null($value)) {
                $clauses[] = "`{$key}` IS NULL";
            } else {
                $clauses[] = "`{$key}` = ?";
            }
        }

        return 'WHERE ' . implode(" {$operator} ", $clauses);
    }

    /**
     * Build pagination LIMIT clause
     */
    public function buildLimitClause($page, $per_page) {
        $offset = ($page - 1) * $per_page;
        return "LIMIT {$per_page} OFFSET {$offset}";
    }

    /**
     * Get total count for pagination
     */
    public function getCount($table, $conditions = []) {
        $where_clause = $this->buildWhereClause($conditions);
        $params = $this->flattenConditions($conditions);
        
        $sql = "SELECT COUNT(*) as total FROM `{$table}` {$where_clause}";
        $result = $this->fetch($sql, $params);
        
        return $result['total'] ?? 0;
    }

    /**
     * Flatten conditions array for prepared statements
     */
    private function flattenConditions($conditions) {
        $params = [];
        foreach ($conditions as $value) {
            if (is_array($value)) {
                $params = array_merge($params, $value);
            } elseif (!is_null($value)) {
                $params[] = $value;
            }
        }
        return $params;
    }

    /**
     * Close connection
     */
    public function close() {
        $this->pdo = null;
    }

    /**
     * Get connection status
     */
    public function isConnected() {
        return $this->pdo !== null;
    }

    /**
     * Get last error
     */
    public function getError() {
        return $this->error;
    }

    /**
     * Backup database (simple version)
     */
    public function backup($filename = null) {
        if (!$filename) {
            $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        }

        $backup_path = __DIR__ . '/../backups/';
        if (!is_dir($backup_path)) {
            mkdir($backup_path, 0755, true);
        }

        $command = "mysqldump --host={$this->host} --user={$this->username}";
        if ($this->password) {
            $command .= " --password={$this->password}";
        }
        $command .= " {$this->db_name} > {$backup_path}{$filename}";

        return exec($command) !== false;
    }
}

// Create global database instance
try {
    $db = new Database();
} catch (Exception $e) {
    error_log("Failed to initialize database: " . $e->getMessage());
    die("System temporarily unavailable. Please try again later.");
}

?>