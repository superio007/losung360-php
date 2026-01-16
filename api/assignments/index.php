<?php

/**
 * GET /api/assignments
 * 
 * View assignment results with optional filters and pagination
 * Requirements: 7.1, 7.2, 7.3, 7.4, 7.5, 7.6
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../ResponseHandler.php';

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Repositories\AssignmentRepository;
use BulkOrderAssignment\Services\ValidationService;

// Set CORS headers if needed
ResponseHandler::setCorsHeaders();

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ResponseHandler::error('METHOD_NOT_ALLOWED', 'Only GET requests are allowed', null, 405);
}

try {
    // Get query parameters
    $orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : null;
    $courierId = isset($_GET['courier_id']) ? (int)$_GET['courier_id'] : null;
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;

    // Initialize validation service
    $validationService = new ValidationService();

    // Requirement 17.3: Validate pagination parameters (400 Bad Request)
    $paginationError = $validationService->validatePagination($page, $limit);
    if ($paginationError !== null) {
        ResponseHandler::validationError($paginationError);
    }

    // Requirement 17.2: Validate date range if provided (400 Bad Request)
    if ($startDate !== null || $endDate !== null) {
        $dateRangeError = $validationService->validateDateRange($startDate, $endDate);
        if ($dateRangeError !== null) {
            ResponseHandler::validationError($dateRangeError);
        }
    }

    // Convert dates to DateTime objects
    $startDateTime = $startDate ? DateTime::createFromFormat('Y-m-d', $startDate) : null;
    $endDateTime = $endDate ? DateTime::createFromFormat('Y-m-d', $endDate) : null;

    // Set end date to end of day if provided
    if ($endDateTime) {
        $endDateTime->setTime(23, 59, 59);
    }

    // Initialize database and repository
    $database = Database::getInstance();
    $assignmentRepo = new AssignmentRepository($database);

    // Requirement 7.2: Return assignment records with order and courier details
    // Requirement 7.3: Filter by date range if provided
    // Requirement 7.4: Filter by order ID if provided
    // Requirement 7.5: Support pagination
    $result = $assignmentRepo->getWithDetails(
        $startDateTime,
        $endDateTime,
        $orderId,
        $courierId,
        $page,
        $limit
    );

    // Requirement 7.6: Return results in JSON format with complete assignment information
    // Format assignments for response (already formatted by getWithDetails)
    $assignments = $result['assignments'];

    // Create pagination metadata
    $pagination = ResponseHandler::createPaginationMetadata(
        $result['total'],
        $page,
        $limit
    );

    // Send success response
    ResponseHandler::success([
        'assignments' => $assignments,
        'pagination' => $pagination
    ]);
} catch (PDOException $e) {
    // Requirement 18.4: Handle system errors (500 Internal Server Error)
    error_log('Database error in assignments API: ' . $e->getMessage());
    ResponseHandler::serverError('Database error occurred while fetching assignments');
} catch (Exception $e) {
    // Requirement 18.4: Handle unexpected errors (500 Internal Server Error)
    error_log('Unexpected error in assignments API: ' . $e->getMessage());
    ResponseHandler::serverError('An unexpected error occurred');
}
