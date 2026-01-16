<?php

/**
 * POST /api/assignments/bulk
 * 
 * Bulk assign multiple orders to couriers
 * Requirements: 6.1, 6.2, 6.7, 10.4
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../ResponseHandler.php';

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Services\AssignmentService;
use BulkOrderAssignment\Services\ValidationService;

// Set CORS headers if needed
ResponseHandler::setCorsHeaders();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ResponseHandler::error('METHOD_NOT_ALLOWED', 'Only POST requests are allowed', null, 405);
}

try {
    // Get request body
    $requestBody = file_get_contents('php://input');
    $data = json_decode($requestBody, true);

    // Requirement 17.5: Validate JSON format (400 Bad Request)
    if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
        ResponseHandler::error(
            'INVALID_JSON',
            'Invalid JSON in request body',
            ['json_error' => json_last_error_msg()],
            400
        );
    }

    // Initialize validation service
    $validationService = new ValidationService();

    // Requirement 6.2: Accept a list of order IDs and assignment rules
    // Requirement 17.1: Validate required fields are present (400 Bad Request)
    $requiredFieldsError = $validationService->validateRequiredFields($data, ['order_ids']);
    if ($requiredFieldsError !== null) {
        ResponseHandler::validationError($requiredFieldsError);
    }

    // Requirement 17.4: Validate order_ids is an array and not empty (400 Bad Request)
    $orderIdsError = $validationService->validateOrderIdList($data['order_ids'] ?? null);
    if ($orderIdsError !== null) {
        ResponseHandler::validationError($orderIdsError);
    }

    // Get optional parameters
    $assignmentMode = $data['assignment_mode'] ?? 'strict';
    $batchSize = isset($data['batch_size']) ? (int)$data['batch_size'] : 100;

    // Requirement 17.2: Validate data types (400 Bad Request)
    $modeError = $validationService->validateAssignmentMode($assignmentMode);
    if ($modeError !== null) {
        ResponseHandler::validationError($modeError);
    }

    // Requirement 17.3: Validate batch size is within acceptable limits (400 Bad Request)
    $batchSizeError = $validationService->validateBatchSize($batchSize);
    if ($batchSizeError !== null) {
        ResponseHandler::validationError($batchSizeError);
    }

    // Convert order_ids to integers
    $orderIds = array_map('intval', $data['order_ids']);

    // Initialize database and service
    $database = Database::getInstance();
    $assignmentService = new AssignmentService($database);

    // Requirement 6.3: Assign orders to couriers based on location matching and available capacity
    // Requirement 6.4: Use database transactions to ensure atomicity
    // Requirement 6.7: Return detailed response indicating successful and failed assignments
    // Requirement 10.4: Return detailed results with success count, failure count, and failure reasons
    $result = $assignmentService->bulkAssign($orderIds, [
        'mode' => $assignmentMode,
        'batch_size' => $batchSize
    ]);

    // Format response
    $responseData = [
        'batch_id' => $result['batch_id'],
        'total_orders' => $result['total_orders'],
        'assigned' => $result['assigned'],
        'failed' => $result['failed'],
        'results' => $result['results'],
        'processing_time_ms' => $result['processing_time_ms']
    ];

    // Send success response
    ResponseHandler::success($responseData);
} catch (PDOException $e) {
    // Requirement 18.4: Handle system errors (500 Internal Server Error)
    error_log('Database error in bulk assignment API: ' . $e->getMessage());
    ResponseHandler::serverError('Database error occurred during bulk assignment');
} catch (Exception $e) {
    // Requirement 18.4: Handle unexpected errors (500 Internal Server Error)
    error_log('Unexpected error in bulk assignment API: ' . $e->getMessage());
    ResponseHandler::serverError('An unexpected error occurred during bulk assignment');
}
