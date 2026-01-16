<?php

/**
 * Test script for MetricsService
 * 
 * This script tests the MetricsService functionality
 */

require_once __DIR__ . '/../src/autoload.php';

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Services\MetricsService;

echo "=== Testing MetricsService ===\n\n";

try {
    // Initialize database and service
    $database = Database::getInstance();
    $metricsService = new MetricsService($database);

    // Test 1: Get assignment success rate
    echo "Test 1: Get Assignment Success Rate\n";
    $successRate = $metricsService->getAssignmentSuccessRate();
    echo "Success Rate: " . $successRate . "%\n";
    echo "✓ Test 1 passed\n\n";

    // Test 2: Get average processing time
    echo "Test 2: Get Average Processing Time\n";
    $avgTime = $metricsService->getAverageProcessingTime();
    echo "Average Processing Time: " . $avgTime . "ms\n";
    echo "✓ Test 2 passed\n\n";

    // Test 3: Get failures by error type
    echo "Test 3: Get Failures by Error Type\n";
    $failures = $metricsService->getFailuresByErrorType();
    echo "Failure Breakdown:\n";
    foreach ($failures as $failure) {
        echo "  - {$failure['error_type']}: {$failure['count']}\n";
    }
    echo "✓ Test 3 passed\n\n";

    // Test 4: Get courier utilization rate
    echo "Test 4: Get Courier Utilization Rate\n";
    $utilization = $metricsService->getCourierUtilizationRate();
    echo "Overall Utilization: {$utilization['overall_utilization_rate']}%\n";
    echo "Total Capacity: {$utilization['total_capacity']}\n";
    echo "Total Assigned: {$utilization['total_assigned']}\n";
    echo "Number of Couriers: " . count($utilization['couriers']) . "\n";
    if (!empty($utilization['couriers'])) {
        echo "Sample Courier:\n";
        $sample = $utilization['couriers'][0];
        echo "  - ID: {$sample['courier_id']}, Name: {$sample['name']}, Utilization: {$sample['utilization_rate']}%\n";
    }
    echo "✓ Test 4 passed\n\n";

    // Test 5: Get unassigned orders by location
    echo "Test 5: Get Unassigned Orders by Location\n";
    $unassigned = $metricsService->getUnassignedOrdersByLocation();
    echo "Unassigned Orders by Location:\n";
    foreach ($unassigned as $location) {
        echo "  - {$location['location']}: {$location['count']} orders\n";
    }
    echo "✓ Test 5 passed\n\n";

    // Test 6: Get comprehensive metrics summary
    echo "Test 6: Get Comprehensive Metrics Summary\n";
    $summary = $metricsService->getMetricsSummary();
    echo "Metrics Summary:\n";
    echo "  - Success Rate: {$summary['assignment_success_rate']}%\n";
    echo "  - Avg Processing Time: {$summary['average_processing_time_ms']}ms\n";
    echo "  - Failure Types: " . count($summary['failure_breakdown']) . "\n";
    echo "  - Overall Utilization: {$summary['courier_utilization']['overall_utilization_rate']}%\n";
    echo "  - Unassigned Locations: " . count($summary['unassigned_orders_by_location']) . "\n";
    echo "✓ Test 6 passed\n\n";

    // Test 7: Test with date filters
    echo "Test 7: Test with Date Filters\n";
    $today = date('Y-m-d');
    $successRateToday = $metricsService->getAssignmentSuccessRate($today, $today);
    echo "Success Rate for Today: " . $successRateToday . "%\n";
    echo "✓ Test 7 passed\n\n";

    echo "=== All Tests Passed ===\n";
} catch (Exception $e) {
    echo "✗ Test failed: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
