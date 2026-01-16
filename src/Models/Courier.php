<?php

namespace BulkOrderAssignment\Models;

/**
 * Courier Model
 * 
 * Represents a courier in the system
 */
class Courier
{
    public int $courier_id;
    public string $name;
    public array $serviceable_locations;
    public int $daily_capacity;
    public int $current_assigned_count;
    public bool $is_active;

    /**
     * Get available capacity
     * 
     * @return int
     */
    public function getAvailableCapacity(): int
    {
        return $this->daily_capacity - $this->current_assigned_count;
    }

    /**
     * Check if courier has capacity
     * 
     * @return bool
     */
    public function hasCapacity(): bool
    {
        return $this->current_assigned_count < $this->daily_capacity;
    }

    /**
     * Create Courier from database row
     * 
     * @param array $row
     * @param array $locations
     * @return Courier
     */
    public static function fromArray(array $row, array $locations = []): Courier
    {
        $courier = new Courier();
        $courier->courier_id = (int)$row['courier_id'];
        $courier->name = $row['name'];
        $courier->daily_capacity = (int)$row['daily_capacity'];
        $courier->current_assigned_count = (int)$row['current_assigned_count'];
        $courier->is_active = (bool)$row['is_active'];
        $courier->serviceable_locations = $locations;
        return $courier;
    }

    /**
     * Convert to array for JSON serialization
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'courier_id' => $this->courier_id,
            'name' => $this->name,
            'serviceable_locations' => $this->serviceable_locations,
            'daily_capacity' => $this->daily_capacity,
            'current_assigned_count' => $this->current_assigned_count,
            'available_capacity' => $this->getAvailableCapacity(),
            'is_active' => $this->is_active
        ];
    }
}
