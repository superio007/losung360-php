<?php

namespace BulkOrderAssignment\Models;

/**
 * AssignmentResult Model
 * 
 * Represents the result of a bulk assignment operation
 */
class AssignmentResult
{
    public string $batch_id;
    public int $total_orders;
    public int $assigned;
    public int $failed;
    public array $results; // Array of individual order results
    public float $processing_time_ms;

    /**
     * Create a new AssignmentResult
     * 
     * @param string $batch_id
     * @param int $total_orders
     * @param int $assigned
     * @param int $failed
     * @param array $results
     * @param float $processing_time_ms
     * @return AssignmentResult
     */
    public static function create(
        string $batch_id,
        int $total_orders,
        int $assigned,
        int $failed,
        array $results,
        float $processing_time_ms
    ): AssignmentResult {
        $result = new AssignmentResult();
        $result->batch_id = $batch_id;
        $result->total_orders = $total_orders;
        $result->assigned = $assigned;
        $result->failed = $failed;
        $result->results = $results;
        $result->processing_time_ms = $processing_time_ms;
        return $result;
    }

    /**
     * Convert to array for JSON serialization
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'batch_id' => $this->batch_id,
            'total_orders' => $this->total_orders,
            'assigned' => $this->assigned,
            'failed' => $this->failed,
            'results' => $this->results,
            'processing_time_ms' => $this->processing_time_ms
        ];
    }
}
