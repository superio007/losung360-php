<?php

namespace BulkOrderAssignment\Services;

use BulkOrderAssignment\Database;
use PDO;

/**
 * MetricsService
 * 
 * Calculates and provides metrics for assignment operations
 * Requirements: 11.5, 15.3
 */
class MetricsService
{
    private PDO $db;

    public function __construct(Database $database)
    {
        $this->db = $database->getConnection();
    }

    /**
     * Calculate assignment success rate
     * 
     * @param string|null $startDate Optional start date (YYYY-MM-DD)
     * @param string|null $endDate Optional end date (YYYY-MM-DD)
     * @return float Success rate as percentage (0-100)
     */
    public function getAssignmentSuccessRate(?string $startDate = null, ?string $endDate = null): float
    {
        $where = $this->buildDateFilter($startDate, $endDate);
        $params = $this->buildDateParams($startDate, $endDate);

        $sql = "SELECT 
                    SUM(CASE WHEN status = 'SUCCESS' THEN 1 ELSE 0 END) as successful,
                    SUM(CASE WHEN status IN ('SUCCESS', 'FAILED') THEN 1 ELSE 0 END) as total
                FROM assignment_logs
                WHERE order_id IS NOT NULL" . ($where ? " AND $where" : "");

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        $total = (int)$row['total'];
        $successful = (int)$row['successful'];

        if ($total === 0) {
            return 0.0;
        }

        return round(($successful / $total) * 100, 2);
    }

    /**
     * Calculate average processing time for bulk operations
     * 
     * @param string|null $startDate Optional start date (YYYY-MM-DD)
     * @param string|null $endDate Optional end date (YYYY-MM-DD)
     * @return float Average processing time in milliseconds
     */
    public function getAverageProcessingTime(?string $startDate = null, ?string $endDate = null): float
    {
        $where = $this->buildDateFilter($startDate, $endDate);
        $params = $this->buildDateParams($startDate, $endDate);

        // Extract processing time from log messages that contain "time=XXXms"
        $sql = "SELECT error_message
                FROM assignment_logs
                WHERE status = 'SUCCESS' 
                AND error_message LIKE '%time=%ms%'
                AND order_id IS NULL" . ($where ? " AND $where" : "");

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $times = [];
        while ($row = $stmt->fetch()) {
            // Extract time from message like "Bulk assignment completed: assigned=3, failed=1, time=1250.5ms"
            if (preg_match('/time=([0-9.]+)ms/', $row['error_message'], $matches)) {
                $times[] = (float)$matches[1];
            }
        }

        if (empty($times)) {
            return 0.0;
        }

        return round(array_sum($times) / count($times), 2);
    }

    /**
     * Group failures by error type
     * 
     * @param string|null $startDate Optional start date (YYYY-MM-DD)
     * @param string|null $endDate Optional end date (YYYY-MM-DD)
     * @return array Array of ['error_type' => string, 'count' => int]
     */
    public function getFailuresByErrorType(?string $startDate = null, ?string $endDate = null): array
    {
        $where = $this->buildDateFilter($startDate, $endDate);
        $params = $this->buildDateParams($startDate, $endDate);

        $sql = "SELECT 
                    CASE
                        WHEN error_message LIKE '%No available courier%' THEN 'No Available Courier'
                        WHEN error_message LIKE '%capacity%' THEN 'Capacity Exceeded'
                        WHEN error_message LIKE '%Duplicate%' THEN 'Duplicate Assignment'
                        WHEN error_message LIKE '%Database error%' THEN 'Database Error'
                        WHEN error_message LIKE '%Lock%' OR error_message LIKE '%timeout%' THEN 'Lock/Timeout Error'
                        ELSE 'Other Error'
                    END as error_type,
                    COUNT(*) as count
                FROM assignment_logs
                WHERE status = 'FAILED'" . ($where ? " AND $where" : "") . "
                GROUP BY error_type
                ORDER BY count DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $failures = [];
        while ($row = $stmt->fetch()) {
            $failures[] = [
                'error_type' => $row['error_type'],
                'count' => (int)$row['count']
            ];
        }

        return $failures;
    }

