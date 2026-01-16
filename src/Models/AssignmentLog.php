<?php

namespace BulkOrderAssignment\Models;

use DateTime;

/**
 * AssignmentLog Model
 * 
 * Represents a log entry for assignment operations
 */
class AssignmentLog
{
    public int $log_id;
    public string $batch_id;
    public ?int $order_id;
    public ?int $courier_id;
    public string $status; // 'SUCCESS', 'FAILED', 'RETRY'
    public ?string $error_message;
    public int $retry_count;
    public DateTime $created_at;

    /**
     * Create AssignmentLog from database row
     * 
     * @param array $row
     * @return AssignmentLog
     */
    public static function fromArray(array $row): AssignmentLog
    {
        $log = new AssignmentLog();
        $log->log_id = (int)$row['log_id'];
        $log->batch_id = $row['batch_id'];
        $log->order_id = $row['order_id'] !== null ? (int)$row['order_id'] : null;
        $log->courier_id = $row['courier_id'] !== null ? (int)$row['courier_id'] : null;
        $log->status = $row['status'];
        $log->error_message = $row['error_message'];
        $log->retry_count = (int)$row['retry_count'];
        $log->created_at = new DateTime($row['created_at']);
        return $log;
    }

    /**
     * Convert to array for JSON serialization
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'log_id' => $this->log_id,
            'batch_id' => $this->batch_id,
            'order_id' => $this->order_id,
            'courier_id' => $this->courier_id,
            'status' => $this->status,
            'error_message' => $this->error_message,
            'retry_count' => $this->retry_count,
            'created_at' => $this->created_at->format('Y-m-d H:i:s')
        ];
    }
}
