<?php

namespace BulkOrderAssignment\Services;

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Models\Order;
use BulkOrderAssignment\Models\Courier;
use BulkOrderAssignment\Models\Assignment;
use BulkOrderAssignment\Repositories\OrderRepository;
use BulkOrderAssignment\Repositories\CourierRepository;
use BulkOrderAssignment\Repositories\AssignmentRepository;
use BulkOrderAssignment\Repositories\AssignmentLogRepository;
use PDOException;

/**
 * AssignmentService
 * 
 * Core business logic for order assignment with retry logic and comprehensive logging
 * Requirements: 6.3, 9.1, 9.2, 9.4, 11.1, 8.4, 14.1, 14.2, 14.3, 14.4, 10.5, 11.2, 12.5, 13.5, 14.5, 15.1, 15.2
 */
class AssignmentService
{
    private Database $database;
    private OrderRepository $orderRepo;
    private CourierRepository $courierRepo;
    private AssignmentRepository $assignmentRepo;
    private AssignmentLogRepository $logRepo;
    private RetryService $retryService;

    public function __construct(Database $database)
    {
        $this->database = $database;
        $this->orderRepo = new OrderRepository($database);
        $this->courierRepo = new CourierRepository($database);
        $this->assignmentRepo = new AssignmentRepository($database);
        $this->logRepo = new AssignmentLogRepository($database);
        $this->retryService = new RetryService();
    }

