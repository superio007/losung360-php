<?php

/**
 * GET /api/metrics
 * 
 * Fetch comprehensive metrics for assignment operations
 * Requirements: 11.5, 15.3
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../ResponseHandler.php';

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Services\MetricsService;

// Set CORS headers if needed
ResponseHandler::setCorsHeaders();

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ResponseHandler::error('METHOD_NOT_ALLOWED', 'Only GET requests are allowed', null, 405);
}

try {
    // Get query parameters for date filtering
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;

    // Validate date format if provided
    if ($startDate !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
        ResponseHandler::error('INVALID_DATE_FORMAT', 'Invalid start_date format. Expected YYYY-MM-DD', null, 400);
    }

    if ($endDate !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
        ResponseHandler::error('INVALID_DATE_FORMAT', 'Invalid end_date format. Expected YYYY-MM-DD', null, 400);
    }

    // Initialize database and metrics service
    $database = Database::getInstance();
    $metricsService = new MetricsService($database);

    // Get comprehensive metrics summary
    $metrics = $metricsService->getMetricsSummary($startDate, $endDate);

    // Send success response
    ResponseHandler::success($metrics);
} catch (PDOException $e) {
    // Handle database errors (500 Internal Server Error)
    error_log('Database error in metrics API: ' . $e->getMessage());
    ResponseHandler::serverError('Database error occurred while fetching metrics');
} catch (Exception $e) {
    // Handle unexpected errors (500 Internal Server Error)
    error_log('Unexpected error in metrics API: ' . $e->getMessage());
    ResponseHandler::serverError('An unexpected error occurred');
}
