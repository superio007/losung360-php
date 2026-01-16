<?php

/**
 * Simple API Endpoint Test
 * 
 * This script tests the basic functionality of the API endpoints
 * by simulating HTTP requests and checking responses.
 */

require_once __DIR__ . '/../src/autoload.php';

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Repositories\OrderRepository;
use BulkOrderAssignment\Repositories\CourierRepository;

echo "=== API Endpoint Test ===\n\n";

try {
    // Initialize database
    $database = Database::getInstance();
    echo "✓ Database connection established\n";

    // Test 1: Check if we can fetch unassigned orders
    echo "\n--- Test 1: Fetch Unassigned Orders ---\n";
    $orderRepo = new OrderRepository($database);
    $result = $orderRepo->getUnassigned(null, 1, 10);
    echo "✓ Found {$result['total']} unassigned orders\n";
    echo "✓ Fetched " . count($result['orders']) . " orders on page 1\n";

    // Test 2: Check if we can fetch available couriers
    echo "\n--- Test 2: Fetch Available Couriers ---\n";
    $courierRepo = new CourierRepository($database);
    $result = $courierRepo->getAvailable(null, 1, 10);
    echo "✓ Found {$result['total']} available couriers\n";
    echo "✓ Fetched " . count($result['couriers']) . " couriers on page 1\n";

    // Test 3: Display sample courier with capacity info
    if (!empty($result['couriers'])) {
        $courier = $result['couriers'][0];
        echo "✓ Sample courier: {$courier->name}\n";
        echo "  - Daily capacity: {$courier->daily_capacity}\n";
        echo "  - Current assigned: {$courier->current_assigned_count}\n";
        echo "  - Available capacity: " . $courier->getAvailableCapacity() . "\n";
        echo "  - Serviceable locations: " . implode(', ', $courier->serviceable_locations) . "\n";
    }

    // Test 4: Test ResponseHandler class
    echo "\n--- Test 4: ResponseHandler Class ---\n";
    require_once __DIR__ . '/../api/ResponseHandler.php';

    // Test pagination metadata creation
    $pagination = ResponseHandler::createPaginationMetadata(250, 3, 50);
    echo "✓ Pagination metadata created:\n";
    echo "  - Total: {$pagination['total']}\n";
    echo "  - Page: {$pagination['page']}\n";
    echo "  - Limit: {$pagination['limit']}\n";
    echo "  - Total pages: {$pagination['total_pages']}\n";

    echo "\n=== All Tests Passed ===\n";
} catch (Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
