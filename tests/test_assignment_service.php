<?php

/**
 * Simple test script to verify AssignmentService implementation
 * This is a basic verification, not a comprehensive test suite
 */

require_once __DIR__ . '/../src/autoload.php';

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Services\AssignmentService;
use BulkOrderAssignment\Repositories\OrderRepository;
use BulkOrderAssignment\Repositories\CourierRepository;

echo "Testing AssignmentService Core Logic\n";
echo "=====================================\n\n";

try {
    // Initialize database connection using singleton pattern
    $database = Database::getInstance();
    $assignmentService = new AssignmentService($database);
    $orderRepo = new OrderRepository($database);
    $courierRepo = new CourierRepository($database);

    echo "✓ Database connection established\n";
    echo "✓ AssignmentService initialized\n\n";

    // Test 1: Create a test order
    echo "Test 1: Creating a test order...\n";
    $order = $orderRepo->create('New York', 150.50);
    echo "✓ Order created with ID: {$order->order_id}\n";
    echo "  - Location: {$order->delivery_location}\n";
    echo "  - Status: {$order->status}\n";
    echo "  - Value: \${$order->order_value}\n\n";

    // Test 2: Check available couriers for the location
    echo "Test 2: Checking available couriers for New York...\n";
    $result = $courierRepo->getAvailable('New York', 1, 10);
    $availableCouriers = $result['couriers'];
    echo "✓ Found {$result['total']} available courier(s)\n";

    if (!empty($availableCouriers)) {
        $courier = $availableCouriers[0];
        echo "  - Top courier: {$courier->name} (ID: {$courier->courier_id})\n";
        echo "  - Available capacity: {$courier->getAvailableCapacity()}\n\n";
    } else {
        echo "  - No couriers available for this location\n\n";
    }

    // Test 3: Assign the order
    echo "Test 3: Assigning order {$order->order_id}...\n";
    $assignmentResult = $assignmentService->assignOrder($order->order_id);

    if ($assignmentResult['success']) {
        echo "✓ Assignment successful!\n";
        echo "  - Order ID: {$assignmentResult['order_id']}\n";
        echo "  - Courier ID: {$assignmentResult['courier_id']}\n";
        echo "  - Status: {$assignmentResult['status']}\n\n";

        // Verify order status was updated
        $updatedOrder = $orderRepo->getById($order->order_id);
        echo "✓ Order status updated to: {$updatedOrder->status}\n\n";
    } else {
        echo "✗ Assignment failed\n";
        echo "  - Error: {$assignmentResult['error']}\n\n";
    }

    // Test 4: Try to assign the same order again (should fail)
    echo "Test 4: Attempting to assign the same order again...\n";
    $duplicateResult = $assignmentService->assignOrder($order->order_id);

    if (!$duplicateResult['success']) {
        echo "✓ Duplicate assignment correctly prevented\n";
        echo "  - Error: {$duplicateResult['error']}\n\n";
    } else {
        echo "✗ Duplicate assignment was not prevented (BUG!)\n\n";
    }

    // Test 5: Test with non-existent order
    echo "Test 5: Testing with non-existent order ID...\n";
    $invalidResult = $assignmentService->assignOrder(999999);

    if (!$invalidResult['success']) {
        echo "✓ Non-existent order correctly handled\n";
        echo "  - Error: {$invalidResult['error']}\n\n";
    } else {
        echo "✗ Non-existent order was not handled correctly (BUG!)\n\n";
    }

    // Test 6: Test with location that has no couriers
    echo "Test 6: Testing with location that has no available couriers...\n";
    $unavailableOrder = $orderRepo->create('Antarctica', 100.00);
    $unavailableResult = $assignmentService->assignOrder($unavailableOrder->order_id);

    if (!$unavailableResult['success']) {
        echo "✓ Unavailable location correctly handled\n";
        echo "  - Error: {$unavailableResult['error']}\n";

        // Verify order status was set to UNASSIGNED
        $unavailableOrderUpdated = $orderRepo->getById($unavailableOrder->order_id);
        echo "  - Order status: {$unavailableOrderUpdated->status}\n\n";
    } else {
        echo "✗ Unavailable location was not handled correctly (BUG!)\n\n";
    }

    // Test 7: Bulk assignment in strict mode
    echo "Test 7: Testing bulk assignment in strict mode...\n";
    $bulkOrders = [];
    for ($i = 0; $i < 5; $i++) {
        $bulkOrder = $orderRepo->create('New York', 100.00 + $i);
        $bulkOrders[] = $bulkOrder->order_id;
    }
    echo "✓ Created 5 test orders for bulk assignment\n";

    $bulkResult = $assignmentService->bulkAssign($bulkOrders, ['mode' => 'strict', 'batch_size' => 100]);

    if ($bulkResult['success']) {
        echo "✓ Bulk assignment completed\n";
        echo "  - Batch ID: {$bulkResult['batch_id']}\n";
        echo "  - Total orders: {$bulkResult['total_orders']}\n";
        echo "  - Assigned: {$bulkResult['assigned']}\n";
        echo "  - Failed: {$bulkResult['failed']}\n";
        echo "  - Processing time: {$bulkResult['processing_time_ms']}ms\n\n";
    } else {
        echo "✗ Bulk assignment failed\n";
        echo "  - Error: {$bulkResult['error']}\n\n";
    }

    // Test 8: Bulk assignment in partial mode
    echo "Test 8: Testing bulk assignment in partial mode...\n";
    $partialOrders = [];
    for ($i = 0; $i < 3; $i++) {
        $partialOrder = $orderRepo->create('Brooklyn', 50.00 + $i);
        $partialOrders[] = $partialOrder->order_id;
    }
    // Add one order with unavailable location
    $unavailablePartialOrder = $orderRepo->create('Mars', 200.00);
    $partialOrders[] = $unavailablePartialOrder->order_id;

    echo "✓ Created 4 test orders (3 valid, 1 with unavailable location)\n";

    $partialResult = $assignmentService->bulkAssign($partialOrders, ['mode' => 'partial', 'batch_size' => 100]);

    if ($partialResult['success']) {
        echo "✓ Partial bulk assignment completed\n";
        echo "  - Batch ID: {$partialResult['batch_id']}\n";
        echo "  - Total orders: {$partialResult['total_orders']}\n";
        echo "  - Assigned: {$partialResult['assigned']}\n";
        echo "  - Failed: {$partialResult['failed']}\n";
        echo "  - Processing time: {$partialResult['processing_time_ms']}ms\n";

        // Show individual results
        echo "  - Individual results:\n";
        foreach ($partialResult['results'] as $result) {
            $status = $result['status'];
            $orderId = $result['order_id'];
            if ($status === 'assigned') {
                echo "    * Order $orderId: assigned to courier {$result['courier_id']}\n";
            } else {
                echo "    * Order $orderId: failed - {$result['error']}\n";
            }
        }
        echo "\n";
    } else {
        echo "✗ Partial bulk assignment failed\n";
        echo "  - Error: {$partialResult['error']}\n\n";
    }

    // Test 9: Bulk assignment with batch processing
    echo "Test 9: Testing bulk assignment with batch processing (150 orders)...\n";
    $largeBulkOrders = [];
    for ($i = 0; $i < 150; $i++) {
        $location = ($i % 2 === 0) ? 'New York' : 'Brooklyn';
        $largeBulkOrder = $orderRepo->create($location, 75.00 + $i);
        $largeBulkOrders[] = $largeBulkOrder->order_id;
    }
    echo "✓ Created 150 test orders\n";

    $largeBulkResult = $assignmentService->bulkAssign($largeBulkOrders, ['mode' => 'partial', 'batch_size' => 50]);

    if ($largeBulkResult['success']) {
        echo "✓ Large bulk assignment completed\n";
        echo "  - Batch ID: {$largeBulkResult['batch_id']}\n";
        echo "  - Total orders: {$largeBulkResult['total_orders']}\n";
        echo "  - Assigned: {$largeBulkResult['assigned']}\n";
        echo "  - Failed: {$largeBulkResult['failed']}\n";
        echo "  - Processing time: {$largeBulkResult['processing_time_ms']}ms\n";
        echo "  - Average time per order: " . round($largeBulkResult['processing_time_ms'] / $largeBulkResult['total_orders'], 2) . "ms\n\n";
    } else {
        echo "✗ Large bulk assignment failed\n";
        echo "  - Error: {$largeBulkResult['error']}\n\n";
    }

    echo "=====================================\n";
    echo "All tests completed!\n";
} catch (Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
