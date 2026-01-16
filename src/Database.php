<?php

namespace BulkOrderAssignment;

use PDO;
use PDOException;
use Exception;

/**
 * Database Connection Class
 * 
 * Implements singleton pattern for connection management with transaction support.
 * Validates: Requirements 6.4, 13.4
 */
class Database
{
    private static ?Database $instance = null;
    private ?PDO $connection = null;
    private array $config;
    private bool $inTransaction = false;

    /**
     * Private constructor to enforce singleton pattern
     */
    private function __construct()
    {
        $configPath = __DIR__ . '/../config/database.php';
        if (!file_exists($configPath)) {
            throw new Exception("Database configuration file not found");
        }
        $this->config = require $configPath;
    }

    /**
     * Get singleton instance
     * 
     * @return Database
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    /**
     * Get PDO connection
     * 
     * @return PDO
     * @throws PDOException
     */
    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            $this->connect();
        }
        return $this->connection;
    }

    /**
     * Establish database connection
     * 
     * @throws PDOException
     */
    private function connect(): void
    {
        try {
            $dsn = sprintf(
                "mysql:host=%s;port=%s;dbname=%s;charset=%s",
                $this->config['host'],
                $this->config['port'],
                $this->config['database'],
                $this->config['charset']
            );

            $this->connection = new PDO(
                $dsn,
                $this->config['username'],
                $this->config['password'],
                $this->config['options']
            );
        } catch (PDOException $e) {
            throw new PDOException(
                "Database connection failed: " . $e->getMessage(),
                (int)$e->getCode()
            );
        }
    }

    /**
     * Begin a transaction
     * 
     * @return bool
     * @throws Exception
     */
    public function beginTransaction(): bool
    {
        if ($this->inTransaction) {
            throw new Exception("Transaction already in progress");
        }

        $result = $this->getConnection()->beginTransaction();
        if ($result) {
            $this->inTransaction = true;
        }
        return $result;
    }

    /**
     * Commit the current transaction
     * 
     * @return bool
     * @throws Exception
     */
    public function commit(): bool
    {
        if (!$this->inTransaction) {
            throw new Exception("No transaction in progress");
        }

        $result = $this->getConnection()->commit();
        if ($result) {
            $this->inTransaction = false;
        }
        return $result;
    }

    /**
     * Rollback the current transaction
     * 
     * @return bool
     * @throws Exception
     */
    public function rollback(): bool
    {
        if (!$this->inTransaction) {
            throw new Exception("No transaction in progress");
        }

        $result = $this->getConnection()->rollBack();
        if ($result) {
            $this->inTransaction = false;
        }
        return $result;
    }

    /**
     * Check if currently in a transaction
     * 
     * @return bool
     */
    public function inTransaction(): bool
    {
        return $this->inTransaction;
    }

    /**
     * Prevent cloning of singleton
     */
    private function __clone() {}

    /**
     * Prevent unserialization of singleton
     */
    public function __wakeup()
    {
        throw new Exception("Cannot unserialize singleton");
    }
}
