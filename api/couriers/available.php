<?php

/**
 * GET /api/couriers/available
 * 
 * Fetch available couriers with optional location filter and pagination
 * Requirements: 5.1, 5.2, 5.3, 5.4, 5.5
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../ResponseHandler.php';

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Repositories\CourierRepository;
use BulkOrderAssignment\Services\ValidationService;

// Set CORS headers if needed
ResponseHandler::setCorsHeaders();

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ResponseHandler::error('METHOD_NOT_ALLOWED', 'Only GET requests are allowed', null, 405);
}

try {
    // Get query parameters
    $location = $_GET['location'] ?? null;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;

    // Initialize validation service
    $validationService = new ValidationService();

    // Requirement 17.5: Validate pagination parameters (400 Bad Request)
    $paginationError = $validationService->validatePagination($page, $limit);
    if ($paginationError !== null) {
        ResponseHandler::validationError($paginationError);
    }

    // Initialize database and repository
    $database = Database::getInstance();
    $courierRepo = new CourierRepository($database);

    // Requirement 5.2: Return couriers where current_assigned_count < daily_capacity
    // Requirement 5.3: Filter by location if provided
    // Requirement 5.4: Support pagination with configurable page size
    $result = $courierRepo->getAvailable($location, $page, $limit);

    // Requirement 5.5: Return courier records in JSON format with capacity information
    // Format couriers for response
    $couriers = array_map(function ($courier) {
        return [
            'courier_id' => $courier->courier_id,
            'name' => $courier->name,
            'serviceable_locations' => $courier->serviceable_locations,
            'daily_capacity' => $courier->daily_capacity,
            'current_assigned_count' => $courier->current_assigned_count,
            'available_capacity' => $courier->getAvailableCapacity()
        ];
    }, $result['couriers']);

    // Create pagination metadata
    $pagination = ResponseHandler::createPaginationMetadata(
        $result['total'],
        $page,
        $limit
    );

    // Send success response
    ResponseHandler::success([
        'couriers' => $couriers,
        'pagination' => $pagination
    ]);
} catch (PDOException $e) {
    // Requirement 18.4: Handle system errors (500 Internal Server Error)
    error_log('Database error in available couriers API: ' . $e->getMessage());
    ResponseHandler::serverError('Database error occurred while fetching available couriers');
} catch (Exception $e) {
    // Requirement 18.4: Handle unexpected errors (500 Internal Server Error)
    error_log('Unexpected error in available couriers API: ' . $e->getMessage());
    ResponseHandler::serverError('An unexpected error occurred');
}
