<?php

namespace BulkOrderAssignment\Repositories;

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Models\AssignmentLog;
use PDO;
use PDOException;

/**
 * AssignmentLog Repository
 * 
 * Handles database operations for assignment logs
 * Validates: Requirements 14.5, 15.1, 15.2, 15.3
 */
class AssignmentLogRepository
{
    private PDO $db;

    public function __construct(Database $database)
    {
        $this->db = $database->getConnection();
    }

    /**
     * Log a bulk operation
     * 
     * @param string $batchId
     * @param string $status
     * @param string|null $errorMessage
     * @return int Log ID
     */
    public function logOperation(string $batchId, string $status, ?string $errorMessage = null): int
    {
        $sql = "INSERT INTO assignment_logs (batch_id, status, error_message) 
                VALUES (:batch_id, :status, :error_message)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':batch_id' => $batchId,
            ':status' => $status,
            ':error_message' => $errorMessage
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Log an assignment failure
     * 
     * @param string $batchId
     * @param int $orderId
     * @param int|null $courierId
     * @param string $errorMessage
     * @return int Log ID
     */
    public function logFailure(string $batchId, int $orderId, ?int $courierId, string $errorMessage): int
    {
        $sql = "INSERT INTO assignment_logs (batch_id, order_id, courier_id, status, error_message) 
                VALUES (:batch_id, :order_id, :courier_id, 'FAILED', :error_message)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':batch_id' => $batchId,
            ':order_id' => $orderId,
            ':courier_id' => $courierId,
            ':error_message' => $errorMessage
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Log a retry attempt
     * 
     * @param string $batchId
     * @param int $orderId
     * @param int|null $courierId
     * @param int $retryCount
     * @param string $errorMessage
     * @return int Log ID
     */
    public function logRetry(string $batchId, int $orderId, ?int $courierId, int $retryCount, string $errorMessage): int
    {
        $sql = "INSERT INTO assignment_logs (batch_id, order_id, courier_id, status, error_message, retry_count) 
                VALUES (:batch_id, :order_id, :courier_id, 'RETRY', :error_message, :retry_count)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':batch_id' => $batchId,
            ':order_id' => $orderId,
            ':courier_id' => $courierId,
            ':error_message' => $errorMessage,
            ':retry_count' => $retryCount
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Log a successful assignment
     * 
     * @param string $batchId
     * @param int $orderId
     * @param int $courierId
     * @return int Log ID
     */
    public function logSuccess(string $batchId, int $orderId, int $courierId): int
    {
        $sql = "INSERT INTO assignment_logs (batch_id, order_id, courier_id, status) 
                VALUES (:batch_id, :order_id, :courier_id, 'SUCCESS')";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':batch_id' => $batchId,
            ':order_id' => $orderId,
            ':courier_id' => $courierId
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Batch log multiple operations
     * 
     * @param array $logs Array of log entries [['batch_id' => '', 'order_id' => 0, ...], ...]
     * @return bool
     */
    public function batchLog(array $logs): bool
    {
        if (empty($logs)) {
            return true;
        }

        $sql = "INSERT INTO assignment_logs (batch_id, order_id, courier_id, status, error_message, retry_count) 
                VALUES (:batch_id, :order_id, :courier_id, :status, :error_message, :retry_count)";

        $stmt = $this->db->prepare($sql);

        foreach ($logs as $log) {
            $stmt->execute([
                ':batch_id' => $log['batch_id'],
                ':order_id' => $log['order_id'] ?? null,
                ':courier_id' => $log['courier_id'] ?? null,
                ':status' => $log['status'],
                ':error_message' => $log['error_message'] ?? null,
                ':retry_count' => $log['retry_count'] ?? 0
            ]);
        }

        return true;
    }

    /**
     * Get metrics for assignment operations
     * 
     * @param string|null $batchId
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    public function getMetrics(?string $batchId = null, ?string $startDate = null, ?string $endDate = null): array
    {
        // Build WHERE clause
        $where = [];
        $params = [];

        if ($batchId !== null) {
            $where[] = "batch_id = :batch_id";
            $params[':batch_id'] = $batchId;
        }

        if ($startDate !== null) {
            $where[] = "created_at >= :start_date";
            $params[':start_date'] = $startDate;
        }

        if ($endDate !== null) {
            $where[] = "created_at <= :end_date";
            $params[':end_date'] = $endDate;
        }

        $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

        // Get success/failure counts
        $sql = "SELECT 
                    status,
                    COUNT(*) as count
                FROM assignment_logs
                $whereClause
                GROUP BY status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $statusCounts = [
            'SUCCESS' => 0,
            'FAILED' => 0,
            'RETRY' => 0
        ];

        while ($row = $stmt->fetch()) {
            $statusCounts[$row['status']] = (int)$row['count'];
        }

        // Get failure breakdown by error message
        $failureSql = "SELECT 
                        error_message,
                        COUNT(*) as count
                    FROM assignment_logs
                    $whereClause AND status = 'FAILED'
                    GROUP BY error_message
                    ORDER BY count DESC";

        $failureStmt = $this->db->prepare($failureSql);
        $failureStmt->execute($params);

        $failureBreakdown = [];
        while ($row = $failureStmt->fetch()) {
            $failureBreakdown[] = [
                'error' => $row['error_message'],
                'count' => (int)$row['count']
            ];
        }

        // Calculate success rate
        $total = $statusCounts['SUCCESS'] + $statusCounts['FAILED'];
        $successRate = $total > 0 ? ($statusCounts['SUCCESS'] / $total) * 100 : 0;

        return [
            'total_operations' => $total,
            'successful' => $statusCounts['SUCCESS'],
            'failed' => $statusCounts['FAILED'],
            'retries' => $statusCounts['RETRY'],
            'success_rate' => round($successRate, 2),
            'failure_breakdown' => $failureBreakdown
        ];
    }

    /**
     * Get logs by batch ID
     * 
     * @param string $batchId
     * @return AssignmentLog[]
     */
    public function getByBatchId(string $batchId): array
    {
        $sql = "SELECT * FROM assignment_logs 
                WHERE batch_id = :batch_id 
                ORDER BY created_at ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':batch_id' => $batchId]);

        $logs = [];
        while ($row = $stmt->fetch()) {
            $logs[] = AssignmentLog::fromArray($row);
        }

        return $logs;
    }

    /**
     * Get logs by order ID
     * 
     * @param int $orderId
     * @return AssignmentLog[]
     */
    public function getByOrderId(int $orderId): array
    {
        $sql = "SELECT * FROM assignment_logs 
                WHERE order_id = :order_id 
                ORDER BY created_at ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':order_id' => $orderId]);

        $logs = [];
        while ($row = $stmt->fetch()) {
            $logs[] = AssignmentLog::fromArray($row);
        }

        return $logs;
    }
}
