<?php

namespace BulkOrderAssignment\Services;

use PDOException;
use Exception;

/**
 * RetryService
 * 
 * Handles retry logic with exponential backoff for transient errors
 * Requirements: 8.4, 14.1, 14.2, 14.3, 14.4
 */
class RetryService
{
    private const MAX_RETRIES = 3;
    private const INITIAL_BACKOFF_SECONDS = 1;

    /**
     * Execute an operation with retry logic
     * 
     * Requirements:
     * - 14.1: Retry up to 3 times for transient errors
     * - 14.2: Use exponential backoff (1s, 2s, 4s)
     * - 14.3: Distinguish between retryable and non-retryable errors
     * - 14.4: Mark as permanently failed after max retries
     * - 8.4: Retry with exponential backoff when lock cannot be acquired
     * 
     * @param callable $operation The operation to execute
     * @param callable|null $onRetry Optional callback for retry events (receives attempt number and error)
     * @return mixed The result of the operation
     * @throws Exception If operation fails after max retries or encounters non-retryable error
     */
    public function executeWithRetry(callable $operation, ?callable $onRetry = null)
    {
        $attempt = 0;
        $lastException = null;

        while ($attempt < self::MAX_RETRIES) {
            try {
                // Execute the operation
                return $operation();
            } catch (Exception $e) {
                $lastException = $e;
                $attempt++;

                // Check if error is retryable
                if (!$this->isRetryableError($e)) {
                    // Non-retryable error - fail immediately
                    throw $e;
                }

                // If we've exhausted retries, throw the exception
                if ($attempt >= self::MAX_RETRIES) {
                    throw new Exception(
                        "Operation failed after {$attempt} attempts: " . $e->getMessage(),
                        0,
                        $e
                    );
                }

                // Calculate backoff delay (exponential: 1s, 2s, 4s)
                $backoffSeconds = self::INITIAL_BACKOFF_SECONDS * pow(2, $attempt - 1);

                // Call retry callback if provided
                if ($onRetry !== null) {
                    $onRetry($attempt, $e, $backoffSeconds);
                }

                // Wait before retrying
                sleep($backoffSeconds);
            }
        }

        // This should never be reached, but just in case
        throw $lastException ?? new Exception("Operation failed after retries");
    }

    /**
     * Determine if an error is retryable
     * 
     * Requirement 14.3: Distinguish between retryable and non-retryable errors
     * 
     * Retryable errors (transient):
     * - Database connection timeouts
     * - Lock wait timeouts
     * - Deadlocks
     * - Temporary connection failures
     * 
     * Non-retryable errors (permanent):
     * - Invalid data / validation errors
     * - Foreign key constraint violations
     * - Duplicate key violations
     * - Data type mismatches
     * 
     * @param Exception $exception
     * @return bool True if error is retryable, false otherwise
     */
    public function isRetryableError(Exception $exception): bool
    {
        // Check if it's a PDO exception
        if ($exception instanceof PDOException) {
            $errorCode = $exception->getCode();
            $errorMessage = strtolower($exception->getMessage());

            // MySQL error codes for retryable errors
            $retryableErrorCodes = [
                1205, // ER_LOCK_WAIT_TIMEOUT - Lock wait timeout exceeded
                1213, // ER_LOCK_DEADLOCK - Deadlock found when trying to get lock
                2002, // CR_CONNECTION_ERROR - Can't connect to server
                2003, // CR_CONN_HOST_ERROR - Can't connect to MySQL server
                2006, // CR_SERVER_GONE_ERROR - MySQL server has gone away
                2013, // CR_SERVER_LOST - Lost connection to MySQL server during query
            ];

            // Check error code
            if (in_array($errorCode, $retryableErrorCodes)) {
                return true;
            }

            // Check error message for common transient error patterns
            $retryablePatterns = [
                'lock wait timeout',
                'deadlock',
                'connection',
                'server has gone away',
                'lost connection',
                'timeout',
            ];

            foreach ($retryablePatterns as $pattern) {
                if (strpos($errorMessage, $pattern) !== false) {
                    return true;
                }
            }

            // Non-retryable database errors
            $nonRetryablePatterns = [
                'duplicate',
                'foreign key',
                'constraint',
                'invalid',
                'data type',
                'syntax error',
            ];

            foreach ($nonRetryablePatterns as $pattern) {
                if (strpos($errorMessage, $pattern) !== false) {
                    return false;
                }
            }
        }

        // For non-PDO exceptions, check message for transient indicators
        $errorMessage = strtolower($exception->getMessage());
        $transientIndicators = [
            'timeout',
            'connection',
            'temporary',
            'unavailable',
        ];

        foreach ($transientIndicators as $indicator) {
            if (strpos($errorMessage, $indicator) !== false) {
                return true;
            }
        }

        // Default to non-retryable for unknown errors
        return false;
    }

    /**
     * Get the maximum number of retry attempts
     * 
     * @return int
     */
    public function getMaxRetries(): int
    {
        return self::MAX_RETRIES;
    }

    /**
     * Calculate backoff delay for a given attempt number
     * 
     * Requirement 14.2: Exponential backoff starting at 1 second
     * 
     * @param int $attempt The attempt number (1-based)
     * @return int Backoff delay in seconds
     */
    public function calculateBackoff(int $attempt): int
    {
        return self::INITIAL_BACKOFF_SECONDS * pow(2, $attempt - 1);
    }
}