    /**
     * Assign a single order to an available courier with retry logic
     * 
     * Requirements:
     * - 6.3: Assign orders based on location matching and available capacity
     * - 9.1: Prioritize assigning orders to couriers servicing the order's delivery location
     * - 9.2: When multiple couriers service the same location, assign to courier with most available capacity
     * - 9.4: When no courier is available for an order's location, mark the order as UNASSIGNED
     * - 11.1: When no couriers are available, set order status to UNASSIGNED
     * - 8.4: Retry with exponential backoff when lock cannot be acquired
     * - 14.1: Retry up to 3 times for transient errors
     * - 14.2: Use exponential backoff (1s, 2s, 4s)
     * - 14.3: Distinguish between retryable and non-retryable errors
     * - 14.4: Mark as permanently failed after max retries
     * - 14.5: Log each retry attempt
     * 
     * @param int $orderId The ID of the order to assign
     * @param string|null $batchId Optional batch ID for logging
     * @return array Result with 'success' boolean, 'order_id', 'courier_id' (if assigned), 'status', and 'error' (if failed)
     */
    public function assignOrderWithRetry(int $orderId, ?string $batchId = null): array
    {
        // Generate batch ID if not provided
        if ($batchId === null) {
            $batchId = 'single_' . date('Ymd_His') . '_' . $orderId;
        }

        try {
            // Execute assignment with retry logic
            return $this->retryService->executeWithRetry(
                function () use ($orderId, $batchId) {
                    return $this->assignOrder($orderId, $batchId);
                },
                function ($attempt, $exception, $backoffSeconds) use ($orderId, $batchId) {
                    // Requirement 14.5: Log retry attempts with attempt numbers
                    $this->logRepo->logRetry(
                        $batchId,
                        $orderId,
                        null,
                        $attempt,
                        "Retry attempt $attempt after {$backoffSeconds}s backoff: " . $exception->getMessage()
                    );
                }
            );
        } catch (\Exception $e) {
            // Requirement 14.4: Mark as permanently failed after max retries
            $this->logRepo->logFailure(
                $batchId,
                $orderId,
                null,
                "Permanently failed after " . $this->retryService->getMaxRetries() . " retries: " . $e->getMessage()
            );

            return [
                'success' => false,
                'order_id' => $orderId,
                'status' => 'failed',
                'error' => 'Failed after retries: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Assign a single order to an available courier
     * 
     * Requirements:
     * - 6.3: Assign orders based on location matching and available capacity
     * - 9.1: Prioritize assigning orders to couriers servicing the order's delivery location
     * - 9.2: When multiple couriers service the same location, assign to courier with most available capacity
     * - 9.4: When no courier is available for an order's location, mark the order as UNASSIGNED
     * - 11.1: When no couriers are available, set order status to UNASSIGNED
     * - 11.2: Log unavailability events
     * - 13.5: Log duplicate assignment detection
     * 
     * @param int $orderId The ID of the order to assign
     * @param string|null $batchId Optional batch ID for logging
     * @return array Result with 'success' boolean, 'order_id', 'courier_id' (if assigned), 'status', and 'error' (if failed)
     */
    public function assignOrder(int $orderId, ?string $batchId = null): array
    {
        // Generate batch ID if not provided
        if ($batchId === null) {
            $batchId = 'single_' . date('Ymd_His') . '_' . $orderId;
        }

        try {
            // Start transaction
            $this->database->beginTransaction();

            // Fetch the order with row locking
            $order = $this->orderRepo->getById($orderId);

            if ($order === null) {
                $this->database->rollback();
                return [
                    'success' => false,
                    'order_id' => $orderId,
                    'status' => 'failed',
                    'error' => 'Order not found'
                ];
            }

            // Requirement 13.3: Skip if order is already assigned (edge case: duplicate assignment prevention)
            if ($order->status === 'ASSIGNED') {
                $this->database->rollback();
                return [
                    'success' => false,
                    'order_id' => $orderId,
                    'status' => 'skipped',
                    'error' => 'Order already assigned'
                ];
            }

            // Requirement 13.2: Check for duplicate assignment (edge case: duplicate assignment prevention)
            if ($this->assignmentRepo->checkDuplicate($orderId)) {
                $this->database->rollback();
                // Requirement 13.5: Log duplicate assignment detection
                $this->logRepo->logFailure($batchId, $orderId, null, 'Duplicate assignment detected');
                return [
                    'success' => false,
                    'order_id' => $orderId,
                    'status' => 'failed',
                    'error' => 'Order already has an assignment'
                ];
            }

            // Requirement 9.1: Match order location with courier serviceable locations
            // Requirement 9.2: Select courier with most available capacity
            // Get available couriers for the order's location (sorted by available capacity DESC)
            $couriers = $this->courierRepo->getByLocation($order->delivery_location, true);

            // Requirement 9.4 & 11.1: Handle unavailable courier scenarios (edge case: no couriers available)
            if (empty($couriers)) {
                // No couriers available for this location
                $this->orderRepo->updateStatus($orderId, 'UNASSIGNED');
                $this->database->commit();

                // Requirement 11.2: Log unavailability event with order details and timestamp
                $this->logRepo->logFailure($batchId, $orderId, null, 'No available courier for location: ' . $order->delivery_location);

                return [
                    'success' => false,
                    'order_id' => $orderId,
                    'status' => 'failed',
                    'error' => 'No available courier for location'
                ];
            }

            // Select the courier with the most available capacity (first in the sorted list)
            $selectedCourier = $couriers[0];

            // Requirement 12.3: Verify courier still has capacity (edge case: capacity updated during assignment)
            if (!$selectedCourier->hasCapacity()) {
                // Courier is at capacity, mark order as unassigned
                $this->orderRepo->updateStatus($orderId, 'UNASSIGNED');
                $this->database->commit();

                // Requirement 12.5: Log capacity constraint failures
                $this->logRepo->logFailure($batchId, $orderId, $selectedCourier->courier_id, 'Courier at capacity');

                return [
                    'success' => false,
                    'order_id' => $orderId,
                    'status' => 'failed',
                    'error' => 'Selected courier at capacity'
                ];
            }

            // Requirement 6.3: Create assignment and update order status and courier count
            // Create the assignment
            $assignment = $this->assignmentRepo->create($orderId, $selectedCourier->courier_id);

            // Update order status to ASSIGNED
            $this->orderRepo->updateStatus($orderId, 'ASSIGNED');

            // Increment courier's assigned count
            $this->courierRepo->updateAssignedCount($selectedCourier->courier_id, 1);

            // Commit transaction
            $this->database->commit();

            // Log success
            $this->logRepo->logSuccess($batchId, $orderId, $selectedCourier->courier_id);

            return [
                'success' => true,
                'order_id' => $orderId,
                'courier_id' => $selectedCourier->courier_id,
                'status' => 'assigned'
            ];
        } catch (PDOException $e) {
            // Rollback on any database error
            $this->database->rollback();

            // Log failure
            $this->logRepo->logFailure($batchId, $orderId, null, 'Database error: ' . $e->getMessage());

            return [
                'success' => false,
                'order_id' => $orderId,
                'status' => 'failed',
                'error' => 'Database error: ' . $e->getMessage()
            ];
        } catch (\Exception $e) {
            // Rollback on any other error
            $this->database->rollback();

            // Log failure
            $this->logRepo->logFailure($batchId, $orderId, null, 'Error: ' . $e->getMessage());

            return [
                'success' => false,
                'order_id' => $orderId,
                'status' => 'failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Bulk assign multiple orders to couriers
     * 
     * Requirements:
     * - 6.4: Use database transactions to ensure atomicity
     * - 6.6: Rollback entire transaction on failure in strict mode
     * - 9.3: Process orders in batches to optimize database operations
     * - 10.1: Support partial assignment mode where successful assignments are committed despite individual failures
     * - 10.2: Process each order independently in partial mode
     * - 10.5: Log bulk operation start/end with summary
     * - 15.1: Log all bulk assignment operations with start time, end time, and result summary
     * - 15.2: Log individual assignment failures with order ID, courier ID, error message, and timestamp
     * 
     * @param array $orderIds Array of order IDs to assign
     * @param array $options Options: ['mode' => 'strict'|'partial', 'batch_size' => int]
     * @return array AssignmentResult with batch_id, total_orders, assigned, failed, results, processing_time_ms
     */
    public function bulkAssign(array $orderIds, array $options = []): array
    {
        $startTime = microtime(true);

        // Parse options
        $mode = $options['mode'] ?? 'strict'; // 'strict' or 'partial'
        $batchSize = $options['batch_size'] ?? 100;

        // Generate unique batch ID
        $batchId = 'batch_' . date('Ymd_His') . '_' . uniqid();

        // Requirement 9.4, 11.1: Handle empty order lists edge case
        if (empty($orderIds)) {
            $processingTimeMs = round((microtime(true) - $startTime) * 1000, 2);

            $this->logRepo->logOperation(
                $batchId,
                'SUCCESS',
                "Bulk assignment completed with empty order list: total=0, assigned=0, failed=0"
            );

            return [
                'success' => true,
                'batch_id' => $batchId,
                'total_orders' => 0,
                'assigned' => 0,
                'failed' => 0,
                'results' => [],
                'processing_time_ms' => $processingTimeMs
            ];
        }

        // Initialize result tracking
        $totalOrders = count($orderIds);
        $assignedCount = 0;
        $failedCount = 0;
        $results = [];

        // Requirement 10.5 & 15.1: Log bulk operation start with start time and parameters
        $this->logRepo->logOperation($batchId, 'SUCCESS', "Bulk assignment started: mode=$mode, total=$totalOrders, batch_size=$batchSize");

        // Split order IDs into batches
        $batches = array_chunk($orderIds, $batchSize);

        try {
            // Process each batch
            foreach ($batches as $batchIndex => $batchOrderIds) {
                if ($mode === 'strict') {
                    // Strict mode: all-or-nothing for the entire batch
                    $batchResult = $this->processBatchStrict($batchOrderIds, $batchId);
                } else {
                    // Partial mode: best-effort, continue on failures
                    $batchResult = $this->processBatchPartial($batchOrderIds, $batchId);
                }

                // Aggregate results
                $assignedCount += $batchResult['assigned'];
                $failedCount += $batchResult['failed'];
                $results = array_merge($results, $batchResult['results']);

                // In strict mode, if any batch fails, stop processing
                if ($mode === 'strict' && $batchResult['failed'] > 0) {
                    // Log failure and stop
                    $this->logRepo->logOperation(
                        $batchId,
                        'FAILED',
                        "Strict mode: Batch $batchIndex failed, stopping bulk assignment"
                    );
                    break;
                }
            }

            // Calculate processing time
            $endTime = microtime(true);
            $processingTimeMs = round(($endTime - $startTime) * 1000, 2);

            // Requirement 10.5 & 15.1: Log bulk operation completion with end time and result summary
            $this->logRepo->logOperation(
                $batchId,
                'SUCCESS',
                "Bulk assignment completed: assigned=$assignedCount, failed=$failedCount, time={$processingTimeMs}ms"
            );

            // Return result
            return [
                'success' => true,
                'batch_id' => $batchId,
                'total_orders' => $totalOrders,
                'assigned' => $assignedCount,
                'failed' => $failedCount,
                'results' => $results,
                'processing_time_ms' => $processingTimeMs
            ];
        } catch (\Exception $e) {
            // Calculate processing time
            $endTime = microtime(true);
            $processingTimeMs = round(($endTime - $startTime) * 1000, 2);

            // Requirement 15.1: Log bulk operation failure
            $this->logRepo->logOperation(
                $batchId,
                'FAILED',
                "Bulk assignment failed: " . $e->getMessage()
            );

            return [
                'success' => false,
                'batch_id' => $batchId,
                'total_orders' => $totalOrders,
                'assigned' => $assignedCount,
                'failed' => $failedCount,
                'results' => $results,
                'processing_time_ms' => $processingTimeMs,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Process a batch of orders in strict mode (all-or-nothing)
     * 
     * Optimizations:
     * - Groups orders by location to minimize courier queries
     * - Reuses courier data within batch to reduce database calls
     * - Single transaction for entire batch (atomic)
     * - Batch updates for courier capacity (reduces round trips)
     * 
     * Requirements: 9.3, 16.5
     * 
     * @param array $orderIds
     * @param string $batchId
     * @return array ['assigned' => int, 'failed' => int, 'results' => array]
     */
    private function processBatchStrict(array $orderIds, string $batchId): array
    {
        $assignedCount = 0;
        $failedCount = 0;
        $results = [];

        try {
            // Begin transaction for the entire batch
            $this->database->beginTransaction();

            // Fetch unassigned orders with row locking
            $orders = $this->orderRepo->getUnassignedByIds($orderIds);

            // Group orders by delivery location for efficient courier lookup
            // Requirement 9.3: Optimize by reducing courier queries
            $ordersByLocation = [];
            foreach ($orders as $order) {
                $ordersByLocation[$order->delivery_location][] = $order;
            }

            // Track courier capacity updates for batch processing
            // Requirement 16.5: Batch updates to minimize database round trips
            $courierUpdates = [];

            // Process each location group
            foreach ($ordersByLocation as $location => $locationOrders) {
                // Fetch available couriers for this location with row locking
                // This is done once per location, not once per order (optimization)
                $couriers = $this->courierRepo->getByLocation($location, true);

                // Requirement 11.1, 11.3: Handle no available couriers scenario (edge case)
                if (empty($couriers)) {
                    // No couriers available for this location - fail all orders in this location
                    foreach ($locationOrders as $order) {
                        $this->orderRepo->updateStatus($order->order_id, 'UNASSIGNED');

                        // Requirement 15.2: Log individual failure with order ID, error message, and timestamp
                        $this->logRepo->logFailure(
                            $batchId,
                            $order->order_id,
                            null,
                            "No available courier for location: $location"
                        );

                        $results[] = [
                            'order_id' => $order->order_id,
                            'status' => 'failed',
                            'error' => 'No available courier for location'
                        ];
                        $failedCount++;
                    }
                    continue;
                }

                // Build courier capacity map for fast lookups
                $courierMap = [];
                foreach ($couriers as $courier) {
                    $courierMap[$courier->courier_id] = $courier;
                }

                // Assign each order in this location
                foreach ($locationOrders as $order) {
                    // Check for duplicate assignment
                    if ($this->assignmentRepo->checkDuplicate($order->order_id)) {
                        // Requirement 15.2: Log individual failure with details
                        $this->logRepo->logFailure($batchId, $order->order_id, null, 'Duplicate assignment detected');
                        $results[] = [
                            'order_id' => $order->order_id,
                            'status' => 'failed',
                            'error' => 'Order already has an assignment'
                        ];
                        $failedCount++;
                        continue;
                    }

                    // Requirement 12.3: Find courier with most available capacity, with fallback to alternatives
                    $selectedCourier = null;
                    $maxCapacity = -1;

                    foreach ($courierMap as $courierId => $courier) {
                        $availableCapacity = $courier->getAvailableCapacity();
                        if ($availableCapacity > 0 && $availableCapacity > $maxCapacity) {
                            $selectedCourier = $courier;
                            $maxCapacity = $availableCapacity;
                        }
                    }

                    // Requirement 11.1, 11.3: Handle no available couriers scenario
                    if ($selectedCourier === null) {
                        // All couriers at capacity
                        $this->orderRepo->updateStatus($order->order_id, 'UNASSIGNED');

                        // Requirement 15.2: Log individual failure with details
                        $this->logRepo->logFailure($batchId, $order->order_id, null, 'All couriers at capacity for location: ' . $location);
                        $results[] = [
                            'order_id' => $order->order_id,
                            'status' => 'failed',
                            'error' => 'All couriers at capacity'
                        ];
                        $failedCount++;
                        continue;
                    }

                    // Create assignment
                    $this->assignmentRepo->create($order->order_id, $selectedCourier->courier_id);

                    // Update order status
                    $this->orderRepo->updateStatus($order->order_id, 'ASSIGNED');

                    // Track courier update for batch processing
                    // Requirement 16.5: Accumulate updates instead of individual database calls
                    if (!isset($courierUpdates[$selectedCourier->courier_id])) {
                        $courierUpdates[$selectedCourier->courier_id] = 0;
                    }
                    $courierUpdates[$selectedCourier->courier_id]++;

                    // Requirement 12.3: Update local courier object to reflect new capacity
                    // This ensures subsequent assignments in the same batch see updated capacity
                    $selectedCourier->current_assigned_count++;

                    // Log success
                    $this->logRepo->logSuccess($batchId, $order->order_id, $selectedCourier->courier_id);

                    $results[] = [
                        'order_id' => $order->order_id,
                        'courier_id' => $selectedCourier->courier_id,
                        'status' => 'assigned'
                    ];
                    $assignedCount++;
                }
            }

            // Requirement 16.5: Batch update courier counts (one query per courier instead of per order)
            foreach ($courierUpdates as $courierId => $increment) {
                $this->courierRepo->updateAssignedCount($courierId, $increment);
            }

            // If any failures occurred in strict mode, rollback
            if ($failedCount > 0) {
                $this->database->rollback();
                // Mark all as failed since we rolled back
                $results = array_map(function ($result) {
                    return [
                        'order_id' => $result['order_id'],
                        'status' => 'failed',
                        'error' => 'Batch failed in strict mode - transaction rolled back'
                    ];
                }, $results);
                return [
                    'assigned' => 0,
                    'failed' => count($results),
                    'results' => $results
                ];
            }

            // Commit transaction
            $this->database->commit();

            return [
                'assigned' => $assignedCount,
                'failed' => $failedCount,
                'results' => $results
            ];
        } catch (PDOException $e) {
            // Rollback on database error
            $this->database->rollback();

            // Mark all orders in this batch as failed
            $results = [];
            foreach ($orderIds as $orderId) {
                // Requirement 15.2: Log individual failure with order ID, error message, and timestamp
                $this->logRepo->logFailure($batchId, $orderId, null, 'Database error: ' . $e->getMessage());
                $results[] = [
                    'order_id' => $orderId,
                    'status' => 'failed',
                    'error' => 'Database error in strict mode'
                ];
            }

            return [
                'assigned' => 0,
                'failed' => count($orderIds),
                'results' => $results
            ];
        } catch (\Exception $e) {
            // Rollback on any error
            $this->database->rollback();

            // Mark all orders in this batch as failed
            $results = [];
            foreach ($orderIds as $orderId) {
                // Requirement 15.2: Log individual failure with order ID, error message, and timestamp
                $this->logRepo->logFailure($batchId, $orderId, null, 'Error: ' . $e->getMessage());
                $results[] = [
                    'order_id' => $orderId,
                    'status' => 'failed',
                    'error' => 'Error in strict mode'
                ];
            }

            return [
                'assigned' => 0,
                'failed' => count($orderIds),
                'results' => $results
            ];
        }
    }

    /**
     * Process a batch of orders in partial mode (best-effort)
     * 
     * Requirements:
     * - 10.2: Process each order independently in partial mode
     * - 15.2: Log individual assignment failures
     * 
     * @param array $orderIds
     * @param string $batchId
     * @return array ['assigned' => int, 'failed' => int, 'results' => array]
     */
    private function processBatchPartial(array $orderIds, string $batchId): array
    {
        $assignedCount = 0;
        $failedCount = 0;
        $results = [];

        // Process each order independently with retry logic
        foreach ($orderIds as $orderId) {
            $result = $this->assignOrderWithRetry($orderId, $batchId);

            if ($result['success']) {
                $assignedCount++;
                $results[] = [
                    'order_id' => $orderId,
                    'courier_id' => $result['courier_id'],
                    'status' => 'assigned'
                ];
            } else {
                $failedCount++;
                $results[] = [
                    'order_id' => $orderId,
                    'status' => 'failed',
                    'error' => $result['error']
                ];
            }
        }

        return [
            'assigned' => $assignedCount,
            'failed' => $failedCount,
            'results' => $results
        ];
    }
}
