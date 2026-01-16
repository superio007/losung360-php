<?php

/**
 * GET /api/orders/unassigned
 * 
 * Fetch unassigned orders with optional location filter and pagination
 * Requirements: 4.1, 4.2, 4.3, 4.4, 4.5
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../ResponseHandler.php';

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Repositories\OrderRepository;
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
    $orderRepo = new OrderRepository($database);

    // Requirement 4.2: Return orders with status NEW or UNASSIGNED
    // Requirement 4.3: Support pagination with configurable page size
    // Requirement 4.4: Return requested page of results with total count
    $result = $orderRepo->getUnassigned($location, $page, $limit);

    // Requirement 4.5: Return order records in JSON format with all relevant fields
    // Format orders for response
    $orders = array_map(function ($order) {
        return [
            'order_id' => $order->order_id,
            'order_date' => $order->order_date->format('Y-m-d H:i:s'),
            'delivery_location' => $order->delivery_location,
            'order_value' => $order->order_value,
            'status' => $order->status
        ];
    }, $result['orders']);

    // Create pagination metadata
    $pagination = ResponseHandler::createPaginationMetadata(
        $result['total'],
        $page,
        $limit
    );

    // Send success response
    ResponseHandler::success([
        'orders' => $orders,
        'pagination' => $pagination
    ]);
} catch (PDOException $e) {
    // Requirement 18.4: Handle system errors (500 Internal Server Error)
    error_log('Database error in unassigned orders API: ' . $e->getMessage());
    ResponseHandler::serverError('Database error occurred while fetching unassigned orders');
} catch (Exception $e) {
    // Requirement 18.4: Handle unexpected errors (500 Internal Server Error)
    error_log('Unexpected error in unassigned orders API: ' . $e->getMessage());
    ResponseHandler::serverError('An unexpected error occurred');
}
