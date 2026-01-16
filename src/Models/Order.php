<?php

namespace BulkOrderAssignment\Models;

use DateTime;

/**
 * Order Model
 * 
 * Represents an order in the system
 */
class Order
{
    public int $order_id;
    public DateTime $order_date;
    public string $delivery_location;
    public float $order_value;
    public string $status; // 'NEW', 'ASSIGNED', 'UNASSIGNED'

    /**
     * Create Order from database row
     * 
     * @param array $row
     * @return Order
     */
    public static function fromArray(array $row): Order
    {
        $order = new Order();
        $order->order_id = (int)$row['order_id'];
        $order->order_date = new DateTime($row['order_date']);
        $order->delivery_location = $row['delivery_location'];
        $order->order_value = (float)$row['order_value'];
        $order->status = $row['status'];
        return $order;
    }

    /**
     * Convert to array for JSON serialization
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'order_id' => $this->order_id,
            'order_date' => $this->order_date->format('Y-m-d H:i:s'),
            'delivery_location' => $this->delivery_location,
            'order_value' => $this->order_value,
            'status' => $this->status
        ];
    }
}
