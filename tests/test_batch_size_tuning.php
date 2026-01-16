<?php

/**
 * Batch Size Tuning Script
 * 
 * Tests different batch sizes to determine optimal performance
 * Requirements: 9.3, 16.5
 */

require_once __DIR__ . '/../src/autoload.php';

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Services\AssignmentService;
use BulkOrderAssignment\Repositories\OrderRepository;

// Initialize
$database = Database::getInstance();
$assignmentService = new AssignmentService($database);
$orderRepo = new OrderRepository($database);

echo "=================================================================\n";
echo "Batch Size Tuning Test\n";
echo "=================================================================\n\n";

// Get unassigned orders for testing
$result = $orderRepo->getUnassigned(null, 1, 1000);
$unassignedOrders = $result['orders'];

if (count($unassignedOrders) < 100) {
    echo "ERROR: Need at least 100 unassigned orders for testing.\n";
    echo "Current unassigned orders: " . count($unassignedOrders) . "\n";
    echo "Please run sql/sample_data.sql to create test data.\n";
    exit(1);
}

echo "Found " . count($unassignedOrders) . " unassigned orders for testing.\n\n";

// Test different batch sizes
$batchSizes = [10, 25, 50, 100, 200, 500];
$testOrderCount = 100; // Test with 100 orders

echo "Testing with $testOrderCount orders...\n\n";

$results = [];

foreach ($batchSizes as $batchSize) {
    echo "Testing batch size: $batchSize\n";
    echo "-----------------------------------------------------------------\n";

    // Get test order IDs
    $testOrderIds = array_slice(
        array_column($unassignedOrders, 'order_id'),
        0,
        $testOrderCount
    );

    // Reset orders to NEW status for fair testing
    foreach ($testOrderIds as $orderId) {
        $orderRepo->updateStatus($orderId, 'NEW');
    }

    // Run bulk assignment with this batch size
    $startTime = microtime(true);
    $result = $assignmentService->bulkAssign($testOrderIds, [
        'mode' => 'partial',
        'batch_size' => $batchSize
    ]);
    $endTime = microtime(true);

    $executionTime = round(($endTime - $startTime) * 1000, 2);
    $throughput = round($testOrderCount / (($endTime - $startTime)), 2);

    echo "Execution time: {$executionTime}ms\n";
    echo "Throughput: {$throughput} orders/second\n";
    echo "Assigned: {$result['assigned']} / Failed: {$result['failed']}\n";
    echo "Batches processed: " . ceil($testOrderCount / $batchSize) . "\n\n";

    $results[] = [
        'batch_size' => $batchSize,
        'execution_time' => $executionTime,
        'throughput' => $throughput,
        'assigned' => $result['assigned'],
        'failed' => $result['failed']
    ];

    // Small delay between tests
    sleep(1);
}

// Summary
echo "=================================================================\n";
echo "Batch Size Performance Summary\n";
echo "=================================================================\n\n";

echo sprintf(
    "%-12s | %-15s | %-20s | %-10s\n",
    "Batch Size",
    "Time (ms)",
    "Throughput (ops/s)",
    "Status"
);
echo str_repeat("-", 70) . "\n";

$bestThroughput = 0;
$bestBatchSize = 0;

foreach ($results as $result) {
    $status = $result['assigned'] == $testOrderCount ? "✓ All" : "✗ Partial";

    echo sprintf(
        "%-12d | %-15.2f | %-20.2f | %-10s\n",
        $result['batch_size'],
        $result['execution_time'],
        $result['throughput'],
        $status
    );

    if ($result['throughput'] > $bestThroughput) {
        $bestThroughput = $result['throughput'];
        $bestBatchSize = $result['batch_size'];
    }
}

echo "\n";
echo "=================================================================\n";
echo "Recommendation\n";
echo "=================================================================\n";
echo "Best batch size: $bestBatchSize (throughput: {$bestThroughput} orders/sec)\n\n";

echo "Considerations:\n";
echo "1. Smaller batches (10-50):\n";
echo "   - Lower memory usage\n";
echo "   - Shorter lock duration\n";
echo "   - Better for high concurrency\n";
echo "   - More transaction overhead\n\n";

echo "2. Medium batches (100-200):\n";
echo "   - Balanced performance\n";
echo "   - Good for most use cases\n";
echo "   - Recommended default: 100\n\n";

echo "3. Larger batches (500+):\n";
echo "   - Higher throughput\n";
echo "   - More memory usage\n";
echo "   - Longer lock duration\n";
echo "   - Risk of lock timeouts\n\n";

echo "Current default: 100 orders per batch\n";
echo "=================================================================\n";
