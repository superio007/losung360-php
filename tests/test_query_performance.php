<?php

/**
 * Query Performance Testing Script
 * 
 * Tests database query performance with large datasets
 * Requirements: 16.4, 16.5
 */

require_once __DIR__ . '/../src/autoload.php';

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Repositories\OrderRepository;
use BulkOrderAssignment\Repositories\CourierRepository;
use BulkOrderAssignment\Repositories\AssignmentRepository;

// Initialize database connection
$database = Database::getInstance();
$orderRepo = new OrderRepository($database);
$courierRepo = new CourierRepository($database);
$assignmentRepo = new AssignmentRepository($database);

echo "=================================================================\n";
echo "Query Performance Testing\n";
echo "=================================================================\n\n";

// Test 1: Fetch unassigned orders by location
echo "Test 1: Fetch unassigned orders by location\n";
echo "-----------------------------------------------------------------\n";
$startTime = microtime(true);
$result = $orderRepo->getUnassigned('New York', 1, 100);
$endTime = microtime(true);
$executionTime = round(($endTime - $startTime) * 1000, 2);
echo "Execution time: {$executionTime}ms\n";
echo "Orders found: " . count($result['orders']) . " / Total: " . $result['total'] . "\n";
echo "Performance: " . ($executionTime < 100 ? "✓ GOOD" : "✗ SLOW") . "\n\n";

// Test 2: Fetch all unassigned orders (no location filter)
echo "Test 2: Fetch all unassigned orders (no location filter)\n";
echo "-----------------------------------------------------------------\n";
$startTime = microtime(true);
$result = $orderRepo->getUnassigned(null, 1, 100);
$endTime = microtime(true);
$executionTime = round(($endTime - $startTime) * 1000, 2);
echo "Execution time: {$executionTime}ms\n";
echo "Orders found: " . count($result['orders']) . " / Total: " . $result['total'] . "\n";
echo "Performance: " . ($executionTime < 100 ? "✓ GOOD" : "✗ SLOW") . "\n\n";

// Test 3: Fetch available couriers by location
echo "Test 3: Fetch available couriers by location\n";
echo "-----------------------------------------------------------------\n";
$startTime = microtime(true);
$result = $courierRepo->getAvailable('New York', 1, 100);
$endTime = microtime(true);
$executionTime = round(($endTime - $startTime) * 1000, 2);
echo "Execution time: {$executionTime}ms\n";
echo "Couriers found: " . count($result['couriers']) . " / Total: " . $result['total'] . "\n";
echo "Performance: " . ($executionTime < 100 ? "✓ GOOD" : "✗ SLOW") . "\n\n";

// Test 4: Fetch all available couriers (no location filter)
echo "Test 4: Fetch all available couriers (no location filter)\n";
echo "-----------------------------------------------------------------\n";
$startTime = microtime(true);
$result = $courierRepo->getAvailable(null, 1, 100);
$endTime = microtime(true);
$executionTime = round(($endTime - $startTime) * 1000, 2);
echo "Execution time: {$executionTime}ms\n";
echo "Couriers found: " . count($result['couriers']) . " / Total: " . $result['total'] . "\n";
echo "Performance: " . ($executionTime < 100 ? "✓ GOOD" : "✗ SLOW") . "\n\n";

// Test 5: Get couriers by location with locking
echo "Test 5: Get couriers by location with locking (FOR UPDATE)\n";
echo "-----------------------------------------------------------------\n";
$database->beginTransaction();
$startTime = microtime(true);
$couriers = $courierRepo->getByLocation('New York', true);
$endTime = microtime(true);
$database->rollback();
$executionTime = round(($endTime - $startTime) * 1000, 2);
echo "Execution time: {$executionTime}ms\n";
echo "Couriers found: " . count($couriers) . "\n";
echo "Performance: " . ($executionTime < 150 ? "✓ GOOD" : "✗ SLOW") . " (locking adds overhead)\n\n";

