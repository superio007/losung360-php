<?php

namespace BulkOrderAssignment\Models;

use DateTime;

/**
 * Assignment Model
 * 
 * Represents an assignment linking an order to a courier
 */
class Assignment
{
    public int $assignment_id;
    public int $order_id;
    public int $courier_id;
    public DateTime $assignment_date;

    /**
     * Create Assignment from database row
     * 
     * @param array $row
     * @return Assignment
     */
    public static function fromArray(array $row): Assignment
    {
        $assignment = new Assignment();
        $assignment->assignment_id = (int)$row['assignment_id'];
        $assignment->order_id = (int)$row['order_id'];
        $assignment->courier_id = (int)$row['courier_id'];
        $assignment->assignment_date = new DateTime($row['assignment_date']);
        return $assignment;
    }

    /**
     * Convert to array for JSON serialization
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'assignment_id' => $this->assignment_id,
            'order_id' => $this->order_id,
            'courier_id' => $this->courier_id,
            'assignment_date' => $this->assignment_date->format('Y-m-d H:i:s')
        ];
    }
}
