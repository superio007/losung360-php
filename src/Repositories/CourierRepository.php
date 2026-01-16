<?php

namespace BulkOrderAssignment\Repositories;

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Models\Courier;
use PDO;
use PDOException;

/**
 * Courier Repository
 * 
 * Handles database operations for couriers
 * Validates: Requirements 2.3, 2.4, 5.2, 5.3, 8.1, 8.3
 */
class CourierRepository
{
    private PDO $db;

    public function __construct(Database $database)
    {
        $this->db = $database->getConnection();
    }

    /**
     * Get courier by ID
     * 
     * @param int $courierId
     * @return Courier|null
     */
    public function getById(int $courierId): ?Courier
    {
        $sql = "SELECT * FROM couriers WHERE courier_id = :courier_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':courier_id' => $courierId]);

        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        // Get serviceable locations
        $locations = $this->getLocationsForCourier($courierId);

        return Courier::fromArray($row, $locations);
    }

    /**
     * Get available couriers with optional location filter and pagination
     * 
     * @param string|null $location
     * @param int $page
     * @param int $limit
     * @return array ['couriers' => Courier[], 'total' => int]
     */
    public function getAvailable(?string $location = null, int $page = 1, int $limit = 100): array
    {
        // Build base query
        $baseWhere = "c.current_assigned_count < c.daily_capacity AND c.is_active = TRUE";
        $params = [];

        if ($location !== null) {
            $sql = "SELECT DISTINCT c.* FROM couriers c
                    INNER JOIN courier_locations cl ON c.courier_id = cl.courier_id
                    WHERE $baseWhere AND cl.location = :location";
            $params[':location'] = $location;
        } else {
            $sql = "SELECT c.* FROM couriers c WHERE $baseWhere";
        }

        // Get total count
        $countSql = str_replace("SELECT DISTINCT c.*", "SELECT COUNT(DISTINCT c.courier_id) as total", $sql);
        $countSql = str_replace("SELECT c.*", "SELECT COUNT(*) as total", $countSql);
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetch()['total'];

        // Get paginated results
        $offset = ($page - 1) * $limit;
        $sql .= " ORDER BY (c.daily_capacity - c.current_assigned_count) DESC 
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $couriers = [];
        while ($row = $stmt->fetch()) {
            $locations = $this->getLocationsForCourier((int)$row['courier_id']);
            $couriers[] = Courier::fromArray($row, $locations);
        }

        return [
            'couriers' => $couriers,
            'total' => $total
        ];
    }

    /**
     * Get couriers by location with row locking (FOR UPDATE)
     * 
     * @param string $location
     * @param bool $forUpdate
     * @return Courier[]
     */
    public function getByLocation(string $location, bool $forUpdate = false): array
    {
        $sql = "SELECT DISTINCT c.* FROM couriers c
                INNER JOIN courier_locations cl ON c.courier_id = cl.courier_id
                WHERE cl.location = :location 
                AND c.current_assigned_count < c.daily_capacity 
                AND c.is_active = TRUE
                ORDER BY (c.daily_capacity - c.current_assigned_count) DESC";

        if ($forUpdate) {
            $sql .= " FOR UPDATE";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':location' => $location]);

        $couriers = [];
        while ($row = $stmt->fetch()) {
            $locations = $this->getLocationsForCourier((int)$row['courier_id']);
            $couriers[] = Courier::fromArray($row, $locations);
        }

        return $couriers;
    }

    /**
     * Update courier assigned count
     * 
     * @param int $courierId
     * @param int $increment
     * @return bool
     */
    public function updateAssignedCount(int $courierId, int $increment = 1): bool
    {
        $sql = "UPDATE couriers 
                SET current_assigned_count = current_assigned_count + :increment 
                WHERE courier_id = :courier_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':increment' => $increment,
            ':courier_id' => $courierId
        ]);
    }

    /**
     * Get serviceable locations for a courier
     * 
     * @param int $courierId
     * @return array
     */
    private function getLocationsForCourier(int $courierId): array
    {
        $sql = "SELECT location FROM courier_locations WHERE courier_id = :courier_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':courier_id' => $courierId]);

        $locations = [];
        while ($row = $stmt->fetch()) {
            $locations[] = $row['location'];
        }

        return $locations;
    }

    /**
     * Get courier by ID with row locking (FOR UPDATE)
     * 
     * @param int $courierId
     * @return Courier|null
     */
    public function getByIdForUpdate(int $courierId): ?Courier
    {
        $sql = "SELECT * FROM couriers WHERE courier_id = :courier_id FOR UPDATE";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':courier_id' => $courierId]);

        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        // Get serviceable locations
        $locations = $this->getLocationsForCourier($courierId);

        return Courier::fromArray($row, $locations);
    }
}
