<?php

namespace BulkOrderAssignment\Repositories;

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Models\Order;
use PDO;
use PDOException;

/**
 * Order Repository
 * 
 * Handles database operations for orders
 * Validates: Requirements 1.2, 1.3, 4.2, 4.3, 4.4
 */
class OrderRepository
{
    private PDO $db;

    public function __construct(Database $database)
    {
        $this->db = $database->getConnection();
    }

    /**
     * Create a new order
     * 
     * @param string $deliveryLocation
     * @param float $orderValue
     * @return Order
     * @throws PDOException
     */
    public function create(string $deliveryLocation, float $orderValue): Order
    {
        $sql = "INSERT INTO orders (delivery_location, order_value, status) 
                VALUES (:delivery_location, :order_value, 'NEW')";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':delivery_location' => $deliveryLocation,
            ':order_value' => $orderValue
        ]);

        $orderId = (int)$this->db->lastInsertId();
        return $this->getById($orderId);
    }

    /**
     * Get order by ID
     * 
     * @param int $orderId
     * @return Order|null
     */
    public function getById(int $orderId): ?Order
    {
        $sql = "SELECT * FROM orders WHERE order_id = :order_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':order_id' => $orderId]);

        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        return Order::fromArray($row);
    }

    /**
     * Get unassigned orders with optional location filter and pagination
     * 
     * @param string|null $location
     * @param int $page
     * @param int $limit
     * @return array ['orders' => Order[], 'total' => int]
     */
    public function getUnassigned(?string $location = null, int $page = 1, int $limit = 100): array
    {
        // Build WHERE clause
        $where = "status IN ('NEW', 'UNASSIGNED')";
        $params = [];

        if ($location !== null) {
            $where .= " AND delivery_location = :location";
            $params[':location'] = $location;
        }

        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM orders WHERE $where";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetch()['total'];

        // Get paginated results
        $offset = ($page - 1) * $limit;
        $sql = "SELECT * FROM orders 
                WHERE $where 
                ORDER BY order_date ASC 
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $orders = [];
        while ($row = $stmt->fetch()) {
            $orders[] = Order::fromArray($row);
        }

        return [
            'orders' => $orders,
            'total' => $total
        ];
    }

    /**
     * Update order status
     * 
     * @param int $orderId
     * @param string $status
     * @return bool
     */
    public function updateStatus(int $orderId, string $status): bool
    {
        $sql = "UPDATE orders SET status = :status WHERE order_id = :order_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':status' => $status,
            ':order_id' => $orderId
        ]);
    }

    /**
     * Get orders by IDs with row locking (FOR UPDATE)
     * 
     * @param array $orderIds
     * @param bool $forUpdate
     * @return Order[]
     */
    public function getByIds(array $orderIds, bool $forUpdate = false): array
    {
        if (empty($orderIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $sql = "SELECT * FROM orders WHERE order_id IN ($placeholders)";

        if ($forUpdate) {
            $sql .= " FOR UPDATE";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($orderIds);

        $orders = [];
        while ($row = $stmt->fetch()) {
            $orders[] = Order::fromArray($row);
        }

        return $orders;
    }

    /**
     * Get unassigned orders by IDs with row locking
     * 
     * @param array $orderIds
     * @return Order[]
     */
    public function getUnassignedByIds(array $orderIds): array
    {
        if (empty($orderIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $sql = "SELECT * FROM orders 
                WHERE order_id IN ($placeholders) 
                AND status IN ('NEW', 'UNASSIGNED')
                FOR UPDATE";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($orderIds);

        $orders = [];
        while ($row = $stmt->fetch()) {
            $orders[] = Order::fromArray($row);
        }

        return $orders;
    }
}
