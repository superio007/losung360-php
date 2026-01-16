<?php

require_once __DIR__ . '/../src/autoload.php';

use BulkOrderAssignment\Services\RetryService;

echo "Testing RetryService...\n\n";

$retryService = new RetryService();

// Test 1: Successful operation (no retry needed)
echo "Test 1: Successful operation\n";
try {
    $result = $retryService->executeWithRetry(function () {
        return "Success!";
    });
    echo "✓ Result: $result\n\n";
} catch (Exception $e) {
    echo "✗ Failed: " . $e->getMessage() . "\n\n";
}

// Test 2: Retryable error that succeeds on second attempt
echo "Test 2: Retryable error (succeeds on 2nd attempt)\n";
$attempt = 0;
try {
    $result = $retryService->executeWithRetry(
        function () use (&$attempt) {
            $attempt++;
            if ($attempt < 2) {
                throw new PDOException("Lock wait timeout exceeded");
            }
            return "Success after retry!";
        },
        function ($attemptNum, $exception, $backoff) {
            echo "  Retry attempt $attemptNum after {$backoff}s: " . $exception->getMessage() . "\n";
        }
    );
    echo "✓ Result: $result (after $attempt attempts)\n\n";
} catch (Exception $e) {
    echo "✗ Failed: " . $e->getMessage() . "\n\n";
}

// Test 3: Non-retryable error
echo "Test 3: Non-retryable error (should fail immediately)\n";
$attempt = 0;
try {
    $result = $retryService->executeWithRetry(
        function () use (&$attempt) {
            $attempt++;
            throw new PDOException("Duplicate entry for key");
        },
        function ($attemptNum, $exception, $backoff) {
            echo "  Retry attempt $attemptNum\n";
        }
    );
    echo "✗ Should have failed\n\n";
} catch (Exception $e) {
    echo "✓ Failed immediately as expected (attempts: $attempt): " . $e->getMessage() . "\n\n";
}

// Test 4: Max retries exceeded
echo "Test 4: Max retries exceeded\n";
$attempt = 0;
try {
    $result = $retryService->executeWithRetry(
        function () use (&$attempt) {
            $attempt++;
            throw new PDOException("Lock wait timeout exceeded");
        },
        function ($attemptNum, $exception, $backoff) {
            echo "  Retry attempt $attemptNum after {$backoff}s\n";
        }
    );
    echo "✗ Should have failed after max retries\n\n";
} catch (Exception $e) {
    echo "✓ Failed after max retries (attempts: $attempt): " . $e->getMessage() . "\n\n";
}

// Test 5: Test isRetryableError method
echo "Test 5: Testing error classification\n";
$retryableErrors = [
    new PDOException("Lock wait timeout exceeded"),
    new PDOException("Deadlock found when trying to get lock"),
    new PDOException("MySQL server has gone away"),
];

$nonRetryableErrors = [
    new PDOException("Duplicate entry for key"),
    new PDOException("Foreign key constraint fails"),
    new PDOException("Data type mismatch"),
];

echo "Retryable errors:\n";
foreach ($retryableErrors as $error) {
    $isRetryable = $retryService->isRetryableError($error);
    echo "  " . ($isRetryable ? "✓" : "✗") . " " . $error->getMessage() . "\n";
}

echo "\nNon-retryable errors:\n";
foreach ($nonRetryableErrors as $error) {
    $isRetryable = $retryService->isRetryableError($error);
    echo "  " . (!$isRetryable ? "✓" : "✗") . " " . $error->getMessage() . "\n";
}

echo "\n✓ All RetryService tests completed!\n";
