<?php

namespace BulkOrderAssignment\Repositories;

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Models\Assignment;
use PDO;
use PDOException;
use DateTime;

/**
 * Assignment Repository
 * 
 * Handles database operations for assignments
 * Validates: Requirements 3.2, 3.4, 7.2, 7.3, 13.1, 13.2
 */
class AssignmentRepository
{
    private PDO $db;

    public function __construct(Database $database)
    {
        $this->db = $database->getConnection();
    }

    /**
     * Create a new assignment
     * 
     * @param int $orderId
     * @param int $courierId
     * @return Assignment
     * @throws PDOException
     */
    public function create(int $orderId, int $courierId): Assignment
    {
        $sql = "INSERT INTO assignments (order_id, courier_id, assignment_date) 
                VALUES (:order_id, :courier_id, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':order_id' => $orderId,
            ':courier_id' => $courierId
        ]);

        $assignmentId = (int)$this->db->lastInsertId();

        // Fetch and return the created assignment
        $fetchSql = "SELECT * FROM assignments WHERE assignment_id = :assignment_id";
        $fetchStmt = $this->db->prepare($fetchSql);
        $fetchStmt->execute([':assignment_id' => $assignmentId]);

        $row = $fetchStmt->fetch();
        return Assignment::fromArray($row);
    }

    /**
     * Get assignment by order ID
     * 
     * @param int $orderId
     * @return Assignment|null
     */
    public function getByOrderId(int $orderId): ?Assignment
    {
        $sql = "SELECT * FROM assignments WHERE order_id = :order_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':order_id' => $orderId]);

        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        return Assignment::fromArray($row);
    }

    /**
     * Get assignments by date range with optional filters and pagination
     * 
     * @param DateTime|null $startDate
     * @param DateTime|null $endDate
     * @param int|null $orderId
     * @param int|null $courierId
     * @param int $page
     * @param int $limit
     * @return array ['assignments' => Assignment[], 'total' => int]
     */
    public function getByDateRange(
        ?DateTime $startDate = null,
        ?DateTime $endDate = null,
        ?int $orderId = null,
        ?int $courierId = null,
        int $page = 1,
        int $limit = 100
    ): array {
        // Build WHERE clause
        $where = [];
        $params = [];

        if ($startDate !== null) {
            $where[] = "assignment_date >= :start_date";
            $params[':start_date'] = $startDate->format('Y-m-d H:i:s');
        }

        if ($endDate !== null) {
            $where[] = "assignment_date <= :end_date";
            $params[':end_date'] = $endDate->format('Y-m-d H:i:s');
        }

        if ($orderId !== null) {
            $where[] = "order_id = :order_id";
            $params[':order_id'] = $orderId;
        }

        if ($courierId !== null) {
            $where[] = "courier_id = :courier_id";
            $params[':courier_id'] = $courierId;
        }

        $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM assignments $whereClause";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetch()['total'];

        // Get paginated results
        $offset = ($page - 1) * $limit;
        $sql = "SELECT * FROM assignments 
                $whereClause 
                ORDER BY assignment_date DESC 
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $assignments = [];
        while ($row = $stmt->fetch()) {
            $assignments[] = Assignment::fromArray($row);
        }

        return [
            'assignments' => $assignments,
            'total' => $total
        ];
    }

    /**
     * Check if an order already has an assignment (duplicate check)
     * 
     * @param int $orderId
     * @return bool
     */
    public function checkDuplicate(int $orderId): bool
    {
        $sql = "SELECT COUNT(*) as count FROM assignments WHERE order_id = :order_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':order_id' => $orderId]);

        $result = $stmt->fetch();
        return (int)$result['count'] > 0;
    }

    /**
     * Get assignments with full details (order and courier info)
     * 
     * @param DateTime|null $startDate
     * @param DateTime|null $endDate
     * @param int|null $orderId
     * @param int|null $courierId
     * @param int $page
     * @param int $limit
     * @return array ['assignments' => array[], 'total' => int]
     */
    public function getWithDetails(
        ?DateTime $startDate = null,
        ?DateTime $endDate = null,
        ?int $orderId = null,
        ?int $courierId = null,
        int $page = 1,
        int $limit = 100
    ): array {
        // Build WHERE clause
        $where = [];
        $params = [];

        if ($startDate !== null) {
            $where[] = "a.assignment_date >= :start_date";
            $params[':start_date'] = $startDate->format('Y-m-d H:i:s');
        }

        if ($endDate !== null) {
            $where[] = "a.assignment_date <= :end_date";
            $params[':end_date'] = $endDate->format('Y-m-d H:i:s');
        }

        if ($orderId !== null) {
            $where[] = "a.order_id = :order_id";
            $params[':order_id'] = $orderId;
        }

        if ($courierId !== null) {
            $where[] = "a.courier_id = :courier_id";
            $params[':courier_id'] = $courierId;
        }

        $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

        // Get total count
        $countSql = "SELECT COUNT(*) as total 
                     FROM assignments a 
                     $whereClause";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetch()['total'];

        // Get paginated results with joins
        $offset = ($page - 1) * $limit;
        $sql = "SELECT 
                    a.assignment_id,
                    a.order_id,
                    a.courier_id,
                    a.assignment_date,
                    c.name as courier_name,
                    o.delivery_location,
                    o.order_value
                FROM assignments a
                INNER JOIN couriers c ON a.courier_id = c.courier_id
                INNER JOIN orders o ON a.order_id = o.order_id
                $whereClause 
                ORDER BY a.assignment_date DESC 
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $assignments = [];
        while ($row = $stmt->fetch()) {
            $assignments[] = [
                'assignment_id' => (int)$row['assignment_id'],
                'order_id' => (int)$row['order_id'],
                'courier_id' => (int)$row['courier_id'],
                'courier_name' => $row['courier_name'],
                'delivery_location' => $row['delivery_location'],
                'order_value' => (float)$row['order_value'],
                'assignment_date' => $row['assignment_date']
            ];
        }

        return [
            'assignments' => $assignments,
            'total' => $total
        ];
    }
}