// Test 6: Check duplicate assignment
echo "Test 6: Check duplicate assignment\n";
echo "-----------------------------------------------------------------\n";
$startTime = microtime(true);
for ($i = 0; $i < 100; $i++) {
    $assignmentRepo->checkDuplicate(1);
}
$endTime = microtime(true);
$executionTime = round(($endTime - $startTime) * 1000, 2);
$avgTime = round($executionTime / 100, 2);
echo "Execution time (100 checks): {$executionTime}ms\n";
echo "Average per check: {$avgTime}ms\n";
echo "Performance: " . ($avgTime < 5 ? "✓ GOOD" : "✗ SLOW") . "\n\n";

// Test 7: Get assignments with details (join query)
echo "Test 7: Get assignments with details (join query)\n";
echo "-----------------------------------------------------------------\n";
$startTime = microtime(true);
$result = $assignmentRepo->getWithDetails(null, null, null, null, 1, 100);
$endTime = microtime(true);
$executionTime = round(($endTime - $startTime) * 1000, 2);
echo "Execution time: {$executionTime}ms\n";
echo "Assignments found: " . count($result['assignments']) . " / Total: " . $result['total'] . "\n";
echo "Performance: " . ($executionTime < 150 ? "✓ GOOD" : "✗ SLOW") . " (joins add overhead)\n\n";

// Test 8: Bulk order fetch by IDs
echo "Test 8: Bulk order fetch by IDs (100 orders)\n";
echo "-----------------------------------------------------------------\n";
$orderIds = range(1, 100);
$startTime = microtime(true);
$orders = $orderRepo->getByIds($orderIds, false);
$endTime = microtime(true);
$executionTime = round(($endTime - $startTime) * 1000, 2);
echo "Execution time: {$executionTime}ms\n";
echo "Orders found: " . count($orders) . "\n";
echo "Performance: " . ($executionTime < 100 ? "✓ GOOD" : "✗ SLOW") . "\n\n";

// Test 9: Bulk order fetch with locking
echo "Test 9: Bulk order fetch with locking (100 orders)\n";
echo "-----------------------------------------------------------------\n";
$database->beginTransaction();
$startTime = microtime(true);
$orders = $orderRepo->getUnassignedByIds($orderIds);
$endTime = microtime(true);
$database->rollback();
$executionTime = round(($endTime - $startTime) * 1000, 2);
echo "Execution time: {$executionTime}ms\n";
echo "Orders found: " . count($orders) . "\n";
echo "Performance: " . ($executionTime < 150 ? "✓ GOOD" : "✗ SLOW") . " (locking adds overhead)\n\n";

// Test 10: Pagination performance (large offset)
echo "Test 10: Pagination performance (page 10, offset 900)\n";
echo "-----------------------------------------------------------------\n";
$startTime = microtime(true);
$result = $orderRepo->getUnassigned(null, 10, 100);
$endTime = microtime(true);
$executionTime = round(($endTime - $startTime) * 1000, 2);
echo "Execution time: {$executionTime}ms\n";
echo "Orders found: " . count($result['orders']) . "\n";
echo "Performance: " . ($executionTime < 150 ? "✓ GOOD" : "✗ SLOW") . " (large offset adds overhead)\n\n";

// Summary
echo "=================================================================\n";
echo "Performance Summary\n";
echo "=================================================================\n";
echo "All queries should complete in < 150ms for good performance.\n";
echo "Queries with locking (FOR UPDATE) may take slightly longer.\n";
echo "Join queries naturally have more overhead than simple selects.\n";
echo "\n";
echo "Recommendations:\n";
echo "1. Ensure all indexes are created (run sql/optimize_queries.sql)\n";
echo "2. Run ANALYZE TABLE on all tables to update statistics\n";
echo "3. Use EXPLAIN to verify index usage for slow queries\n";
echo "4. Monitor slow query log for queries > 1 second\n";
echo "5. Consider adding more covering indexes for frequent queries\n";
echo "=================================================================\n";
