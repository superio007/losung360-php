<?php

/**
 * Test script for Metrics API endpoint
 * 
 * This script tests the GET /api/metrics endpoint
 */

echo "=== Testing Metrics API Endpoint ===\n\n";

// Test 1: Basic metrics request
echo "Test 1: Basic Metrics Request\n";
$url = 'http://localhost/losung360-php/api/metrics/';
$response = file_get_contents($url);
$data = json_decode($response, true);

if ($data === null) {
    echo "✗ Test 1 failed: Invalid JSON response\n";
    exit(1);
}

if (!isset($data['success']) || $data['success'] !== true) {
    echo "✗ Test 1 failed: Response indicates failure\n";
    print_r($data);
    exit(1);
}

if (!isset($data['data'])) {
    echo "✗ Test 1 failed: Missing data field\n";
    exit(1);
}

$metrics = $data['data'];

// Verify all required fields are present
$requiredFields = [
    'assignment_success_rate',
    'average_processing_time_ms',
    'failure_breakdown',
    'courier_utilization',
    'unassigned_orders_by_location'
];

foreach ($requiredFields as $field) {
    if (!isset($metrics[$field])) {
        echo "✗ Test 1 failed: Missing field '$field'\n";
        exit(1);
    }
}

echo "Success Rate: {$metrics['assignment_success_rate']}%\n";
echo "Avg Processing Time: {$metrics['average_processing_time_ms']}ms\n";
echo "Failure Types: " . count($metrics['failure_breakdown']) . "\n";
echo "Overall Utilization: {$metrics['courier_utilization']['overall_utilization_rate']}%\n";
echo "Unassigned Locations: " . count($metrics['unassigned_orders_by_location']) . "\n";
echo "✓ Test 1 passed\n\n";

// Test 2: Metrics with date filter
echo "Test 2: Metrics with Date Filter\n";
$today = date('Y-m-d');
$url = "http://localhost/losung360-php/api/metrics/?start_date=$today&end_date=$today";
$response = file_get_contents($url);
$data = json_decode($response, true);

if ($data === null || !$data['success']) {
    echo "✗ Test 2 failed: Invalid response\n";
    exit(1);
}

echo "Success Rate for Today: {$data['data']['assignment_success_rate']}%\n";
echo "✓ Test 2 passed\n\n";

// Test 3: Invalid date format
echo "Test 3: Invalid Date Format (should return 400)\n";
$url = "http://localhost/losung360-php/api/metrics/?start_date=invalid-date";
$context = stream_context_create([
    'http' => [
        'ignore_errors' => true
    ]
]);
$response = file_get_contents($url, false, $context);
$data = json_decode($response, true);

echo "Response: " . print_r($data, true) . "\n";

// Check if we got an error response
if ($data === null || $data['success'] !== false) {
    echo "✗ Test 3 failed: Should return error for invalid date\n";
    exit(1);
}

echo "Error message: {$data['error']['message']}\n";
echo "✓ Test 3 passed\n\n";

echo "=== All API Tests Passed ===\n";
