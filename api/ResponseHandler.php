<?php

/**
 * ResponseHandler
 * 
 * Standardized JSON response handler for all API endpoints
 * Requirements: 18.1, 18.2, 18.3, 18.4
 */
class ResponseHandler
{
    /**
     * Send a success response
     * 
     * Requirement 18.1: Return all API responses in JSON format
     * Requirement 18.2: Include a success boolean field in all responses
     * Requirement 18.3: Return 200 OK status code with result data on success
     * 
     * @param mixed $data The response data
     * @param int $statusCode HTTP status code (default: 200)
     * @return void
     */
    public static function success($data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');

        echo json_encode([
            'success' => true,
            'data' => $data
        ], JSON_PRETTY_PRINT);

        exit;
    }

    /**
     * Send an error response
     * 
     * Requirement 18.1: Return all API responses in JSON format
     * Requirement 18.2: Include a success boolean field in all responses
     * Requirement 18.4: Return appropriate HTTP error code with error details on failure
     * 
     * @param string $code Error code
     * @param string $message Error message
     * @param array|null $details Additional error details
     * @param int $statusCode HTTP status code (default: 400)
     * @return void
     */
    public static function error(string $code, string $message, ?array $details = null, int $statusCode = 400): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');

        $response = [
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message
            ]
        ];

        if ($details !== null) {
            $response['error']['details'] = $details;
        }

        echo json_encode($response, JSON_PRETTY_PRINT);

        exit;
    }

    /**
     * Send a validation error response (400 Bad Request)
     * 
     * @param array $validationError Validation error from ValidationService
     * @return void
     */
    public static function validationError(array $validationError): void
    {
        self::error(
            $validationError['code'],
            $validationError['message'],
            $validationError['details'] ?? null,
            400
        );
    }

    /**
     * Send a not found error response (404 Not Found)
     * 
     * @param string $message Error message
     * @return void
     */
    public static function notFound(string $message = 'Resource not found'): void
    {
        self::error('NOT_FOUND', $message, null, 404);
    }

    /**
     * Send a business logic error response (409 Conflict)
     * 
     * @param string $code Error code
     * @param string $message Error message
     * @param array|null $details Additional error details
     * @return void
     */
    public static function conflict(string $code, string $message, ?array $details = null): void
    {
        self::error($code, $message, $details, 409);
    }

    /**
     * Send a server error response (500 Internal Server Error)
     * 
     * @param string $message Error message
     * @param array|null $details Additional error details
     * @return void
     */
    public static function serverError(string $message = 'Internal server error', ?array $details = null): void
    {
        self::error('INTERNAL_ERROR', $message, $details, 500);
    }

    /**
     * Set CORS headers if needed
     * 
     * @param array $allowedOrigins Array of allowed origins (default: ['*'])
     * @param array $allowedMethods Array of allowed HTTP methods
     * @param array $allowedHeaders Array of allowed headers
     * @return void
     */
    public static function setCorsHeaders(
        array $allowedOrigins = ['*'],
        array $allowedMethods = ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
        array $allowedHeaders = ['Content-Type', 'Authorization']
    ): void {
        // Handle preflight OPTIONS request
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            header('Access-Control-Allow-Origin: ' . implode(', ', $allowedOrigins));
            header('Access-Control-Allow-Methods: ' . implode(', ', $allowedMethods));
            header('Access-Control-Allow-Headers: ' . implode(', ', $allowedHeaders));
            header('Access-Control-Max-Age: 86400'); // 24 hours
            exit;
        }

        // Set CORS headers for actual requests
        header('Access-Control-Allow-Origin: ' . implode(', ', $allowedOrigins));
        header('Access-Control-Allow-Methods: ' . implode(', ', $allowedMethods));
        header('Access-Control-Allow-Headers: ' . implode(', ', $allowedHeaders));
    }

    /**
     * Create pagination metadata
     * 
     * Requirement 18.5: Include pagination metadata in paginated responses
     * 
     * @param int $total Total number of items
     * @param int $page Current page number
     * @param int $limit Items per page
     * @return array Pagination metadata
     */
    public static function createPaginationMetadata(int $total, int $page, int $limit): array
    {
        return [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => (int)ceil($total / $limit)
        ];
    }
}
