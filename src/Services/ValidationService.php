<?php

namespace BulkOrderAssignment\Services;

/**
 * ValidationService
 * 
 * Handles validation of API request parameters
 * Requirements: 17.1, 17.2, 17.3, 17.4, 17.5
 */
class ValidationService
{
    /**
     * Validate required fields are present
     * 
     * @param array $data
     * @param array $requiredFields
     * @return array|null Returns error array if validation fails, null if passes
     */
    public function validateRequiredFields(array $data, array $requiredFields): ?array
    {
        $missingFields = [];

        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
                $missingFields[] = $field;
            }
        }

        if (!empty($missingFields)) {
            return [
                'code' => 'MISSING_REQUIRED_FIELDS',
                'message' => 'Required fields are missing',
                'details' => [
                    'missing_fields' => $missingFields
                ]
            ];
        }

        return null;
    }

    /**
     * Validate data types
     * 
     * @param array $data
     * @param array $typeRules Format: ['field' => 'type']
     * @return array|null Returns error array if validation fails, null if passes
     */
    public function validateDataTypes(array $data, array $typeRules): ?array
    {
        $typeErrors = [];

        foreach ($typeRules as $field => $expectedType) {
            if (!isset($data[$field])) {
                continue; // Skip if field not present (handle with validateRequiredFields)
            }

            $value = $data[$field];
            $isValid = false;

            switch ($expectedType) {
                case 'int':
                case 'integer':
                    $isValid = is_numeric($value) && (int)$value == $value;
                    break;
                case 'float':
                case 'double':
                    $isValid = is_numeric($value);
                    break;
                case 'string':
                    $isValid = is_string($value);
                    break;
                case 'bool':
                case 'boolean':
                    $isValid = is_bool($value) || $value === 'true' || $value === 'false' || $value === '1' || $value === '0';
                    break;
                case 'array':
                    $isValid = is_array($value);
                    break;
                default:
                    $isValid = true;
            }

            if (!$isValid) {
                $typeErrors[$field] = "Expected type '$expectedType', got '" . gettype($value) . "'";
            }
        }

        if (!empty($typeErrors)) {
            return [
                'code' => 'INVALID_DATA_TYPE',
                'message' => 'One or more fields have invalid data types',
                'details' => [
                    'type_errors' => $typeErrors
                ]
            ];
        }

        return null;
    }

    /**
     * Validate pagination parameters
     * 
     * @param int|null $page
     * @param int|null $limit
     * @return array|null Returns error array if validation fails, null if passes
     */
    public function validatePagination(?int $page = null, ?int $limit = null): ?array
    {
        // Validate page
        if ($page !== null && $page < 1) {
            return [
                'code' => 'INVALID_PAGINATION',
                'message' => 'Page number must be greater than or equal to 1',
                'details' => [
                    'field' => 'page',
                    'value' => $page
                ]
            ];
        }

        // Validate limit
        if ($limit !== null) {
            if ($limit < 1 || $limit > 1000) {
                return [
                    'code' => 'INVALID_PAGINATION',
                    'message' => 'Page size must be between 1 and 1000',
                    'details' => [
                        'field' => 'limit',
                        'value' => $limit,
                        'valid_range' => '1-1000'
                    ]
                ];
            }
        }

        return null;
    }

    /**
     * Validate order ID list
     * 
     * @param array|null $orderIds
     * @return array|null Returns error array if validation fails, null if passes
     */
    public function validateOrderIdList(?array $orderIds): ?array
    {
        if ($orderIds === null || !is_array($orderIds)) {
            return [
                'code' => 'INVALID_ORDER_IDS',
                'message' => 'Order IDs must be provided as an array',
                'details' => [
                    'field' => 'order_ids'
                ]
            ];
        }

        if (empty($orderIds)) {
            return [
                'code' => 'EMPTY_ORDER_IDS',
                'message' => 'Order IDs array cannot be empty',
                'details' => [
                    'field' => 'order_ids'
                ]
            ];
        }

        // Validate each ID is a positive integer
        $invalidIds = [];
        foreach ($orderIds as $id) {
            if (!is_numeric($id) || (int)$id != $id || (int)$id <= 0) {
                $invalidIds[] = $id;
            }
        }

        if (!empty($invalidIds)) {
            return [
                'code' => 'INVALID_ORDER_IDS',
                'message' => 'All order IDs must be positive integers',
                'details' => [
                    'invalid_ids' => $invalidIds
                ]
            ];
        }

        return null;
    }

    /**
     * Validate date range
     * 
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array|null Returns error array if validation fails, null if passes
     */
    public function validateDateRange(?string $startDate, ?string $endDate): ?array
    {
        if ($startDate !== null) {
            $start = \DateTime::createFromFormat('Y-m-d', $startDate);
            if (!$start || $start->format('Y-m-d') !== $startDate) {
                return [
                    'code' => 'INVALID_DATE_FORMAT',
                    'message' => 'Start date must be in YYYY-MM-DD format',
                    'details' => [
                        'field' => 'start_date',
                        'value' => $startDate
                    ]
                ];
            }
        }

        if ($endDate !== null) {
            $end = \DateTime::createFromFormat('Y-m-d', $endDate);
            if (!$end || $end->format('Y-m-d') !== $endDate) {
                return [
                    'code' => 'INVALID_DATE_FORMAT',
                    'message' => 'End date must be in YYYY-MM-DD format',
                    'details' => [
                        'field' => 'end_date',
                        'value' => $endDate
                    ]
                ];
            }
        }

        // Validate start date is before or equal to end date
        if ($startDate !== null && $endDate !== null) {
            $start = \DateTime::createFromFormat('Y-m-d', $startDate);
            $end = \DateTime::createFromFormat('Y-m-d', $endDate);

            if ($start > $end) {
                return [
                    'code' => 'INVALID_DATE_RANGE',
                    'message' => 'Start date must be before or equal to end date',
                    'details' => [
                        'start_date' => $startDate,
                        'end_date' => $endDate
                    ]
                ];
            }
        }

        return null;
    }

    /**
     * Validate assignment mode
     * 
     * @param string|null $mode
     * @return array|null Returns error array if validation fails, null if passes
     */
    public function validateAssignmentMode(?string $mode): ?array
    {
        if ($mode === null) {
            return null; // Mode is optional, will use default
        }

        $validModes = ['strict', 'partial'];
        if (!in_array($mode, $validModes)) {
            return [
                'code' => 'INVALID_ASSIGNMENT_MODE',
                'message' => 'Assignment mode must be either "strict" or "partial"',
                'details' => [
                    'field' => 'assignment_mode',
                    'value' => $mode,
                    'valid_values' => $validModes
                ]
            ];
        }

        return null;
    }

    /**
     * Validate batch size
     * 
     * @param int|null $batchSize
     * @return array|null Returns error array if validation fails, null if passes
     */
    public function validateBatchSize(?int $batchSize): ?array
    {
        if ($batchSize === null) {
            return null; // Batch size is optional, will use default
        }

        if ($batchSize < 1 || $batchSize > 1000) {
            return [
                'code' => 'INVALID_BATCH_SIZE',
                'message' => 'Batch size must be between 1 and 1000',
                'details' => [
                    'field' => 'batch_size',
                    'value' => $batchSize,
                    'valid_range' => '1-1000'
                ]
            ];
        }

        return null;
    }

    /**
     * Format validation error response
     * 
     * @param array $error
     * @return array
     */
    public function formatErrorResponse(array $error): array
    {
        return [
            'success' => false,
            'error' => $error
        ];
    }
}