    /**
     * Calculate courier utilization rate
     * 
     * @return array Array of courier utilization data
     */
    public function getCourierUtilizationRate(): array
    {
        $sql = "SELECT 
                    courier_id,
                    name,
                    daily_capacity,
                    current_assigned_count,
                    ROUND((current_assigned_count / daily_capacity) * 100, 2) as utilization_rate
                FROM couriers
                WHERE is_active = TRUE
                ORDER BY utilization_rate DESC";

        $stmt = $this->db->query($sql);

        $utilization = [];
        $totalCapacity = 0;
        $totalAssigned = 0;

        while ($row = $stmt->fetch()) {
            $utilization[] = [
                'courier_id' => (int)$row['courier_id'],
                'name' => $row['name'],
                'daily_capacity' => (int)$row['daily_capacity'],
                'current_assigned_count' => (int)$row['current_assigned_count'],
                'utilization_rate' => (float)$row['utilization_rate']
            ];

            $totalCapacity += (int)$row['daily_capacity'];
            $totalAssigned += (int)$row['current_assigned_count'];
        }

        $overallUtilization = $totalCapacity > 0
            ? round(($totalAssigned / $totalCapacity) * 100, 2)
            : 0.0;

        return [
            'overall_utilization_rate' => $overallUtilization,
            'total_capacity' => $totalCapacity,
            'total_assigned' => $totalAssigned,
            'couriers' => $utilization
        ];
    }

    /**
     * Calculate unassigned orders by location
     * 
     * @return array Array of ['location' => string, 'count' => int]
     */
    public function getUnassignedOrdersByLocation(): array
    {
        $sql = "SELECT 
                    delivery_location as location,
                    COUNT(*) as count
                FROM orders
                WHERE status IN ('NEW', 'UNASSIGNED')
                GROUP BY delivery_location
                ORDER BY count DESC";

        $stmt = $this->db->query($sql);

        $unassigned = [];
        while ($row = $stmt->fetch()) {
            $unassigned[] = [
                'location' => $row['location'],
                'count' => (int)$row['count']
            ];
        }

        return $unassigned;
    }

    /**
     * Get comprehensive metrics summary
     * 
     * @param string|null $startDate Optional start date (YYYY-MM-DD)
     * @param string|null $endDate Optional end date (YYYY-MM-DD)
     * @return array Complete metrics summary
     */
    public function getMetricsSummary(?string $startDate = null, ?string $endDate = null): array
    {
        return [
            'assignment_success_rate' => $this->getAssignmentSuccessRate($startDate, $endDate),
            'average_processing_time_ms' => $this->getAverageProcessingTime($startDate, $endDate),
            'failure_breakdown' => $this->getFailuresByErrorType($startDate, $endDate),
            'courier_utilization' => $this->getCourierUtilizationRate(),
            'unassigned_orders_by_location' => $this->getUnassignedOrdersByLocation()
        ];
    }

    /**
     * Build date filter for WHERE clause
     * 
     * @param string|null $startDate
     * @param string|null $endDate
     * @return string
     */
    private function buildDateFilter(?string $startDate, ?string $endDate): string
    {
        $conditions = [];

        if ($startDate !== null) {
            $conditions[] = "created_at >= :start_date";
        }

        if ($endDate !== null) {
            $conditions[] = "created_at <= :end_date";
        }

        return implode(' AND ', $conditions);
    }

    /**
     * Build date parameters for query
     * 
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    private function buildDateParams(?string $startDate, ?string $endDate): array
    {
        $params = [];

        if ($startDate !== null) {
            $params[':start_date'] = $startDate . ' 00:00:00';
        }

        if ($endDate !== null) {
            $params[':end_date'] = $endDate . ' 23:59:59';
        }

        return $params;
    }
}
